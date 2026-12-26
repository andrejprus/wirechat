#!/usr/bin/env bash
# Run from the repository root with a local server binary directory and an empty output directory.
set -euo pipefail
umask 077
export WIRECHAT_ORM_ENGINE="${1:?expected sqlite, mysql, mariadb or pgsql}"
bin="${2:?expected server bin directory or - for SQLite}"
out="${3:?expected output directory}"
mkdir -p "$out"
export MAIL_MAILER=array CACHE_STORE=array SESSION_DRIVER=array QUEUE_CONNECTION=sync WIRECHAT_STORAGE_DISK=public
unset BROADCAST_CONNECTION WIRECHAT_MYSQL_TEST_SOCKET WIRECHAT_MYSQL_TEST_PASSWORD PGDATA PGSERVICE PGHOST PGPORT PGOPTIONS MYSQL_HOST MYSQL_UNIX_PORT
export TEST_TOKEN=$$
export WIRECHAT_ORM_USER="$(id -un)"
root=$(mktemp -d /tmp/wc-orm-XXXXXXXX)
export WIRECHAT_ORM_ROOT="$root"
pid=
finish() {
    if [[ -n "$pid" ]] && kill -0 "$pid" 2>/dev/null; then
        kill -TERM "$pid"
        wait "$pid" || true
    fi
    if [[ "$root" == /tmp/wc-orm-???????? ]]; then
        rm -rf -- "$root"
    fi
}
trap finish EXIT
trap 'exit 1' INT TERM
mkdir "$root/data"
case "$WIRECHAT_ORM_ENGINE" in
    pgsql)
        "$bin/initdb" -D "$root/data" --no-sync --locale=C --encoding=UTF8 --auth-local=trust --auth-host=reject --username="$WIRECHAT_ORM_USER" >"$root/init.log"
        "$bin/postgres" -D "$root/data" -k "$root" -p 5432 -c listen_addresses= -c unix_socket_permissions=0700 >"$root/log" 2>&1 &
        pid=$!
        client=("$bin/psql" -XAtq -v ON_ERROR_STOP=1 -h "$root" -p 5432 -U "$WIRECHAT_ORM_USER" -d postgres -c)
        preflight="select current_setting('data_directory') where current_setting('listen_addresses') = ''"
        ;;
    mysql|mariadb)
        opts=(--no-defaults "--basedir=$(dirname "$bin")" "--datadir=$root/data")
        if [[ "$WIRECHAT_ORM_ENGINE" == mysql ]]; then
            export WIRECHAT_ORM_USER=root
            "$bin/mysqld" "${opts[@]}" --initialize-insecure --mysqlx=OFF >"$root/init.log" 2>&1
            server=("$bin/mysqld" "${opts[@]}" --mysqlx=OFF --secure-file-priv=NULL)
            sql="$bin/mysql"
        else
            "$bin/mariadb-install-db" "${opts[@]}" --skip-test-db --force --auth-root-authentication-method=socket --auth-root-socket-user="$WIRECHAT_ORM_USER" >"$root/init.log"
            server=("$bin/mariadbd" "${opts[@]}")
            # Optional control for error 1020 on a second disposable server.
            if [[ "${WIRECHAT_ORM_MARIADB_CONTROL:-0}" == 1 ]]; then
                server+=(--innodb-snapshot-isolation=OFF)
            fi
            sql="$bin/mariadb"
        fi
        "${server[@]}" --skip-networking --socket="$root/server.sock" --pid-file="$root/server.pid" --tmpdir="$root" --innodb-buffer-pool-size=64M >"$root/log" 2>&1 &
        pid=$!
        client=("$sql" --no-defaults --protocol=socket "--socket=$root/server.sock" "--user=$WIRECHAT_ORM_USER" -N -B -e)
        preflight="select @@datadir where @@skip_networking=1"
        ;;
    sqlite) ;;
    *) echo "Unsupported local engine" >&2; exit 2 ;;
esac
if [[ -n "$pid" ]]; then
    for _ in {1..300}; do
        if ! kill -0 "$pid" 2>/dev/null; then tail -n 10 "$root/log" >&2; exit 2; fi
        if actual=$("${client[@]}" "$preflight" 2>/dev/null) && [[ -n "$actual" && "$actual" -ef "$root/data" ]]; then
            break
        fi
        sleep 0.1
    done
    [[ -n "$actual" && "$actual" -ef "$root/data" ]] || { echo "Server isolation check failed" >&2; exit 2; }
fi

export WIRECHAT_ORM_PREFIX="${WIRECHAT_ORM_PREFIX:-1}"
for key in int uuid; do
    export WIRECHAT_ORM_KEY="$key"
    export WIRECHAT_ORM_OUT="$out/$WIRECHAT_ORM_ENGINE-$key.json"
    [[ ! -e "$WIRECHAT_ORM_OUT" ]] || { echo "Choose a fresh output directory" >&2; exit 2; }
    if [[ -n "$pid" ]]; then
        export WIRECHAT_ORM_DATABASE="wc_orm_$(php -r 'echo bin2hex(random_bytes(8));')"
        "${client[@]}" "create database $WIRECHAT_ORM_DATABASE"
        touch "$root/$WIRECHAT_ORM_DATABASE"
    fi
    php -d memory_limit=1G vendor/bin/pest tests/Performance/EngineReadTest.php --compact --colors=never
done

if [[ "$WIRECHAT_ORM_ENGINE" == mysql || "$WIRECHAT_ORM_ENGINE" == mariadb ]] && [[ "${WIRECHAT_ORM_REPEATABLE:-0}" == 1 ]]; then
    "${client[@]}" "create database wirechat_mysql_test"
    WIRECHAT_MYSQL_TEST_SOCKET="$root/server.sock" WIRECHAT_MYSQL_TEST_USERNAME="$WIRECHAT_ORM_USER" \
        php -d memory_limit=1G vendor/bin/pest tests/Feature/MySqlConversationSnapshotTest.php --compact --colors=never
fi
