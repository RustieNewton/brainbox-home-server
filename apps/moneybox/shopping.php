<?php
/*
    shopping.php
    display and manage a shopping list
    integrate with home books backend

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";

//section A
include $webUIRoot . "/navBar.php";

?>
<!-- section B -->
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-list-ul textcolour7"></i> Shopping list
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Return</a>
	</div>

	<main id="main" class="bb-container" >

		<!-- add item -->
		<button id="open-add-item-modal" type="button" class="inputBtn colour2 textcolour5" title="add" >&#43;</button> 

		<!-- select list of shopping lists -->
		<select id="shopping-list-select" class="bb-select" ></select>

		<!--  items here -->
		<div id="items-container"></div>


	</main>

</section>
<script src="/lib/js/nicEdit.js" ></script>
<script src="shopping.js" ></script>
<?php
	// section C
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
