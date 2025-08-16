FILE UPLOAD NOTES

# PHP has a number of global variables which limit POST uploads
# all variables are held in a PHP .ini file
# the ini file can be read in menu > tweak the box > status of the box > ini file link
# the location is of loaded config is listed with phpinfo() mine is /etc/php/8.1/fpm/php.ini
# edit with 
	# nano /etc/php/8.1/fpm/php.ini
	or use sed ...

# var appear in core directives and in alphabet order
file_uploads=on;
max_file_uploads=20;		// 20 default ; 
memory_limit=128M;  		// default 128M
post_max_size=110M; 		// 8M default, all files together
upload_max_filesize=10M;	// 2M default, each file no more than this

comments
max_file_uploads=20; (or higher if you expect more files at once)
post_max_size=110M; (should be slightly larger than upload_max_filesize)
upload_max_filesize=20M; (maximum allowed file size per upload)
memory_limit=128M; (should be equal to or larger than post_max_size )

# to reload the config file properly
	systemctl restart php8.1-fpm
	systemctl restart apache2

MUSIC FILES
# if we want to upload music files, we may need 15Mb per track, so maybe a max of 100Mbm there is a pink floyd track of over 15mb
# we cannot set this in an endpoint ep.php, it is already too late

..there is an ongoing issue with video files and movies which are massive ...