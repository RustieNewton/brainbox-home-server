<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content">

	<div class="titleHeader">
		<i class="fa fa-university "></i> Upload bank accounts
	</div> 

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.history.back()" >Banks</span>
	</div>

	<div id="main" class="inputForm">

		<legend>Which accounts?</legend>
		<select id="set-select" class="bb-select" required ></select>

		<!-- BANK accounts -->
		<legend>Which bank?</legend>
		<select id="bank-select" class="bb-select" required ></select>

		<legend>Choose a file</legend>
		<input type="file" id="bankCsv" required >

		<button id="import-transactions" class="inputBtn colour2 textcolour5" >+</button>
		  
	</div>
</section>

<script src="homebooks.js" ></script>



