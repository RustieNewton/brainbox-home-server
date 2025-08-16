<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<div class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-lock" ></i> Document and media security
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a>
	</div>

	<div id="main" class="bb-container">

			<div class="slider-container">
				<label>Home network storage</label>
				<p>You will need a Datakey Storage Box switched on in your home <strong><a href="https://datakey.io/devices" target=_blank>Get one</a></strong></p>
				<span >No</span>
				<div class="outer">
				  <div class="sliderX"></div>
				</div>
				<span>Yes</span>
			 </div>

			<div class="slider-container">
				<label>Friend or family</label>
				<p>You will need to send a request to your friend or family member</p>
				<span >No</span>
				<div class="outer">
				  <div class="sliderX"></div>
				</div>
				<span>Yes</span>
			 </div>

			<div class="slider-container">
				<label>Cloud provider</label>
				<p>You will need to add your providers details after you confirm here</p>
				<span >No</span>
				<div class="outer">
				  <div class="sliderX"></div>
				</div>
				<span>Yes</span>
			 </div>

			<div class="slider-container">
				<label>Babble</label>
				<p>You will need Babble turn on</p>
				<span >No</span>
				<div class="outer">
				  <div class="sliderX"></div>
				</div>
				<span>Yes</span>
			 </div>

			<div class="slider-container">
				<label>Maidsafe</label>
				<p>This is not available yet</p>
				<span >No</span>
				<div class="outer">
				  <div class="sliderX"></div>
				</div>
				<span>Yes</span>
			 </div>

			<div class="slider-container">
				<label>Cubbit</label>
				<p>This is not available yet</p>
				<span >No</span>
				<div class="outer">
				  <div class="sliderX"></div>
				</div>
				<span>Yes</span>
			 </div>


	</div>

	<div id="snackbar" ></div>	

	<script src="common.js" ></script>
	<script src="backup.js" ></script>
</div>


<?php 
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

