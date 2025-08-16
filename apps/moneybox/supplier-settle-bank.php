<?php
/*
    8 settle acc payable by bank payment
	dr BS acc payable
	cr BS bank account
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		Pay amount owed to someone
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.location='./nav/expense-nav.php'" >Book payments</span> >
		<span onclick="window.history.back()" >Repeated person payments</span>
	</div>

	<div id="main" class="inputForm">

		<!-- accounts -->
		<div id="transaction-1" >
			<legend>Which accounts?</legend>
			<select id="set-select" class="bb-select"></select>

		<!-- suppliers -->
			<legend>Which supplier?</legend>
			<select id="supplier-select" class="bb-select"></select>

		<!-- bank accounts -->
			<legend>Which bank?</legend>
			<select id="bank-select" class="bb-select" ></select>
			<button id="transaction-next-btn" class="bb-btn colour2 textcolour5">Next</button>
		</div>
		<!-- transaction -->
		<div id="transaction-2" class="hidden" >
		<legend>What is it?</legend>
			<input id="description" type="text" class="bb-input" placeholder="re invoice Number 4543" />
			<!-- comment? -->
			<legend>Comment?</legend>
			<div id="comment" class="" contenteditable="true" style="border: 1px solid blue;height:50px" ></div>
			<!-- how much -->
			<legend>How much?</legend>
			<input id="value" type="number" step="any" class="bb-input" />
			<!-- when -->
			<legend>When?</legend>
			<input id="date" type="date"  />
			<input id="time" type="time"  />
			<!-- method -->
			<legend>How was it paid?</legend>
			<select id="method-select" class="bb-select">
				<option value="0" selected >Choose</option>
				<option value="card" >Debit card</option>
				<option value="online" >Online</option>
				<option value="swift" >SWIFT</option>
				<option value="app" >App</option>
				<option value="paypal" >Paypal (using my bank account)</option>
				<option value="google" >Google pay</option>
				<option value="apple" >Apple pay</option>
				<option value="cheque" >Cheque</option>
			</select>

			<button id="transaction-prev-btn" class="bb-btn colour4 textcolour5" >Previous</button>
			<button id="settle-supplier-bank" class="bb-btn colour2 textcolour5" >Finish</button>
		</div>

		<!-- snackbar for reports -->
		<div id="snackbar" ></div>
	</div>

</section>
<script src="homebooks.js"></script>
<script src="common.js"></script>

