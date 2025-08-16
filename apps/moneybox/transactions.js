/*
    transactions.js
*/
const homebooksEP 	= "/apps/homebooks/homebooks-ep.php"
const sharingEP 		= "/sharing/sharing-ep.php"
const passwordsEP 	= "/apps/passwords/passwords-ep.php"; //for protected websites, eg supplier website login creds
const peopleEP 		  = "/apps/people/people-ep.php"
const apiEP         = "/apps/apis/api-ep.php"

var transactionObj = {}
var bankLines = {}
var expenseLines = {}

window.addEventListener('load', async e => {

    //set the tab title
    document.title = "Transactions"

	//get the account sets, we need them on almost every page
	await getSets();

    //get url data
    var params = new URLSearchParams( window.location.search )
    transactionObj.setID = params.get('setID');
    transactionObj.accountID = params.get('accountID');
    transactionObj.description = params.get('description');
    var suppliers = await getSuppliers(transactionObj.setID);
    document.querySelector('#supplier-select').innerHTML = suppliers;
    var bankAccounts = await getBankAccounts(transactionObj.setID);
    document.querySelector('#bankAccount-select').innerHTML = bankAccounts;

});
