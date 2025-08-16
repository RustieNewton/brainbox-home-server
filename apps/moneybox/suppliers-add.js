

var accountObj = {}
var modalObj = {} //general purpose object when opening a modal
var bankLines = {}
var expenseLines = {}
var params = {}

//init on load
window.addEventListener('DOMContentLoaded', async () => {

    console.info("running initDevice()");
    await initDevice(); // hs.js
    //serverObj created above
    if( serverObj.timeRemaining > 0 ) {
      //do some basic setup for UI
      console.info("you are signed in, running initApp()");
      await initApp();
    } 
    else {
      showSnackBar("You are signed out",3);
      console.info("you are signed out");
      displaySignedOut(); // in hs.js
    }
  });
  
//select change 
document.addEventListener('change', async e => {

    if( e.target.id == 'contacts-choice' ) {
        if( e.target.value == 'haveContact'){
            document.querySelector('#have-contact').classList.remove('hidden')
            document.querySelector('#save-contact').classList.add('hidden')
        } else if ( e.target.value == 'saveContact'){
            document.querySelector('#have-contact').classList.add('hidden')
            document.querySelector('#save-contact').classList.remove('hidden')
        } else {
            //hide both
            document.querySelector('#have-contact').classList.add('hidden')
            document.querySelector('#save-contact').classList.add('hidden')
        }
    }
    if( e.target.id == 'login-choice' ) {
        if( e.target.value == 'haveLogin'){
            document.querySelector('#have-login').classList.remove('hidden');
            document.querySelector('#save-login').classList.add('hidden');
        } else if ( e.target.value == 'saveLogin'){
            document.querySelector('#have-login').classList.add('hidden');
            document.querySelector('#save-login').classList.remove('hidden');
        } else {
            //hide both
            document.querySelector('#have-login').classList.add('hidden')
            document.querySelector('#save-login').classList.add('hidden')
        }
    }
    if( e.target.id == 'api-choice' ) {
        if( e.target.value == 'haveApi'){
            document.querySelector('#have-api').classList.remove('hidden')
            document.querySelector('#save-api').classList.add('hidden')
        } else if ( e.target.value == 'saveApi'){
            document.querySelector('#have-api').classList.add('hidden')
            document.querySelector('#save-api').classList.remove('hidden')
        } else {
            //hide both
            document.querySelector('#have-api').classList.add('hidden')
            document.querySelector('#save-api').classList.add('hidden')
        }
    }
    
});
//clicks
document.addEventListener('click', async e => {

    if( e.target.classList.contains('finish-btn') ) {
        //add command
        accountObj.command = "add-account-payable"
        
        //account data
        accountObj.templateID = document.querySelector('#payable-template-select').value; 
        accountObj.accountName = document.querySelector('#account-name').value;
        //accounts payable tb data
        accountObj.theirAccNumber = document.querySelector('#their-acc-number').value;
        accountObj.needle = document.querySelector('#needle').value;
        accountObj.replaceNeedle = document.querySelector('#replace-needle').value;
        accountObj.expenseAccountID = document.querySelector('#expense-select').value;
        //contract data
        accountObj.bankAccountID = document.querySelector('#bank-select').value;
        accountObj.description = document.querySelector('#contract-description').value;
        accountObj.contractStart = document.querySelector('#contract-start').value;
        accountObj.numOfMnthlyPayments = document.querySelector('#num-of-monthly-payments').value;
        //tariff data
        accountObj.monthlyCharge = document.querySelector('#monthly-charge').value;
        accountObj.dailyCharge = document.querySelector('#daily-charge').value;
        accountObj.usageRate = document.querySelector('#usage-rate').value;
        accountObj.usageUnits = document.querySelector('#usage-units').value;
        accountObj.taxRate = document.querySelector('#tax-rate').value;
        //people contact data
        if( document.querySelector('#people-datalist').options.length > 0 ) {
            accountObj.personID = document.querySelector('#people-datalist').options[0].dataset.id;
        } 
        else {
            accountObj.personID = null;
        }
        //collect values in any event
        accountObj.Website = document.querySelector('#Website').value;
        accountObj.Address = document.querySelector('#Address').value;
        accountObj.Email = document.querySelector('#Email').value;
        accountObj.Telephone = document.querySelector('#Telephone').value;

        //supplier's protected website data
        if( document.querySelector('#password-datalist').options.length > 0 ) {
            accountObj.passwordID = document.querySelector('#password-datalist').options[0].dataset.id;
        } else {
            accountObj.passwordID = null;
        }
        accountObj.passwordUrl = document.querySelector('#password-url').value;
        accountObj.userName = document.querySelector('#password-username').value;
        accountObj.cryptoPass1 = document.querySelector('#password').value;
        accountObj.hint1 = document.querySelector('#password-hint').value;

        //API data        
        if( document.querySelector('#api-datalist').options.length > 0 ) {
            accountObj.apiID = document.querySelector('#api-datalist').options[0].dataset.id;     
        } else {
            accountObj.apiID = null;
        }
        accountObj.apiDescription = document.querySelector('#api-description').value;
        accountObj.apiUrl = document.querySelector('#api-url').value;
        accountObj.user = document.querySelector('#api-user').value;
        accountObj.password = document.querySelector('#api-password').value;
        accountObj.token = document.querySelector('#api-token').value;

        //if ok, show finish div
        console.log("data to send is ",accountObj );
        const json = await sendFormData( homebooksEP, accountObj );
        if( json.errors == 'none' ) {
            document.querySelector('#main').innerHTML = showFinish();

        } else {
            showSnackBar("Problem at mill", 3)
            console.error( json.errors );
        }
    
    }
});
//on edit account name input, bank acc needle and replace needle when account name is edited
document.querySelector('#account-name').addEventListener('keyup', e => {
    console.debug("updating needle as well")
    document.querySelector('#needle').value = e.target.value;
    document.querySelector('#replace-needle').value = e.target.value;
})

