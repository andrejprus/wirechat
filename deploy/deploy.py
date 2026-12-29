#!/usr/bin/python3
"""Puts the committed application of this Mac onto its web hosting and publishes the Android app there.

Started by deploy.command, which holds the login and is not part of the repository:

    deploy/deploy.py            deploy
    deploy/deploy.py --check    everything that needs no login

Standard library only, for /usr/bin/python3 -I. Asks nothing. Writes deploy.log and .deploy/.
Reads DEPLOY_SITE_URL, DEPLOY_FTP_HOST, DEPLOY_FTP_USER and DEPLOY_FTP_PASSWORD from the
environment.

What is sent comes from the commit that is checked out: the PHP package, the front-end build,
the Android app and the server's own scripts (deploy/server/). Uncommitted changes stop
nothing; the run lists them as not included. This script itself and node_modules are used as
they are in the folder.

What is on the server afterwards: the web folder of the site holds public/ with a front
controller of its own, the application lives above or beside it behind rules that refuse
every request. Data (.env, keys/, storage/app, the database) is sent once, when the server
has no database, and never again: .deploy/seeded.json on this Mac remembers that it was.
Of the server's .env every run rewrites the few settings the deploy owns (owned_env) and
leaves each other line as it is, byte for byte. A .env the server could not start with stops
the run before the site is closed, and a run that fails before anything is replaced leaves the
site open.
A folder of the hosting that no deploy has set up is only used when nothing in it could be
damaged. The web folder answers to the site's own name only, also where the hosting's main
domain serves it too. The scheduled tasks run from the cron job of the hosting panel, which
asks <site>/cron/run every minute (server/cron.php).

The hosting runs PHP 8.5, so the package is built and rehearsed here with PHP 8.5.
"""
from __future__ import annotations

import base64
import contextlib
import fcntl
import ftplib
import gzip
import hashlib
import http.client
import io
import json
import os
import posixpath
import re
import secrets
import shutil
import signal
import sqlite3
import ssl
import struct
import subprocess
import sys
import time
import traceback
import zipfile
from email.utils import parsedate_to_datetime
from pathlib import Path
from urllib.parse import quote, urlencode, urljoin, urlsplit

ROOT = Path(__file__).resolve().parent.parent
WORK = ROOT / '.deploy'
STAGE = WORK / 'stage'
APK_STAGE = WORK / 'apk-build'
LOG = ROOT / 'deploy.log'
DATABASE = ROOT / 'database' / 'database.sqlite'
IDENTITY = ROOT / 'storage' / 'app' / 'private' / 'android' / 'identity.key'
ENVKIT = Path.home() / 'Library' / 'Application Support' / 'envkit'
SEEDED = WORK / 'seeded.json'
MIB = 1 << 20

# Stands in the .htaccess of every application folder a deploy has set up.
APPLICATION_MARKER = b'wc-deploy: nothing in the application folder is served'
# What a folder that no deploy has set up may hold and still be taken: our own, or the hosting's.
APPLICATION_LEFTOVERS = {'.deploy', '.ftpquota'}
WEB_DEFAULTS = {'.DS_Store', '.ftpquota', '.htaccess', '.user.ini', '.well-known', 'cgi-bin', 'error_log', 'php.ini',
                'wirechat-app'}

# The files a deploy writes itself: the release the next build counts on from, never "unfinished".
BUILT_BY_DEPLOY = {'android/version', 'android/release.json', 'android/apk/Wirechat.apk'}

# What of the committed tree the server gets. vendor/ and the built assets are added to it.
SHIPPED = (
    'app/', 'bootstrap/app.php', 'bootstrap/autoload.php', 'bootstrap/providers.php', 'config/',
    'database/migrations/', 'database/app-migrations/', 'lang/', 'routes/', 'resources/views/',
    'resources/emoji/', 'public/brand/', 'public/js/', 'public/sw.js', 'public/manifest.json',
    'public/favicon.ico', 'artisan', 'composer.json', 'composer.lock',
)
# Of the package's published files, those without which a page quietly runs without its script,
# without the Vue runtime, or keeps a stale one across wire:navigate.
RUNTIME = ('wirechat.min.js', 'wirechat-ui.min.js', 'ui-mark.js', 'versions.json')
# Pulse is a development package: its dashboard view does not compile without it.
UNSHIPPED = ('android/', 'app/views/vendor/pulse/')
NEVER = re.compile(
    r'\A(?:deploy(?:\.command|\.log)?(?:\Z|/)|\.deploy/|\.git/|android/|storage/|keys/|docs/|node_modules/'
    r'|bootstrap/cache/|database/(?!migrations/|app-migrations/))'
    r'|(?:\A|/)(?:\.git|\.signing|node_modules)/|(?:\A|/)\.env\Z'
    r'|\.(?:sqlite|sqlite-wal|sqlite-shm|p12|jks|keystore)\Z|\A(?!vendor/).*\.log\Z'
)

COPIED_SETTINGS = (
    'APP_NAME', 'APP_KEY', 'ADMIN_EMAILS', 'BCRYPT_ROUNDS', 'SESSION_LIFETIME', 'SESSION_IDLE_DAYS',
    'SESSION_MAX_DAYS', 'FILESYSTEM_DISK', 'MAIL_FROM_NAME', 'WIRECHAT_APP_KEY_FILE',
    'WIRECHAT_ENCRYPTION_ENABLED', 'WIRECHAT_PRIVATE_DISK', 'WIRECHAT_PROTECT_ATTACHMENTS',
    'WIRECHAT_PROTECT_GROUP_PHOTOS', 'WIRECHAT_LINK_MINUTES', 'WIRECHAT_STRICT_SIGNATURES',
)
EXTENSIONS = (
    'ctype', 'dom', 'fileinfo', 'filter', 'gd', 'hash', 'iconv', 'intl', 'json', 'libxml', 'mbstring',
    'openssl', 'pcre', 'pdo', 'pdo_sqlite', 'session', 'tokenizer', 'zlib',
)
WEB_FOLDERS = ('public_html', 'public', 'www', 'htdocs', 'httpdocs', 'web', 'wwwroot')
# The PHP of the hosting, as PHP_VERSION_ID. This Mac builds and checks the package with the same one.
SERVER_PHP = 80500
# What the hosting panel puts into the folder of a new subdomain, byte for byte; {host} is its name.
PLACEHOLDER = '''<html>
<head>
<title>
{host}</title>
<style>
* { font-family: verdana; font-size: 10pt; COLOR: gray; }
b { font-weight: bold; }
table { border: 1px solid gray;}
td { text-align: center; padding: 25;}
</style>
</head>
<body>
<center>
<br><br><br><br>
<table>
<tr><td>This is a placeholder for the subdomain <b>{host}</b></td></tr>
</table>
<br><br>
</center>
</body>
</html>'''


class Stop(Exception):
    """A failure the owner can do something about: one sentence, in Russian and in English."""

    def __init__(self, ru: str, en: str):
        super().__init__(en)
        self.ru, self.en = ru, en


class Unreachable(Exception):
    pass


class Interrupted(BaseException):
    pass


# --- what is told and logged ---------------------------------------------------------------

SECRETS: set = set()  # never shown, never logged
KEY_MATERIAL: set = set()  # must not be part of any file that is sent as code


def secret(value: str, key: bool = False) -> None:
    if len(value) >= 4:
        SECRETS.add(value)
    if key and len(value) >= 12:
        KEY_MATERIAL.add(value)


def redact(text: str) -> str:
    for value in sorted(SECRETS, key=len, reverse=True):
        text = text.replace(value, '***')
    return text


def note(text: str) -> None:
    with contextlib.suppress(OSError):
        descriptor = os.open(LOG, os.O_WRONLY | os.O_APPEND | os.O_CREAT, 0o600)
        with os.fdopen(descriptor, 'a', encoding='utf-8', errors='replace') as log:
            for line in redact(text).splitlines() or ['']:
                log.write(time.strftime('%Y-%m-%d %H:%M:%S ') + line + '\n')


def show(text: str) -> None:
    note(text)
    # The terminal window may have been closed.
    with contextlib.suppress(OSError, ValueError):
        print(redact(text), flush=True)


def say(ru: str, en: str) -> None:
    show(f'{ru}\n    {en}')


def report(problem: Stop) -> None:
    show(f'ОШИБКА: {problem.ru}\nERROR:  {problem.en}')


SIGNALS = (signal.SIGINT, signal.SIGTERM, signal.SIGHUP, signal.SIGQUIT)


def interrupt(signum, frame):
    raise Interrupted()


@contextlib.contextmanager
def undisturbed():
    previous = [(number, signal.signal(number, signal.SIG_IGN)) for number in SIGNALS]
    try:
        yield
    finally:
        for number, handler in previous:
            signal.signal(number, handler)


# --- programs on this Mac ------------------------------------------------------------------

TOOLS: dict = {}


def child_env(**extra: str) -> dict:
    """What another program is started with: no login, and no setting that leaked into the shell."""
    private = ('DEPLOY_', 'APP_', 'DB_', 'VITE_', 'WIRECHAT_', 'REVERB_', 'MAIL_', 'CACHE_', 'SESSION_',
               'QUEUE_', 'LOG_', 'BROADCAST_', 'REDIS_', 'FILESYSTEM_')
    env = {name: value for name, value in os.environ.items() if not name.startswith(private)}
    folders = [str(Path(TOOLS[tool]).parent) for tool in ('node', 'php') if tool in TOOLS]
    env['PATH'] = os.pathsep.join(folders + [env.get('PATH', ''), '/usr/bin:/bin:/usr/sbin:/sbin'])
    env['TMPDIR'] = f'{WORK}/tmp/'
    env['COMPOSER_NO_INTERACTION'] = '1'
    env['GIT_TERMINAL_PROMPT'] = '0'
    env.update(extra)
    return env


def run(command, what, cwd: Path = ROOT, env=None, stdin=None, quiet: bool = False, timeout: int = 1800) -> bytes:
    command = [str(part) for part in command]
    note('$ ' + ' '.join(command))
    ru, en = what
    try:
        done = subprocess.run(
            command, cwd=str(cwd), env=env or child_env(), input=stdin, timeout=timeout,
            stdin=subprocess.DEVNULL if stdin is None else None,
            stdout=subprocess.PIPE, stderr=subprocess.PIPE,
        )
    except (OSError, subprocess.TimeoutExpired) as error:
        note(f'{type(error).__name__}: {command[0]}')
        raise Stop(f'Не удалось выполнить «{ru}»: смотрите deploy.log и запустите deploy.command снова.',
                   f'Could not run "{en}": see deploy.log and run deploy.command again.')
    output = done.stderr if quiet else done.stdout + done.stderr
    if output and (not quiet or done.returncode):
        note('\n'.join(output.decode('utf-8', 'replace').splitlines()[-80:]))
    if done.returncode:
        raise Stop(f'Не удалось выполнить «{ru}»: исправьте то, что написано в deploy.log, и запустите снова.',
                   f'"{en}" failed: fix what deploy.log says and run it again.')
    return done.stdout


def probe_tool(command, pattern: str) -> int:
    try:
        done = subprocess.run(command, capture_output=True, timeout=30, env=child_env())
    except (OSError, subprocess.TimeoutExpired):
        return 0
    match = re.search(pattern, done.stdout.decode('utf-8', 'replace'))
    return int(match[1]) if match else 0


