<?php
/*
	book settlement of debt owed by bank

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		Bank receipt to settle debt owed from a regular person
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.location='./nav/income-nav.php'" >Book income</span> >
		<span onclick="window.history.back()" >Regular income</span>
	</div>

	<div id="main" class="inputForm">

		<!-- set -->
		<fieldset>
			<legend>Which accounts?</legend>
			<select id="set-select" class="bb-select"></select>
		</fieldset>

		<!-- acc receivable -->
		<fieldset>
			<legend>Which person?</legend>
			<select id="receivable-select" class="bb-select"></select>
		</fieldset>

		<!-- bank accounts -->
		<fieldset>
			<legend>Which bank?</legend>
			<select id="bank-select" class="bb-select" ></select>
		</fieldset>

		<button id="receivable-settle-bank" class="inputBtn colour2 textcolour5">+</button>

		<!-- snackbar for reports -->
		<div id="snackbar" ></div>
	</div>

</section>
<script src="homebooks.js"></script>
<script src="common.js"></script>

