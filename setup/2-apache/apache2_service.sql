-- Switch to the newly created database
USE services;
-- insert data
INSERT INTO service_info VALUES (
	null, 
	"apache2", -- this must match the systemd service file name
	"Apache authors", 
	"Your open source web server",
	"It was written by Robert McCool",
	"https://httpd.apache.org/"
);