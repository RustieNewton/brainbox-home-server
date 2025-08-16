#log handling policies

1 brainbox system logs are here
	brainbox.log
	errors.log
	any others to come

2 brainbox services logs are within the service dir
usually /usr/local/bin/brainbox
a symlink to this dir is created

3 external services such as apache, asterisk, postfix, rsync, fail2ban
logs are in /var/log .... 
a symlink to this dir is created

4 brainbox applications have logs with the application dir
there is no symlink
the web UI will read from the application dir and return the contents

FIXME
1 the web UI needs to handle logrotate files which have file descriptors .1 .2 etc
the web UI needs to list the files in an application log dir and return all the files
when the file name is clicked in the UI it should open and read the file contents and 
send back as a JSON data string
2 the web UI will read the string and display in the UI within <pre> tags
3 logrotate files are needed for each brainbox application
4 these files need to be added to datakey.io/repo/brainbox/...
5 wget command needs adding to fresh install commands
