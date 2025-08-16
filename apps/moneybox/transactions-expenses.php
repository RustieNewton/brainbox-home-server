<?php
/*
    transactions-expenses.php
    show expense items in a list, edit associated expense line, edit comment, add a journal transaction
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		Expense transactions
	</div>

	<div class="subTitleHeader">
		<a href="./nav/reports-nav.php" >Go back</a>
	</div>

	<div id="main" style="padding: 10px">

		<legend>Which accounts?</legend>
		<select id="set-select" class="bb-select"></select>

		<!-- select list here -->
		<legend>Which expense?</legend>
		<select id="expense-select" class="bb-select" ></select>

		<!-- search -->
		<legend>Search here</legend>
		<input id="search-input" class="bb-input" placeholder="type to search all expenses" />

		<!--  items here -->
		<div id="items-container"></div>

		<!-- snackbar container -->
		<div id="snackbar"></div>

		<!-- modal container -->
		<div id="modal-container"></div>

		<!-- datalist container -->
		<div id="datalist-container"></div>

	</div>
	
</section>

<script src="homebooks.js" ></script>

