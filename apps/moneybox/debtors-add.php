<?php
/*
	a UI page as a form for new regular income account
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-thumb-tack"></i> New regular income account
	</div>
	<div class="subTitleHeader">
		<span onclick="window.history.back()" >Go back </span>
	</div>

	<div id="main" class="inputForm">

		<div class="" id="debtor-1">
			<!-- fetch all account sets on selected fetch line2 below and pop select list-->
			<legend>Which set of accounts?</legend>
			<select id="set-select" class="bb-select"></select>

			<!-- get an account name -->
			<legend>Account name?</legend>
			<p class="hint" >This is will appear ...</p>
			<input type="text" id="account-name" placeholder="eg my employers name" />

			<!-- fetch all accounts payable line 2 for account set selected-->
			<legend>What kind of person?</legend>
			<select id="receivable-template-select" class="bb-select"></select>

			<button class="next-btn bb-btn block colour2 textcolour5 block" id="next-debtor-1" >Next</button>
		</div>

		<div class="hidden" id="debtor-2" >
			<h3>Do you have a password and sign into their website? </h3>
			<p>I can't remember, let me search</p>
			<input type="search" id="search-passwords" class="bb-input" placeholder="type to search" />

			<h3>Will you ever sign into their website? </h3>
			<button class="next-btn bb-btn block colour2 textcolour5" id="skip-debtor-2" >No</button>

			<h2>Yes I might</h2>
			<p>I haven't got details yet, just click Next</p>
			<!-- for PASSWORDS table -->
			<legend>Website address?</legend>
			<input type="url" id="password-url" placeholder="eg myEmployer.com " />
			<legend>Username or email?</legend>
			<input type="text" id="password-username"  />
			<legend>Password?</legend>
			<input type="text" id="password" />
			<legend>Leave a hint?</legend>
			<input type="text" id="password-hint" placeholder="eg my dogs breed + my favourite cake" />
			<legend>API username?</legend>
			<p class="hint" >If you don't have an API leave these blank and click 'Next'</p>
			<input type="text" id="api-username" />
			<legend>API token?</legend>
			<input type="text" id="api-key" />

			<button class="next-btn bb-btn block colour2 textcolour5" id="next-debtor-2" >Next</button>
		</div>

		<div class="hidden" id="debtor-3" >
			<h3>Can you find any contact details?</h3>
			<input type="search" id="search-people" class="bb-input" placeholder="type to search" />
			<p>If no leave blank and click 'Next'</p>
			<button class="next-btn bb-btn block colour2 textcolour5" id="skip-debtor-3" >Skip</button>

			<!-- for PEOPLE table -->
			<legend>Non-login website address?</legend>
			<p>Not the login website</p>
			<input type="url" id="debtor-url" placeholder="eg myEmployer.com" />
			<legend>Address?</legend>
			<input type="text" id="debtor-address" />
			<legend>Email?</legend>
			<input type="email" id="debtor-email" />
			<legend>Telephone?</legend>
			<input type="text" id="debtor-telephone" />

			<button class="next-btn bb-btn  colour2 textcolour5" id="next-debtor-3" >Next</button>

		</div>

		<div class="hidden" id="debtor-4" >

			<legend>Do you have an account number with them?</legend>
			<p>Leave blank if you don't have an account number</p>
			<input type="text" id="their-acc-number" placeholder="eg GRT 554 4534" />

			<legend>Bank account search needle?</legend> 
			<p>One or two words that you know will appear on your bank statement</p>
			<input type="text" id="needle" placeholder="child benefit"  />

			<legend>Replace with what?</legend> 
			<p>A description which will appear in your accounts to replace what the bank statement says</p>
			<input type="text" id="replace-needle" placeholder="Tax credits receipt"  />

			<legend>What kind of income?</legend> 
			<select id="income-select" class="bb-select" required ></select>

			<button class="next-btn bb-btn block colour2 textcolour5" id="next-debtor-4" >Next</button>

		</div>

		<div class="hidden" id="debtor-5" >

			<h3>Do they pay on a regular basis (weekly, monthly)?</h3> 
     		<button class="finish-btn bb-btn block colour2 textcolour5" >No</button>

			<h3>Yes</h3> 
			<legend>Which bank account is it paid from?</legend> 
			<select id="bank-select" class="bb-select" ></select>

			<legend>Contract description?</legend> 
			<input type="text" id="contract-description" placeholder="Something to recognise the payment agreement" />

			<legend>Start date?</legend> 
			<input type="date" id="contract-start" />

			<legend>End date?</legend> 
			<input type="date" id="contract-end" />

			<legend>What day of the month are you paid?</legend> 
			<input type="number" id="contract-pay-day" step=1 max=31 min=1 />

			<legend>How much monthly?</legend> 
			<input type="number" step=any id="monthly-income" />

			<legend>or how much weekly?</legend> 
         <p>Leave blank if you are paid monthly</p>
			<input type="number" step=any id="weekly-income" />

			<legend>Tax rate?</legend>
			<p>20% VAT in UK for example </p> 
			<input type="number" value=20 step=1 id="tax-rate" />

			<button class="next-btn bb-btn block colour2 textcolour5" id="next-debtor-5" >Next</button>

		</div>

		<div class="hidden" id="debtor-finish" >
			<h3>You have finished</h3>
			<button class="bb-btn block colour4 textcolour1" onclick="window.history.back()">Back</button>
			<button class="bb-btn block colour4 textcolour1" onclick="window.location=window.location.pathname">Another</button>
			<button class="bb-btn block colour4 textcolour1" onclick="window.location=/homebooksLanding.php">Accounts</button>
		</div>

	</div>

	<!-- snackbar -->
	<div id="snackbar"></div>
	
</section>
<script src="homebooks.js" ></script>
<script src="common.js"></script>
