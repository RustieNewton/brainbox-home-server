#! /bin/bash
SQL_USERNAME="root"
SQL_PASSWORD="12345" # pass as args
SERVICES_DB="services"

#server
sudo apt install mariadb-server

# add root user
mysql -u $SQL_USERNAME -p$SQL_PASSWORD < root-user.sql
# grant sql priv
mysql -u $SQL_USERNAME -p$SQL_PASSWORD  < mysql-root-grants.sql