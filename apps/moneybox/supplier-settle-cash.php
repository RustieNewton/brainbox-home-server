<?php
/*
    9 settle acc payable with cash
        dr BS acc payable
        cr petty cash  nb we need the petty cash account for this set
 
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		Settle money owed with cash
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.location='./nav/expense-nav.php'" >Book payments</span> >
		<span onclick="window.history.back()" >Repeated person payments</span>
	</div>

	<div id="main" class="inputForm">

		<!-- accounts -->
		<div id="transaction-1" >
			<legend>Which set of accounts?</legend>
			<select id="set-select" class="bb-select"></select>

			<!-- SUPPLIER accounts -->
			<legend>Which supplier?</legend>
			<select id="supplier-select" class="bb-select"></select>
			<button id="transaction-next-btn" class="bb-btn colour2 textcolour5">Next</button>
		</div>

		<!-- transaction -->
		<div id="transaction-2" class="hidden" >
			<legend>What is it?</legend>
			<input id="description" type="text" class="bb-input" placeholder="eg MySupplier Ltd invoice number xyz123" />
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
			<button id="transaction-prev-btn" class="bb-btn colour4 textcolour5" >Previous</button>
			<button id="settle-supplier-cash" class="bb-btn colour2 textcolour5" >Finish</button>
		</div>

		<!-- snackbar for reports -->
		<div id="snackbar" ></div>
	</div>

</section>
<script src="homebooks.js"></script>
<script src="common.js"></script>

