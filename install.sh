#!/bin/bash
# install.sh — Home Server full installer (Apache + Daemons + CGI)

set -e

WEB_ROOT="/var/www/brainbox"
CGI_WEB_DIR="$WEB_ROOT/cgi-endpoints"

DAEMONS_DIR="daemons"
INSTALL_ROOT="/usr/local/bin/brainbox"

SETUP_DIR="setup"
FILES_DIR="/srv"

print_header() {
    echo
    echo "=============================="
    echo "installing homeserver"
    echo "=============================="
}
update_OS() {
    echo "updating OS and users..."
    #change hostname
    sed -i 's/raspberrypi/brainbox/g' /etc/hosts 
    sed -i 's/raspberrypi/brainbox/g'  /etc/hostname 
    # create bbx user 
    sudo create_bbx_user  #separate function

    #rm pi user
    sudo deluser -remove-all-files pi  # rpi only

    # # polkit
    # #https://chatgpt.com/c/68077e8d-25cc-800d-87f9-f5b2c8d8312a
    # sudo apt install policykit-1 -y

    # enable GPIO pins, for buttonwatch, UPS 
    # hardware config, all in /boot/config.txt
    # http://rpf.io/configtxt
    echo "dtparam=i2c_arm=on" | sudo tee -a /boot/config.txt
    echo "dtparam=spi=on" | sudo tee -a /boot/config.txt
    echo "gpu_mem=256" | sudo tee -a /boot/config.txt
    echo "decode_MPG2=0xe2566122,0xe9dc9623" | sudo tee -a /boot/config.txt
    # incr curr for ROM
    echo "max_usb_current=1" | sudo tee -a /boot/config.txt

    # disable other comm channels
    #rpi3
    echo "dtoverlay=pi3-disable-wifi" | sudo tee -a /boot/config.txt
    echo "dtoverlay=pi3-disable-bt" | sudo tee -a /boot/config.txt

    # install time sync
    sudo apt update
    sudo apt install systemd-timesyncd
    sudo systemctl enable systemd-timesyncd
    sudo systemctl start systemd-timesyncd

    # USB auto mount
    sudo apt install udisks2 -y  # for USB automount

    sudo touch /usr/local/bin/mount-usb.sh
    # OS cp content of file or copy to local and upload
    sudo chmod +x /usr/local/bin/mount-usb.sh # make executable
    sudo touch /etc/udev/rules.d/99-usb-mount.rules # udev rule
    # os copy this text ACTION=="add", SUBSYSTEMS=="usb", KERNEL=="sd?1", ENV{ID_FS_UUID}!="", RUN+="/usr/local/bin/mount-usb.sh %E{ID_FS_UUID}"

    sudo touch /usr/local/bin/unmount-usb.sh # un-mount operation


    sudo chmod +x /usr/local/bin/unmount-usb.sh # make executable
    sudo touch /etc/udev/rules.d/99-usb-unmount.rules # udev rule
    configure_usb()

    sudo udevadm control --reload-rules # poss not nec, the system will restart
    sudo udevadm trigger
}
configure_usb() {
    echo "[INFO] Setting up USB auto-mount rules and scripts..."

    # Write mount rule
    cat <<EOF > /etc/udev/rules.d/99-usb-mount.rules
ACTION=="add", SUBSYSTEMS=="usb", KERNEL=="sd?1", ENV{ID_FS_UUID}!="", RUN+="/usr/local/bin/mount-usb.sh %E{ID_FS_UUID}"
EOF

    # Write unmount rule
    cat <<EOF > /etc/udev/rules.d/99-usb-unmount.rules
ACTION=="remove", SUBSYSTEMS=="usb", KERNEL=="sd?1", RUN+="/usr/local/bin/unmount-usb.sh"
EOF

    # Create mount script
    cat <<'EOF' > /usr/local/bin/mount-usb.sh
#!/bin/bash
# POSSIBLE PROBLEM ON ANOTHER PLATFORM www-data is hardcoded userid 33

exec >> /tmp/mount-usb.log 2>&1
echo "[INFO] Running mount-usb.sh with UUID=$1"

UUID="$1"
MOUNT_POINT="/tmp/usb"
DEVICE="/dev/disk/by-uuid/$UUID"

# Wait up to 3 seconds for the device to appear
for i in {1..6}; do
    if [ -e "$DEVICE" ]; then
        break
    fi
    echo "[WAIT] $DEVICE not found, sleeping..."
    /bin/sleep 0.5
done

if [ ! -e "$DEVICE" ]; then
    echo "[ERROR] Device $DEVICE not found after delay."
    exit 1
fi

/bin/mkdir -p "$MOUNT_POINT"
FSTYPE=$(/sbin/blkid -s TYPE -o value "$DEVICE")
echo "[INFO] Filesystem type: $FSTYPE"

if [ "$FSTYPE" = "vfat" ]; then
    /bin/mount -t vfat -o uid=33,gid=33,umask=0022 "$DEVICE" "$MOUNT_POINT"
else
    /bin/mount "$DEVICE" "$MOUNT_POINT"
fi

echo "[SUCCESS] Mounted $DEVICE to $MOUNT_POINT"
EOF

    # Create unmount script
    cat <<'EOF' > /usr/local/bin/unmount-usb.sh
#!/bin/bash

LOG="/tmp/mount-usb.log"
MOUNT_POINT="/tmp/usb"

echo "[INFO] Running unmount-usb.sh" >> "$LOG"

/bin/umount "$MOUNT_POINT" >> "$LOG" 2>&1
if [ $? -eq 0 ]; then
    echo "[SUCCESS] Unmounted $MOUNT_POINT" >> "$LOG"
    /bin/rmdir "$MOUNT_POINT" 2>> "$LOG"
    echo "[INFO] Removed mount directory" >> "$LOG"
else
    echo "[ERROR] Failed to unmount $MOUNT_POINT" >> "$LOG"
fi

# Clean up log
if [ -f "$LOG" ]; then
    /bin/rm -f "$LOG"
fi
EOF

    # Make scripts executable
    chmod +x /usr/local/bin/mount-usb.sh
    chmod +x /usr/local/bin/unmount-usb.sh

    # Reload udev
    udevadm control --reload
    udevadm trigger

    echo "[DONE] USB auto-mount configuration complete."
}

