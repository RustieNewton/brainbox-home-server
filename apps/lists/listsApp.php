<?php
/*
    listsApp.php
    show items in a list, edit and delete them
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";

//section A
include $webUIRoot . "/navBar.php";

?>

<!-- section B -->
<section class="main-content" >

	<section class="titleHeader ">
		<i class="fa fa-list"></i> Lists
	</section>

	<section class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</section>

	<main id="main" >

		<!-- add item -->
		<button id="open-add-modal" class="inputBtn colour2 textcolour5" title="add" >&#43;</button>


		<!-- search -->
		<input id="search-lists" class="bb-input" placeholder="type to search" />

		<!-- select list of lists here -->
		<select id="lists-select" class="bb-select" ></select>

		<!-- list items here -->
		<div id="items-container"></div>


		<!-- snackbar container 
		<div id="snackbar"></div>-->

		<!-- modal container
		<div id="modal-container"></div>-->

		<!-- sign in modal
		<div id="signin-container"></div> -->

		<!-- add container 
		<div id="add-container"></div>-->

	</main>
	
</section>

<?php
//section C
include $webUIRoot . "/footer.php";
?>
<script src="/lib/js/nicEdit.js" ></script>
<script src="common.js" ></script>
<script src="lists.js" ></script>
