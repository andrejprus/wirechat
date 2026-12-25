#!/bin/sh
# Follows the demo sign-in at https://wirechat.test and checks that the styled chat page arrives.
set -eu

JAR=$(mktemp)
trap 'rm -f "$JAR"' EXIT

page=$(curl -sSfL -b "$JAR" -c "$JAR" https://wirechat.test/)
echo "$page" | grep -q 'wirechat.chats' || { echo 'Chat list component not found' >&2; exit 1; }

css=$(echo "$page" | grep -o 'https://wirechat.test/build/assets/[^"]*\.css' | head -1)
curl -sSf -o /dev/null "$css"

echo 'Chat preview verified'
