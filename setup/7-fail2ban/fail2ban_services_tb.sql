-- Switch to the newly created database
USE services;
-- insert data
INSERT INTO service_info VALUES (
	null, 
	"fail2ban", -- this must match the systemd service file name
	"Cyril Jaquier & Fail2ban authors", 
	"Intrusion prevention software",
	"Fail2ban is software that helps protect Linux servers from brute-force attacks by monitoring log files for failed login attempts and automatically banning offending IP addresses. It was written by Cyril Jaquier.",
	"https://www.fail2ban.org/"
);
