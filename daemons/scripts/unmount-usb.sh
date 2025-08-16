#!/bin/bash

# Log file for diagnostics
LOGFILE="/var/www/brainbox/logs/brainbox.log"

# Mount point
MOUNTPOINT="/tmp/usb"

echo "[INFO] Starting unmount-usb.sh at $(date)" >> "$LOGFILE"

# Check if the mount point is mounted
if mountpoint -q "$MOUNTPOINT"; then
    echo "[INFO] Attempting to unmount $MOUNTPOINT" >> "$LOGFILE"
    /bin/umount -l "$MOUNTPOINT" >> "$LOGFILE" 2>&1

    STATUS=$?
    if [[ $STATUS -eq 0 ]]; then
        echo "[SUCCESS] Unmounted $MOUNTPOINT at $(date)" >> "$LOGFILE"
        # Optionally clean up the mount point
        echo "[INFO] Removing mount point directory $MOUNTPOINT" >> "$LOGFILE"
        /bin/rmdir "$MOUNTPOINT" 2>> "$LOGFILE"
    else
        echo "[FAIL] Failed to unmount $MOUNTPOINT at $(date)" >> "$LOGFILE"
    fi
else
    echo "[INFO] $MOUNTPOINT is not mounted, skipping unmount" >> "$LOGFILE"
    echo "[INFO] removing mountpoint dir /tmp/usb" >> "$LOGFILE"
    /bin/rmdir  "$MOUNTPOINT" 2>> "$LOGFILE"
    STATUS=0
fi

exit $STATUS
