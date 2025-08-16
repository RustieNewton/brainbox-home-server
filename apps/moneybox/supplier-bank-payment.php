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
		Bank payment to a supplier
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.location='./nav/expense-nav.php'" >Book payments</span> >
		<span onclick="window.history.back()" >Repeated person payments</span>
	</div>

	<div id="main" >

		<!-- signed out warning -->
		<div id="warning-container"></div>

		<!-- accounts -->
		<div >
			<fieldset>
				<legend>Which accounts?</legend>
				<select id="set-select" class="bb-select"></select>
				<p>Need a new set of accounts? <a href="set-add.php" ><strong>Do it here</strong></a> (opens in a new page)</p>
			</fieldset>

			<!-- cost line -->
			<fieldset>
				<legend>What kind of expense?</legend>
				<select id="expense-select" class="bb-select"></select>
				<p>Need a new expense line? <a id="add-expense-link" href="" ><strong>Do it here</strong></a> (opens in a new page)</p>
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
			<div>
				<button class="next-btn bb-btn colour2 textcolour5">Next</button>
			</div>

		</div>

		<!-- transaction -->
		<div class="hidden">
			<legend>What is it?</legend>
			<input id="description" type="text" class="bb-input" placeholder="a brief description" />
			<!-- comment? -->
			<legend>Comment?</legend>
			<div id="comment" class="" contenteditable="true" style="border: 1px solid blue;min-height:50px" ></div>

			<!-- how much -->
			<legend>How much?</legend>
			<input id="value" type="number" step="any" class="bb-input" />
			<!-- when -->
			<legend>When?</legend>
			<input id="date" type="date" class="bb-input" />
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
			<div>
				<button class="prev-btn bb-btn colour2 textcolour5" >Previous</button>
				<button id="supplier-bank-payment" class="bb-btn colour2 textcolour5" >Finish</button>
			</div>
		</div>

		<!-- snackbar for reports -->
		<div id="snackbar" ></div>
		
		<!-- sign in modal -->
		<div id="signin-container"></div>
	</div>

</section>
<script src="homebooks.js"></script>
<script src="common.js"></script>
