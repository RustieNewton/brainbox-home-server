-- Switch to the newly created database
USE services;
-- insert data
INSERT INTO service_info VALUES (
	null, 
	"shutdownButton", -- this must match the systemd service file name
	"Rustie", 
	"Shutdown button watcher",
	"It was written by Rustie in a moment of glory. It is a small python program which listens for a button press. More less than 2 seconds press will restart, more than 2 seconds will shutdown the server.",
	"no website"
);
