<?php
/*
    search.php
    show items in a list, edit them
    TODO needs to work for transactions tb, currently works for cashflow (old trans) 
    needs cashflow.js
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-address-card"></i> Transactions search
	</div>

	<div class="subTitleHeader">
		<a href="/homebooksLanding.php" >Go back</a>
	</div>

	<!-- search -->
	<input id="search-input" placeholder="type to search all your transactions" />

	<!-- items here -->
	<div id="items-container"></div>

	<!-- snackbar container -->
	<div id="snackbar"></div>

	<!-- modal container -->
	<div id="modal-container"></div>

</section>

<script src="cashflow.js" ></script>

