<?php 
/*
	<li>script to read file system with javascript or downloaded script to run on client
	<li>to read filesystem for main browsers, and read password file, 
	<li>decode them and read the results into an array
	<li>loop thro array
	<li>try to match domain part url for each password to the users bookmarks table, and insert where there is a match
	<li>print successfull results for existing bookmarks
	<li>insert url and password if no bookmark exists
	<li>print those separately
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
?>

<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-upload"></i> Get passwords from your device
	</div>

	<div class="subTitleHeader" >
		<a href="index.php">Go back</a>
	</div>


	<main id="main" class="inputForm">
		<div>
		<ol>
		<li>setup instructions</li>
		<li>button to start</li>
		<li>separately download an application to find and read password file for each type of browser</li>
		<li>javascript to use native messaging</li>
		<li>connect to application </li>
		<li>decode read the results into an array</li>
		<li>loop thro array</li>
		<li>try to match domain part url for each password to the users bookmarks table, and insert where there is a match</li>
		<li>print successfull results for existing bookmarks</li>
		<li>insert url and password if no bookmark exists</li>
		<li>print those separately</li>
		</ol>
		</div>
	</main>

</section>

<script src="passwords.js"></script>

<?php 
 include $webUIRoot .  "footer.php";
?>