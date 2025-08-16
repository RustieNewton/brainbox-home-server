<?php
/*
    search.php
    show items in a list, edit them
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-address-card"></i> Cashflow search (old)
	</div>

	<div class="subTitleHeader">
		<a href="/homebooksLanding.php" >Go back</a>
	</div>

	<!-- search -->
	<input id="search-input" placeholder="type to search all bank transactions" />

	<!-- items here -->
	<div id="items-container"></div>

	<!-- snackbar container -->
	<div id="snackbar"></div>

	<!-- modal container -->
	<div id="modal-container"></div>

</section>

<script src="cashflow.js" ></script>

