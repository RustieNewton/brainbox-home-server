#!/bin/bash

# file location = /usr/local/bin/brainbox/remove-user-dir.sh

USERDIR="$1" # first and only arg
PARENT="/srv" # hardcode this to avoid much pain
TARGET="$PARENT/$USERDIR"

# Basic sanity checks
if [[ "$USERDIR" =~ [^a-zA-Z_] ]]; then
  echo "Invalid username" >&2
  exit 1
fi

#all files and subdir have been emptied
rmdir "$TARGET"
