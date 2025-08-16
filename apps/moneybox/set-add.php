<?php
/*
	a UI page  /apps/homebooks/set-add.php

	set up a new set of accounts
		1 get a list of schemes from accounts.schemes
			SELECT schemeID,schemeName,description FROM schemes;
		2 enter name for new set of accounts (setName)
		3 get a list of companies you have already entered 
			SELECT companyID,companyName,registeredNumber,registrationDate,registeredOffice
		4 enter a year end (yearEnd )
		5 enter a sharing group id
		6 enter permissions for sharers
		7 get a list of currencies 
			SELECT currencyID, currencyName,currencyCode FROM currencies
		A insert data to sets table
			INSERT INTO accounts.sets (schemeID,setName,companyID,yearEnd,serveruserID,groupID,groupPermissions,currencyID) VALUES (?,?,?,?,?,?)
		  collect the insert id (setID=2) and the schemeID (schemeID=5)
		B enter accounts in the chosen scheme who have no subaccount below line 2, ie suspense accounts, shareholder, revaluation?, expenses-
			INSERT INTO accounts.accounts (setID,templateID,accountName) 
			SELECT $setID, `templateID`, `line2` 
			FROM `templates` 
			WHERE 
				`schemeID`=$schemeID AND 
				`hasSubAccounts`=0

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section id="main" class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-pencil"></i> New set of accounts
	</div>
	<div class="subTitleHeader">
		<span onclick="window.history.back()" >Go back </span>
	</div>

	<div class="inputForm">

		<!-- select a scheme -->
		<legend>What type of accounts do you want?</legend>
		<small style="margin-bottom:15px" >For homebooks you probably want 'household accounts'</small>
		<select id="scheme-select" class="w3-select"></select>
		
		<legend>Name of this set of accounts?</legend> 
		<small style="margin-bottom:15px" ></small>
		<input type="text" id="set-name" placeholder="eg Home accounts" />

		<legend>Is there a company name?</legend> 
		<small style="margin-bottom:15px" >You need to enter your company first<a href="company-add.php" >Go</a></small>
		<select id="company-select" class="w3-select"></select>

		<legend>What is the earliest date for these accounts?</legend> 
		<p style="margin-bottom:15px" class="small" >You must have importable bank data from this date on</p>
		<input type="date" id="incorporation"  />

		<legend>What is the year end?</legend> 
		<p style="margin-bottom:15px" class="small" >This is normally 31 December, 5 April (tax year), 30 June, 31 March</p>
		<input type="date" id="year-end"  />

		<legend>Who will you share these accounts with?</legend>
		<small style="margin-bottom:15px" >If you want to add another group do so <a href="/sharing" >here</a>, then come back</small>
		<select id="group-select" class="w3-select"></select>

		<legend>What permissions do you give the sharers?</legend>
		<select id="permissions-select" class="w3-select">
		  <option value="r-" >View only</option>
		  <option value="rw" >View or change things</option>
		</select>

		<legend>What currency are the accounts in?</legend>
		<select id="currency-select" class="w3-select"></select>

		<button id="add-set" class="inputBtn colour2 textcolour5" >+</button>

		<div id="snackbar"></div>
	</div>
	
</section>
<script src="homebooks.js" ></script>
