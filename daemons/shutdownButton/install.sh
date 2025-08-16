#! /bin/bash

INSTALL_DIR=$1  #pass as arg /usr/local/bin/brainbox
NAME="shutdownButton"
PARENT_DIR="$INSTALL_DIR/$NAME"
SQL_USERNAME="root"
SQL_PASSWORD="12345" # pass as args

mkdir $PARENT_DIR
# perms
sudo chown root:root $PARENT_DIR
sudo chmod 755 $PARENT_DIR

#install
cp shutdown_button.py $PARENT_DIR # no sudo req?
sudo chmod 740 "$PARENT_DIR/shutdown_button.py"
sudo chown root:root # for clarity

# log file
LOG="$PARENT_DIR/$NAME.log"
touch $LOG
sudo chown root:root $LOG # see README.md
sudo chmod 644 $LOG

# symlink to bbx log dir
ln  $LOG /var/www/brainbox/logs

#logrotate
sudo cp logrotate.d/shutdownBtn  /etc/logrotate.d/

# NOTE 
# gpio permissions are required for GPIO, they are set at BOOT time and 
# handled in the global install.sh

# dependancies
sudo apt install python3-rpi.gpio -y

# systemd
sudo cp systemd/shutdownButton.service  /etc/systemd/system/
sudo systemctl enable shutdownButton
sudo systemctl daemon-reload

# sudoers
sudo cp sudoers.d/shutdownBtn  /etc/sudoers.d
# no need to change owner and perm

# add service to service db 
sudo mysql -u $SQL_USERNAME -p$SQL_PASSWORD < shutdownButton_service.sql

# polkit perm, allow apache to use systemd commands, not the same as restarting the server
# we are restarting the listener / watcher
sudo cp rules.d/50-www-shutdownBtn.rules  /etc/polkit-1/rules.d/

exit