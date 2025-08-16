#! /bin/bash

print_header "🛠️  Configuring Apache (optional)"
APACHE_CONF_DIR="/etc/apache2"

SQL_USERNAME="root"
SQL_PASSWORD="12345" # pass as args
SERVICES_DB="services"

# install
sudo apt install apache2 -y

# mod evasive
sudo apt install libapache2-mod-security2 -y # is this necessary?
sudo apt install libapache2-mod-evasive
sudo cp mods-available/evasive.conf  "$APACHE_CONF_DIR/mods-available"
sudo mkdir /var/log/mod_evasive
sudo chown -R www-data:www-data /var/log/mod_evasive # each DoS attack has a sep file
sudo a2enmod evasive

# conf
sudo cp ports.conf  $APACHE_CONF_DIR
sudo cp apache.conf $APACHE_CONF_DIR

#nb CGI alias is in apache.conf

#other modules
sudo a2dismod mpm_prefork;
sudo a2enmod mpm_event
sudo a2enmod cgid
sudo a2enmod headers
sudo a2enmod rewrite
sudo a2enmod cgi
sudo a2enmod ssl
sudo a2enmod http2

# security ( mod evasive )
cp mods-available/evasive.conf   "$APACHE_CONF_DIR/mods-available/evasive.conf"

# logs
sudo chown :www-data /var/log/apache2/requests.log
ln -s /var/log/apache2/requests.log  /var/www/brainbox/logs/apache2.log

# create apache sql user grant & priv
sudo mysql -u $SQL_USERNAME -p$SQL_PASSWORD < apache-user.sql

#sudoers files
sudo cp sudoers.d/* /etc/sudoers.d
#sudo chown root:root sudoers.d/*  not nec
#sudo chmod 440 sudoers.d/*

# systemd => this is installed by apache2
# logrotate - apache install

# fail2ban
cp jail.d/apache.conf /etc/fail2ban/jail.d
sudo fail2ban-client reload
# ISSUE unable to read filter apache2... see systemctl restart apache2 then status

# install 2 sites brainbox and brainbox ssl
if [ -d "sites-available" ]; then
    for site in "sites-available"/*.conf; do
        name=$(basename "$site")
        echo "→ Installing Apache site: $name"
        sudo cp "$site" "$APACHE_CONF_DIR/sites-available"
        sudo a2ensite "$name"
    done
else
    echo "⚠️ No Apache configs found — skipping."
fi

echo "→ Restarting Apache..."
sudo systemctl reload apache2