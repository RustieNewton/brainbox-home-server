<?php 
/*
	a page to try nameCheap API to search, select and pay for a domain name
	the next step is to set up DNS records with API
	* TODO read domain name registrar website and API key and url from db
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";


?>

<div class="titleHeader">
	Get an internet address
</div>
<div class="subTitleHeader">
	<span onclick="window.history.back()">Go back</span>
</div>

<div class="inputForm">
	<p>A web page which can be reached by anybody anywhere in the world has a public address, or website address.  You know it as www.example.com</p>
	<p>You can have a website on your Brainbox.  Anyone can reach your website by typing your public web address into their browser</p>
	<p>You must choose a name and pay for it year by year to keep it as yours.  Everyone has to do this, even the UK government, and most rules don't apply to them</p>
	<p>You can't have a name that someone else is using, and paid for.  You can search for an unused name below.</p>
	<p>A web address has two parts, the ending has to be in one of these forms, but the first part can be anything you like</p>
	<h3>Use nameCheap.com API to find an address</h3>
	<p>Rules</p>
	<ul>
		<li>no odd characters like % $ £</li>
               <li>no spaces</li>
               <li>no real names</li>
               <li>no profanities</li>
	</ul>
	<input type=text name=domain value="" placeholder="type your website name in here" />
	<label>The ending</label>
	<select name="tld">
		<option value="com" >.com</option>
               <option value="co.uk" >.co.uk</option>
               <option value="biz" >.biz</option>
               <option value="org" >.org</option>
               <option value="net" >.net</option>
               <option value="io" >.io</option>
               <option value="me" >.me</option>
	</select>
	<button>Find a domain</button>
	<a href="https://www.namecheap.com/" >NameCheap</a>
</div>


