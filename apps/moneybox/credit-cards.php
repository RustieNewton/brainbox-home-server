<?php
/*
    listsApp.php
    show items in a list, edit and delete them
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		Credit and store cards
	</div>

	<div class="subTitleHeader" >
	<span onclick="window.history.back()" >Back</span> || <span onclick="window.close()" >Close</span>
	</div>

	<div id="main" >

		<!-- add item -->
		<button id="add" type="button" class="inputBtn colour2 textcolour5" title="add" >&#43;</button>

		<!-- fetch all account sets on selected fetch line2 below and pop select list-->
		<fieldset>
			<legend>Which set of accounts?</legend>
			<select id="set-select" class="w3-select"></select>
			<p>Need a new set of accounts? <a href="set-add.php" ><strong>Do it here</strong></a> (opens in a new page)</p>
		</fieldset>

		<!-- list items here -->
		<div id="items-container"></div>

		<!-- snackbar container -->
		<div id="snackbar"></div>

		<!-- modal container -->
		<div id="modal-container"></div>

	</div>
	
</section>

<script src="homebooks.js" ></script>
<script src="common.js"></script>

