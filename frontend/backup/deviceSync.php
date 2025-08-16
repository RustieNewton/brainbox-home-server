<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<div class="main-content" >

	<section class="titleHeader">
		<i class="fa fa-cloud" ></i> Copy to the box
	</section>

	<section class="subTitleHeader" > 
		<span onclick="window.history.back()" >Go back</span>
	</section>

	<main id="main" class="bb-container">

		<h4>What is it?</h4>
		<p>It's an app which will copy your documents, photos, and videos to your Brainbox personal microserver.  Your files are now copied to a safe place, and indexed to help you use them.</p>

		<h4>How does it work?</h4>
		<p>It uses an open source program called rsync. More info about rsync is found in Tweak > Start and stop things</p>

		<h4>How much does it cost?</h4>
		<p>It doesn't cost anything because the best things in life are free.</p>

		<h4>Where are the downloads?</h4>
		<p><a href="linux-desktop-download.php">You have a Linux desktop</a></p>
		<p><a href="android-phone-download.php">You have an Android phone</a></p>
		<p><a href="android-tablet-download.php">You have an Android tablet</a></p>

		<h4>Can I see what has happened?</h4>
		<p>All syncs to Brainbox are logged in your app and on Brainbox. You can see the last 10 entries in your app, and uou can look over the server logs <a href="logs.php" ><strong>here</strong></a></p>

	</main>
	<div id="snackbar"></div>
	
</div>

<script src="deviceSync.js"></script>

<?php 
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

