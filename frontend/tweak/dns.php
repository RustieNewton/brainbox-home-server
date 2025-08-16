<?php
/*
	public internet domain name list
	a user can control one or more domain names
	if > 1 then they must choose one as the brainbox address
	they can't choose a subdomain, at the moment
	brainbox.mydomain.net for the UI is not possible
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<div class="titleHeader ">
	<i class="fa fa-globe"></i> Domain Name Services
</div>

<div class="subTitleHeader" > 
	<a href="/websitesLanding.php" >Go back</a>
</div>


<pre>
There are several kinds of DNS
1 legacy
2 TOR
3 unstoppable domains
4 Babble

1 Legacy
your browser sends a request to a server for a webpage, it is relayed by many intermediate computers.
They do not use the human-readable website name that we know and love.
So a DNS service converts it to something the computers can use.
The DNS service is a computer with records that convert the name to an IP address.
When you buy a domain name from a company like Namecheap, Wix or GoDaddy they allow you to make changes to your DNS record.
You can associate your domain name with your own IP, so you can be found by anyone on the internet.
2 TOR
The Onion Router is private and complicated. You can run a domain ending in .onion and other TOR users can find it.
3 Unstoppable domains
[what is this]
this is some kind of distributed dns lookup based on the ethereum blockchain I think
4 Babble
Babble is the peer to peer network that your Brainbox belongs to.  
It can register any domain name you like, and other Babble users can find your content or business.

Why do I care about this DNS thing?
        if you want mycoolwebsite.com
        if you want to sync your devices and phone 
        if you want to log your car 
        if you want to control heating, lighting, security from away 
    website hosting
        gotchas  you don't keep the site when you leave
        you borrow it, you don't own it 
        it free because it's not yours
        you put in lots of time making it great, oh dear
Can I compare costs of different domain name providers?
        comparison websites 
        background to each co are they hip or hop?
        youtube reviews 
        add some comments

</pre>
