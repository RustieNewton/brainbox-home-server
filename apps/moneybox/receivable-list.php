<?php
/*
    debtors-list.php
    show regular payers from accounts_receivable tb in a select list, edit and delete them
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-list"></i> Manage your regular payers
	</div>

	<div class="subTitleHeader">
		<a href="/homebooksLanding.php" >Start again</a> > <a onclick="window.history.back()" >Go back</a>
	</div>

	<button id="add" class="inputBtn colour2 textcolour5" title="add" >&#43;</button>

	<!-- fetch all account sets on selected fetch line2 below and pop select list-->
	<legend>Which accounts?</legend>
	<select id="set-select" class="bb-select"></select>

	<!-- container for regular income-->
	<div id="items-container" ></div>

	<!-- snackbar container -->
	<div id="snackbar"></div>

	<!-- modal container -->
	<div id="modal-container"></div>

</section>

<script src="homebooks.js" ></script>
<script src="common.js"></script>
