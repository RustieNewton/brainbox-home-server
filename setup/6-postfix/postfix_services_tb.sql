-- Switch to the newly created database
USE services;
-- insert data
INSERT INTO service_info VALUES (
	null, 
	"postfix", -- this must match the systemd service file name
	"Wietse Venema and Postfix contributors", 
	"Your open source secure email server",
	"Written by  at IBM Thomas J. Watson Research Center. Postfix attempts to be fast, easy to administer, and secure. The outside has a definite Sendmail-ish flavor, but the inside is completely different. After eight years at Google, Wietse continues to maintain Postfix.",
	"http://www.postfix.org/"
);