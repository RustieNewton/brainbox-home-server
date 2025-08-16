<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader">
	   Backing up documents, data, media
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a></span>
	</div>

	<main class="bb-container">
		<h3> Data and document security.  Backing up.</h3>
		<p>Backing up your documents, data, photos, music and video is a vital part of your security.  This is handled automatically by homeServer.</p> 
		<p>Physical files are compressed and saved to [second usb drive], and to a second server on your local network, and auto-backed up daily at 02.00am.</p>
		<p>Emails are included in your backed up files.</p>
		<p>The homeServer web interface is auto backed up daily at 02.15am.</p>
		<p>Your music and recordings are backed up daily.</p>
		<p>Your video is backed up daily.</p>
		<p>Your photo album is backed up daily.</p>
		<p>Your database is backed up daily at 02.15am your local time</p>
		<p>You can change the time here</p>
			<input type="time" />
			<button type=button id=changeTimeBtn class="bb-btn colour2 textcolour5" >Change</button>

	</main>
	<script src="common.js" ></script>
	
</section>
<?php 
include $_SERVER['DOCUMENT_ROOT'] . '/footer.php'; 
?>

