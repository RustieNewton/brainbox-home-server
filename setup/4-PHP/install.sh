#! /bin/bash
WEBROOT="/var/www/brainbox"  # prob should be passed as arg 1 $1

# add repo
apt -y install lsb-release apt-transport-https ca-certificates ;
wget -O /usr/share/keyrings/sury-php.gpg https://packages.sury.org/php/apt.gpg
echo "deb [signed-by=/usr/share/keyrings/sury-php.gpg] https://packages.sury.org/php/ $(lsb_release -sc) main" | sudo tee /etc/apt/sources.list.d/sury-php.list
apt update;

# application
sudo apt install -y php8.1-cli php8.1-fpm php8.1-common php8.1-mysql php8.1-curl php8.1-xml php8.1-mbstring php8.1-zip php8.1-gd php8.1-mailparse php8.1-bcmath php8.1-intl  php8.1-exif php8.1-ctype php8.1-phar php8.1-openssl
# nb php-common includes several modules, which may change, it will work out which specified mod are duplicated

# modify ini file 
PHP_CONF="/etc/php/8.1/fpm/php.ini"
# file_uploads=on;
# max_file_uploads=20;		// 20 default ; 
# memory_limit=128M;  		// default 128M
# post_max_size=110M; 		// 8M default, all files together
# upload_max_filesize=10M;	// 2M default, each file no more than this
sudo sed -i 's/^[;#]*\s*file_uploads\s*=.*/file_uploads = On/' $PHP_CONF
sudo sed -i 's/^[;#]*\s*max_file_uploads\s*=.*/max_file_uploads = 20/' $PHP_CONF
sudo sed -i 's/^[;#]*\s*memory_limit\s*=.*/memory_limit = 128M/' $PHP_CONF
sudo sed -i 's/^[;#]*\s*post_max_size\s*=.*/post_max_size = 110M/' $PHP_CONF
sudo sed -i 's/^[;#]*\s*upload_max_filesize\s*=.*/upload_max_filesize = 10M/' $PHP_CONF

# update apache links
a2enmod proxy_fcgi setenvif;
a2dismod php8.1; #poss not nec
a2enconf php8.1-fpm;
a2enmod proxy_fcgi;

# install composer
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"

# verify installer signature (optional but recommended)
php -r "if (hash_file('SHA384', 'composer-setup.php') === trim(file_get_contents('https://composer.github.io/installer.sig'))) { echo 'Installer verified'; } else { echo 'Installer corrupt'; unlink('composer-setup.php'); } echo PHP_EOL;"

# run installer (installs composer.phar locally)
php composer-setup.php

# remove installer
php -r "unlink('composer-setup.php');"

# move to /usr/local/bin for global access
sudo mv composer.phar /usr/local/bin/composer

# ALT install composer
cd $WEBROOT
composer init --name="brainbox/app" --description="Brainbox home server project" --author="Russelle Newton <rustie@newton.house>" --no-interaction
# can be 1 line
composer require php-mime-mail-parser/php-mime-mail-parser --no-interaction
composer require phpmailer/phpmailer --no-interaction
composer require defuse/php-encryption --no-interaction
composer require tecnickcom/tcpdf --no-interaction
composer require smalot/pdfparser --no-interaction
composer require phpoffice/phpword --no-interaction
composer require james-heinrich/getid3  # not sure if this is really needed, fileProcessor does it all?
 
# chg perm of vendor dir to allow other programs to read
# the content dir (libs) seem to def to 755, whic allows other prog (eg posthook) to read dir and read files
sudo chmod -R 755 "$WEBROOT/vendor"