def find_tools() -> None:
    def first(candidates, accept):
        for candidate in candidates:
            if candidate and os.path.isfile(candidate) and accept(str(candidate)):
                return str(candidate)
        return None

    brew = ('/opt/homebrew/bin', '/usr/local/bin')
    nodes = sorted(ENVKIT.glob('services/nodejs/*/bin/node'),
                   key=lambda path: [int(n) for n in re.findall(r'\d+', path.parent.parent.name)], reverse=True)
    wanted = {
        # Exactly the hosting's version: a newer one would let through what the server cannot run.
        'php': ([shutil.which('php8.5'), ENVKIT / 'bin' / 'php85',
                 *(f'{Path(b).parent}/opt/php@8.5/bin/php' for b in brew),
                 shutil.which('php'), ENVKIT / 'bin' / 'php', *(f'{b}/php' for b in brew)],
                lambda p: probe_tool([p, '-r', 'echo PHP_VERSION_ID;'], r'(\d+)') // 100 == SERVER_PHP // 100),
        'node': ([shutil.which('node'), *nodes, *(f'{b}/node' for b in brew)],
                 lambda p: probe_tool([p, '-v'], r'v(\d+)') >= 22),
        'composer': ([shutil.which('composer'), ENVKIT / 'tools' / 'composer' / 'composer',
                      *(f'{b}/composer' for b in brew)], lambda p: True),
        'git': ([shutil.which('git'), '/usr/bin/git'], lambda p: True),
    }
    missing = []
    for name, (candidates, accept) in wanted.items():
        found = first(candidates, accept)
        if found:
            TOOLS[name] = found
        else:
            missing.append(name)
    if missing:
        names = ', '.join(missing)
        raise Stop(f'Установите на этом Mac: {names} (PHP 8.5, Node 22 или новее).',
                   f'Install on this Mac: {names} (PHP 8.5, Node 22 or newer).')


def composer_command() -> list:
    with open(TOOLS['composer'], 'rb') as file:
        first = file.readline()
    # A shell wrapper runs by itself, a PHP one by the PHP found above.
    if first.startswith(b'#!') and re.search(rb'[/ ](?:ba|z)?sh\b', first):
        return [TOOLS['composer']]
    return [TOOLS['php'], TOOLS['composer']]


def git(*arguments, stdin=None) -> bytes:
    return run([TOOLS['git'], '--no-optional-locks', '-c', 'core.quotepath=off', *arguments],
               ('чтение Git', 'reading Git'), stdin=stdin, quiet=True)


def lint(code: bytes) -> None:
    run([TOOLS['php'], '-l'], ('проверка PHP-скрипта', 'checking a PHP script'), stdin=code, quiet=True)


COMMIT = ''  # what this run sends: read once, so that a commit made meanwhile changes nothing


def pin_commit() -> None:
    global COMMIT
    COMMIT = git('rev-parse', 'HEAD').decode().strip()


def committed(path: str) -> bytes:
    """A file as the commit holds it: what is sent is never read from the folder."""
    return git('cat-file', 'blob', f'{COMMIT}:{path}')


def committed_files(folder: str) -> list:
    """(path, mode, object) of every file of the commit below a folder."""
    found = []
    for entry in git('ls-tree', '-r', '-z', '--full-tree', COMMIT, '--', folder).split(b'\0'):
        if entry:
            meta, raw_path = entry.split(b'\t', 1)
            mode, kind, name = meta.split()
            if kind == b'blob' and mode != b'120000':
                found.append((raw_path.decode('utf-8'), 0o755 if mode == b'100755' else 0o644, name))
    return found


# --- local gates ---------------------------------------------------------------------------

class Settings:
    def __init__(self):
        self.site = os.environ.get('DEPLOY_SITE_URL', '').rstrip('/')
        self.host = os.environ.get('DEPLOY_FTP_HOST', '')
        # Taken out of the environment at once: no program started from here may inherit them.
        self.user = os.environ.pop('DEPLOY_FTP_USER', '')
        self.password = os.environ.pop('DEPLOY_FTP_PASSWORD', '')
        secret(self.password, key=True)
        secret(self.user)


def check_settings(settings: Settings) -> None:
    missing = [name for name, value in (
        ('DEPLOY_SITE_URL', settings.site), ('DEPLOY_FTP_HOST', settings.host),
        ('DEPLOY_FTP_USER', settings.user), ('DEPLOY_FTP_PASSWORD', settings.password)) if not value]
    if missing:
        names = ', '.join(missing)
        raise Stop(f'Запускайте deploy.command: не заданы {names}.', f'Start deploy.command: {names} not set.')
    if not re.fullmatch(r'https://[a-z0-9.-]+', settings.site):
        raise Stop('Исправьте DEPLOY_SITE_URL в deploy.command: нужен адрес вида https://имя без пути.',
                   'Fix DEPLOY_SITE_URL in deploy.command: it must be https://name without a path.')


def uncommitted() -> list:
    """What the folder holds that the commit does not: none of it is sent."""
    entries = git('status', '--porcelain=v1', '-z', '--untracked-files=all').split(b'\0')
    changed = []
    while entries:
        entry = entries.pop(0)
        if not entry:
            continue
        if entry[:1] in (b'R', b'C'):
            entries.pop(0)
        changed.append(entry[3:].decode('utf-8', 'replace'))
    return sorted(path for path in changed if path not in BUILT_BY_DEPLOY)


def warn_uncommitted() -> None:
    changed = uncommitted()
    if not changed:
        return
    note('not included: ' + ', '.join(changed))
    names = ', '.join(changed[:12]) + (f' (+{len(changed) - 12}, deploy.log)' if len(changed) > 12 else '')
    say(f'ВНИМАНИЕ: отправляется коммит {COMMIT[:8]}, незакоммиченное не входит ({len(changed)}): {names}.',
        f'WARNING: commit {COMMIT[:8]} is sent; uncommitted changes are not included ({len(changed)}): {names}.')
    if 'deploy/deploy.py' in changed:
        say('ВНИМАНИЕ: сам deploy.py изменен и работает так, как лежит в папке.',
            'WARNING: deploy.py itself is changed and runs as it is in the folder.')
    if {'package.json', 'package-lock.json'} & set(changed):
        say('ВНИМАНИЕ: фронтенд собирается с библиотеками из node_modules, они могут отличаться от коммита.',
            'WARNING: the front end is built with node_modules, which may differ from the commit.')


def read_env() -> dict:
    """The settings of this Mac, each value exactly as it is written."""
    path = ROOT / '.env'
    if not path.is_file():
        raise Stop('Верните файл .env в папку проекта.', 'Put the .env file back into the project folder.')
    values = {}
    for line in path.read_text(encoding='utf-8').splitlines():
        match = re.match(r'\s*(?:export\s+)?([A-Z][A-Z0-9_]*)\s*=(.*)\Z', line)
        if match:
            values[match[1]] = match[2].strip()
    return values


def plain(raw: str) -> str:
    if raw[:1] in ('"', "'"):
        return raw[1:].split(raw[0])[0]
    return raw.split(' #')[0].strip()


def check_local_data() -> tuple:
    env = read_env()
    for name, raw in env.items():
        if re.search(r'(KEY|SECRET|PASSWORD|TOKEN)\Z', name) and not name.endswith('_FILE'):
            secret(plain(raw), key=True)
    key_file = plain(env.get('WIRECHAT_APP_KEY_FILE', ''))
    if key_file:
        if not re.fullmatch(r'keys/[\w.-]+', key_file) or not (ROOT / key_file).is_file():
            raise Stop('Укажите в .env WIRECHAT_APP_KEY_FILE как существующий файл в папке keys/.',
                       'Point WIRECHAT_APP_KEY_FILE in .env at an existing file in keys/.')
        for line in (ROOT / key_file).read_text(encoding='utf-8').split():
            secret(line, key=True)
    elif not plain(env.get('APP_KEY', '')):
        raise Stop('Верните ключ приложения: в .env нет ни APP_KEY, ни WIRECHAT_APP_KEY_FILE.',
                   'Restore the application key: .env has neither APP_KEY nor WIRECHAT_APP_KEY_FILE.')
    if not DATABASE.is_file():
        raise Stop('Верните базу database/database.sqlite.', 'Restore database/database.sqlite.')
    if not IDENTITY.is_file():
        raise Stop('Выполните php artisan android:identity-key: у сервера нет ключа для приложения.',
                   'Run php artisan android:identity-key: there is no server identity key for the app.')
    return env, key_file


def check_android() -> None:
    held = {path for path, _, _ in committed_files('android')}
    # The signing key is never committed; everything else the app is built from is.
    missing = [path for path in ('android/.signing/wirechat.p12', 'android/.signing/password')
               if not (ROOT / path).is_file()]
    missing += [path for path in ('android/apk/Wirechat.apk', 'android/release.json', 'android/version',
                                  'android/environment.sh', 'android/build.sh', 'android/verify.sh', 'android/gradlew')
                if path not in held]
    if missing:
        names = ', '.join(missing)
        raise Stop(f'Верните файлы Android-сборки: {names}.', f'Restore the files of the Android build: {names}.')
    script = committed('android/environment.sh').decode('utf-8') + (
        '\nfor tool in apksigner zipalign aapt2 keytool java node python3 curl openssl; do '
        'command -v "$tool" >/dev/null || { echo "missing $tool"; exit 0; }; done; java -version 2>&1')
    output = run(['/bin/bash', '-c', script],
                 ('проверка Android SDK', 'checking the Android SDK')).decode('utf-8', 'replace')
    if 'missing ' in output or not re.search(r'version "21[."]', output):
        raise Stop('Установите JDK 21 и Android SDK с build-tools 36.0.0 (см. android/README.md).',
                   'Install JDK 21 and the Android SDK with build-tools 36.0.0 (see android/README.md).')


def check_ftp_certificate(settings: Settings) -> None:
    """A verified handshake and nothing else: neither a name nor a password is sent."""
    ftp = SessionFTP(context=ssl.create_default_context(), timeout=30)
    try:
        ftp.connect(settings.host, 21)
        ftp.auth()
        ftp.quit()
    except ssl.SSLCertVerificationError:
        raise Stop(f'Исправьте DEPLOY_FTP_HOST: сертификат FTP-сервера {settings.host} не проходит проверку.',
                   f'Fix DEPLOY_FTP_HOST: the certificate of the FTP server {settings.host} does not verify.')
    except ftplib.all_errors:
        raise Stop(f'Проверьте интернет и DEPLOY_FTP_HOST: нет защищенной связи с {settings.host}:21.',
                   f'Check the network and DEPLOY_FTP_HOST: no encrypted connection to {settings.host}:21.')
    finally:
        ftp.close()


def check_site_certificate(settings: Settings) -> None:
    name = urlsplit(settings.site).netloc
    try:
        fetch(settings.site + '/', timeout=30)
    except ssl.SSLCertVerificationError:
        raise Stop(f'Выпустите в панели хостинга SSL-сертификат для {name}: нынешний не проходит проверку.',
                   f'Issue an SSL certificate for {name} in the hosting panel: the present one does not verify.')
    except Unreachable:
        raise Stop(f'Проверьте в панели хостинга поддомен {name}: сайт не отвечает по HTTPS.',
                   f'Check the subdomain {name} in the hosting panel: the site does not answer over HTTPS.')


# --- the package ---------------------------------------------------------------------------

def shipped(path: str) -> bool:
    return any(path == entry or (entry.endswith('/') and path.startswith(entry)) for entry in SHIPPED)


def clear_stage() -> None:
    link = STAGE / 'node_modules'
    if link.is_symlink():
        link.unlink()
    if STAGE.exists():
        shutil.rmtree(STAGE)


def export(folder: str, target: Path, accept) -> list:
    """The committed files below a folder, read object by object: `git archive` would leave the
    application out."""
    wanted = [(path, name, mode) for path, mode, name in committed_files(folder) if accept(path)]
    blobs = git('cat-file', '--batch', stdin=b''.join(name + b'\n' for _, name, _ in wanted))
    at = 0
    for path, _, mode in wanted:
        end = blobs.index(b'\n', at)
        size = int(blobs[at:end].split()[2])
        file = target / path
        file.parent.mkdir(parents=True, exist_ok=True)
        file.write_bytes(blobs[end + 1:end + 1 + size])
        file.chmod(mode)
        at = end + size + 2
    return wanted


def build_package(settings: Settings) -> dict:
    """Server path to (file on this Mac, mode). Built under .deploy/, the live folders stay as they are."""
    if not (ROOT / 'node_modules').is_dir():
        raise Stop('Выполните npm ci в папке проекта.', 'Run npm ci in the project folder.')
    clear_stage()
    STAGE.mkdir(parents=True)
    wanted = export('.', STAGE, lambda path: not path.startswith(UNSHIPPED))
    run(composer_command() + ['install', '--no-dev', '--no-scripts', '--no-plugins', '--prefer-dist',
                              '--optimize-autoloader', '--no-interaction', '--no-progress'],
        ('установка PHP-библиотек', 'installing the PHP libraries'), cwd=STAGE)
    link = STAGE / 'node_modules'
    link.symlink_to(ROOT / 'node_modules')
    try:
        build = ('сборка фронтенда', 'building the frontend')
        environment = child_env(VITE_REVERB_APP_KEY='')
        run([TOOLS['node'], 'resources/js/build-assets.mjs'], build, cwd=STAGE, env=environment)
        run([TOOLS['node'], 'node_modules/vite/bin/vite.js', 'build'], build, cwd=STAGE, env=environment)
    finally:
        link.unlink()
    files = {path: (STAGE / path, mode) for path, _, mode in wanted if shipped(path)}
    for folder in ('vendor', 'public/vendor'):
        for base, _, names in os.walk(STAGE / folder):
            for name in names:
                source = Path(base) / name
                if source.is_file() and not source.is_symlink():
                    mode = 0o755 if os.access(source, os.X_OK) else 0o644
                    files[source.relative_to(STAGE).as_posix()] = (source, mode)
    manifest = json.loads((STAGE / 'public' / 'build' / 'manifest.json').read_text(encoding='utf-8'))
    named = {'manifest.json'}
    for entry in manifest.values():
        named.update([entry['file'], *entry.get('css', []), *entry.get('assets', [])])
    for name in named:
        files[f'public/build/{name}'] = (STAGE / 'public' / 'build' / name, 0o644)
    verify_package(files)
    rehearse(settings, files)
    return files


def rehearse(settings: Settings, files: dict) -> None:
    """The server's part, done here first: the very script the server runs unpacks and swaps the very
    package that is sent, and the result compiles on its own. No data and no database take part."""
    what = ('проверка серверного пакета', 'checking the server package')
    folder = WORK / 'rehearsal'
    web, app = folder / 'web', folder / 'web' / 'wirechat-app'
    shutil.rmtree(folder, ignore_errors=True)
    (app / '.deploy').mkdir(parents=True)
    try:
        token = secrets.token_hex(16)
        job = {'id': 'rehearsal', 'base': 'wirechat-app', 'token': digest(token.encode()),
               'expires': int(time.time()) + 900}
        for kind, entries in (('code', code_entries(files, 'wirechat-app')), ('env', env_entries(settings))):
            pack = Pack(entries)
            with open(app / '.deploy' / f'{kind}.pack', 'wb') as archive:
                for chunk in iter(lambda: pack.read(MIB), b''):
                    archive.write(chunk)
            job[kind] = {'file': f'.deploy/{kind}.pack', 'members': pack.members}
        (web / 'runner.php').write_bytes(render('runner.php', job))
        request = ('$_SERVER["REQUEST_METHOD"] = "POST"; '
                   '$_POST = ["token" => $argv[1], "step" => $argv[2], "index" => $argv[3]]; require "runner.php";')

        def ask(name: str, index: int = 0) -> dict:
            # As on a host that has switched off what the script can live without.
            answer = run([TOOLS['php'], '-d', 'disable_functions=ignore_user_abort,set_time_limit', '-r', request,
                          '--', token, name, index], what, cwd=web, quiet=True)
            reply = Reply(200, {}, answer).json() or {}
            if not reply.get('ok'):
                note(answer.decode('utf-8', 'replace')[-500:])
            return reply

        def step(name: str, index: int = 0) -> None:
            if not ask(name, index).get('ok'):
                raise Stop(f'Передайте разработчику deploy.log: серверный шаг «{name}» не работает.',
                           f'Give deploy.log to the developer: the server step "{name}" does not work.')

        # What a run that did not finish left behind goes with the first part.
        for leftover in ('next-dead', 'old-dead'):
            (app / '.deploy' / leftover / 'app').mkdir(parents=True)
        for part in range(len(job['code']['members'])):
            step('code', part)
        if list((app / '.deploy').glob('*-dead')):
            raise Stop('Передайте разработчику: остатки прерванного запуска не убираются.',
                       'Tell the developer: what an interrupted run left behind is not removed.')
        rehearse_check(app / '.env', ask)
        closed = app / 'storage' / 'framework' / 'maintenance.php'
        step('idle')
        # A run that fails here opens the site again; one that has begun to replace it does not.
        step('maintenance')
        step('reopen')
        opened = not closed.exists()
        step('maintenance')
        step('swap')
        step('reopen')
        if not opened or not closed.exists():
            raise Stop('Передайте разработчику: режим обслуживания снимается не тогда, когда нужно.',
                       'Tell the developer: the maintenance mode is lifted at the wrong moment.')
        private = ('storage/framework/sessions', 'bootstrap/cache')
        if any((app / folder).stat().st_mode & 0o777 != 0o700 for folder in private):
            raise Stop('Передайте разработчику: папка сессий или настроек на сервере открыта другим.',
                       'Tell the developer: the folder of the sessions or cached settings is left open to others.')
        rehearse_env(settings, app / '.env', step)
        # In one process, as the server's last step does it.
        compile_all = (
            'require "vendor/autoload.php"; $app = require getcwd()."/bootstrap/app.php"; '
            '$app->usePublicPath(dirname(getcwd())); '
            '$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); '
            'foreach (["optimize:clear", "config:cache", "route:cache", "view:cache"] as $command) { '
            'if (Illuminate\\Support\\Facades\\Artisan::call($command) !== 0) { exit(1); } } '
            # cron.php calls each scheduled command by the name in its command line.
            '$known = Illuminate\\Support\\Facades\\Artisan::all(); '
            '$tasks = $app->make(Illuminate\\Console\\Scheduling\\Schedule::class)->events(); '
            '$artisan = Illuminate\\Console\\Application::artisanBinary()." "; '
            'foreach ($tasks as $task) { if (! $task instanceof Illuminate\\Console\\Scheduling\\CallbackEvent '
            '&& ! isset($known[explode(" ", Illuminate\\Support\\Str::after($task->command, $artisan))[0]])) '
            '{ fwrite(STDERR, "unknown scheduled command: ".$task->command); exit(1); } } '
            'if ($tasks === []) { fwrite(STDERR, "no scheduled tasks"); exit(1); } '
            # Syntax this PHP does not know would only show when the server loads the file.
            'foreach (["app", "bootstrap", "config", "database", "lang", "routes", "storage/framework/views"] '
            'as $folder) { foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, '
            'FilesystemIterator::SKIP_DOTS)) as $file) { if (str_ends_with($file, ".php") '
            '&& ! str_ends_with($file, ".blade.php")) { token_get_all(file_get_contents($file), TOKEN_PARSE); } } }')
        environment = child_env(
            APP_ENV='production', APP_KEY='base64:' + base64.b64encode(os.urandom(32)).decode(),
            APP_URL=settings.site, CACHE_STORE='array', SESSION_DRIVER='array', QUEUE_CONNECTION='sync',
            BROADCAST_CONNECTION='null')
        run([TOOLS['php'], '-r', compile_all], what, cwd=app, env=environment)
        # The cron's script stays silent and changes nothing while there is no data.
        if run([TOOLS['php'], 'wc-cron.php'], what, cwd=web, quiet=True):
            raise Stop('Передайте разработчику deploy.log: скрипт cron отвечает не пустотой.',
                       'Give deploy.log to the developer: the cron script does not answer with nothing.')
        for required in ('index.php', 'wc-cron.php', 'build/manifest.json', 'brand/favicon.svg',
                         *(f'vendor/wirechat/{name}' for name in RUNTIME)):
            if not (web / required).is_file():
                raise Stop(f'Передайте разработчику: после установки в папке сайта нет {required}.',
                           f'Tell the developer: {required} is missing from the web folder after installing.')
        if list(folder.rglob('*.sqlite')):
            raise Stop('Сообщите разработчику: при проверке пакета появилась вторая база.',
                       'Tell the developer: a second database appeared while checking the package.')
    finally:
        shutil.rmtree(folder, ignore_errors=True)


def rehearse_check(path: Path, ask) -> None:
    """The server step before the site is closed: an invented .env that PHP cannot read is refused
    by the number of its line, and nothing of its value is told."""
    path.write_bytes(b'APP_NAME="two\nlines"\nMAIL_PASSWORD=zzqq unquoted\n')
    refusal = ask('check')
    error = str(refusal.get('error', ''))
    path.write_bytes(b'\xef\xbb\xbfAPP_NAME="a b"\nMAIL_PASSWORD="zzqq quoted"\n')
    if refusal.get('ok') is not False or 'line 3' not in error or 'zzqq' in error or not ask('check').get('ok'):
        raise Stop('Передайте разработчику: сервер не распознает нечитаемый .env.',
                   'Tell the developer: the server does not recognise a .env that cannot be read.')
    path.unlink()


def rehearse_env(settings: Settings, path: Path, step) -> None:
    """The server step that rewrites the deploy's own settings, run on an invented .env: its own
    keys old, doubled, missing and hidden in a comment or in another value, and lines that are not
    its own. Twice, as a step that got no answer is sent again."""
    before = (b'\xef\xbb\xbf# by hand\r\nAPP_KEY=base64:rehearsal\n"APP_ENV"=local\nAPP_ENV=local\n'
              b'export APP_DEBUG=true\r\n'
              b'APP_URL="http://old.example"\nMAIL_PASSWORD="a #b=c"\nHAND="two\nAPP_URL=inside a value\n"\n'
              b'# CACHE_STORE=commented\nAPP_DEBUG=true\nSESSION_DRIVER=database')
    after = (b'\xef\xbb\xbf# by hand\r\nAPP_KEY=base64:rehearsal\n"APP_ENV"=production\nAPP_ENV=production\n'
             b'export APP_DEBUG=false\r\n'
             b'APP_URL=' + settings.site.encode() + b'\nMAIL_PASSWORD="a #b=c"\nHAND="two\nAPP_URL=inside a value\n"\n'
             b'# CACHE_STORE=commented\nAPP_DEBUG=false\nSESSION_DRIVER=file\nSESSION_SECURE_COOKIE=true\n'
             b'CACHE_STORE=file\nQUEUE_CONNECTION=deferred\nBROADCAST_CONNECTION=null\n')
    path.write_bytes(before)
    path.chmod(0o644)
    for _ in range(2):
        step('env')
        if path.read_bytes() != after or path.stat().st_mode & 0o777 != 0o600:
            raise Stop('Передайте разработчику: шаг «env» меняет в .env не то или не закрывает его.',
                       'Tell the developer: the step "env" changes the wrong lines of .env or leaves it open.')
    # Its made-up settings take no part in what follows.
    path.unlink()


def verify_package(files: dict) -> None:
    forbidden = sorted(path for path in files if NEVER.search(path))
    needles = [value.encode() for value in KEY_MATERIAL]
    for path, (source, _) in files.items():
        data = source.read_bytes()
        if any(needle in data for needle in needles):
            forbidden.append(path)
    for required in ('vendor/autoload.php', 'bootstrap/autoload.php', 'app/Application.php',
                     'public/build/manifest.json', *(f'public/vendor/wirechat/{name}' for name in RUNTIME)):
        if required not in files:
            raise Stop(f'Почините сборку: в пакете нет {required}.', f'Fix the build: {required} is not in the package.')
    if forbidden:
        names = ', '.join(forbidden[:5])
        raise Stop(f'Уберите из Git то, что нельзя отправлять (запрещенный файл или секрет): {names}.',
                   f'Take out of Git what must not be sent (a forbidden file or a secret): {names}.')


def package_size(files: dict) -> int:
    return sum(source.stat().st_size for source, _ in files.values())


# --- the network ---------------------------------------------------------------------------

class Reply:
    def __init__(self, status: int, headers: dict, body: bytes):
        self.status, self.headers, self.body = status, headers, body

    def json(self):
        try:
            return json.loads(self.body)
        except ValueError:
            return None


def fetch(url: str, form=None, method: str = '', timeout: int = 60, follow: int = 0) -> Reply:
    """One request with a verified certificate. A redirect is only followed where asked."""
    while True:
        parts = urlsplit(url)
        if parts.scheme == 'https':
            connection = http.client.HTTPSConnection(parts.netloc, timeout=timeout,
                                                     context=ssl.create_default_context())
        else:
            connection = http.client.HTTPConnection(parts.netloc, timeout=timeout)
        headers = {'User-Agent': 'wirechat-deploy', 'Accept': '*/*'}
        body = None
        if form is not None:
            body = urlencode(form).encode()
            headers['Content-Type'] = 'application/x-www-form-urlencoded'
        target = (parts.path or '/') + (f'?{parts.query}' if parts.query else '')
        try:
            connection.request(method or ('POST' if form is not None else 'GET'), target, body, headers)
            response = connection.getresponse()
            reply = Reply(response.status, {k.lower(): v for k, v in response.getheaders()}, response.read(32 * MIB))
        except ssl.SSLCertVerificationError:
            raise
        except (OSError, http.client.HTTPException) as error:
            raise Unreachable(type(error).__name__)
        finally:
            connection.close()
        if follow and reply.status in (301, 302, 303, 307, 308) and 'location' in reply.headers:
            url, follow = urljoin(url, reply.headers['location']), follow - 1
            continue
        return reply


class SessionFTP(ftplib.FTP_TLS):
    """The data channel resumes the TLS session of the control channel, as Pure-FTPd may require."""

    def ntransfercmd(self, cmd, rest=None):
        connection, size = ftplib.FTP.ntransfercmd(self, cmd, rest)
        if self._prot_p:
            connection = self.context.wrap_socket(connection, server_hostname=self.host, session=self.sock.session)
            goodbye = connection.unwrap

            def unwrap():
                # The server may close without saying goodbye; its reply and the sizes decide.
                with contextlib.suppress(OSError, ValueError):
                    goodbye()

            connection.unwrap = unwrap
        return connection, size


class Remote:
    """The FTP account, over TLS on both channels. Paths are absolute within the account."""

    def __init__(self, settings: Settings):
        self.settings = settings
        self.ftp = None
        self.home = '/'

    def connect(self) -> None:
        self.close()
        ftp = SessionFTP(context=ssl.create_default_context(), timeout=120)
        ftp.connect(self.settings.host, 21)
        ftp.auth()
        try:
            ftp.login(self.settings.user, self.settings.password)
        except ftplib.error_perm:
            ftp.close()
            raise Stop('Проверьте в панели хостинга FTP-аккаунт: логин и пароль из deploy.command не приняты.',
                       'Check the FTP account in the hosting panel: the login in deploy.command was refused.')
        ftp.prot_p()
        ftp.voidcmd('TYPE I')
        self.ftp = ftp
        self.home = ftp.pwd()

    def close(self) -> None:
        if self.ftp is not None:
            self.ftp.close()
            self.ftp = None

    def live(self) -> SessionFTP:
        if self.ftp is not None:
            try:
                self.ftp.voidcmd('TYPE I')
                return self.ftp
            except ftplib.all_errors:
                pass
        self.connect()
        return self.ftp

    def size(self, path: str):
        try:
            return self.live().size(path)
        except ftplib.error_perm:
            return None

    def is_folder(self, path: str) -> bool:
        ftp = self.live()
        try:
            ftp.cwd(path)
        except ftplib.error_perm:
            return False
        ftp.cwd(self.home)
        return True

    def make_folders(self, path: str) -> None:
        if self.is_folder(path):
            return
        if posixpath.dirname(path) != path:
            self.make_folders(posixpath.dirname(path))
        with contextlib.suppress(ftplib.error_perm):
            self.live().mkd(path)
        if not self.is_folder(path):
            raise Stop(f'Разрешите FTP-аккаунту запись: не удалось создать папку {path}.',
                       f'Allow the FTP account to write: the folder {path} could not be created.')

    def entries(self, path: str) -> dict:
        try:
            return {name: facts.get('type', '') for name, facts in self.live().mlsd(path)
                    if name not in ('.', '..')}
        except ftplib.error_perm:
            return {}

    def folders(self, path: str) -> list:
        return sorted(name for name, kind in self.entries(path).items() if kind == 'dir')

    def listing(self, path: str):
        """Every name in a folder, or None where the server will not list it: unseen is not empty."""
        try:
            return sorted(name for name, facts in self.live().mlsd(path)
                          if name not in ('.', '..') and facts.get('type') not in ('cdir', 'pdir'))
        except ftplib.error_perm:
            return None

    def send(self, path: str, reader) -> int:
        ftp = self.live()
        sent = 0
        with ftp.transfercmd('STOR ' + path) as connection:
            while True:
                chunk = reader.read(65536)
                if not chunk:
                    break
                connection.sendall(chunk)
                sent += len(chunk)
            if isinstance(connection, ssl.SSLSocket):
                connection.unwrap()
        ftp.voidresp()
        if self.size(path) != sent:
            raise Stop('Проверьте место на хостинге: файл дошел не полностью, запустите deploy.command снова.',
                       'Check the space on the hosting: a file arrived incomplete, run deploy.command again.')
        return sent

    def put(self, path: str, data: bytes, mode: int = 0o644) -> None:
        """Under another name first, so that nobody reads half a file."""
        self.send(path + '.wc-up', io.BytesIO(data))
        try:
            self.live().rename(path + '.wc-up', path)
        except (ftplib.error_perm, ftplib.error_temp):
            # A server set to keep existing files refuses to rename over one.
            self.delete(path)
            self.live().rename(path + '.wc-up', path)
        self.chmod(path, mode)

    def get(self, path: str):
        size = self.size(path)
        if size is None:
            return None
        buffer = io.BytesIO()
        ftp = self.live()
        with ftp.transfercmd('RETR ' + path) as connection:
            while True:
                chunk = connection.recv(65536)
                if not chunk:
                    break
                buffer.write(chunk)
            if isinstance(connection, ssl.SSLSocket):
                connection.unwrap()
        ftp.voidresp()
        if buffer.tell() != size:
            raise Stop('Запустите deploy.command снова: файл с хостинга пришел не полностью.',
                       'Run deploy.command again: a file from the hosting arrived incomplete.')
        return buffer.getvalue()

    def delete(self, path: str) -> None:
        with contextlib.suppress(ftplib.error_perm):
            self.live().delete(path)

    def chmod(self, path: str, mode: int, required: bool = False) -> None:
        try:
            self.live().sendcmd(f'SITE CHMOD {mode:o} {path}')
        except (ftplib.error_perm, ftplib.error_temp):
            if required:
                raise Stop(f'Разрешите на FTP смену прав (SITE CHMOD): не удалось закрыть от других {path}.',
                           f'Allow changing permissions over FTP (SITE CHMOD): {path} could not be closed to others.')


# --- the server ----------------------------------------------------------------------------

def find_web_folder(remote: Remote, settings: Settings) -> tuple:
    """The folder the site serves, found with harmless files; and how far the server's clock is off."""
    home = remote.home
    candidates = [home] + [posixpath.join(home, name) for name in remote.folders(home)
                           if not name.startswith('.') and name != 'wirechat-app']

    def likely(name: str) -> bool:
        return name.lower() in WEB_FOLDERS + ('domains', 'subdomains', 'sites') \
            or 'wirechat' in name.lower() or 'prus' in name.lower()

    for folder in candidates:
        depth = len([part for part in posixpath.relpath(folder, home).split('/') if part != '.'])
        if 0 < depth < 3 and likely(posixpath.basename(folder)) and len(candidates) < 60:
            candidates += [posixpath.join(folder, name) for name in remote.folders(folder)
                           if not name.startswith('.') and name != 'wirechat-app']

    name = f'wc-canary-{secrets.token_hex(12)}.txt'
    placed = {}
    second = []
    try:
        for folder in candidates[:80]:
            mark = secrets.token_hex(16)
            with contextlib.suppress(ftplib.error_perm, Stop):
                remote.send(posixpath.join(folder, name), io.BytesIO(mark.encode()))
                placed[mark] = folder
        reply = fetch(f'{settings.site}/{name}')
        mark = reply.body.decode('ascii', 'replace').strip()
        web = placed.get(mark) if reply.status == 200 else None
        # While the harmless file lies there: under which other names is the same folder served?
        if web is not None:
            second = [base for base in other_addresses(settings, web, home) if answers_with(f'{base}/{name}', mark)]
    finally:
        for folder in placed.values():
            remote.delete(posixpath.join(folder, name))
    if web is None:
        host = urlsplit(settings.site).netloc
        raise Stop(f'Направьте корень {host} в панели хостинга в папку, доступную этому FTP-аккаунту.',
                   f'Point the document root of {host} in the hosting panel at a folder of this FTP account.')
    date = reply.headers.get('date')
    return web, parsedate_to_datetime(date).timestamp() - time.time() if date else 0.0, second


def other_addresses(settings: Settings, web: str, home: str) -> list:
    """Where else the web folder may be served: a hosting's main domain serves the folders of its
    subdomains too, as https://domain/name/. Guesses from the FTP host, the site's name and the folder."""
    label, _, parent = urlsplit(settings.site).netloc.partition('.')
    hosts = [settings.host, settings.host.removeprefix('ftp.')]
    # Only a real domain: the name after the first dot of example.com is not one.
    hosts += [parent, f'www.{parent}'] if '.' in parent else []
    parts = [part for part in posixpath.relpath(web, home).split('/') if part not in ('.', '..')]
    folders = [''] + [''.join(f'/{part}' for part in parts[start:]) for start in range(len(parts))] + [f'/{label}']
    bases = (f'https://{host}{quote(folder)}' for host in hosts for folder in folders)
    return [base for base in dict.fromkeys(bases) if base != settings.site]


def answers_with(url: str, mark: str) -> bool:
    try:
        reply = fetch(url, follow=5, timeout=20)
    except (Unreachable, ssl.SSLCertVerificationError):
        return False
    return reply.status == 200 and reply.body.strip() == mark.encode()


def set_up_by_deploy(remote: Remote, folder: str) -> bool:
    """An application folder of an earlier run. A database alone does not count: other sites have one."""
    rules = remote.get(posixpath.join(folder, '.htaccess'))
    return (rules is not None and APPLICATION_MARKER in rules) \
        or remote.size(posixpath.join(folder, '.deploy/data-seeded')) is not None


def free_to_take(remote: Remote, folder: str, expected: set) -> bool:
    """Nothing in it that a deploy could write over: it is absent, or holds only what is expected."""
    if not remote.is_folder(folder):
        return True
    # Asked for by name too: a listing may leave out the files that begin with a dot.
    if remote.size(posixpath.join(folder, '.htaccess')) is not None:
        return False
    names = remote.listing(folder)
    return names is not None and all(name in expected or name.endswith('.wc-up') for name in names)


def choose_application_folder(remote: Remote, web: str) -> str:
    """Only reads. An installation stays where it is; otherwise the first folder that may be taken."""
    home = remote.home
    parent = posixpath.dirname(web)
    public = posixpath.basename(web) == 'public' and web != home
    others = {'public_html', 'www', 'htdocs', 'httpdocs', 'domains'}
    wanted = [parent] if public and not (parent == home and others & set(remote.folders(home))) else []
    wanted += [posixpath.join(home if web != home else web, 'wirechat-app'), posixpath.join(web, 'wirechat-app')]
    wanted = list(dict.fromkeys(wanted))
    ours = [place for place in dict.fromkeys(wanted + ([parent] if public else [])) if set_up_by_deploy(remote, place)]
    installed = [place for place in ours
                 if remote.size(posixpath.join(place, 'database/database.sqlite')) is not None]
    if len(installed) > 1:
        names = ', '.join(installed)
        raise Stop(f'Оставьте на сервере одну установку: базы найдены в нескольких папках ({names}).',
                   f'Keep one installation on the server: databases were found in several folders ({names}).')
    if installed or ours:
        return (installed or ours)[0]
    for folder in wanted:
        expected = APPLICATION_LEFTOVERS | ({posixpath.basename(web)} if folder == parent else set())
        if free_to_take(remote, folder, expected):
            return folder
    names = ', '.join(wanted)
    raise Stop(f'Освободите на хостинге папку для приложения ({names}): в них чужие файлы.',
               f'Empty a folder for the application on the hosting ({names}): they hold other files.')


def outside_own_block(htaccess: str) -> str:
    """What the hosting panel or somebody else wrote: kept word for word."""
    return re.sub(r'# wc-deploy begin.*?# wc-deploy end[^\n]*\n?', '', htaccess, flags=re.S).strip('\n')


def foreign_rules(htaccess: str) -> list:
    """The rules that are more than a hosting panel's choice of PHP and its limits."""
    harmless = r'(AddHandler|AddType|SetHandler|AddDefaultCharset|php_value|php_flag|suPHP_ConfigPath)\b'
    lines = [line.strip() for line in htaccess.splitlines()]
    text = '\n'.join(line for line in lines
                     if line and not line.startswith('#') and not re.match(harmless, line, re.I))
    removed = 1
    while removed:
        # A block that held nothing else is empty now.
        text, removed = re.subn(r'<(FilesMatch|Files|IfModule|IfDefine)\b[^\n]*>\n</\1>\n?', '', text, flags=re.I)
    return text.split()


def holds_placeholder(remote: Remote, settings: Settings, web: str) -> bool:
    """Whether index.html is the hosting panel's own page of a new subdomain, and nothing else."""
    page = PLACEHOLDER.replace('{host}', urlsplit(settings.site).netloc).encode()
    path = posixpath.join(web, 'index.html')
    # The size first: somebody's large page is not downloaded to be compared.
    return remote.size(path) == len(page) and remote.get(path) == page


def guard_web_folder(remote: Remote, settings: Settings, web: str) -> None:
    index = remote.get(posixpath.join(web, 'index.php'))
    rules = (remote.get(posixpath.join(web, '.htaccess')) or b'').decode('utf-8', 'replace')
    front = index is not None and (b'wc-deploy' in index or b'Front controller of the application' in index)
    foreign = index is not None and not front
    foreign = foreign or ('wc-deploy' not in rules and bool(foreign_rules(rules)))
    if foreign or remote.size(posixpath.join(web, 'wp-config.php')) is not None:
        raise Stop(f'Освободите папку сайта {web}: в ней файлы другого сайта (index.php или .htaccess).',
                   f'Empty the web folder {web}: it holds another site\'s files (index.php or .htaccess).')
    if front or 'wc-deploy' in rules:
        return
    # Never deployed to: its js/, vendor/ and brand/ would be replaced, so a static site must not be there.
    names = remote.listing(web)
    if names is None:
        raise Stop(f'Разрешите FTP-аккаунту читать список файлов папки сайта {web}.',
                   f'Allow the FTP account to list the files of the web folder {web}.')
    others = [name for name in names
              if name not in WEB_DEFAULTS and not name.startswith(('wc-run-', 'wc-canary-'))
              and not name.endswith('.wc-up')]
    if 'index.html' in others and holds_placeholder(remote, settings, web):
        others.remove('index.html')
    if others:
        found = ', '.join(others[:8]) + (f' (+{len(others) - 8})' if len(others) > 8 else '')
        raise Stop(f'Очистите в панели хостинга папку сайта {web}: в ней уже есть файлы ({found}).',
                   f'Empty the web folder {web} in the hosting panel: it already holds files ({found}).')


def php_bytes(value: str) -> int:
    match = re.match(r'\s*(-?\d+)\s*([KMG]?)', value or '', re.I)
    if not match:
        return 0
    return int(match[1]) * {'': 1, 'K': 1 << 10, 'M': MIB, 'G': 1 << 30}[match[2].upper()]


def php_limits(host: dict) -> dict:
    limits = {}
    for name, wanted in (('upload_max_filesize', '55M'), ('post_max_size', '55M'), ('memory_limit', '256M')):
        current = str(host.get(name) or '')
        unlimited = current.strip() == '-1'
        limits[name] = current if unlimited or php_bytes(current) > php_bytes(wanted) else wanted
    seconds = int(host.get('max_execution_time') or 0)
    limits['max_execution_time'] = str(0 if seconds == 0 else max(seconds, 120))
    return limits


def write_web_rules(remote: Remote, settings: Settings, web: str, app: str, host=None) -> None:
    path = posixpath.join(web, '.htaccess')
    kept = outside_own_block((remote.get(path) or b'').decode('utf-8', 'replace'))
    rule = ''
    if app.startswith(web.rstrip('/') + '/'):
        inside = re.escape(app[len(web.rstrip('/')) + 1:])
        rule = f'    RewriteRule ^{inside}(/|$) - [F,L,NC]'
    values = []
    if host is not None:
        limits = php_limits(host)
        values = ['<IfModule mod_php.c>', *(f'    php_value {k} {v}' for k, v in limits.items()), '</IfModule>']
        ini_path = posixpath.join(web, '.user.ini')
        ini = (remote.get(ini_path) or b'').decode('utf-8', 'replace')
        ini = re.sub(r'; wc-deploy begin\n.*?; wc-deploy end\n', '', ini, flags=re.S)
        block = ''.join(f'{k}={v}\n' for k, v in limits.items())
        remote.put(ini_path, f'{ini}; wc-deploy begin\n{block}; wc-deploy end\n'.encode())
    text = server_file('web.htaccess').decode('utf-8')
    text = text.replace('__HOST__', re.escape(urlsplit(settings.site).netloc))
    text = text.replace('__APPLICATION_RULE__', rule).replace('__PHP_VALUES__', '\n'.join(values))
    remote.put(path, (text + (kept + '\n' if kept else '')).encode())


def paths_of(web: str, app: str, files: list) -> list:
    """Under which paths of the web folder's address these files of the application could be asked."""
    paths = ['/' + name for name in files]
    prefix = web.rstrip('/') + '/'
    if app.startswith(prefix):
        paths += [f'/{app[len(prefix):]}/{name}' for name in files]
    return paths


def addresses(settings: Settings, web: str, app: str, home: str, files: list, elsewhere: bool) -> list:
    """Every address that could reach a file of the application: (url, whether it must say 403 or 404)."""
    paths = paths_of(web, app, files)
    urls = [(settings.site + quote(path), True) for path in paths]
    if not elsewhere:
        return urls
    urls += [('http://' + urlsplit(settings.site).netloc + quote(path), False) for path in paths]
    # The account's folders may also be served by the main domain.
    parts = [part for part in posixpath.relpath(app, home).split('/') if part not in ('.', '..')]
    for start in range(len(parts) + 1):
        folder = ''.join(f'/{part}' for part in parts[start:])
        urls += [(f'https://{settings.host}{quote(folder)}/{quote(name)}', False) for name in files]
    return urls


def exposed(url: str) -> Stop:
    path = urlsplit(url)
    address = f'{path.scheme}://{path.netloc}{posixpath.dirname(path.path)}'
    return Stop(f'Включите на хостинге .htaccess (AllowOverride) или направьте корень сайта на public/: '
                f'файлы приложения открываются по {address}.',
                f'Enable .htaccess (AllowOverride) on the hosting or point the document root at public/: '
                f'files of the application answer at {address}.')


def refused(reply: Reply) -> bool:
    # 503 with our own words: the site still shows the notice of an update that did not end.
    return reply.status in (403, 404) or (reply.status == 503 and reply.body.startswith(b'Updating'))


def prove_closed(remote: Remote, settings: Settings, web: str, app: str, second: list) -> None:
    """Canary files stand where the secrets will, and must be out of reach before any secret is sent:
    at the site's address, and at every other one, where not even a public file may be handed out."""
    token = secrets.token_hex(12)
    private = [
        f'wc-canary-{token}.txt', f'.env.wc-canary-{token}', f'keys/wc-canary-{token}.key',
        f'database/wc-canary-{token}.sqlite', f'database/wc-canary-{token}.gz',
        f'storage/app/private/wc-canary-{token}.jpg', f'storage/framework/sessions/wc-canary-{token}',
        f'.deploy/wc-canary-{token}.zip',
    ]
    marker = f'wc-private-{token}'.encode()
    control = f'wc-canary-control-{token}.txt'
    public = f'wc-public-{token}'.encode()
    placed = []
    try:
        for name in private:
            path = posixpath.join(app, name)
            remote.make_folders(posixpath.dirname(path))
            remote.send(path, io.BytesIO(marker))
            placed.append(path)
            remote.chmod(path, 0o644)
        remote.send(posixpath.join(web, control), io.BytesIO(public))
        placed.append(posixpath.join(web, control))
        remote.chmod(posixpath.join(web, control), 0o644)
        # The positive control: without it a wrong address would "prove" everything closed.
        reply = fetch(f'{settings.site}/{control}')
        if reply.status != 200 or reply.body.strip() != public:
            raise Stop(f'Разрешите в .htaccess директивы Require: сайт отвечает {reply.status} на обычный файл.',
                       f'Allow Require in .htaccess: the site answers {reply.status} for an ordinary file.')
        for url, strict in addresses(settings, web, app, remote.home, private, True):
            try:
                reply = fetch(url, follow=0 if strict else 5, timeout=30)
            except (Unreachable, ssl.SSLCertVerificationError):
                if strict:
                    raise
                continue
            if marker in reply.body or (strict and not refused(reply)):
                raise exposed(url)
        for base in other_addresses(settings, web, remote.home):
            for address in (base, 'http://' + base.removeprefix('https://')):
                # Known to serve this folder: it has to answer, and with a refusal.
                known = base in second and address == base
                for number, path in enumerate(['/' + control, *paths_of(web, app, private)]):
                    try:
                        reply = fetch(address + quote(path), follow=5, timeout=30)
                    except (Unreachable, ssl.SSLCertVerificationError):
                        # A guessed name that leads nowhere is not asked for every file. One
                        # that has answered once must answer for all of them.
                        if known or number:
                            raise
                        break
                    if marker in reply.body or public in reply.body or (known and not refused(reply)):
                        raise exposed(address + path)
                    # Not found: this name does not lead to the web folder, whose rules would
                    # refuse instead. A host may also shut out who keeps asking for secrets.
                    if not number and not known and reply.status == 404:
                        break
    finally:
        for path in placed:
            remote.delete(path)


def check_real_files_closed(settings: Settings, web: str, app: str, home: str, second: list) -> None:
    files = ['.env', 'keys/app.key', 'database/database.sqlite', 'storage/app/private/android/identity.key',
             'composer.json', 'vendor/composer/installed.json']
    urls = [(url, 0) for url, _ in addresses(settings, web, app, home, files, False)]
    # Another name of the web folder hands out nothing: no file and no page.
    urls += [(base + quote(path), 5) for base in second for path in ['/', *paths_of(web, app, files)]]
    for url, follow in urls:
        # HEAD: an exposed file must not be downloaded on top of it.
        # 503: maintenance mode answered, so the web server found no file to hand out.
        if fetch(url, method='HEAD', timeout=30, follow=follow).status not in (403, 404, 503):
            raise exposed(url)


def check_rules_accepted(remote: Remote, settings: Settings, web: str) -> None:
    token = secrets.token_hex(12)
    path = posixpath.join(web, f'wc-canary-{token}.txt')
    try:
        remote.send(path, io.BytesIO(token.encode()))
        remote.chmod(path, 0o644)
        reply = fetch(f'{settings.site}/wc-canary-{token}.txt')
    finally:
        remote.delete(path)
    if reply.status != 200 or reply.body.strip() != token.encode():
        raise Stop(f'Разрешите на хостинге .htaccess (AllowOverride All): с его правилами сайт отвечает '
                   f'{reply.status} на обычный файл.',
                   f'Allow .htaccess on the hosting (AllowOverride All): with its rules the site answers '
                   f'{reply.status} for an ordinary file.')


def ask_host(remote: Remote, settings: Settings, web: str, base: str, skew: float) -> dict:
    token = secrets.token_urlsafe(32)
    name = f'wc-run-{secrets.token_hex(16)}.php'
    code = render('probe.php', {'token': digest(token.encode()), 'expires': int(time.time() + skew) + 900, 'base': base})
    lint(code)
    remote.put(posixpath.join(web, name), code)
    try:
        reply = fetch(f'{settings.site}/{name}', form={'token': token})
    finally:
        remote.delete(posixpath.join(web, name))
    if reply.body.lstrip().startswith(b'<?php'):
        raise Stop('Включите в панели хостинга PHP для поддомена: сервер отдает PHP-файлы как текст.',
                   'Enable PHP for the subdomain in the hosting panel: the server sends PHP files as text.')
    answer = reply.json()
    if reply.status != 200 or not isinstance(answer, dict):
        raise Stop(f'Выберите в панели хостинга PHP 8.5 для поддомена: проверочный скрипт ответил {reply.status}.',
                   f'Select PHP 8.5 for the subdomain in the hosting panel: the probe answered {reply.status}.')
    note('host: ' + json.dumps({k: v for k, v in answer.items() if k != 'extensions'}))
    return answer


def needed_extensions() -> set:
    needed = set(EXTENSIONS)
    composer = json.loads((STAGE / 'composer.json').read_text(encoding='utf-8'))
    lock = json.loads((STAGE / 'composer.lock').read_text(encoding='utf-8'))
    for package in [composer, *lock['packages']]:
        needed.update(name[4:].lower() for name in package.get('require', {}) if name.startswith('ext-'))
    return needed


def judge_host(host: dict, needed: set, space: int) -> None:
    ru, en = [], []

    def problem(in_russian: str, in_english: str) -> None:
        ru.append(in_russian)
        en.append(in_english)

    if host['id'] < SERVER_PHP:
        problem(f'выберите PHP 8.5 (сейчас {host["php"]})', f'select PHP 8.5 (it is {host["php"]} now)')
    missing = sorted(needed - {name.lower() for name in host['extensions']})
    if missing:
        names = ', '.join(missing)
        problem(f'включите расширения PHP {names}', f'enable the PHP extensions {names}')
    if not host['https']:
        problem('настройте, чтобы PHP видел HTTPS (сейчас нет: мешает прокси перед сервером)',
                'let PHP see HTTPS (it does not: a proxy sits in front of the server)')
    if not host['webp']:
        problem('включите в gd поддержку WebP', 'enable WebP in gd')
    if host['missing']:
        names = ', '.join(host['missing'])
        problem(f'включите функции PHP {names}', f'enable the PHP functions {names}')
    if not host['same_user']:
        problem('настройте PHP на запуск от имени вашего аккаунта', 'make PHP run as your account')
    if not host['visible']:
        problem('разрешите PHP видеть папку приложения (open_basedir)',
                'let PHP see the application folder (open_basedir)')
    elif host['same_user'] and not host['application_writable']:
        problem('разрешите PHP писать в папку приложения', 'let PHP write into the application folder')
    if host['free'] is not None and host['free'] < space:
        problem(f'освободите место: нужно {space // MIB} МБ', f'free some space: {space // MIB} MB are needed')
    if ru:
        raise Stop('На хостинге ' + '; '.join(ru) + '.', 'On the hosting ' + '; '.join(en) + '.')


def server_mailer(host: dict):
    """The sendmail program of the host, where PHP may start it; without one, mail goes to the log."""
    return host['sendmail'] if host['proc_open'] else None


def owned_env(settings: Settings) -> dict:
    """The settings of the server's .env that belong to the deploy: every run writes them again.
    All other lines there are the owner's."""
    return {
        'APP_ENV': 'production', 'APP_DEBUG': 'false', 'APP_URL': settings.site,
        # Sessions in files: saving one on each request would take SQLite's write lock every time.
        'SESSION_DRIVER': 'file', 'SESSION_SECURE_COOKIE': 'true', 'CACHE_STORE': 'file',
        # Shared hosting runs no daemon: queued work runs after the response, and there is no Reverb.
        'QUEUE_CONNECTION': 'deferred', 'BROADCAST_CONNECTION': 'null',
    }


def env_entries(settings: Settings):
    """The same, as the pack that the server step "env" reads."""
    data = json.dumps(owned_env(settings)).encode()
    yield 'env', 0o600, len(data), [data]


def server_env(settings: Settings, local: dict, host: dict) -> bytes:
    """The server's .env as the first deploy writes it. Kept in memory until sent."""
    name = urlsplit(settings.site).netloc
    owned = owned_env(settings)
    lines = ['# Written by deploy/deploy.py on the first deploy. Later deploys rewrite these only:',
             '# ' + ', '.join(owned)]
    lines += [f'{key}={local[key]}' for key in COPIED_SETTINGS if key in local]
    mail = server_mailer(host)
    generated = {
        **owned,
        'LOG_CHANNEL': 'daily', 'LOG_LEVEL': 'warning',
        'MAIL_MAILER': 'sendmail' if mail else 'log', 'MAIL_FROM_ADDRESS': f'noreply@{name}',
    }
    if mail:
        generated['MAIL_SENDMAIL_PATH'] = f'"{mail} -t -i"'
    # None: disk_free_space is switched off, so the application must not call it either.
    if host['free'] is None or host['free'] < 4096 * MIB:
        generated['WIRECHAT_MIN_FREE_MB'] = '0'
    lines += [f'{key}={value}' for key, value in generated.items()]
    return ('\n'.join(lines) + '\n').encode()


# --- what is sent --------------------------------------------------------------------------

def digest(data: bytes) -> str:
    return hashlib.sha256(data).hexdigest()


def server_file(name: str) -> bytes:
    """One of the server's own files, as committed."""
    return committed(f'deploy/server/{name}')


def render(template: str, job: dict) -> bytes:
    return server_file(template).replace(b'__JOB__', base64.b64encode(json.dumps(job).encode()))


def public_script(template: str, base: str) -> bytes:
    """A script of the web folder, told where the application lies."""
    return server_file(template).replace(b'__BASE__', base.encode())


class Pack:
    """An archive made while it is sent: gzip parts of about 8 MB, each unpacked by one request.

    A record is: path length, offset in the file, size of the file, mode, length; path; bytes.
    """

    PART = 8 * MIB

    def __init__(self, entries):
        self.members: list = []
        self.length = 0
        self._parts = self._build(entries)
        self._part = b''
        self._at = 0

    def _build(self, entries):
        raw = bytearray()
        for path, mode, size, chunks in entries:
            name = path.encode()
            offset = 0
            for chunk in chunks:
                raw += struct.pack('>HQQII', len(name), offset, size, mode, len(chunk)) + name + chunk
                offset += len(chunk)
                if len(raw) >= self.PART:
                    yield self._member(raw)
                    raw = bytearray()
            if offset != size:
                raise Stop(f'Запустите deploy.command снова: файл {path} изменился во время отправки.',
                           f'Run deploy.command again: {path} changed while it was being sent.')
            if size == 0:
                raw += struct.pack('>HQQII', len(name), 0, 0, mode, 0) + name
        if raw:
            yield self._member(raw)

    def _member(self, raw: bytearray) -> bytes:
        packed = gzip.compress(bytes(raw), 6)
        self.members.append([self.length, len(packed), digest(packed)])
        self.length += len(packed)
        return packed

    def read(self, size: int) -> bytes:
        if self._at >= len(self._part):
            self._part, self._at = next(self._parts, b''), 0
        chunk = self._part[self._at:self._at + size]
        self._at += len(chunk)
        return chunk


def file_chunks(path: Path):
    with open(path, 'rb') as file:
        while True:
            chunk = file.read(4 * MIB)
            if not chunk:
                return
            yield chunk


def code_entries(files: dict, base: str):
    for path, (source, mode) in sorted(files.items()):
        yield path, mode, source.stat().st_size, file_chunks(source)
    for path, template in (('public/index.php', 'index.php'), ('public/wc-cron.php', 'cron.php')):
        script = public_script(template, base)
        yield path, 0o644, len(script), [script]


def storage_files():
    storage = ROOT / 'storage' / 'app'
    for base, folders, names in os.walk(storage):
        relative = Path(base).relative_to(storage).as_posix()
        folders[:] = sorted(folder for folder in folders if not (
            relative == 'private' and (folder == 'livewire-tmp' or folder.startswith('wirechat-demo'))))
        for name in sorted(names):
            path = Path(base) / name
            if name not in ('.gitignore', '.DS_Store') and path.is_file() and not path.is_symlink():
                yield path


def data_entries(env: bytes, key_file: str):
    yield '.env', 0o600, len(env), [env]
    if key_file:
        # The application key only: backups are off, so their key stays here.
        key = (ROOT / key_file).read_bytes()
        yield key_file, 0o600, len(key), [key]
    for source in storage_files():
        path = source.relative_to(ROOT).as_posix()
        mode = 0o644 if path.startswith('storage/app/public/') else 0o600
        yield path, mode, source.stat().st_size, file_chunks(source)


def lift_maintenance() -> None:
    """Ends the maintenance mode of this Mac if a deploy switched it on, also one that was killed."""
    marker = WORK / 'local-down'
    if not marker.exists():
        return
    if 'php' in TOOLS:
        try:
            subprocess.run([TOOLS['php'], 'artisan', 'up'], cwd=str(ROOT), env=child_env(), stdin=subprocess.DEVNULL,
                           stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, start_new_session=True, timeout=120)
        except (OSError, subprocess.TimeoutExpired) as error:
            note(f'artisan up: {type(error).__name__}')
    framework = ROOT / 'storage' / 'framework'
    if (framework / 'down').exists():
        # artisan could not run, as with half-written code in the folder: what it wrote is removed.
        for name in ('down', 'maintenance.php'):
            with contextlib.suppress(OSError):
                (framework / name).unlink()
    if (framework / 'down').exists():
        report(Stop('Выполните php artisan up: сайт на этом Mac остался в режиме обслуживания.',
                    'Run php artisan up: the site on this Mac is still in maintenance mode.'))
    else:
        marker.unlink()


def reopen_this_mac() -> None:
    """Before anything else: a run that was killed must not leave the site here closed."""
    # A tool that is missing is reported by the gates; PHP alone is enough to reopen.
    with contextlib.suppress(Stop):
        find_tools()
    lift_maintenance()


@contextlib.contextmanager
def frozen_database():
    """The working database, held still while its file is read. No copy is made."""
    connection = None
    descriptor = None
    try:
        if not (ROOT / 'storage' / 'framework' / 'down').exists():
            (WORK / 'local-down').write_text('switched on by deploy.py\n', encoding='utf-8')
            # It runs the code of the folder, committed or not, and that must never stop a deploy. The
            # write lock below holds the database still either way.
            try:
                run([TOOLS['php'], 'artisan', 'down', '--retry=60'], ('режим обслуживания', 'maintenance mode'))
            except Stop:
                say('ВНИМАНИЕ: сайт на этом Mac не переведен в режим обслуживания; базу держит блокировка записи.',
                    'WARNING: the site of this Mac is not in maintenance mode; the write lock holds the database.')
        connection = sqlite3.connect(DATABASE.as_uri() + '?mode=rw', uri=True, timeout=30, isolation_level=None)
        logged = connection.execute('PRAGMA journal_mode').fetchone()[0].lower() == 'wal'
        journal = Path(f'{DATABASE}-wal')
        for _ in range(60):
            if logged and connection.execute('PRAGMA wal_checkpoint(TRUNCATE)').fetchone()[0]:
                time.sleep(1)
                continue
            connection.execute('BEGIN IMMEDIATE')
            # With the write lock held and an empty log, the file is the whole database and stays so.
            if not logged or not journal.exists() or journal.stat().st_size == 0:
                break
            connection.execute('ROLLBACK')
            time.sleep(1)
        else:
            raise Stop('Остановите на этом Mac то, что пишет в базу (очереди, Reverb), и запустите снова.',
                       'Stop what writes to the database on this Mac (queues, Reverb) and run it again.')
        descriptor = os.open(DATABASE, os.O_RDONLY)
        yield descriptor, os.fstat(descriptor).st_size
    finally:
        with undisturbed():
            # The order matters: SQLite's locks belong to the process, and closing the plain
            # descriptor first would drop them while the connection still counts on them.
            # Each step happens even when the one before it fails.
            try:
                if connection is not None:
                    try:
                        if connection.in_transaction:
                            connection.execute('ROLLBACK')
                    finally:
                        connection.close()
            finally:
                try:
                    if descriptor is not None:
                        os.close(descriptor)
                finally:
                    lift_maintenance()


def database_chunks(descriptor: int, size: int, checksum):
    left = size
    while left:
        chunk = os.read(descriptor, min(Pack.PART, left))
        if not chunk:
            raise Stop('Запустите deploy.command снова: база не дочиталась.',
                       'Run deploy.command again: the database could not be read to its end.')
        checksum.update(chunk)
        left -= len(chunk)
        yield chunk


def send_database(remote: Remote, path: str, descriptor: int, size: int) -> dict:
    checksum = hashlib.sha256()
    pack = Pack([('database/database.sqlite', 0o600, size, database_chunks(descriptor, size, checksum))])
    remote.send(path, pack)
    return {'members': pack.members, 'size': size, 'sha256': checksum.hexdigest()}


class Runner:
    """The server side of this deploy, called step by step."""

    def __init__(self, remote: Remote, settings: Settings, web: str, job: dict):
        token = secrets.token_urlsafe(32)
        secret(token)
        self.token = token
        self.name = f'wc-run-{secrets.token_hex(16)}.php'
        self.url = f'{settings.site}/{self.name}'
        self.path = posixpath.join(web, self.name)
        code = render('runner.php', {**job, 'token': digest(token.encode())})
        lint(code)
        remote.put(self.path, code)

    def step(self, step: str, index: int = 0, retries: int = 2) -> dict:
        status = 0
        for attempt in range(retries + 1):
            try:
                reply = fetch(self.url, form={'token': self.token, 'step': step, 'index': index}, timeout=900)
                status, answer = reply.status, reply.json()
            except Unreachable:
                status, answer = 0, None
            if isinstance(answer, dict):
                if answer.get('ok'):
                    return answer
                error = str(answer.get('error'))
                raise Stop(f'Устраните ошибку на сервере и запустите снова: шаг «{step}», {error}',
                           f'Fix the error on the server and run it again: step "{step}", {error}')
            if status and status < 500:
                break
            if attempt < retries:
                time.sleep(5)
        raise Stop(f'Запустите deploy.command еще раз: сервер не завершил шаг «{step}» (ответ {status}).',
                   f'Run deploy.command again: the server did not finish step "{step}" (status {status}).')


def wait_for_tasks(runner: Runner, step: str) -> None:
    """Until no scheduled task is at work on the server: its files are not replaced under it."""
    for attempt in range(90):
        if 'busy' not in runner.step(step).get('notes', []):
            return
        if not attempt:
            say('Жду, пока на сервере закончится задача по расписанию…',
                'Waiting for a scheduled task on the server to end…')
        time.sleep(10)
    raise Stop('Запустите deploy.command позже: на сервере все еще идет задача по расписанию.',
               'Run deploy.command later: a scheduled task is still at work on the server.')


def clear_leftovers(remote: Remote, web: str, app: str) -> None:
    """What an interrupted run may have left behind."""
    for name in remote.entries(web):
        if name.startswith(('wc-run-', 'wc-canary-')) or name.endswith('.wc-up'):
            remote.delete(posixpath.join(web, name))
    for name in remote.entries(posixpath.join(app, '.deploy')):
        if name.endswith(('.pack', '.wc-up')) or name.startswith('wc-canary-'):
            remote.delete(posixpath.join(app, '.deploy', name))


def seeded_before(settings: Settings):
    """The folder an earlier run of this Mac filled with data for this site, or None."""
    if not SEEDED.is_file():
        return None
    try:
        record = json.loads(SEEDED.read_text(encoding='utf-8'))
        return record['application'] if record['site'] == settings.site else None
    except (ValueError, KeyError, TypeError):
        return '?'


def record_seeding(settings: Settings, app: str) -> None:
    record = {'site': settings.site, 'application': app, 'date': time.strftime('%Y-%m-%d')}
    SEEDED.write_text(json.dumps(record), encoding='utf-8')


def prepare_host(remote: Remote, settings: Settings, web: str, app: str, skew: float) -> tuple:
    """The application folder, its access rules and what the host says about them."""
    base = posixpath.relpath(app, web)
    if app == web or not re.fullmatch(r'[A-Za-z0-9._/-]+', base):
        raise Stop('Переименуйте папки на хостинге: в пути есть пробелы или особые знаки.',
                   'Rename the folders on the hosting: the path has spaces or unusual characters.')
    note(f'web folder {web}, application folder {app}')
    remote.make_folders(posixpath.join(app, '.deploy'))
    clear_leftovers(remote, web, app)
    # The access rules first: the web folder's, then the application's own refusal.
    write_web_rules(remote, settings, web, app)
    remote.put(posixpath.join(app, '.htaccess'), server_file('app.htaccess'))
    check_rules_accepted(remote, settings, web)
    # The panel's page of a new subdomain gives way to the application.
    if holds_placeholder(remote, settings, web):
        remote.delete(posixpath.join(web, 'index.html'))
    return base, ask_host(remote, settings, web, base, skew)


def upload_application(settings: Settings, files: dict, local: dict, key_file: str) -> None:
    say('Подключаюсь к хостингу по FTPS…', 'Connecting to the hosting over FTPS…')
    remote = Remote(settings)
    sent = []
    runner = None
    try:
        remote.connect()
        say('Ищу папку сайта и проверяю хостинг…', 'Finding the web folder and checking the host…')
        web, skew, second = find_web_folder(remote, settings)
        for base in second:
            say(f'Папка сайта открывается и по адресу {base}: там она будет закрыта.',
                f'The web folder is also served at {base}: it is going to be closed there.')
        # Both only read: nothing is written before the two folders are known to be free.
        app = choose_application_folder(remote, web)
        guard_web_folder(remote, settings, web)
        seeded = remote.size(posixpath.join(app, 'database/database.sqlite')) is not None
        if seeded:
            record_seeding(settings, app)
        elif remote.size(posixpath.join(app, '.deploy/data-seeded')) is not None:
            raise Stop(f'Верните базу на сервере ({app}/database): она была отправлена раньше и пропала.',
                       f'Restore the database on the server ({app}/database): it was sent before and is gone.')
        elif (before := seeded_before(settings)) is not None:
            raise Stop(f'Верните на хостинге установку в папке {before}: данные туда уже отправлены. Если их там '
                       f'действительно больше нет, удалите .deploy/seeded.json и запустите снова.',
                       f'Restore the installation in {before} on the hosting: the data was sent there already. If it '
                       f'is really gone, delete .deploy/seeded.json and run it again.')

        base, host = prepare_host(remote, settings, web, app, skew)
        inside = posixpath.join(web, 'wirechat-app')
        # PHP kept to the web folder (open_basedir) sees an application only inside it.
        if not host['visible'] and not seeded and app != inside \
                and (set_up_by_deploy(remote, inside) or free_to_take(remote, inside, APPLICATION_LEFTOVERS)):
            app = inside
            base, host = prepare_host(remote, settings, web, app, skew)
        space = 200 * MIB
        if not seeded:
            # The transport archives and what is unpacked from them lie side by side for a while.
            space += DATABASE.stat().st_size * 3 // 2 + 2 * sum(path.stat().st_size for path in storage_files())
        judge_host(host, needed_extensions(), space)
        write_web_rules(remote, settings, web, app, host)
        say('Проверяю, что секреты будут закрыты от интернета…', 'Proving that secrets will be out of reach…')
        prove_closed(remote, settings, web, app, second)
        # The archives hold secrets and keep the server's own mode until each has arrived: nobody else
        # may even enter their folder. After the proof above, which the rules alone must pass.
        remote.chmod(posixpath.join(app, '.deploy'), 0o700, required=not seeded)

        if not seeded and key_file:
            existing = remote.get(posixpath.join(app, key_file))
            if existing is not None and existing != (ROOT / key_file).read_bytes():
                raise Stop(f'Уберите с сервера чужой ключ {app}/{key_file}: он не подходит к этой базе.',
                           f'Remove the other key {app}/{key_file} from the server: it does not fit this database.')

        run_id = secrets.token_hex(8)
        job = {'id': run_id, 'base': base, 'code': None, 'env': None, 'files': None, 'database': None}

        def upload(kind: str, entries) -> None:
            path = f'.deploy/{run_id}-{kind}.pack'
            sent.append(posixpath.join(app, path))
            pack = Pack(entries)
            remote.send(posixpath.join(app, path), pack)
            remote.chmod(posixpath.join(app, path), 0o600)
            job[kind] = {'file': path, 'members': pack.members}

        say('Отправляю код…', 'Sending the code…')
        upload('code', code_entries(files, base))
        upload('env', env_entries(settings))
        if not seeded:
            say('Первый раз: отправляю настройки, ключ, файлы и базу. Это несколько минут.',
                'First time: sending settings, key, files and database. This takes some minutes.')
            path = f'.deploy/{run_id}-database.pack'
            sent.append(posixpath.join(app, path))
            # One frozen moment for both: a file saved between them would have a row and no file.
            with frozen_database() as (descriptor, size):
                upload('files', data_entries(server_env(settings, local, host), key_file))
                sent_database = send_database(remote, posixpath.join(app, path), descriptor, size)
            job['database'] = {'file': path, **sent_database}
            remote.chmod(posixpath.join(app, path), 0o600)

        say('Устанавливаю на сервере…', 'Installing on the server…')
        job['expires'] = int(time.time() + skew) + 3600
        runner = Runner(remote, settings, web, job)
        sent.append(runner.path)
        for index in range(len(job['code']['members'])):
            runner.step('code', index)
        runner.step('check')
        # Waited for while the site is still open; then once more, for a run that began meanwhile.
        wait_for_tasks(runner, 'idle')
        wait_for_tasks(runner, 'maintenance')
        runner.step('swap')
        if job['files']:
            for index in range(len(job['files']['members'])):
                runner.step('files', index)
        if job['database']:
            for index in range(len(job['database']['members'])):
                runner.step('database', index)
            runner.step('database-finish')
            record_seeding(settings, app)
        # After the files, which on the first deploy bring the .env; before the settings are cached.
        runner.step('env')
        answer = runner.step('finish', retries=0)
        sent.clear()
        if 'storage-link' in answer.get('notes', []):
            say('ВНИМАНИЕ: хостинг не дает создать ссылку storage, картинки оформления не откроются.',
                'WARNING: the host refuses the storage link, branding pictures will not open.')
        if job['files'] and not server_mailer(host):
            say('ВНИМАНИЕ: почту хостинга PHP использовать не может; впишите SMTP в .env на сервере и запустите '
                'deploy еще раз.',
                'WARNING: PHP cannot send mail on this host; put SMTP into the server .env and deploy again.')
        if not host['ffmpeg']:
            say('ВНИМАНИЕ: PHP на хостинге не находит ffmpeg, который может запустить: видеофайлы, голосовые и '
                'видеосообщения будут отклоняться.',
                'WARNING: PHP finds no ffmpeg it may start on this host: video files, voice and video messages are '
                'going to be refused.')

        say('Проверяю сайт…', 'Checking the site…')
        check_health(settings)
        check_real_files_closed(settings, web, app, remote.home, second)
        check_cron(remote, settings, app)
        publish_app(remote, settings, app)
        # Last: the runs that check_cron asked for itself have long ended.
        check_panel_cron(remote, settings, app)
    finally:
        # Whatever failed or interrupted, no transport file and no runner stays behind.
        if sent:
            if runner:
                # The server knows whether anything was replaced; if not, the site opens again.
                with undisturbed(), contextlib.suppress(Exception):
                    runner.step('reopen', retries=0)
            with undisturbed(), contextlib.suppress(Exception):
                remote.connect()
                for path in sent:
                    remote.delete(path)
        remote.close()


def check_health(settings: Settings) -> str:
    """The server's public identity key, when the sign-in page and the key both answer."""
    for path in ('/login', '/vendor/wirechat/wirechat-ui.min.js', '/android/identity/key'):
        reply = fetch(settings.site + path)
        if reply.status != 200:
            raise Stop(f'Посмотрите storage/logs на сервере: {path} отвечает {reply.status} вместо 200.',
                       f'Look into storage/logs on the server: {path} answers {reply.status} instead of 200.')
    key = (reply.json() or {}).get('key')
    if not key:
        raise Stop('Проверьте на сервере storage/app/private/android/identity.key: ключ не отдается.',
                   'Check storage/app/private/android/identity.key on the server: no key is given out.')
    return key


def check_cron(remote: Remote, settings: Settings, app: str) -> None:
    """The address the panel's cron job asks every minute: it answers nothing, and its tasks end."""
    address = f'{settings.site}/cron/run'
    # The answer comes before the work: a whole run leaves a stamp behind, and the maintenance step
    # of this deploy removed the old one. Asked again, as this minute may have been taken before it.
    stamp = posixpath.join(app, '.deploy/cron.done')
    for _ in range(18):
        reply = fetch(address)
        if reply.status != 204 or reply.body:
            raise Stop(
                f'Посмотрите storage/logs на сервере: /cron/run отвечает {reply.status} вместо пустого 204.',
                f'Look into storage/logs on the server: /cron/run answers {reply.status} instead of an empty 204.')
        time.sleep(5)
        if (remote.get(stamp) or b'').isdigit():
            return
    say('ВНИМАНИЕ: задачи по расписанию на сервере не дошли до конца; посмотрите storage/logs на сервере.',
        'WARNING: the scheduled tasks on the server did not come to an end; look into storage/logs there.')


def check_panel_cron(remote: Remote, settings: Settings, app: str) -> None:
    """Whether the panel's cron job asks for the tasks by itself. Nothing is requested from here: a run
    that ends for a minute later than the last one taken so far was asked for by somebody else."""
    address = f'{settings.site}/cron/run'

    def minute(name: str):
        # Read while it is being written, the file comes short.
        with contextlib.suppress(Stop):
            value = remote.get(posixpath.join(app, '.deploy', name)) or b''
            if value.isdigit():
                return int(value)
        return None

    say('Жду до 3 минут, что задание cron из панели хостинга само запустит задачи…',
        'Waiting up to 3 minutes for the cron job of the hosting panel to run the tasks by itself…')
    taken = None
    for _ in range(19):
        # Every request of this deploy was made before this is read: none has a later minute.
        if taken is None:
            taken = minute('cron.minute')
        time.sleep(10)
        done = minute('cron.done')
        if taken is not None and done is not None and done > taken:
            say('Задачи по расписанию идут: их запускает cron из панели хостинга.',
                'Scheduled tasks run: the cron job of the hosting panel starts them.')
            return
    say(f'ВНИМАНИЕ: за 3 минуты задачи сами не запустились. Проверьте в панели хостинга задание cron, которое '
        f'каждую минуту открывает {address}.',
        f'WARNING: the tasks did not start by themselves within 3 minutes. Check in the hosting panel that a cron '
        f'job asks {address} every minute.')


# --- the Android app -----------------------------------------------------------------------

def android_sources() -> str:
    """The committed sources of the app as one number: whether it has to be built again."""
    checksum = hashlib.sha256()
    for path, mode, name in committed_files('android'):
        if path not in BUILT_BY_DEPLOY:
            checksum.update(f'{path}\0{mode}\0'.encode() + name + b'\n')
    return checksum.hexdigest()


def built_apk(folder: Path) -> tuple:
    """The release of an Android folder: what it says, the APK, and release.json as written."""
    apk = (folder / 'apk' / 'Wirechat.apk').read_bytes()
    described = (folder / 'release.json').read_bytes()
    release = json.loads(described)
    version = (folder / 'version').read_text(encoding='utf-8').strip()
    if release.get('sha256') != digest(apk) or release.get('size') != len(apk) or release.get('version') != version:
        raise Stop('Соберите APK заново (android/build.sh): release.json не описывает этот файл.',
                   'Build the APK again (android/build.sh): release.json does not describe this file.')
    return release, apk, described


def version_number(version: str) -> int:
    return int(version.strip().replace('.', ''))


# What a build notes about the server it was made for; android/verify.sh compares the APK with it.
BUILD_STATE = ('.local/server', '.local/identity', '.local/pins/res/xml/network_security_config.xml')
UNSIGNED_APK = 'app/build/outputs/apk/release/app-release-unsigned.apk'


def clear_apk_stage() -> None:
    # The link first: the signing key stays where it is.
    link = APK_STAGE / 'android' / '.signing'
    if link.is_symlink():
        link.unlink()
    if APK_STAGE.exists():
        shutil.rmtree(APK_STAGE)


def stage_android() -> Path:
    """The Android folder as committed, under .deploy/, with what no commit holds: the signing key,
    the release the next version counts on from and the notes of the last build."""
    clear_apk_stage()
    export('android', APK_STAGE, lambda path: True)
    folder, live = APK_STAGE / 'android', ROOT / 'android'
    (folder / '.signing').symlink_to(live / '.signing')
    # The newest release, so that no version is given twice: the one in android/, unless the commit
    # holds a later one.
    with contextlib.suppress(OSError, ValueError, Stop):
        if version_number(built_apk(live)[0]['version']) >= version_number((folder / 'version').read_text('utf-8')):
            for name in BUILT_BY_DEPLOY:
                shutil.copy(ROOT / name, APK_STAGE / name)
    for name in BUILD_STATE:
        if (live / name).is_file():
            (folder / name).parent.mkdir(parents=True, exist_ok=True)
            shutil.copy(live / name, folder / name)
    return folder


def keep_build(folder: Path) -> None:
    """A new build goes back to android/, where the site of this Mac offers it and the next version
    counts on from it."""
    live = ROOT / 'android'
    with contextlib.suppress(OSError, ValueError, Stop):
        # Somebody built a later one meanwhile: that one stays.
        if version_number(built_apk(live)[0]['version']) > version_number(built_apk(folder)[0]['version']):
            return
    # release.json after the APK it names.
    names = ['apk/Wirechat.apk', 'version', 'release.json', *BUILD_STATE]
    # An older build output left there would no longer match the APK.
    if (live / UNSIGNED_APK).is_file():
        names.append(UNSIGNED_APK)
    # A signal waits for all of them: half a release is no release.
    with undisturbed():
        for name in names:
            if (folder / name).is_file():
                (live / name).parent.mkdir(parents=True, exist_ok=True)
                # Under another name first, outside apk/: the check of the APK wants one file there.
                shutil.copy(folder / name, WORK / 'tmp' / 'android-new')
                os.replace(WORK / 'tmp' / 'android-new', live / name)
    (live / '.local' / 'name').unlink(missing_ok=True)


def check_android_sources() -> None:
    """The folder the app is built from, made as a deploy makes it and read by the shell. Nothing is built."""
    folder = stage_android()
    try:
        for name in ('build.sh', 'verify.sh', 'environment.sh'):
            run(['/bin/bash', '-n', name], ('проверка Android-скриптов', 'checking the Android scripts'), cwd=folder)
        built_apk(folder)
        if not os.access(folder / 'gradlew', os.X_OK) or not (folder / '.signing' / 'wirechat.p12').is_file():
            raise Stop('Передайте разработчику: папка сборки приложения неполная.',
                       'Tell the developer: the folder the app is built from is incomplete.')
    finally:
        clear_apk_stage()


def outnumber_site(settings: Settings, folder: Path) -> None:
    """A phone only takes a higher version. Where the site offers one that this Mac does not have (the
    files of a build were lost, or saved by half), the next build counts on from the site's."""
    reply = fetch(settings.site + '/android/release')
    offered = reply.json() if reply.status == 200 else None
    if not isinstance(offered, dict) or not isinstance(offered.get('code'), int):
        return
    version = folder / 'version'
    code = version_number(version.read_text(encoding='utf-8'))
    held = digest((folder / 'apk' / 'Wirechat.apk').read_bytes())
    if offered['code'] > code or (offered['code'] == code and offered.get('sha256') != held):
        following = offered['code'] + 1
        version.write_text(f'{following // 100}.{following % 100:02d}\n', encoding='utf-8')


def build_apk(settings: Settings, identity: str) -> tuple:
    """An APK of the committed sources for this site and this server key, built in a folder of its
    own; a LAN build never leaves this Mac. Returns what built_apk() does."""
    record = WORK / 'apk.json'
    state = {'site': settings.site, 'identity': identity, 'sources': android_sources()}
    folder = stage_android()
    local = folder / '.local'

    def current() -> bool:
        try:
            return (json.loads(record.read_text(encoding='utf-8')) == {**state, 'apk': built_apk(folder)[0]['sha256']}
                    and (local / 'server').read_text(encoding='utf-8').strip() == settings.site)
        except (OSError, ValueError, Stop):
            return False

    try:
        outnumber_site(settings, folder)
        build = not current()
        if build:
            say('Собираю Android-приложение для сайта (несколько минут)…', 'Building the Android app for the site…')
            run(['./build.sh', '--server', settings.site], ('сборка APK', 'building the APK'), cwd=folder)
        run(['./verify.sh'], ('проверка APK', 'verifying the APK'), cwd=folder)
        release, apk, described = built_apk(folder)
        built_for = (local / 'server').read_text(encoding='utf-8').strip()
        pinned = (local / 'identity').read_text(encoding='utf-8').split() if (local / 'identity').is_file() else []
        with zipfile.ZipFile(io.BytesIO(apk)) as archive:
            lan = any(name.endswith('.pem') for name in archive.namelist())
        if lan or built_for != settings.site or pinned != [settings.site, identity]:
            raise Stop('Соберите APK заново: этот собран не для сайта, и на хостинг он не отправлен.',
                       'Build the APK again: this one is not built for the site and was not sent to the hosting.')
        if build:
            keep_build(folder)
        record.write_text(json.dumps({**state, 'apk': release['sha256']}), encoding='utf-8')
        return release, apk, described
    finally:
        clear_apk_stage()


def publish_app(remote: Remote, settings: Settings, app: str) -> None:
    identity = check_health(settings)
    release, apk, described = build_apk(settings, identity)
    say(f'Публикую приложение версии {release["version"]}…', f'Publishing version {release["version"]} of the app…')
    folder = posixpath.join(app, 'android', 'apk')
    remote.make_folders(folder)
    remote.put(posixpath.join(folder, 'Wirechat.apk'), apk)
    # Last: it names the APK, and the server offers nothing while the two differ.
    remote.put(posixpath.join(app, 'android', 'release.json'), described)
    offered = fetch(settings.site + '/android/release')
    download = fetch(settings.site + '/android/Wirechat.apk')
    if offered.status != 200 or offered.json() != release or digest(download.body) != release['sha256']:
        raise Stop('Запустите deploy.command еще раз: сайт не предлагает новую версию приложения.',
                   'Run deploy.command again: the site does not offer the new version of the app.')


# --- the run -------------------------------------------------------------------------------

def gates(settings: Settings) -> tuple:
    """Every local check, all of them, so that the owner sees the whole list at once."""
    problems: list = []
    results: dict = {}

    def gate(name: str, ru: str, en: str, action, *arguments) -> bool:
        say(f'Проверяю: {ru}…', f'Checking: {en}…')
        try:
            results[name] = action(*arguments)
            return True
        except Stop as problem:
            found = problem
        except Exception as error:
            note(traceback.format_exc())
            found = Stop(f'Откройте deploy.log: проверка «{ru}» не выполнилась ({type(error).__name__}).',
                         f'Open deploy.log: the check "{en}" could not run ({type(error).__name__}).')
        problems.append(found)
        report(found)
        return False

    configured = gate('settings', 'настройки запуска', 'the settings of this run', check_settings, settings)
    if gate('tools', 'программы на этом Mac', 'the programs on this Mac', find_tools) \
            and gate('commit', 'коммит для отправки', 'the commit to send', pin_commit):
        for template in ('probe.php', 'runner.php'):
            gate(template, f'PHP-скрипт {template}', f'the PHP script {template}', lambda: lint(render(template, {})))
        for template in ('index.php', 'cron.php'):
            gate(template, f'PHP-скрипт {template}', f'the PHP script {template}',
                 lambda: lint(public_script(template, '..')))
        # Never a refusal: it says what stays behind.
        gate('tree', 'незакоммиченные изменения', 'uncommitted changes', warn_uncommitted)
        gate('data', 'данные этого Mac', 'the data of this Mac', check_local_data)
        gate('android', 'инструменты Android', 'the Android tools', check_android)
    if settings.host:
        gate('ftp', 'сертификат FTP-сервера', 'the certificate of the FTP server', check_ftp_certificate, settings)
    if configured:
        gate('site', 'сертификат сайта', 'the certificate of the site', check_site_certificate, settings)
    return problems, results


def check(settings: Settings) -> int:
    reopen_this_mac()
    problems, _ = gates(settings)
    if COMMIT and {'php', 'node', 'composer'} <= set(TOOLS):
        say('Собираю серверный пакет в .deploy/…', 'Building the server package in .deploy/…')
        try:
            files = build_package(settings)
            say(f'Пакет готов: {len(files)} файлов, {package_size(files) // MIB} МБ, коммит {COMMIT[:8]}.',
                f'Package ready: {len(files)} files, {package_size(files) // MIB} MB, commit {COMMIT[:8]}.')
            check_android_sources()
        except Stop as problem:
            problems.append(problem)
            report(problem)
    if not problems:
        say('Все проверки пройдены.', 'All checks passed.')
        return 0
    show(f'\nНе пройдено / Failed: {len(problems)}')
    for problem in problems:
        report(problem)
    return 1


def deploy(settings: Settings) -> int:
    reopen_this_mac()
    problems, results = gates(settings)
    if problems:
        show(f'\nНичего не отправлено. Нужно исправить / Nothing was sent. To fix: {len(problems)}')
        for problem in problems:
            report(problem)
        return 1
    local, key_file = results['data']
    say('Собираю серверный пакет…', 'Building the server package…')
    files = build_package(settings)
    upload_application(settings, files, local, key_file)
    say(f'ГОТОВО: {settings.site} обновлен, коммит {COMMIT[:8]}. Телефон получит новую версию сам.',
        f'DONE: {settings.site} is updated, commit {COMMIT[:8]}. The phone receives the new version itself.')
    return 0


def main(arguments: list) -> int:
    settings = Settings()
    if arguments not in ([], ['--check']):
        report(Stop('Запускайте без параметров или с --check.', 'Run it without arguments or with --check.'))
        return 2
    for number in SIGNALS:
        signal.signal(number, interrupt)
    WORK.mkdir(mode=0o700, exist_ok=True)
    (WORK / 'tmp').mkdir(exist_ok=True)
    with open(WORK / 'lock', 'w') as lock:
        try:
            fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError:
            report(Stop('Дождитесь конца: deploy уже запущен.', 'Wait for it to end: a deploy is already running.'))
            return 1
        if LOG.is_file() and LOG.stat().st_size > 5 * MIB:
            LOG.write_bytes(LOG.read_bytes()[-MIB:])
        note(f'=== deploy.py {" ".join(arguments)} ===')
        return check(settings) if arguments else deploy(settings)


def entry() -> int:
    try:
        return main(sys.argv[1:])
    except Stop as problem:
        report(problem)
    except Interrupted:
        say('Прервано: запустите deploy.command еще раз.', 'Interrupted: run deploy.command again.')
        return 130
    except ssl.SSLCertVerificationError:
        report(Stop('Проверьте сертификат в панели хостинга: защищенная связь не прошла проверку.',
                    'Check the certificate in the hosting panel: the secure connection did not verify.'))
    except (Unreachable, *ftplib.all_errors) as error:
        note(traceback.format_exc())
        kind = type(error).__name__
        report(Stop(f'Проверьте интернет и запустите deploy.command еще раз: связь прервалась ({kind}).',
                    f'Check the network and run deploy.command again: the connection broke ({kind}).'))
    except Exception:
        note(traceback.format_exc())
        report(Stop('Передайте разработчику deploy.log: произошла неожиданная ошибка.',
                    'Give deploy.log to the developer: something unexpected went wrong.'))
    return 1


if __name__ == '__main__':
    sys.exit(entry())
