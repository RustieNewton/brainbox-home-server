<?php
/*
    wishlist for books
    list them
    del
    edit
    add

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
//section A
include $webUIRoot . "/navBar.php";

?>
<!-- section B -->
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-list-ul textcolour7"></i> Books wishlist
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Return</a>
	</div>

	<main id="main"  >
		<!-- add item -->
		<button id="open-add-wish-modal" type="button" class="inputBtn colour2 textcolour5" title="add" >&#43;</button> 

		<!-- note items here -->
		<div id="items-container" class="bb-container" ></div>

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
<script src="wishlist.js" ></script>