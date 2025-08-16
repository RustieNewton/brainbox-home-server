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
	Your internet connection
</div>

<div class="subTitleHeader">
	<span onclick="window.history.back()">Go back</span> 
</div>


<pre>
page to get a gateway internet connection 
user tasks
	1 DISCOVER
		marketplace
		advice howto look elsewhere 
	2 LEARN 
		fixed IPs
	    	what is it, 
	    	do i care,
	    	diagram
		what if i don't a fixed ip?
		what if i want an IPv6 address, they are much more cool

	3 CONTRACT
		legals 
	4 REGULAR PAYMENT 
		add to accounts 
		payments gateway bitcoin, paypal, debit card, credit card 
	5 CONTRACT SUMMARY
	6 RENEW

requires an ISP ( could be datakey )
requires an IP from an ISP 

</pre>
