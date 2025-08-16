#! /bin/bash
APPNAME="squeezebox"
WEBROOT="/var/www/brainbox/"

# install getDiscID binary
cp bin/getDiscID  /usr/bin/getDiscID

# symlink?

# add sudoers file for www-data
cp sudoers.d/www-data-getDiscID /etc/sudoers.d

# mkdir in apps
sudo mkdir $WEBROOT/apps/$APPNAME

# cp all other files