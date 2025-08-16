<?php
/*
	* UI to print out a users 
		principal email username for each domain they control
		any aliases for their username

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
?>

<section class="main-content">

	<div class="titleHeader ">
		<i class="fa fa-cloud-upload"></i> Import emails
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main>
	<h2>how to import google emails</h2>
		<pre>

		1 go to https://takeout.google.com/ in your browser <link in a new tab >
		click deselect all
		click emails
		click go
		you'll get an email with a dowload link
		click the link and download to desktop or downloads (remember where)
		navigate to <brainbox link>
		click open file and find the download
		click go
		brainbox will do the rest ... (or will it)

		</pre>
	</main>
	
</section>
<script src="common.js"></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