async function initApp() {
    createCSSlinks( cssUrl );
    document.title = "Add person I pay";
    await nextInit();
}
function showFinish() {
    return `<h2>You have finished</h2>
    <a href="/homebooksLanding.php" ><button class="bb-btn colour2 textcolour5" >Accounts</button></a>`
}
//on typing event search 
document.addEventListener('keyup', async e => {

	//follow typing in the search bar, use groceries example
    console.debug('key to use is  ', e.key );
    console.debug('the element value is ... ', e.target.value )
	//don't do owt if backspace = keyCode 8 , delete keyCode 46, space keyCode 32
	if( e.key == 'backspace' || e.key == 'delete' || e.key == ' ' ) return;

	// ignore typing in comments box, it has not value property
    if(!e.target.value) return;
    
    //search after every 2 letters entered, does not work with 4,6,8,10 length words becuase MATCH (col) AGAINST (query) works on whole words
    if( e.target.value.length > 3 &&  e.target.value.length < 20 && e.target.value.length % 2 ==0) {

        //add pages (add bank, add account payable )
        if( e.target.id == 'personName'|| e.target.id =='managerName' || e.target.id=='search-people' ) {
        console.debug('you need to search the people table, you are an efficient ant')
        await getDatalist( e.target.value, 'search-people', document.querySelector('#people-datalist'), peopleEP )
        }
        //accounts payable protected websites input
        if( e.target.id == 'passwordID' || e.target.id == 'search-passwords' ) {
        await getDatalist( e.target.value, 'search-passwords', document.querySelector('#password-datalist'), passwordsEP );
        }
        //add pages searching API
        if( e.target.id == 'search-api' ) {
        await getDatalist( e.target.value, 'search-api', document.querySelector('#api-datalist'), apiEP );
        }
    }
});