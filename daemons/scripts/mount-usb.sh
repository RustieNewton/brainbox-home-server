#!/bin/bash

# Log file for diagnostics
LOGFILE="/var/www/brainbox/logs/brainbox.log"

# Fixed mount point
MOUNTPOINT="/tmp/usb"

# Get UID and GID of www-data
WWW_UID=$(id -u www-data)
WWW_GID=$(id -g www-data)

echo "[INFO] Starting mount-usb.sh at $(date)" >> "$LOGFILE"

# Create mount point if it doesn't exist
if [[ ! -d "$MOUNTPOINT" ]]; then
    echo "[INFO] Creating mount point at $MOUNTPOINT" >> "$LOGFILE"
    /bin/mkdir -p "$MOUNTPOINT"
    /bin/chown "$WWW_UID:$WWW_GID" "$MOUNTPOINT"
    /bin/chmod 755 "$MOUNTPOINT"
fi

# Use blkid to find first /dev/sd[a-z][0-9] device
PARTITION=$(/sbin/blkid | grep -oE '^/dev/sd[a-z][0-9]' | head -n1)

# Validate
if [[ -z "$PARTITION" ]]; then
    echo "[ERROR] No suitable /dev/sdX partition found via blkid" >> "$LOGFILE"
    exit 1
fi

# Check if it's already mounted
MOUNTED=$(findmnt -n "$PARTITION" 2>/dev/null)
if [[ -n "$MOUNTED" ]]; then
    echo "[ERROR] $PARTITION is already mounted: $MOUNTED" >> "$LOGFILE"
    exit 1
fi

# Get filesystem type
FSTYPE=$(/sbin/blkid -o value -s TYPE "$PARTITION")
echo "[INFO] Filesystem type of $PARTITION is $FSTYPE" >> "$LOGFILE"

# Mount with appropriate options
if [[ "$FSTYPE" == "vfat" ]]; then
    echo "[INFO] Mounting VFAT with uid=$WWW_UID,gid=$WWW_GID" >> "$LOGFILE"
    /bin/mount -t vfat -o uid=$WWW_UID,gid=$WWW_GID "$PARTITION" "$MOUNTPOINT" >> "$LOGFILE" 2>&1
else
    echo "[INFO] Mounting $FSTYPE filesystem" >> "$LOGFILE"
    /bin/mount -t "$FSTYPE" "$PARTITION" "$MOUNTPOINT" >> "$LOGFILE" 2>&1
fi

STATUS=$?
if [[ $STATUS -eq 0 ]]; then
    echo "[SUCCESS] Mounted $PARTITION to $MOUNTPOINT at $(date)" >> "$LOGFILE"
else
    echo "[FAIL] Failed to mount $PARTITION at $(date)" >> "$LOGFILE"
    echo "[INFO] cleaning up mountpoint dir /tmp/usb" >> "$LOGFILE"
    /bin/rmdir "$MOUNTPOINT"
fi

exit $STATUS
