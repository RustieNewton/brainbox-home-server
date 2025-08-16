#! /bin/bash
HOOK_DIR="/opt/postfix-hooks"
ROOT_USER="root"
ROOT_PASSWORD="12345"

#install postfix
sudo apt install postfix

#cp conf files
rm /etc/postfix/main.cf
rm /etc/postfix/master.cf 
cp conf/main.cf /etc/postfix/
cp conf/master.cf /etc/postfix/

# other setup

# hook script
# dedicated user, as postfix wont allow hook to run as postfix
sudo useradd -r -s /usr/sbin/nologin posthook
# -r: system account
# -s /usr/sbin/nologin: no shell access (more secure)

#mk dir
sudo mkdir -p $HOOK_DIR
sudo chmod 770 $HOOK_DIR

#install
sudo cp hook/postfix.php $HOOK_DIR/
sudo chmod 760 "$HOOK_DIR/postfix.php"

# create hook log
sudo touch "$HOOK_DIR/incoming.log"
sudo chmod 660 "$HOOK_DIR/incoming.log" # posthook and bbx can read and write

#dir and file owners of all the above
sudo chown -R posthook:bbx $HOOK_DIR

# db user
sudo mysql -u $ROOT_USER -p$ROOT_PASSWORD < postfix-user.sql
# grants
sudo mysql -u $ROOT_USER -p$ROOT_PASSWORD < postfix-grants.sql
# app tables
sudo mysql -u $ROOT_USER -p$ROOT_PASSWORD < postfix-db.sql

# service db
sudo mysql -u $ROOT_USER -p$ROOT_PASSWORD < postfix_service.sql

# DKIM install
sudo apt install opendkim opendkim-tools
sudo usermod -G opendkim postfix # add postfix to opendkim group
# conf
#/etc/opendkim.conf
# https://tecadmin.net/setup-dkim-with-postfix-on-ubuntu-debian/

# SPF  OS

# DMARC  OS
