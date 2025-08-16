-- Switch to the newly created database
USE services;
-- insert data
INSERT INTO service_info VALUES (
	null, 
	"rsync", -- this must match the systemd service file name
	"Andrew Tridgell, Paul Mackerras and Wayne Davison", 
	"Your open source file sync server",
	"rsync is an open source utility that provides fast incremental file transfer. rsync is freely available under the GNU General Public License and is currently being maintained by Andrew Tridgell.",
	"https://rsync.samba.org/"
);
