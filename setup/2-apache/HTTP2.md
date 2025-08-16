HTTP2

Nice — upgrading to HTTP/2 is a great move for performance (multiplexing, header compression, etc.).
check version
	apache2 -v
must be version 2.4.17
curr brainbox4 is 2.4.62, so we are ok

All done and checked with brainbox-ssl.conf.
proved working
	curl -I --http2 https://newton.house
	res included
		HTTP/2 200


Want help tweaking Apache’s http2 config (like stream window sizes or prioritization), or just keep it simple for now?
