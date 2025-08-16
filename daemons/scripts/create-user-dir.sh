#!/bin/bash

# /usr/local/bin/brainbox/create-user-dir.sh

USERDIR="$1" # first and only arg
PARENT="/srv" # hardcode this to avoid much pain
TARGET="$PARENT/$USERDIR"

# Basic sanity checks
if [[ "$USERDIR" =~ [^a-zA-Z_] ]]; then
  echo "Invalid username" >&2
  exit 1
fi

mkdir -p "$TARGET"
chown www-data:www-data "$TARGET"
chmod 770 "$TARGET"
