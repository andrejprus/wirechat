#!/bin/sh
# Signs in through the form at https://wirechat.test and checks that the styled chat page arrives.
# The account: WIRECHAT_CHECK_EMAIL and WIRECHAT_CHECK_PASSWORD, by default a seeded one.
set -eu

BASE=https://wirechat.test
EMAIL=${WIRECHAT_CHECK_EMAIL:-alice@example.test}
PASSWORD=${WIRECHAT_CHECK_PASSWORD:-password}
JAR=$(mktemp)
trap 'rm -f "$JAR"' EXIT

fail() { echo "$1" >&2; exit 1; }
status() { curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" "$@"; }

form=$(curl -sSfL -b "$JAR" -c "$JAR" "$BASE/test")
case $form in *"action=\"$BASE/login\""*) ;; *) fail 'A guest did not get the login form' ;; esac

[ "$(status "$BASE/_workbench/login/$EMAIL")" = 404 ] || fail 'Passwordless sign-in is reachable'
[ "$(status --data-urlencode "email=$EMAIL" --data-urlencode "password=$PASSWORD" "$BASE/login")" = 419 ] || fail 'Login accepted a request without CSRF token'

token=$(echo "$form" | sed -n 's/.*name="_token" value="\([^"]*\)".*/\1/p' | head -1)
page=$(curl -sSfL -b "$JAR" -c "$JAR" --data-urlencode "_token=$token" \
    --data-urlencode "email=$EMAIL" --data-urlencode "password=$PASSWORD" "$BASE/login")
case $page in *wirechat.chats*) ;; *) fail 'Chat list component not found' ;; esac

css=$(echo "$page" | grep -o "$BASE/build/assets/[^\"]*\.css" | head -1)
curl -sSf -o /dev/null "$css"

echo 'Chat preview verified'
