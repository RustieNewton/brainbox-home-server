<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<!-- #################################  upload books #########################################-->
<section class="main-content" >

	<div class="titleHeader">
	 <i class="fa fa-plus" ></i>  Take a photo
	</div>

	<div class="subTitleHeader">
		<span onclick="window.history.back()">Go back</span>
	</div>

	<div class="inputForm ">

		  <legend>Click to take photo</legend>
		  <input type="file" id="photo-input" accept="image/*" capture="camera" /> 
		<!-- display the image here -->
		<canvas></canvas>

		  <legend>Title:</legend>
		  <input type="text" class="w3-select" id="bookTitle"  required /> 

		  <legend>Tags:</legend>
		  <input type="text" class="w3-select" id="tags" placeholder="optional keywords to tag it" maxlength="200" /> 

		  <button id="add" class="inputBtn colour2 textcolour5">+</button>
	</div>

	<!-- snackbar container -->
	<div id="snackbar" ></div>

</section>

<script src="photos.js" ></script>
