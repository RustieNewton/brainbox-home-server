# brainbox installed 3P services

 each dir represents an installed 3p program or service 
 each dir has an install.sh bash script
 
 each has a polkit file 
 # polkit notes
it works with systemd to allow a webserver to control specified services without
using sudo or sudoers
polkit --version
polkit 0.105
You're already on a version that supports .rules files.

my OS did not have the reqd dir, so I made it
sudo mkdir -p /etc/polkit-1/rules.d/
sudo chown root:root /etc/polkit-1/rules.d
sudo chmod 755 /etc/polkit-1/rules.d

I will create a modual structure one for each service
/etc/polkit-1/rules.d/
├── 50-www-apache2.rules
├── 50-www-fail2ban.rules
├── 50-www-postfix.rules
...

