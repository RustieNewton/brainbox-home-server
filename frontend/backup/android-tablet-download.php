<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<div class="main-content" >

	<section class="titleHeader">
		<i class="fa fa-cloud" ></i> CopyToTheBox for Android tablet
	</section>

	<section class="subTitleHeader" > 
		<span onclick="window.history.back()" >Go back</span>
	</section>

	<main id="main" class="bb-container">
	
		<div class="download-section">
		    <h4>Get the App</h4>
		    <ul class="download-list">
		    	<li>
		            Update the app :<br>
		            <span class="update-button" id="update-copytothebox-android-tablet">Update to the latest App</span>
		        </li>
		        <li>
		            Download the app:<br>
		            <a href="apps/android-tablet/copytothebox-android-latest.apk" download>Download App</a>
		            <div class="filename">copytothebox-android-latest.apk</div>
		        </li>
		    </ul>
		</div>
		<div class="instructions-section">
		    <h4>Install instructions</h4>
		    <ol class="instructions-list">
		        <li><span class="highlight">highlighted bit</span>, blah blah.</li>
		        <li>contents...</li>
		        <li>content blah blah</li>
		    </ol>
		</div>

	</main>
	<div id="snackbar"></div>
	
</div>

<script src="deviceSync.js"></script>

<?php 
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

