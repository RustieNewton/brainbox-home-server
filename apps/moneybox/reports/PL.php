<?php
/*
	P&L account

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		Income and expenses summary
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Landing</span> > 
		<span onclick="window.history.back()" >Reports</span>
	</div>

	<div id="main" class="inputForm">
		<h2>Income</h2>
			<h3>Earned income</h3>
			<div id="earned-income" >[number]</div>
			<h3>Unearned income</h3>
			<div id="unearned-income" >[number]</div>
			
		<h3>Earned income total</h3>
		<h2>Expenses</h2>
			<h3>Household</h3>
			<div id="" >[number]</div>
			<h3>Vehicles</h3>
			<div id="" >[number]</div>
			<h3>Energy</h3>
			<div id="" >[number]</div>
			<h3>Children</h3>
			<div id="" >[number]</div>
			<h3>Insurance</h3>
			<div id="" >[number]</div>
			<h3>Utiliites</h3>
			<div id="" >[number]</div>
			<h3>Telephony</h3>
			<div id="" >[number]</div>
			<h3>Local taxes</h3>
			<div id="" >[number]</div>
		<h3>Expenses total</h3>

		<h3>Net income/(outgoings)</h3>



	</div>

</section>
<script src="homebooks.js"></script>

