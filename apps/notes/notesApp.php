<?php
/*
    notesApp.php
    search and show notes, edit, bin and delete them
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
//section A
include $webUIRoot . "/navBar.php";

?>
<!-- section B -->
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-paperclip textcolour7"></i> Notes
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main id="main" class="bb-container">
		<!-- add item -->
		<button id="add" type="button" class="inputBtn colour2 textcolour5" title="add" >&#43;</button> 

		<!-- search -->
		<input id="search-input" placeholder="type to search all notes" autocomplete="off" />

		<!-- note items here -->
		<div id="items-container"></div>

		<!-- all containers are created in the app on load with deviceInit()
		<div id="snackbar"></div>-->

		<!-- modal container 
		<div id="modal-container"></div>-->

		<!-- sign in modal 
		<div id="signin-container"></div>-->

		<!-- add container 
		<div id="add-container"></div>-->
	</main>

</section>
<?php
	// section C
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
<script src="/lib/js/nicEdit.js" ></script>
<script src="common.js" ></script>
<script src="notes.js" ></script>
