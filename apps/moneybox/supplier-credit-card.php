<?php
/*
 

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		Purchase from supplier with a credit card
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.location='./nav/expense-nav.php'" >Book payments</span> >
		<span onclick="window.history.back()" >Repeated person payments</span>
	</div>

	<div id="main" class="inputForm">

		<!-- accounts -->
		<div id="transaction-1" >
			<fieldset>
				<legend>Which set of accounts?</legend>
				<select id="set-select" class="w3-select"></select>
				<p>Need a new set of accounts? <a href="set-add.php" ><strong>Do it here</strong></a> (opens in a new page)</p>
			</fieldset>

			<!-- fetch all account lines for P/L costs -->
			<fieldset>
				<legend>What kind of expense?</legend>
				<select id="expense-select" class="w3-select"></select>
				<p>Need a new expense line? <a id="add-expense-link" href="" ><strong>Do it here</strong></a> (opens in a new page)</p>
			</fieldset>

			<!-- SUPPLIER accounts -->
			<fieldset>
				<legend>Which supplier?</legend>
				<select id="supplier-select" class="w3-select"></select>
				<p>Need to add a supplier? <a id="add-supplier-link" href="" ><strong>Do it here</strong></a></p>
			</fieldset>
			
			<!-- credit cards -->
			<fieldset>
				<legend>Which card?</legend>
				<select id="card-select" class="w3-select"></select>
				<p>Need to add a card? <a id="add-card-link" href="" ><strong>Do it here</strong></a></p>
			</fieldset>
			<button id="transaction-next-btn" class="bb-btn colour2 textcolour5">Next</button>
		</div>

		<!-- transaction -->
		<div id="transaction-2" class="hidden">
			<legend>What is it?</legend>
			<input id="description" type="text" class="w3-input" placeholder="eg Lunch at Maison Novelli" />
			<!-- comment? -->
			<legend>Comment?</legend>
			<div id="comment" class="" contenteditable="true" style="border: 1px solid blue;min-height:50px" ></div>
			<!-- how much -->
			<legend>How much?</legend>
			<input id="value" type="number" step="any" class="w3-input" />
			<!-- how much -->
			<legend>When?</legend>
			<input id="date" type="date"  />
			<input id="time" type="time"  />
			<button id="transaction-prev-btn" class="bb-btn colour4 textcolour5" >Previous</button>
			<button id="supplier-creditcard-payment" class="bb-btn colour2 textcolour5" >Finish</button>
		</div>

		<!-- snackbar for reports -->
		<div id="snackbar" ></div>
	</div>

</section>
<script src="homebooks.js"></script>
<script src="common.js"></script>

