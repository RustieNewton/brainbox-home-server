#! /bin/bash

#install bbx and related perm files
cp files/* /etc/sudoers.d

#perms
echo "[*] fixing sudoers files perm"
sudo chown root:root /etc/sudoers.d/* # prob auto, therefore not nec
sudo chmod 440 /etc/sudoers.d/*  #ditto
