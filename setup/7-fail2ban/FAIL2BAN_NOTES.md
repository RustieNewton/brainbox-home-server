FAIL2BAN NOTES
(with the generous help of chatgpt)

# default conf files
there is a jail.conf high level file which has stuff
	/etc/fail2ban/jail.conf    //  !! do not modify

it will be overridden by files in 	
	/etc/fail2ban/jail.d  or 
	/etc/fail2ban/jail.local  #this is empty for brainbox, all files in jail.d

# control commands
	# systemctl status/start/stop/restart fail2ban
	# fail2ban-client status

# apache2
sudo nano /etc/fail2ban/jail.d/apache2.conf
[apache2]
//make sure this does not conflict with apache's own security
enabled = true
port = http,https
maxretry = 5
findtime = 300
bantime = 3600
logpath = /var/log/apache2/error.log
backend = auto


# postfix
sudo nano /etc/fail2ban/jail.d/postfix.conf
[postfix]
enabled = true
port = smtp,submissions
maxretry = 3
findtime = 600
bantime = 1800
logpath = /var/log/mail.log
backend = auto

# asterisk
