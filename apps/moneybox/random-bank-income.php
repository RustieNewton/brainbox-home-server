<?php
/*
	receive income from non regular source with a bank

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		Bank payment from random source
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.location='./nav/income-nav.php'" >Book income</span> >
		<span onclick="window.history.back()" >Random income</span>
	</div>

	<div id="main" class="inputForm">

		<!-- accounts-->
		<div id="transaction-1" >

			<fieldset>
				<legend>Which accounts?</legend>
				<select id="set-select" class="bb-select"></select>
				<p>Need a new set of accounts? <a href="set-add.php" ><strong>Do it here</strong></a> (opens in a new page)</p>
			</fieldset>

			<!-- fetch all account lines for P/L costs -->
			<fieldset>
				<legend>What kind of income?</legend>
				<select id="income-select" class="bb-select"></select>
				<p>Need a new income line? <a id="add-income-link" href="" ><strong>Do it here</strong></a> (opens in a new page)</p>
			</fieldset>

			<fieldset>
				<legend>Which bank?</legend>
				<select id="bank-select" class="bb-select" ></select>
				<p>Need to add a bank account? <a id="add-bank-link" href="" ><strong>Do it here</strong></a></p>
			</fieldset>
			<button id="transaction-next-btn" class="bb-btn colour2 textcolour5">Next</button>

		</div>

		<!-- what is it? -->
		<div id="transaction-2" class="hidden" >
			<legend>What is it?</legend>
			<input id="description" type="text" class="bb-input" placeholder="brief description of the transaction" />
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
			<button id="random-bank-income" class="bb-btn colour2 textcolour5" >Finish</button>

		</div>

		<!-- snackbar for reports -->
		<div id="snackbar" ></div>
	</div>

</section>
<script src="homebooks.js"></script>
<script src="common.js"></script>

