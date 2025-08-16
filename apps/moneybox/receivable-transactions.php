<?php
/*
    debtors-transactions.php
    show transactions from accounts.transactions in a list, edit and delete them
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-list"></i> Show regular income transactions
	</div>

	<div class="subTitleHeader">
		<a href="/homebooksLanding.php" >Start again</a> > <a onclick="window.history.back()" >Go back</a>
	</div>

	<!-- fetch all account sets on selected fetch line2 below and pop select list-->
	<legend>Which accounts?</legend>
	<select id="set-select" class="w3-select"></select>

	<!-- select supplier here -->
	<legend>Choose an account type</legend>
	<select id="receivable-select" class="w3-select" ></select>

	<!-- list transactions here -->
	<div id="transactions-container"></div>

	<!-- snackbar container -->
	<div id="snackbar"></div>

	<!-- modal container -->
	<div id="modal-container"></div>

</section>

<script src="homebooks.js" ></script>
<script src="common.js"></script>
