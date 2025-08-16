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
		Assets and liabilities summary
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Landing</span> > 
		<span onclick="window.history.back()" >Reports</span>
	</div>

	<div id="main" class="inputForm">
		<h2>Fixed assets</h2>
			<h3>Properties</h3>
			<div id="" >[number]</div>
			<h3>Vehicles</h3>
			<div id="" >[number]</div>
			<h3>Investments</h3>
			<div id="" >[number]</div>
			<h3>Savings</h3>
			<div id="" >[number]</div>
			<h3>Pets</h3>
			<div id="" >[number]</div>
			<h3>Household stuff</h3>
			<div id="" >[number]</div>
			<h3>Collectibles</h3>
			<div id="" >[number]</div>
		<h3>Fixed assets total</h3>
		
		<h2>Current assets</h2>
			<h3>Cash</h3>
			<div id="" >[number]</div>
			<h3>Debtors</h3>
			<div id="" >[number]</div>
			<h3>Prepayments</h3>
		<h3>Current assets total</h3>

		<h2>Current loans</h2>
			<h3>Secured loans</h3>
			<div id="" >[number]</div>
			<h3>Unsecured loans</h3>
			<h3>Current loans total</h3>

		<h2>Long term loans</h2>
			<h3>Mortgages</h3>
			<div id="" >[number]</div>

		<h2>Net assets</h2>



	</div>

</section>
<script src="homebooks.js"></script>

