<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER['DOCUMENT_ROOT'] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<div class="main-content" >
	<div class="titleHeader">
		<i class="fa fa-usb" ></i> Take files off the box
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a>
	</div>
	<main id="main" class="bb-container" >
		<div id="user-interface" class="hidden" >
			<h3>
		    	What to do?
		    	<button class="toggle-btn" onclick="toggleInstructions()">Show</button>
		  	</h3>

		  	<div id="instructions" style="display: none;">
		    	<ol>
			      <li>Insert a memory stick or harddrive in the USB slot on your Brainbox</li>
			      <li>Click the button "Connect"</li>
			      <li>Find your file or directory</li>
			      <li>Select a directory or file</li>
			      <li>Click the button "Copy it"</li>
			      <li>Click "Disconnect" before unplugging the memory stick or hard drive</li>
		    	</ol>
		  	</div>
		
			<!-- list the dir and files here -->
			<div id="file-list-container" ></div>

			<button id="mount-usb" class="bb-btn colour4 textcolour5" >Connect</button>
			<button id="unmount-usb" class="bb-btn colour4 textcolour5" >Disconnect</button>

		</div>
	</main>
	<div id="snackbar" ></div>

</div>

<script src="common.js" ></script>
<script src="exportFiles.js" ></script>

<?php 
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

