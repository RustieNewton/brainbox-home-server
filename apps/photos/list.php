<?php
/*
    booksApp.php
    search and show books, edit and delete them
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-photo"></i> Search your photos
	</div>

	<div class="subTitleHeader">
		<a href="/photosLanding.php" >Go back</a>
	</div>

	<button id="add" type="button" class="inputBtn colour2 textcolour5" title="add" >&#43;</button>

	<!-- search -->
	<input id="search-input" class="bb-input" placeholder="type to search all your books" />

	<!-- list books here -->
	<div id="items-container"></div>

	<p>Tip: it is easy to add a photo from the web while browsing - use the browser addon (brain button)</p>

	<!-- snackbar container -->
	<div id="snackbar"></div>

	<!-- modal container -->
	<div id="modal-container"></div>

</section>

<script src="books.js" ></script>

