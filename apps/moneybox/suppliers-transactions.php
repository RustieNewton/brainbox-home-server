<?php
/*
    suppliers-transactions.php
    show transactions from accounts.transactions in a list, edit and delete them
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-list"></i> Show supplier transactions
	</div>

	<div class="subTitleHeader">
		<a href="/homebooksLanding.php" >Start again</a> > <a onclick="window.history.back()" >Go back</a>
	</div>

	<!-- add item 
	<button id="add" type="button" class="inputBtn colour2 textcolour5" title="add" >&#43;</button>
	-->
	<!-- search 
	<input id="search-input" placeholder="type to search all lists" />
	-->

	<!-- fetch all account sets on selected fetch line2 below and pop select list-->
	<h3>Which set of accounts?</h3>
	<select id="set-select" class="w3-select"></select>

	<!-- select supplier here -->
	<h4>Choose a supplier</h4>
	<select id="supplier-select" class="w3-select" ></select>

	<!-- list transactions here -->
	<div id="transactions-container"></div>

	<p>Tip: it is easy to add to a transaction whilst browsing - use the browser addon (brain button)</p>

	<!-- snackbar container -->
	<div id="snackbar"></div>

	<!-- modal container -->
	<div id="modal-container"></div>

</section>

<script src="homebooks.js" ></script>
