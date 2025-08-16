<?php
/*
	* <!-- #################################  groceries #########################################-->

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
//get an array of supermarket names to lookup in our own db 
//TODO best done by js it is fetched by groceries app when checking out, use that dumbo


?>

<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-shopping-cart "></i> Upload grocery data
	</div>

	<div class="subTitleHeader">
		<a href="landing.php" >Go back</a>
	</div>
	
	<main>

			<legend>Grocery list</legend>
			<p>Copy and paste your list from your online shopping confirmation</p>
			<textarea style="width:100%" rows=5 name="textData" ></textarea>

			<legend>Date</legend>
			<input id="date-input" type="date" name="date" value="<?= $currDate ?>" >

			<legend>Supermarket</legend>
			<select name="accountID" class="bb-select" ></select>
			<p class="bb-small">These supermarkets are all in your accounts, to add another supermarket, click the button</p>
			<button id="add-supermarket" class="bb-btn colour2 textcolour5" onclick="alert('not wired in yet')" >Add a supplier</button>

			<button class="inputBtn colour2 textcolour5" >+</button>

	</main>

</section>

<script src="groceries.js" ></script>

<?php
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
