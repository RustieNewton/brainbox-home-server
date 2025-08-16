<?php
/*
	* form to input UI to transactions for CASH WITHDRAWAL FROM BANK

	input reqd
		set id  setID
		cash deposit
		cr BS bank acc
		dr PL unallocated cash expenses NB we need to fetch from server
		value
		transaction time  transactionTime
		description  
		comment
	
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		Withdraw cash from bank
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.history.back()" >Go back</span>
	</div>

	<div id="main" class="inputForm">

		<!-- fetch all account sets on selected fetch line2 below and pop select list-->
		<legend>Which accounts?</legend>
		<select id="set-select" class="bb-select"></select>

		<legend>Which bank account?</legend>
		<select id="bank-select" class="bb-select"></select>

		<legend>How much?</legend>
		<input id="value" type="number" step=any min=0 class="bb-input" />

		<legend>Day and time?</legend>
		<input id="date" type="date" />
		<input id="time" type="time" />

		<button id="cash-withdrawal" class="inputBtn colour2 textcolour5" >+</button>

		<!-- snackbar for reports -->
		<div id="snackbar" ></div>
	</div>

</section>
<script src="homebooks.js"></script>

