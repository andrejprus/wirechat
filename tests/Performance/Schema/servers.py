"""Start one private, socket-only server for the schema probes. No existing DSN is accepted."""
import argparse
import getpass
import json
import os
from pathlib import Path
import secrets
import subprocess
import sys
import tempfile
import time

parser = argparse.ArgumentParser()
parser.add_argument("engine", choices=["mysql", "mariadb", "pgsql"])
parser.add_argument("bin", type=Path, help="directory of the database server binaries")
mode = parser.add_mutually_exclusive_group()
mode.add_argument("--historical", action="store_true", help="exercise the cached v0.6.0 consumer on a new socket-only server")
mode.add_argument("--phase07", action="store_true", help="run the native catalog, migration and workload probes")
mode.add_argument("--large", action="store_true", help="measure 10,000 groups and a long conversation alongside the native catalog")
mode.add_argument("--unread", action="store_true", help="compare unread ranges on generated histories")
mode.add_argument("--listing", action="store_true", help="compare membership-filtered list subqueries")
mode.add_argument("--latest", action="store_true", help="compare visible last message subqueries")
mode.add_argument("--seek", action="store_true", help="compare timeline cursor plans")
mode.add_argument("--overlaps", action="store_true", help="compare lookup plans on generated data")
args = parser.parse_args()
bin_dir = args.bin.resolve(strict=True)
engine = args.engine
script = Path(__file__).with_name('server-overlaps.php' if args.overlaps else 'schema.php').resolve()


if args.phase07 or args.large:
    script = Path(__file__).parent.parent.resolve()/'Phase07'/'native.php'
elif args.listing:
    script = Path(__file__).parent.parent.resolve()/'Phase07'/'listing.php'
elif args.latest:
    script = Path(__file__).parent.parent.resolve()/'Phase07'/'latest.php'
elif args.seek:
    script = Path(__file__).parent.parent.resolve()/'Phase07'/'seek.php'
elif args.unread:
    script = Path(__file__).parent.parent.resolve()/'Phase07'/'unread.php'


def run(command, **options):
    return subprocess.run(command, cwd=root, env=env, text=True, timeout=600,
                          check=True, stdout=subprocess.PIPE, **options).stdout


def server_commands():
    if engine == 'pgsql':
        run([bin_dir/'initdb', '-D', data, '--no-sync', '--locale=C', '--encoding=UTF8',
             '--auth-local=trust', '--auth-host=reject', '--username', user])
        server = [bin_dir/'postgres', '-D', data, '-k', root, '-p', '5432',
                  '-c', 'listen_addresses=', '-c', 'unix_socket_permissions=0700']
        client = [bin_dir/'psql', '-XAtq', '-F', '\t', '-v', 'ON_ERROR_STOP=1', '-U', user,
                  '-h', root, '-p', '5432', '-d', 'postgres', '-c']
        return server, client, root/'.s.PGSQL.5432'

    opts = ['--no-defaults', '--basedir='+str(bin_dir.parent), '--datadir='+str(data)]
    socket = root/'db.sock'
    if engine == 'mariadb':
        run([bin_dir/'mariadb-install-db', *opts, '--skip-test-db', '--force',
             '--auth-root-authentication-method=socket', '--auth-root-socket-user='+user])
        server = [bin_dir/'mariadbd', *opts]
        client = [bin_dir/'mariadb']
    else:
        run([bin_dir/'mysqld', *opts, '--initialize-insecure', '--mysqlx=OFF'])
        server = [bin_dir/'mysqld', *opts, '--mysqlx=OFF', '--secure-file-priv=NULL']
        client = [bin_dir/'mysql']
    server += ['--skip-networking', '--socket='+str(socket), '--pid-file='+str(root/'server.pid'),
               '--tmpdir='+str(root), '--innodb-buffer-pool-size=64M']
    client += ['--no-defaults', '--protocol=socket', '--socket='+str(socket),
               '--user='+user, '--batch', '--skip-column-names', '-e']
    return server, client, socket


def check_instance():
    sql = "select current_setting('data_directory'), current_setting('listen_addresses') = ''" \
        if engine == 'pgsql' else 'select @@datadir, @@skip_networking'
    for _ in range(300):
        if server.poll() is not None:
            raise RuntimeError("Server exited during startup")
        if socket.is_socket():
            try:
                directory, local = run(client+[sql], stderr=subprocess.DEVNULL).strip().split('\t')
            except subprocess.CalledProcessError:
                pass
            else:
                if Path(directory).resolve() != data or local not in ('1', 't'):
                    raise RuntimeError("Not the socket-only instance created by this probe")
                return
        time.sleep(0.1)
    raise RuntimeError("Server startup timed out")


def probe(variant):
    name = 'wirechat_probe_'+secrets.token_hex(8)
    run(client+['CREATE DATABASE '+name])
    result = run(['php', '-d', 'display_errors=stderr', script, variant, engine, root, name, user])
    return json.loads(result)


def historical():
    sys.dont_write_bytecode = True
    sys.path.insert(0, str(Path(__file__).parent.parent.resolve() / "Upgrade"))
    import run as consumer

    with tempfile.TemporaryDirectory(prefix="wirechat-upgrade-", dir="/tmp") as directory:
        base = Path(directory).resolve()
        previous = consumer.install(base / "dependency-previous", True)
        current = consumer.install(base / "dependency-current", False)
        result = {"legacy_reference": consumer.LEGACY, "engine": engine, "cases": {}}
        fingerprint = consumer.source_digest()
        for mode in ("v060-populated", "v060-uuid"):
            name = 'wirechat_probe_'+secrets.token_hex(8)
            run(client+['CREATE DATABASE '+name])
            result["cases"][mode] = consumer.exercise(
                base, current, previous, mode, [engine, str(root), name, user])
        consumer.check(consumer.source_digest() == fingerprint, "Source drift during upgrade")
        result["source_sha256"] = fingerprint
        return result


with tempfile.TemporaryDirectory(prefix='wirechat-schema-', dir='/tmp') as tmp:
    root = Path(tmp).resolve()
    data = root/'data'
    data.mkdir(mode=0o700)
    env = {k: v for k, v in os.environ.items() if not k.startswith(('PG', 'MYSQL', 'MARIADB', 'DB_'))}
    env.update(HOME=str(root), TMPDIR=str(root), LC_ALL='C')
    user = 'root' if engine == 'mysql' else getpass.getuser()
    command, client, socket = server_commands()
    with (root/'server.log').open('w') as log:
        server = subprocess.Popen(command, cwd=root, env=env, stdout=log, stderr=log)
        try:
            check_instance()
            modes = ('integer', 'uuid')
            if args.overlaps:
                modes = ('both', 'without_short')
            elif args.large or args.unread or args.seek or args.latest or args.listing:
                modes = ('large',)
            metrics = historical() if args.historical else {variant: probe(variant) for variant in modes}
        except Exception:
            if server.poll() is not None:
                print((root/'server.log').read_text()[-1600:], file=sys.stderr)
            raise
        finally:
            if server.poll() is None:
                server.terminate()
                server.wait(timeout=60)

print(json.dumps(metrics, ensure_ascii=False, indent=2))
