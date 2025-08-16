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
		Payment for a mix of assets and expenses to a repeat person
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.location='./nav/mixed-payment-supplier-nav.php'" >Mixed payment method</span> >
		<span onclick="window.history.back()" >Mixed payments</span>
	</div>

	<div id="main" class="inputForm">

		<!-- accounts -->
		<div id="transaction-1" >
			<fieldset>
				<legend>Which accounts?</legend>
				<select id="set-select" class="bb-select"></select>
				<p>Need a new set of accounts? <a href="set-add.php" ><strong>Do it here</strong></a> (opens in a new page)</p>
			</fieldset>


			<!-- suppliers -->
			<fieldset>
				<legend>Which supplier?</legend>
				<select id="supplier-select" class="bb-select"></select>
				<p>Need a new expense line? <a id="add-supplier-link" href="" ><strong>Do it here</strong></a> (opens in a new page)</p>
			</fieldset>

			<!-- bank accounts -->
			<fieldset>
				<legend>Which bank?</legend>
				<select id="bank-select" class="bb-select" ></select>
				<p>Need to add a bank account? <a id="add-bank-link" href="" ><strong>Do it here</strong></a></p>
			</fieldset>
		
			<!-- cost or expense line -->
			<fieldset>
				<button id="add-asset-input" >Add asset</button>
				<button id="add-expense-input" >Add expense</button>
				<!-- need div to write new inputs -->
				<div id="tx-elements" ></div>
			</fieldset>

			<button id="transaction-next-btn" class="bb-btn colour2 textcolour5">Next</button>

		</div>

		<!-- transaction -->
		<div id="transaction-2" >

			<!-- when -->
			<legend>When?</legend>
			<input id="date" type="date"  />
			<input id="time" type="time"  />

			<!-- method -->
			<legend>How was it paid?</legend>
			<select id="method-select" class="bb-select">
				<option value="0" selected >Choose</option>
				<option value="Debit card" >Debit card</option>
				<option value="Online" >Online</option>
				<option value="SWIFT" >SWIFT</option>
				<option value="Mobile app" >App</option>
				<option value="Paypal" >Paypal (using my bank account)</option>
				<option value="google" >Google pay</option>
				<option value="apple" >Apple pay</option>
				<option value="Bank cheque" >Cheque</option>
			</select>

			<button id="transaction-prev-btn" class="bb-btn colour4 textcolour5" >Previous</button>
			<button id="supplier-mixed-bank-payment" class="bb-btn colour2 textcolour5" >Finish</button>

		</div>

		<!-- snackbar for reports -->
		<div id="snackbar" ></div>
	</div>

</section>
<script src="homebooks.js"></script>
<script src="common.js"></script>

