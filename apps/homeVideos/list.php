<?php
/*
    video camcorder php
    search and show camcorder videos, edit and delete them
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-videos"></i> Search your home videos
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<button id="add" class="inputBtn colour2 textcolour5" title="add" >&#43;</button>

	<!-- search -->
	<input id="search-input" class="bb-input" placeholder="type to search all your home videos" />

	<!-- list videos here -->
	<div id="items-container"></div>


	<!-- snackbar container -->
	<div id="snackbar"></div>

	<!-- modal container -->
	<div id="modal-container"></div>

</section>

<script src="index.js" ></script>

