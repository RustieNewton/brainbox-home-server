#! /bin/bash

#install
sudo apt install rsync -y

# conf (nb it runs as user www-data)
sudo mv /etc/rsyncd.conf  /etc/rsyncd.conf.copy # rm default
cp conf/rsyncd.conf /etc/
chown root:www-data /etc/rsyncd.conf #apache is going to read and write to it
chmod 660 /etc/rsyncd.conf

# mysql db 
sudo mysql -u blah -pblah [command to copy .sql file to db] 

# jail
cp jail.d/* /etc/fail2ban/jail.d

# sudoers (apache can use systemd)
cp sudoers.d/* /etc/sudoers.d

#logs symlink to web root
ln -s /var/log/rsyncd.log  $WEB_ROOT/logs/rsync.log #symlink

# logrotate
 cp setup/rsyncd /etc/logrotate.d/  #logrotate  rsync has its own?

# enable
systemctl enable rsync
