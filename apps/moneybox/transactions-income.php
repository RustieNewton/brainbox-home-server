<?php
/*
    transactions-income.php
    show income items in a list, edit associated income line, edit comment, add a journal transaction
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-list"></i> Income transactions
	</div>

	<div class="subTitleHeader">
		<a href="./nav/reports-nav.php" >Go back</a>
	</div>

	<div id="main" >

		<legend>Which accounts?</legend>
		<select id="set-select" class="bb-select"></select>

		<!-- search -->
		<input id="search-input" class="bb-input" placeholder="type to search all income" />

		<!-- select list here -->
		<select id="income-select" class="bb-select" ></select>

		<!--  items here -->
		<div id="items-container"></div>

		<!-- snackbar container -->
		<div id="snackbar"></div>

		<!-- modal container -->
		<div id="modal-container"></div>

	</div>
	
</section>

<script src="homebooks.js" ></script>

