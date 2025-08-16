# README for entire project

# FRESH INSTALL instructions
1) clone a copy of the OS with brainbox installed
	download OS from [path to OS on github]
	plug your SSD card in
	terminal command 
		dd [options] /path/to/your/downloadedOS /path/to/your/SDcard 
	or put it in a raspberrypi imager program and follow instructions
		***CAUTION*** make sure you have no other USB or SD cards in your machine
		
2) command line approach
	obtain a clean copy of Debian 12 on a clean SD card
	in file navigator or terminal
		add empty file named "ssh" in root dir
		add install.sh to /home/raspberrypi
	stick it in a SBC (min req .... )
	put it on the network headless
	ssh into it in a terminal
	run bash /home/raspberrypi/install.sh

# SET UP YOUR NETWORK
	1) login to your router
	2) port forward 
		mail 25
		web server  80443
		rsync 873
		asterisk UDP ports

# SET UP users on Brainbox
	open a browser (any breed will do)
	open https://brainbox [Q or http? ]
	sign in as administrator with password written on sticker on the machine
	it will start a setup sequence
	change the password and create a recovery answer
	remove the sticker and dispose

# ISP
	you will need a static IP address, with rDNS available to you
	who does this .. [list of helpful ISPs]

# website (domain) name
	1) chose a provider
	2) buy a domain name
	3) login to provider site
	4) 
		set up A record
		set up API to handle changing IP dynamic DNS

# WHICH HARDWARE?
	[list of acceptable SBCs]