# dont add this to list of calls
create_bbx_user() {

    USERNAME="bbx"
    PASSWORD="12345"

    # Create the user without prompting for a password
    sudo useradd -m -s /bin/bash "$USERNAME"

    # Set the user's password
    echo "$USERNAME:$PASSWORD" | sudo chpasswd

    # Add the user to the sudo group
    sudo usermod -aG sudo "$USERNAME"

    echo "User '$USERNAME' created and added to sudo group."
}
remove_pi_user() {
    sudo deluser -remove-all-files pi  # rpi only
}
uninstall_unwanted() {
    #rm preinstalled programs we really dont want
    # samba

}
install_needed() {
    # system wide dependancies, not req detailed install
    sudo apt install unzip -y
     
    #install program
    sudo apt install ffmpeg -y
    # **`ffmpeg` must be executable by the Apache user**, usually `www-data` so that it can be used by apache without sudo
    chown root:www-data $(which ffmpeg)

	# todo hardware accel - look in movies docs on live server

	# there is a mpeg2 licence issue, see gogglebox

}
install_setup_files() {

    # iter setup subdir, & run install.sh
    for dir in "$SETUP_DIR"/*; do
        if [ -d "$dir" ]; then
            install_script="$dir/install.sh"
            if [ -f "$install_script" ]; then
                echo "🚀 Running installer in $dir"
                # Run in a subshell within that dir — so relative paths inside install.sh work
                # It ensures that both the cd and the bash install.sh commands run with elevated privileges in a single sudo call
                sudo bash -c "cd '$dir' && bash install.sh" # Run in a subshell within that dir — so relative paths inside install.sh work

            else
                echo "⚠️  No install.sh in $dir, skipping."
            fi
        fi
    done
}

create_system_dirs(){
    #media files
    sudo mkdir -p "$FILES_DIR/audiobooks"
    sudo mkdir -p "$FILES_DIR/books"
    sudo mkdir -p "$FILES_DIR/movies"
    sudo mkdir -p "$FILES_DIR/music"
    sudo mkdir -p "$FILES_DIR/podcasts"
    sudo mkdir -p "$FILES_DIR/radio"

    #sys files
    sudo mkdir -p "$FILES_DIR/Administrator"
    sudo mkdir -p "$FILES_DIR/public"
    sudo mkdir -p "$FILES_DIR/DBbackup"
    sudo mkdir -p "$FILES_DIR/keys"
    sudo mkdir -p "$FILES_DIR/mirror"

    #set permissions
    find $FILES_DIR -type d -exec chmod 777 {} \; # REVISIT THIS re rsync which writes
    find $FILES_DIR -type d -exec chown bbx:www-data {} \;
    find $FILES_DIR -type d -exec chmod g+s {} \; 
}
install_webserver() {
    print_header "📁 Creating install parent directories"
    sudo mkdir -p "$WEB_ROOT"
    # cp all files AND subdir in /frontend subdir to "WEB_ROOT"
    cp -r /frontend $WEB_ROOT
    # set permissions
    chown -R bbx:www-data $WEB_ROOT/*
    chmod -R 775 $WEB_ROOT/*  # allow other prog to read composer files
}
install_apps(){
    #how to include core and not WIP
    print_header "📁 installing modular apps"
    #cp all dir and subdir in /apps to $WEB_ROOT/apps
    cp -r /apps "$WEB_ROOT/apps"
    # set permissions
    chown -R bbx:www-data $WEB_ROOT/apps/*
    chmod -R 770 $WEB_ROOT/apps/*
}
install_daemons() {
    print_header "🔧 Installing daemons"
    sudo mkdir -p "$INSTALL_ROOT"

    for dir in "$DAEMONS_DIR"/*; do
        if [ -d "$dir" ]; then
            install_script="$dir/install.sh"
            if [ -f "$install_script" ]; then
                echo "🚀 Running installer in $dir"
                # Run in a subshell within that dir — so relative paths inside install.sh work
                # It ensures that both the cd and the bash install.sh commands run with elevated privileges in a single sudo call
                sudo bash -c "cd '$dir' && bash install.sh" # Run in a subshell within that dir — so relative paths inside install.sh work

            else
                echo "⚠️  No install.sh in $dir, skipping."
            fi
        fi
    done
}
install_cgi_endpoints() {
    print_header "🌐 Installing CGI endpoints"
    cp -r cgi-endpoints/* "$CGI_WEB_DIR/"
    find "$CGI_WEB_DIR" -type f -name "*.php" -exec chmod +x {} \;
    echo "→ CGI endpoints installed to $CGI_WEB_DIR"
}
final_message() {
    echo
    echo "✅ Home Server installation complete!"
    echo "📂 Daemons: $DAEMONS_DIR"
    echo "🌐 CGI Endpoints: http://yourserver.local/cgi-endpoints/"
    # reload systemd 
    sudo systemctl daemon-reload
    #restart
    sudo shutdown -r now
}

# Main install flow
main() {
	print_header()
	update_OS()
	uninstall_unwanted()
	install_needed()
	install_setup_files()
	create_system_dirs()
	install_webserver()
	install_apps()
	install_daemons()
	install_cgi_endpoints()
	final_message()
}
main
