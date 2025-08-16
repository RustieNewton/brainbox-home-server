<?php
/*
	* input UI to reorder 1 item for grocery list

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		<i class="fa fa-pencil"></i> Reorder an item
	</div>

	<div class="subTitleHeader" >
		<a href="landing.php" >Go back</a>
	</div>

	<main class="inputForm">

		<legend>What item?</legend>
		<input id="search-item" class="bb-input" placeholder="type to search" />

		<legend>Barcode?</legend>
		<input id="barcode" type="text" class="bb-input" placeholder="type it here, or click below to scan" />
		<input id="barcode-file" type="file" capture="environment"  accept="image/*" />

		<button id="reorder-grocery-item" class="inputBtn colour2 textcolour5" >+</button>

		<!-- snackbar for reports -->
		<div id="snackbar" ></div>

	</main>

</section>

<script src="groceries.js"></script>

<?php
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
