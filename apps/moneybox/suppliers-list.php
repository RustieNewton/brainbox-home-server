<?php
/*
    suppliers-list.php
    show suppliers from accounts_payable tb in a select list, on selectedit and delete them
*/
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-list"></i> Manage your suppliers
	</div>

	<div class="subTitleHeader">
		<a href="/homebooksLanding.php" >Start again</a> > <a onclick="window.history.back()" >Go back</a>
	</div>

	<!-- fetch all account sets on selected fetch line2 below and pop select list-->
	<h3>Which set of accounts?</h3>
	<select id="set-select" class="w3-select"></select>

	<h3>which account payable?</h3>
	<select id="payable-template-select" class="w3-select"></select>

	<!-- container for suppliers  NB item-container is styled in homeServer.css centrally, reuse it-->
	<div id="items-container" ></div>

	<!-- snackbar container -->
	<div id="snackbar"></div>

	<!-- modal container -->
	<div id="modal-container"></div>

	<!-- supplier container -->
	<div id="supplier-container"></div>

	<!-- people datalist -->
	<datalist id="people-datalist"></datalist>

	<!-- website password datalist -->
	<datalist id="password-datalist"></datalist>

</section>

<script src="common.js" ></script>
<script src="suppliers-list.js" ></script>
