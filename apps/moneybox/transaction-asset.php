<?php
/*
	*  UI to add to transactions tb
	recognition of an asset in the accounts
		purchase
		gift
		setup
	data required
		set id  passed in url  setID
		asset accID  which account for this asset?  passed in url accountID
		transaction date
		value
		bank accID
		supplier accID optional
				* if purchase is from regular 3P supplier such as retailers, John Lewis for example
				then we need 2 transactions and 3 accounts
				dr asset acc
				cr supplier acc
				dr supplier acc
				cr bank acc
		the line is chosen by the user starting in different places, adding an account, and getting an accountID
			property
			vehicles
			stuff
	
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		<i class="fa fa-umbrella"></i> Record an asset
	</div>

	<div class="subTitleHeader" >
		<a href="/accountsLanding.php" >Finish</a>
	</div>

	<div id="main" class="inputForm">

		<select id="transaction-select" class="bb-select" required >
		  <option value="" selected disabled >Choose</option>
		  <option value="purchase" >I bought it</option>
		  <option value="setup" >I'm setting up accounts</option>
		  <option value="gift" >It's a gift</option>
		</select>

		<div class="dateit" >
		   <legend>Date?</legend>
		   <input id="transaction-date" type="date"  />
		   <input id="transaction-time" type="time"  />
		</div>
		
		<div class="buyit" >

		   <!-- fetch bank account names with js -->
		   <legend>Which bank account?</legend>
		   <select id="bank-select" class="bb-select" ></select>

		   <!-- fetch supplier account names with js -->
		   <legend>Is it from a supplier?</legend>
		   <p>You can add a supplier <a href="suppliers-add.php"><strong>here</strong></a>, then come back</p>
		   <select id="supplier-select" class="bb-select" ></select>

		</div>
		
		<legend>Value?</legend>
		<input id="transaction-value" type="number" step="any" min=0 required />

		<!-- comment -->
		<legend>Any comments?</legend>
		<div id="transaction-comment" contentEditable=true style="width:100%; min-height:70px; border: 1px solid black" ></div>

		<button id="transaction-add-asset" class="inputBtn colour2 textcolour5" >+</button>

		<!-- snackbar for reports -->
		<div id="snackbar" ></div>

	</div>

</section>
<script src="homebooks.js"></script>

