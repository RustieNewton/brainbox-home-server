<?php
/*
    wishlist.php
    add albums we want to hear or buy
    add
    delete
    edit
    button to search web
    add some modules to help find and buy
        search babble
        search ebay ?
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-heart-o"></i> Music wishlist
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>&nbsp;||&nbsp; <span id="more-options-btn">More options</span>
	</div>

	<main id="main" class="bb-container">

		<!-- add wishlist item button (top right) -->
		<button id="open-add-wish-modal" type="button" class="inputBtn colour2 textcolour5" title="add" >&#43;</button> 

		<!-- list wish items here -->
		<div id="items-container"></div>

		<!-- <div id="modal-container"></div> -->


	</main>

</section>
<script src="/lib/js/nicEdit.js" ></script>
<script src="common.js" ></script>
<script src="wishlist.js" ></script>
<?php 
include $webUIRoot . "footer.php";
?>

