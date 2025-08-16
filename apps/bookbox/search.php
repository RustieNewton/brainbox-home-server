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
		<i class="fa fa-book"></i> Search your books
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Return</a>
	</div>

	<button id="add" type="button" class="inputBtn colour2 textcolour5" title="add" >&#43;</button>

	<!-- search -->
	<input id="search-input" class="bb-input" placeholder="type to search all your books" />

	<!-- list books here -->
	<div id="items-container"></div>


	<!-- snackbar container
	<div id="snackbar"></div> -->

	<!-- modal container 
	<div id="modal-container"></div>-->

</section>
<?php
	// section C
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
<script src="/lib/js/nicEdit.js" ></script>
<script src="common.js" ></script>
<script src="search.js" ></script>


