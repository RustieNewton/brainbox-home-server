<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER['DOCUMENT_ROOT'] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-lock" ></i> Document and media security
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a>
	</div>

	<main id="main" class="bb-container">
		<div id="user-interface" class="hidden" >
			<h3>
		    	What to do?
		    	<button class="toggle-btn" onclick="toggleInstructions()">Show</button>
		  	</h3>

		  	<div id="instructions" style="display: none;">
		    	<ol>
			      <li>Insert a memory stick or harddrive in the USB slot on your Brainbox</li>
			      <li>Click the button "Connect"</li>
			      <li>Select a database, if you want the whole database select 'all' in table list</li>
			      <li>Click the button "Copy it"</li>
			      <li>Click "Disconnect" before unplugging the memory stick or hard drive</li>
		    	</ol>
		  	</div>

			<h3>Select the database you want</h3>
			 <select id="db-select" class="bb-select" ></select>
			 <select id="tb-select" class="bb-select" ></select>
			
			<h3>Select the format you want your data in</h3>
			<select id="format-select" class="bb-select" ></select>

			<button id="mount-usb" class="bb-btn colour4 textcolour5" >Connect</button>
			<button id="unmount-usb" class="bb-btn colour4 textcolour5" >Disconnect</button>
		    <button id="copy-data" class="bb-btn colour4 textcolour5 block" >Copy data</button>
	 	</div>
	</main>

	<div id="snackbar" ></div>

</section>

<script src="common.js" ></script>
<script src="exportData.js" ></script>

<?php 
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>





