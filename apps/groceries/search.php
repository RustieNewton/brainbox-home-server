<?php
/*
    /apps/groceries/search.php
    search grocery purchases
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader" >
		<i class="fa fa-shopping-cart" ></i> Search your grocery purchases
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>
	
	<main>
		<!-- search -->
		<input id="search-input" type="search" class="bb-select" placeholder="type to search all grocery purchases" />

		<!-- items here -->
		<section id="items-container"></section>
		
		<!-- 	user reports/messages here  -->		
		<section id="grocery-list-messages" ></section>

		<!-- snackbar container -->
		<div id="snackbar"></div>

		<!-- modal container -->
		<div id="modal-container"></div>
	</main>
</section>

<script src="common.js" ></script>
<script src="search.js" ></script>

<?php
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
