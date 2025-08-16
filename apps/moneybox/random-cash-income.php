<?php
/*
	cash receipt from non regular source

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		Cash receipt from random source
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.location='./nav/income-nav.php'" >Book income</span> >
		<span onclick="window.history.back()" >Random income</span>
	</div>

	<div id="main" class="inputForm">

		<!-- set -->
		<div id="transaction-1" >
			<fieldset>
				<legend>Which accounts?</legend>
				<select id="set-select" class="bb-select"></select>
				<p>Need a new set of accounts? <a href="set-add.php" ><strong>Do it here</strong></a> (opens in a new page)</p>
			</fieldset>

			<!-- income line -->
			<fieldset>
				<legend>What kind of income?</legend>
				<select id="income-select" class="bb-select"></select>
				<p>Need a new income line? <a id="add-income-link" href="" ><strong>Do it here</strong></a> (opens in a new page)</p>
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
			<button id="transaction-prev-btn" class="bb-btn colour4 textcolour5" >Previous</button>
			<button id="random-cash-income" class="bb-btn colour2 textcolour5" >Finish</button>
		</div>

		<!-- snackbar for reports -->
		<div id="snackbar" ></div>
	</div>

</section>
<script src="homebooks.js"></script>
<script src="common.js"></script>

