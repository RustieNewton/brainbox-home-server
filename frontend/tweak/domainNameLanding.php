<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

//add to app rank
$rank = incrAppRank ("my websites");
($rank) ? $rankReport = "incremented this app's ranking" : $rankReport = "App ranking for not increased";

//get primary domain from db
$connection = connectToDb();
$sql = "SELECT `name` FROM `mailserver`.`virtual_domains` WHERE `domainPriority` = 'primary'";
$query = mysqli_query($connection,$sql);
$result = mysqli_fetch_assoc($query);
(!$result) ?
	die ("<p>I could not get the primary domain <br>query was $sql</p>mysql errors is " . mysqli_error($connection)):
	$domain = $result['name'];

$publicIP = false;
$getAnIpDiv = "";
if( $dnsRecords = dns_get_record($domain, DNS_ALL) ):
	foreach( $dnsRecords as $key => $value ):
		if($key != 'A') continue;
		$publicIP = $value['ip'];
	endforeach;
endif;
//report if no ip found
if(!$publicIP):
	$publicIP = "could not find your public IP address";
	$getAnIpDiv = "<p style=\"margin-left:20px\">Get a fixed IP address <a href=\"#\">Go</a></p>";
endif;

?>

<div class="titleHeader">
	Brainbox on the internet
</div>
	<div class="subTitleHeader" > 
		<a href="/tweakLanding.php" >Go back</a>
	</div>


<div style="background:var(--colour6);padding:10px">

	<section style="border:2px solid black;padding:10px;margin-bottom:5px">
		<h4 style="cursor:pointer" id="fixed-ip-btn" >Fixed IP address</h4>
		<div id="fixed-ip-div">
			<p "style=margin-left:20px">What is a fixed IP address? 
				<p "style=margin-left:50px">It is 4 numbers like this 24.233.65.22.  It stands for <b>I</b>nternet <b>P</b>rotocol</p>
				<p "style=margin-left:50px">It might be up to 8 numbers like this fe80:ed44:4522:d55a:2886:ecfd:1799:2fe</p>
				<p "style=margin-left:50px">Computers use it to find each other over the internet</p>
				<p "style=margin-left:50px">For domestic homes it is your router which has the IP address</p>
				<p "style=margin-left:50px">Most companies providing your broadband service change your IP from time to time. Normally you won't notice.</p>
				<p "style=margin-left:50px">If you want to keep your emails or host your own website you need an IP that doesn't change. This is a fixed or static IP address.</p>

				<p "style=margin-left:50px">Many broadband companies do not offer a fixed IP address, Datakey do</p>
				<p "style=margin-left:50px">You can only have 1 IP address, unless you have more than 1 broadband connection!</p>
				<p "style=margin-left:50px">Your broadband company must give you a fixed IP.  If you are with Datakey.io it's already yours.</p>

			</p>
			
			<p "style=margin-left:20px">Congratulations! You already have a fixed IP address: <strong><?= $publicIP ?></strong> </p>
			<?= $getAnIpDiv ?>
		</div>
	</section>

	<section  style="border:2px solid black;padding:10px;margin-bottom:5px">
		<h4 style="cursor:pointer" id="dynamic-ip-btn" >Dynamic IP address</h4>
		<div id="dynamic-ip-div">
			<p "style=margin-left:20px">What is a dynamic IP address? 
				<p "style=margin-left:50px">If you can't have a fixed IP address you could have a dynamic IP address instead</p>
				<p "style=margin-left:50px">You can use a fixed IP address, but isn't yours and you have do a bit of setting up first</p>
				<p "style=margin-left:50px">You will sign up to a service, configure your router and Brainbox</p>
				<p "style=margin-left:50px">Your broadband company will give your router an IP address when you connect to your broadband service, and it will change every time you reconnect.  Sometimes the broadband company will disconnect then reconnect you, sometimes you do it yourself.  You disconnect and reconnect every time you have a powercut, or you turn off your router, or click disconnect, then connect on your router webpage.</p>
				<p "style=margin-left:50px">Your router will be given a new IP whenever it connects or reconnects to your broadband service</p>
				<p "style=margin-left:50px">You can't access your Brainbox and and no-one can access your website from the outside world for a few minutes if your broadband service is reconnected. This is the main disadvantage of dynamic IP addresses.</p>

			</p>
			<p "style=margin-left:20px">Get a dynamic IP address <a href="#">Go</a></p>
		</div>
	</section>

	<section  style="border:2px solid black;padding:10px;margin-bottom:5px">
		<h4 style="cursor:pointer" id="domain-name-btn" >Domain name</h4>
		<div id="domain-name-div">
			<p "style=margin-left:20px">What is a domain name?
				<p "style=margin-left:50px">A domain name is an internet address which humans can read, like example.com</p>
				<p "style=margin-left:50px">You type it into your browser like this https://<strong>example.com</strong></p>
				<p "style=margin-left:50px">They have an endings such as .net .org .me .gov .ac .com .house co.uk .ai .io </p>
				<p "style=margin-left:50px">If you want to reach your Brainbox from anywhere in the world outside your home, you need a domain name</p>
				<p "style=margin-left:50px">You can have more than one domain name</p>
				<p "style=margin-left:50px">You can host a website with a domain name for example https://myDomain.me</p>
				<p "style=margin-left:50px">You can host a blog like this  https://blog.myDomain.me, and your Brainbox will be at https://myDomain.me</p>
				<p "style=margin-left:50px">.</p>
			</p>

			<p "style=margin-left:20px"><strong><?= $domain ?></strong> is where you reach your Brainbox outside your home</p>
			<p "style=margin-left:20px">Manage your domain names <a href="/domains.php" >go</a></p>
			<p "style=margin-left:20px">Get a domain name <a href="/getDomainName.php">Go</a></p>
		</div>
	</section>
<?php echo $rankReport ?>
</div>

<script src="/lib/js/hs/homeServer.js" ></script>
<script>
var fixedIpDiv = document.querySelector('#fixed-ip-div')
var dynamicIpDiv = document.querySelector('#dynamic-ip-div')
var domainNameDiv = document.querySelector('#domain-name-div')
	fixedIpDiv.style.display = 'none'
	dynamicIpDiv.style.display = 'none'
	domainNameDiv.style.display = 'none'
//listen for all click events
document.addEventListener('click', elem => {

	if( elem.target.id == 'fixed-ip-btn' ) {
		toggleModal(elem.target.nextElementSibling.id)
		dynamicIpDiv.style.display = 'none'
		domainNameDiv.style.display = 'none'
	}
	if( elem.target.id == 'dynamic-ip-btn' ) {
		toggleModal(elem.target.nextElementSibling.id)
		fixedIpDiv.style.display = 'none'
		domainNameDiv.style.display = 'none'
	}
	if( elem.target.id == 'domain-name-btn' ) {
		toggleModal(elem.target.nextElementSibling.id)
		fixedIpDiv.style.display = 'none'
		dynamicIpDiv.style.display = 'none'
	}

})

</script>
