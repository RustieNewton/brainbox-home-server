#! /bin/bash

# allow webserver access to external storage
# eg mount, umount, eject
# where do they live?

# install sudoers perm for apache
sudo cp sudoers.d/*  /etc/sudoers.d

# install bash script wrappers for apache (for mounting etc)
if [ -d "scripts" ]; then
    for script in "scripts"/*; do
        sudo cp "$script" "$INSTALL_DIR/"
        sudo chown root:root "$INSTALL_DIR/$script"
        sudo chmod 550 "$INSTALL_DIR/$script" # executable root only
    done
fi
