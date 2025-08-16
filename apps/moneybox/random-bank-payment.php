<?php
/*
	pay a non-supplier with a bank

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		Bank payment to a non-supplier
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.history.back()" >Go back</span>
	</div>

	<div id="main" class="inputForm">

		<!-- accounts -->
		<div id="transaction-1" >
			<fieldset>
				<legend>Which set of accounts?</legend>
				<select id="set-select" class="bb-select"></select>
				<p>Need a new set of accounts? <a href="set-add.php" ><strong>Do it here</strong></a> (opens in a new page)</p>
			</fieldset>

			<!-- fetch all account lines for P/L costs -->
			<fieldset>
				<legend>What kind of expense?</legend>
				<select id="expense-select" class="bb-select"></select>
				<p>Need a new expense line? <a id="add-expense-link" href="" ><strong>Do it here</strong></a> (opens in a new page)</p>
			</fieldset>

			<!-- fetch relevant accounts -->
			<fieldset>
				<legend>Which bank?</legend>
				<select id="bank-select" class="bb-select" ></select>
				<p>Need to add a bank account? <a id="add-bank-link" href="" ><strong>Do it here</strong></a></p>
			</fieldset>
			<button id="transaction-next-btn" class="bb-btn colour2 textcolour5">Next</button>

		</div>

		<!-- transaction -->
		<div id="transaction-2" class="hidden" >

			<legend>What is it?</legend>
			<input id="description" type="text" class="bb-input" placeholder="eg Lunch at Maison Novelli" />
			<!-- comment? -->
			<legend>Comment?</legend>
			<div id="comment" class="" contenteditable="true" style="border: 1px solid blue;min-height:50px" ></div>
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
				<option value="debit card" >Debit card</option>
				<option value="online banking" >Online banking</option>
				<option value="SWIFT" >SWIFT</option>
				<option value="app" >App</option>
				<option value="cheque" >Cheque</option>
				<option value="paypal" >Paypal (using my bank account)</option>
				<option value="google" >Google pay</option>
				<option value="apple" >Apple pay</option>
			</select>
			<button id="transaction-prev-btn" class="bb-btn colour4 textcolour5" >Previous</button>
			<button id="random-payment-bank" class="bb-btn colour2 textcolour5" >Finish</button>

		</div>

		<!-- snackbar for reports -->
		<div id="snackbar" ></div>
	</div>

</section>
<script src="homebooks.js"></script>
<script src="common.js"></script>

