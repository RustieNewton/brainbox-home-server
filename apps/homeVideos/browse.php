<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER['DOCUMENT_ROOT'] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<div class="main-content" >
	<div class="titleHeader">
		<i class="fa fa-video-camera" ></i> Your videos
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a>
	</div>
	<main id="main" class="bb-container" >
		<div id="user-interface" class="hidden" >
			<h3>
		    	What is it?
		    	<button class="toggle-btn" onclick="toggleInstructions()">Show</button>
		  	</h3>

		  	<div id="instructions" style="display: none;">
		    	<ol>
			      <li>These are your home videos</li>
			      <li>Videos from your phone or tablets is in "copyToTheBox</li>
			      <li>Your uploaded videos are also here</li>
			      <li>Your videos you made on Brainbox are here too</li>
			      <li>You are outstanding</li>
		    	</ol>
		  	</div>
		
			<!-- list the dir and files here -->
			<div id="file-list-container" ></div>

		</div>
	</main>
	<!-- <div id="snackbar" ></div> -->

</div>

<script src="common.js" ></script>
<script src="browse.js" ></script>

<?php 
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

