## A python program to listen for a button press shorting physical pins 5 and 6
it listens for the short which causes a pin to go low, it is default high
it listens for the length of the press
if less than 2 seconds it will run a  restart command
if more than 2 seconds it will shutdown command

the shutdown the program runs as ROOT, because it accesses GPIO pins

it logs to shutdownBtn.log in the same dir
the log has a symlink to the webroot so it can be viewed in a browser

it does not require sudoers permission

## LED wiring
Purpose				Physical Pin	GPIO Number
LED Anode (+)		Pin 33			GPIO 13
LED Cathode (-)		Pin 34			GND
IMPORTANT: Use a 220Ω resistor in series with the LED or you may burn it out!

## parent dir perm

/usr/local/bin/brainbox/shutdownButton dir is
	root:root 755
explanation
	the shutdown the program runs as root, because it accesses GPIO pins
	other user have access to the dir with other = r-x

## files permissions
program.py  is 
	root:bbx  760
explanation
	root can read write and execute
	bbx can read and write
	other can do nothing

logfile
issue => the program runs as root, because it accesses GPIO pins
when logging as root it may change the file owner or perm
shutdownBtn.log  is root:root  644
root can read and write
others (bbx and apache) can read