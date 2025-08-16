<?php
/*
	
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		Deposit cash with bank
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.location='./nav/income-nav.php'" >Book income</span>
	</div>

	<div id="main" class="inputForm">

		<!-- fetch all account sets on selected fetch line2 below and pop select list-->
		<legend>Which accounts?</legend>
		<select id="set-select" class="bb-select"></select>

		<legend>Which bank account?</legend>
		<select id="bank-select" class="bb-select"></select>

		<legend>How much?</legend>
		<input id="value" type="number" step=any min=0 class="bb-input" />

		<legend>When?</legend>
		<input id="date" type="date" />
		<input id="time" type="time" />

		<button id="cash-deposit" class="inputBtn colour2 textcolour5" >+</button>

		<!-- snackbar for reports -->
		<div id="snackbar" ></div>
	</div>

</section>
<script src="homebooks.js"></script>

