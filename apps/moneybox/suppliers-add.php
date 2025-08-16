<?php
/*
	a UI page as a form for new supplier account
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-thumb-tack"></i> Add regular payments
	</div>
	<div class="subTitleHeader">
		<span onclick="window.history.back()" >Manage regular payees</span>
	</div>

	<div id="main" class="inputForm">
		<!-- account data -->
		<div class="" >
			<!-- fetch all account sets on selected fetch line2 below and pop select list-->
			<legend>Which set of accounts?</legend>
			<select id="set-select" class="bb-select"></select>

			<!-- fetch all accounts payable line 2 for account set selected-->
			<legend>Wot kind of supplier?</legend>
			<select id="payable-template-select" class="bb-select"></select>

			<legend>Wot kind of expense?</legend> 
			<select id="expense-select" class="bb-select" ></select>

			<!-- get an account name -->
			<legend>Account name?</legend>
			<p>This is will appear in your reports</p>
			<input type="text" id="account-name" placeholder="eg ABC telecom" />
			<div>
				<button class="next-btn bb-btn colour2 textcolour5" >Next</button>
			</div>
		</div>
		<!-- people data -->
		<div class="hidden" >
			<h3>Do you have this person already saved in your contacts?</h3>
			<p>To skip this, click 'Next'</p>
			<select id="contacts-choice" >
				<option value=choose selected >Choose</option>
				<option value="haveContact" >I already have contact details</option>
				<option value="saveContact" >I want to create contact details</option>
			</select>

			<div class="hidden" id="have-contact" > 
				<!-- allow search -->
				<input id="search-people" list="people-datalist" type="text" placeholder="type to search your saved people" /> 
				<p>Select the name you want, and click 'Next'.</p>
				<p>If you can't find one after all, select 'skip it all' from above</p>
			</div>
			<div class="hidden" id="save-contact" > 
				<h3>You want to save some new contact details</h3>
				<legend>A website you don't login into?</legend>
				<input type="url" id="Website" class="addressData" placeholder="wwww.myLocalTakeaway.com" />
				<legend>Address?</legend>
				<input type="text" id="Address" class="addressData" />
				<legend>Email?</legend>
				<input type="email" id="Email" class="addressData" />
				<legend>Telephone?</legend>
				<input type="text" id="Telephone" class="addressData" />
			</div>
			<div>
				<button class="prev-btn bb-btn colour2 textcolour5" >Previous</button>
				<button class="next-btn bb-btn colour2 textcolour5" >Next</button>
			</div>

		</div>
		<!-- protected websites data  -->
		<div class="hidden" >

			<h3>Will you sign into their website ever?</h3>
			<p>To skip this, click 'Next'</p>
			<select id="login-choice" >
				<option value=choose selected >Choose</option>
				<option value="haveLogin" >I already saved the username and password</option>
				<option value="saveLogin" >I want to add signin details</option>
			</select>

			<div class="hidden" id="have-login" > 
				<!-- allow search -->
				<input id="search-passwords" list="password-datalist" type="text" placeholder="type to search your saved logins" /> 
				<p>Select the website you want, and click 'Next'.</p>
				<p>If you can't find one after all, select 'skip it all' from above</p>
			</div>

			<div class="hidden" id="save-login" > 
				<!-- LOGIN WEBSITE USER AND PASSWORD -->
				<legend>Website address?</legend>
				<p>Include https:// </p>
				<input type="url" id="password-url" placeholder="eg https://abc-telecom.net" />

				<legend>Username or email?</legend>
				<input type="text" id="password-username"  />

				<legend>Password?</legend>
				<input type="text" id="password" />

				<legend>Leave a hint?</legend>
				<input type="text" id="password-hint" placeholder="eg my dogs breed + my favourite cake" />
			</div>
			<div>
				<button class="prev-btn bb-btn  colour2 textcolour5" >Previous</button>
				<button class="next-btn bb-btn  colour2 textcolour5" >Next</button>
			</div>

		</div>
		<!-- API data  -->
		<div class="hidden"  >

			<h3>An API is a connection you have been given by your supplier, connecting you to your account</h3>
			<p>To skip this, click 'Next'</p>
			<select id="api-choice" >
				<option value=0 selected >Choose</option>
				<option value="haveApi" >I already saved an API</option>
				<option value="saveApi" >I want to add API details</option>
			</select>

			<div class="hidden" id="have-api" > 
				<!-- allow search -->
				<input id="search-api" list="api-datalist" type="text" placeholder="type to search your APIs" /> 
				<p>Select the API you want, and click 'Next'.</p>
				<p>If you can't find one after all, select 'skip it all' from above</p>
			</div>

			<div class="hidden" id="save-api" > 
				<!-- APIs to link someone else's server to ours -->
				<legend>Description?</legend>
				<p>Include https:// </p>
				<input type="text" id="api-description" placeholder="eg ABC Telecom API" />
				
				<legend>Url?</legend>
				<p>Include https:// </p>
				<input type="url" id="api-url" placeholder="eg https://api.abc-telecom.net" />

				<legend>User name?</legend>
				<input type="text" id="api-user"  />

				<legend>Password?</legend>
				<input type="text" id="api-password" />

				<legend>Token?</legend>
				<input type="text" id="api-token" />

			</div>
			<div>
				<button class="prev-btn bb-btn  colour2 textcolour5" >Previous</button>
				<button class="next-btn bb-btn  colour2 textcolour5" >Next</button>
			</div>
		</div>

		<!-- accounts payable data -->
		<div class="hidden"  >
			<legend>Have you been given an account/customer number?</legend>
			<p>This might also be a loyalty card number</p>
			<input type="text" id="their-acc-number" placeholder="eg GRT 554 4534" />

			<legend>Bank account search needle?</legend> 
			<p>One or two words that appear on your bank statment</p>
			<input type="text" id="needle" placeholder="SkyPlus" />

			<legend>Do you want to replace those words?</legend> 
			<p>One or two words to replace the words on your bank statment</p>
			<input type="text" id="replace-needle" placeholder="SkyPlus" />
			
			<div>
				<button class="prev-btn bb-btn  colour2 textcolour5" >Previous</button>
				<button class="next-btn bb-btn  colour2 textcolour5"  >Next</button>
			</div>
		</div>

		<!-- contract choice -->
		<div class="hidden" >
			<h3>Do they provide you with services and a contract?</h3>
			<div>
			<button class="finish-btn bb-btn colour2 textcolour5" >No</button>
			<button class="next-btn bb-btn colour2 textcolour5" >Yes</button>
			<button class="prev-btn bb-btn colour2 textcolour5" >Previous</button>
			</div>
		</div>

		<!-- contract data -->
		<div class="hidden" >
			<legend>Contract description?</legend> 
			<p>Utility companies usually have a name for each contract, and keep changing the names</p>
			<input id="contract-description" type="text" placeholder="What your supplier calls it" />

			<legend>Contract start date?</legend> 
			<input id="contract-start" type="date"  />

			<legend >Contract length?</legend>
            <select id="num-of-monthly-payments" class="bb-select" >
			  <option value=0 selected >Choose</option> 		
              <option value="null" >Open ended (rolling)</option>           
              <option value="3" >3 months</option>
              <option value="6" >6 months</option>
              <option value="12" >12 months</option>
              <option value="18" >18 months</option>
              <option value="24" >24 months</option>
              <option value="36" >36 months</option>
            </select>
			<div>
			<button class="prev-btn bb-btn  colour2 textcolour5" >Previous</button>
			<button class="next-btn bb-btn  colour2 textcolour5" >Next</button>
			</div>

		</div>

		<!-- tariff data -->
		<div class="hidden" >
			<legend>Which bank account is it matched to?</legend> 
			<select id="bank-select" class="bb-select" ></select>

			<legend>How much is your monthly payment?</legend> 
			<p>How much do you pay by Direct Debit or Standing Order, or Smart Contract?</p>
			<input id="monthly-charge" type="number" step=any min="0" class="bb-input" />

			<legend>Does the contract need to measure anything?</legend> 
			<select id="usage-units" class="bb-select">
              <option value="0" selected >Choose</option> 
              <option value="none">No</option> 
              <option value="KWh">Kilowatt hours of electricity</option>
              <option value="m3">Cubic meters of gas or water</option>
              <option value="mB">Megabytes of mobile or broadband data</option>
              <option value="minutes">Minutes of telephone calls</option>
            </select>

			
              <legend>Daily standing charge?</legend>
              <p>Utilities typically have a daily standing charge. In <b>pence or cents</b>. Exclude local taxes (VAT)</p>
              <input id="daily-charge" type="number" step="0.01" min="0" class="bb-input">

              <legend>Charge for each unit?</legend>
              <p>In pence or cents, for example 14.65. Exclude local taxes (VAT)</p>
              <input id="usage-rate" type="number" step="0.01" min="0" class="bb-input">

              <legend>Tax rate?</legend>
              <p>% in whole numbers, for example 20. Nb Energy may be 5% in UK</p>
              <input id="tax-rate" type="number" min="0" max="100" step="1"  class="bb-input">
    	    
			<div>
			<button class="prev-btn bb-btn  colour2 textcolour5" >Previous</button>
			<button class="finish-btn bb-btn colour2 textcolour5" >Finish</button>
			</div>

		</div>

	</div>

	<!-- snackbar 
	<div id="snackbar"></div>-->
	<!-- people datalist -->
	<datalist id="people-datalist"></datalist>
	<!-- password datalist -->
	<datalist id="password-datalist"></datalist>
	<!-- api datalist -->
	<datalist id="api-datalist"></datalist>
	
</section>
<script src="common.js"></script>
<script src="suppliers-add.js"></script>