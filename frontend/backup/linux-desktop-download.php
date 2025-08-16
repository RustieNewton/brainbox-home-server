<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<div class="main-content" >

	<section class="titleHeader">
		<i class="fa fa-cloud" ></i> CopyToTheBox app for Linux desktop
	</section>

	<section class="subTitleHeader" > 
		<span onclick="window.history.back()" >Go back</span>
	</section>

	<main id="main" class="bb-container">
	
		<div class="download-section">
		    <h4>Get the App for Linux Desktop or Laptop</h4>
		    <ul class="download-list">
		    	<li>
		            Update the app :<br>
		            <span class="update-button" id="update-copytothebox-linux-desktop">Update to the latest App</span>
		            <div class="filename">copytothebox-latest.zip</div>
		        </li>
		        <li>
		            Download the app (preferably to your <strong>Desktop</strong>, or Downloads is fine):<br>
		            <a href="apps/linux-desktop/copytothebox-latest.zip" download>Download App</a>
		            <div class="filename">copytothebox-latest.zip</div>
		        </li>
		        <li>
		            Download the installer script to the same location:<br>
		            <a href="apps/linux-desktop/install.sh" download>Download Installer</a>
		            <div class="filename">install.sh</div>
		        </li>
		        <li>
		            Download the instructions, or read it below and keep this page open:<br>
		            <a href="apps/linux-desktop/INSTRUCTIONS" download>Download Instructions</a>
		            <div class="filename">INSTRUCTIONS</div>
		        </li>
		    </ul>
		</div>
		<div class="instructions-section">
		    <h4>Install Instructions</h4>
		    <ol class="instructions-list">
		        <li>Open your file browser and navigate to <span class="highlight">Downloads</span> or <span class="highlight">Desktop</span>.</li>
		        <li>Right-click on <span class="highlight">install.sh</span> and choose <span class="highlight">“Run as a program”</span>.</li>
		        <li>After the install finishes, you will see a notice — click <span class="highlight">OK</span>.</li>
		        <li>Look for the <span class="highlight">CopyToTheBox icon</span> in your system tray (usually bottom right or bottom row).</li>
		        <li>You may now delete <span class="highlight">install.sh</span> and <span class="highlight">README.md</span> if you downloaded them.</li>
		        <li>To uninstall, just open the app and follow the uninstall option.</li>
		    </ol>
		</div>
		
	</main>
	<div id="snackbar"></div>
	
</div>

<script src="deviceSync.js"></script>

<?php 
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

