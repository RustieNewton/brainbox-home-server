<?php
/*
	* set out how to download a trusted CA certificate from the brainbox server
	and install it in a browser, so that the browser can trust the SSL cert we use
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-key"></i> Setting up a secure website
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a> 
	</div>

	<main id="main" class="bb-container" >

			<h2>Can I do it?</h2>
			<p>Whether you can do this depends on the hardware, operating system software, and browser you have.</p>

			<h3>Laptops and desktops</h3>
			<p> Windows + Chrome / FF etc <p>
			<p> Linux + Chrome => yes</p>

			<h3>Mobile devices</h3>
			<h4>Android 7</h4>
			<p>very very technical way, using root and adb and laptop</p>
			<h4>Android 11</h4>
			<p> Windows + Chrome / FF etc <p>
			<p> Linux + Chrome => yes</p>

			<h2>1 Download a certificate file from Brainbox</h2>
			<p>How you do this depends on your browser and your device.  Mobile devices like phones and tablets are different
			to laptops and desktops</p>
			<p>Laptops and desktops are updated through the browser settings.  Mobile devices are updated through the system settings</p>

			<h3>Laptops and desktops</h3>
			<p>Chrome browser - right click over the link and click "Save link as"</p>
			<p>Firefox browser - just click it</p>
			<p>Edge / Brave / Opera - [do what?] </p>

			<h3>Phones and tablets</h3>
			<p>Chrome Browser - press and hold link until menu comes up, click "Download link"</p>
			<p>Firefox browser - ?</p>

			<h3>3 This is where the certificate file is ...</h3>
			<a href="http://brainbox/hdd/keys/ca.crt" download >Click here</a>


			<h2>2 Install the certificate in your browser</h2>
			<h3>Linux</h3>
			<h4>Chrome</h4>
			<p>chrome settings > privacy and security > manage certificates > authorities > import > trust for websites</p>
			<h4>Firefox</h4>
			<p>firefox settings > privacy and security > view certificates > authorities > import  > trust websites</p>


		<!-- snackbar -->
		<div id="snackbar" ></div>

	</main>

<?php
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
</section>

