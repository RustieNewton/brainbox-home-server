<?php
/*
	cash payment to non supplier

	1 book the charge and supplier acc
		dr PL expense acc
		cr misc cash expense PL

	nb when a cash withdrawal is made it is written off to misc cash expenses PL account, because
	the user will not account for most or all of it, mostly small freq purchases, we need to write
	it off to caputre the data, if any cash purchase ARE recorded, ie here, we need to reverse part
	of this write, and reallocate it.

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		Cash payment to a supplier
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.location='./nav/expense-nav.php'" >Book payments</span> >
		<span onclick="window.history.back()" >Repeated person payments</span>
	</div>

	<div id="main" class="inputForm" >

		<!-- accounts -->
		<div id="transaction-1" >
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
			<button id="transaction-next-btn" class="bb-btn colour2 textcolour5">Next</button>
		</div>

		<!-- transaction -->
		<div id="transaction-2" class="hidden" >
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
			<input id="date" type="date"  />
			<input id="time" type="time"  />
			<button id="transaction-prev-btn" class="bb-btn colour4 textcolour5" >Previous</button>
			<button id="supplier-cash-payment" class="bb-btn colour2 textcolour5" >Finish</button>
		</div>

		<!-- snackbar for reports -->
		<div id="snackbar" ></div>
	</div>

</section>
<script src="homebooks.js"></script>
<script src="common.js"></script>

