#! /bin/bash
# 1) brainbox hostname SSL workaround

# cp brainbox public key 
# notes on how in platform_security
cp ca.crt /srv/keys

# cp the private key too ?

# the brainbox.key files?

# 2) public SSL (using letsencrypt service)
# install certbot
apt install certbot -y

#get cron.daily file
#chmod +x /etc/cron.daily/certbot-renew
#		01 02,14 * * * /etc/cron.daily/certbot-renew
## certbot renew script ?? see this dir

# update apache
certbot --apache

#answer some questions in the command line  THIS MAKES NO SENSE

# update le for apache
cp option-ssl-apache.conf   /etc/letsencrypt/


