!# /bin/bash
CONF_DIR="/etc/brainbox"

# install SSL keys? No do it in SSL section

sudo mkdir -p $CONF_DIR

# install
cp setup/brainbox-conf/*  $CONF_DIR

#set permissions
sudo chown -R bbx:www-data $CONF_DIR
sudo chmod -R 775 $CONF_DIR # apache can write to it, other prog can read


#update the ini file to be read by posthook user when running postfix hook
sudo chmod 644 "$CONF_DIR/brainbox.ini"
