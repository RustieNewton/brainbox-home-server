#! /bin/bash
SQL_USERNAME="root"
SQL_PASSWORD="12345" # pass as args
DB="services"

# install
sudo apt install fail2ban -y

# nb jail.d files are handled by the service that needs it

# rm default conf
rm /etc/fail2ban/jail.d/defaults-debian.conf

#install service db
sudo mysql -u $SQL_USERNAME -p$SQL_PASSWORD $DB < fail2ban_service.sql

# log (allow apache to read)
sudo chown :www-data /var/log/fail2ban.log
ln /var/log/fail2ban.log /var/www/brainbox/logs

# sudoers
cp sudoers.d/* /etc/sudoers.d/
