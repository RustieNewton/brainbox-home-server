<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<div class="main-content" >

	<section class="titleHeader">
		<i class="fa fa-cloud" ></i> CopyToThebox app for Android phone
	</section>

	<section class="subTitleHeader" > 
		<span onclick="window.history.back()" >Go back</span>
	</section>

	<main id="main" class="bb-container">
	
		<div class="download-section">
		    <h4>Get the App for Android phone</h4>
		    <ul class="download-list">
		    	<li>
		            Update the app :<br>
		            <span class="update-button" id="update-copytothebox-android-phone">Update to the latest App</span>
		        </li>
		        <li>
		            Download the app:<br>
		            <a href="apps/android-phone/copytothebox-android-latest.apk" download>Download App</a>
		            <div class="filename">copytothebox-android-latest.apk</div>
		        </li>
		    </ul>
		</div>
		<div class="instructions-section">
		    <h4>Install instructions</h4>
		    <ol class="instructions-list">
		        <li>IGNORE "This file might be harmful" warning!! It is coming from your own server. Click <span class="highlight">Download</span>.</li>
		        <li>Go to your Downloads (Files?) and click the Icon</li>
		        <li>CopyToTheBox Do you want to install this app? Click "Install"</li>
		        <li>App scan recommended - Play Protect hasn't seen this app before. Click scan app button. Then Install button</li>
		        <li>If the app does not open automatically => go to home screen, swipe up for apps, maybe right for second screen</li>
		    </ol>
		</div>

	</main>
	<div id="snackbar"></div>
	
</div>

<script src="deviceSync.js"></script>

<?php 
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

