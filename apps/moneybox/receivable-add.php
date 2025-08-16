<?php
/*
	a UI page as a form for new repeated income account
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-thumb-tack"></i> New repeated income account
	</div>
	<div class="subTitleHeader">
		<span onclick="window.history.back()" >Go back </span>
	</div>

	<div id="main" class="inputForm">

		<div class="" id="debtor-1">
			<!-- sets -->
			<legend>Which accounts?</legend>
			<select id="set-select" class="bb-select"></select>

			<!-- get an account name -->
			<legend>Account name?</legend>
			<p class="hint" >This is will appear ...</p>
			<input type="text" id="account-name" placeholder="eg My employer PLC" />

			<!-- fetch all accounts receivable lines from BS -->
			<legend>What kind of income?</legend>
			<select id="receivable-template-select" class="bb-select"></select>

			<button class="next-btn w3-btn w3-round-large colour2 textcolour5" id="next-debtor-1" >Next</button>
		</div>

		<div class="hidden" id="debtor-2" >
			<h3>Will you sign into their website ever?</h3>
			<p class="hint" >If no leave blank and click 'Next'</p>

			<legend>Website address?</legend>
			<input type="url" id="password-url" placeholder="eg ABC telecom" />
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

			<button class="next-btn w3-btn w3-round-large colour2 textcolour5" id="next-debtor-2" >Next</button>
		</div>

		<div class="hidden" id="debtor-3" >
			<h3>Can you find any contact details?</h3>
			<p class="hint" >If no leave blank and click 'Next'</p>

			<legend>Non-login website address?</legend>
			<p class="hint" >Leave blank if you have added a password already</p>
			<input type="url" id="debtor-url" placeholder="eg myemployer.com" />
			<legend>Address?</legend>
			<input type="text" id="debtor-address" />
			<legend>Email?</legend>
			<input type="email" id="debtor-email" />
			<legend>Telephone?</legend>
			<input type="text" id="debtor-telephone" />

			<button class="next-btn w3-btn w3-round-large colour2 textcolour5" id="next-debtor-3" >Next</button>

		</div>

		<div class="hidden" id="debtor-4" >

			<legend>Bank account search needle?</legend> 
			<p>Type a short word that appears on your bank statement</p>
			<input type="text" id="needle" placeholder="my employer name Ltd" />

			<legend>Their account number?</legend> 
			<input type="text" id="their-acc-number" placeholder="my employee number" />

			<legend>Which income line is it matched to?</legend> 
			<select id="income-select" class="bb-select" ></select>

			<button class="next-btn w3-btn w3-round-large colour2 textcolour5" id="next-debtor-4" >Next</button>

		</div>

		<div class="hidden" id="debtor-5" >

			<h2>Do they pay you each week or month?</h2>
			<p>If not click Next</p>

			<legend>Do you receive a fixed amount?</legend> 
			<input type="number" step=any id="monthly-charge" />

			<legend>Start date?</legend> 
			<input type="date" id="start" />

			<legend>End date?</legend> 
			<input type="date" id="end" />

			<legend>Regular payment date?</legend> 
			<p>What day of the month do you get paid?</p>
			<input type="number" id="payment-date" step=1 max=31 min=1 />

			<button class="next-btn w3-btn w3-round-large colour2 textcolour5" id="next-debtor-5" >Finish</button>

		</div>

		<div class="hidden" id="debtor-6" >
			<h2 class="center">You have finished</h2>
		</div>

	</div>

	<!-- snackbar -->
	<div id="snackbar"></div>
	
</section>
<script src="homebooks.js" ></script>
<script src="common.js"></script>
