//suppliers-list.js
var expensesArr = []
var bankAccountsArr =[]

//select change 
document.addEventListener('change', async e => {
    if( e.target.id == 'expense-select' ) {
      //user choose an expense line, get related suppliers
      var obj = new Object();
      obj.command = "get-accounts-payable-by-expense-line";
      obj.expenseAccountID = e.target.value;
      const json = await sendFormData( homebooksEP, obj );
      if( json.errors == 'none' ) {
        console.log(json.data);
        document.querySelector('#supplier-select').innerHTML= json.data.map(writeAccountOptions);
      }
    }
    //we are selecting a set of accounts
      if( e.target.id == 'set-select' ) {
  
          //save the set id to accountObj
          accountObj.setID = e.target.value;
      
          if(document.querySelector('#expense-select')) {
        await getExpenses(); //setID ?
      }
          if(document.querySelector('#income-select')) {
        await getIncome(); // setID ?
      }
          if(document.querySelector('#receivable-select')) {
        await getAccountsReceivable( accountObj.setID );
      }
          if(document.querySelector('#supplier-select')) {
        //await getSuppliers(accountObj.setID);
      }
          if(document.querySelector('#bank-select') ) {
        await getBankAccounts(accountObj.setID);
          }
          if(document.querySelector('#bank-names-select')) {
        await getBanks();
      }
          if(document.querySelector('#debit-select')) {
        //fetch BS bank accounts WHAT DOES THIS DEPEND ON ??
        //fixme THIS NEEDS SORTING
      }
      //FIXME I think there is also a credit-select which goes with the above debit select
          if(document.querySelector('#card-select')) {
        await getCreditCards();
      }
          if( document.querySelector('#inventory-select') ) {
        var lines = await getInventoryLines(accountObj.setID);
              document.querySelector('#inventory-select').innerHTML = lines;
          }
      if( document.querySelector('#payable-template-select') ) {
              let lines = await getAccountsPayableTemplates(accountObj.setID);
              document.querySelector('#payable-template-select').innerHTML = lines;
      }
      if( document.querySelector('#receivable-template-select') ) {
        var lines = await getAccountsReceivableTemplates(accountObj.setID);
              document.querySelector('#receivable-template-select').innerHTML = lines;
      }
    }
    
    //choose how to handle expense account matching to acc payable
    if( e.target.id == 'expense-account-choice' ) {
      if( e.target.value =='retailer' ) {
        //show a people db search input
        document.querySelector('#no-expense-line').classList.remove('hidden');
        document.querySelector('#got-expense-line').classList.add('hidden');
      }
      if( e.target.value == 'notRetailer' ) {
        //show inputs for new contact details
        document.querySelector('#no-expense-line').classList.add('hidden');
        document.querySelector('#got-expense-line').classList.remove('hidden');
      }
    }

    //we are selecting suppliers for a given BS line
    if( e.target.id == 'payable-template-select' ) {
      var obj = new Object();
      obj.command = 'get-accounts-payable-by-line';
      obj.setID = accountObj.setID;
      obj.templateID = e.target.value;
      const json = await sendFormData( homebooksEP, obj );
      console.debug('got somE accounts payable data ', json.data );
      if(json.data.length > 0 ) {
        //write some spans into items-container
        document.querySelector('#items-container').innerHTML = json.data.map( writePayableSpan ).join('\n');
      } else {
        //report no items found
        document.querySelector('#items-container').innerHTML = `<span>Nothing found</span>`;
      }
    }
  
});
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
//clicks
document.addEventListener('click', async e => {
    //show modal button
	if(e.target.classList.contains('openModalBtn')) {
      //list accounts payable
      
        //we are listing suppliers and user wants details of the selected supplier account payable
        var obj = new Object();
        obj.command = 'get-account-payable-by-id';
        //get the data from the previous elem
        obj.accountID = e.target.previousElementSibling.dataset.accountid;
        console.debug("sending this data ", obj )
        const json = await sendFormData( homebooksEP, obj );
        if( json.errors == 'none' ){
          console.log('got some data')
          console.log(json.data[0])
          //open modal, with contract and tariff data, save all the IDs to accountObj global, just in case...
          document.querySelector('#modal-container').innerHTML = createPayableModal( json.data[0] );
          //write the select lists
          //expenses, get data and write to expenses-select
          if( expensesArr.length == 0 ) {
            expensesArr = await getExpenses();
          }
          htmlStr = expensesArr.map( writeOptions ).join('\n'); 
          document.querySelector('#expense-select').innerHTML += htmlStr;
          //set the selected value
          document.querySelector('#expense-select').value = accountObj.expenseAccountID;

          if( bankAccountsArr.length == 0 ) {
            bankAccountsArr = await getBankAccounts();
          }
          htmlStr = bankAccountsArr.map( writeOptions ).join('\n'); 
          document.querySelector('#bank-select').innerHTML += htmlStr; 
 
          //set the selected value, which may be null
          if( accountObj.bankAccountID == 'null' ) {
            document.querySelector('#bank-select').value = 0;
          } 
          else {
            document.querySelector('#bank-select').value = accountObj.bankAccountID; //
          }
          //set the contrat display
          console.debug("HANDLING contract id, this account payable, contractID IS ", json.data[0].contractID)
          if( accountObj.contractID === null ) {
            document.querySelector('#no-contract-fieldset').classList.remove('hidden');
            //add click handler to show contract inputs
            document.querySelector('#show-edit-contract-btn').addEventListener('click', function() {
              document.querySelector('#contract-fieldset').classList.remove('hidden');
              document.querySelector('#no-contract-fieldset').classList.add('hidden');
            }) ;
          } else {
            document.querySelector('#contract-fieldset').classList.remove('hidden');
          }
          //set the tariff units if there is any
          document.querySelector('#usage-units').value = accountObj.usageUnits;
          //set the contract length
          document.querySelector('#num-of-monthly-payments').value = accountObj.numOfMnthlyPayments;
  
          //show or hide people lookup
          console.debug("handling people linkage, personID is  ", json.data[0].personID)
          if( accountObj.personID === null ) {
            document.querySelector('#search-people').classList.remove('hidden');
          } else {
            document.querySelector('#existing-contact-notice').classList.remove('hidden');
          }
          //show or hide password lookup
          console.debug( "handling password linkage, passwordID is ", json.data[0].passwordID)
          if( accountObj.passwordID === null ) {
            document.querySelector('#search-passwords').classList.remove('hidden');
          } else {
            document.querySelector('#existing-password-notice').classList.remove('hidden');
          }
        }
  }
   //update supplier
  if( e.target.id == 'update-payable'  ) {
    var obj = new Object();
    obj.command = 'update-accounts-payable';
    obj.supplierID = accountObj.supplierID;
    obj.theirAccNumber = document.querySelector('#their-acc-number').value;
    obj.expenseAccountID = document.querySelector('#expense-select').value;
    obj.needle = document.querySelector('#needle').value;
    obj.replaceNeedle = document.querySelector('#replace-needle').value;
    //the contract
    obj.contractID = accountObj.contractID;
    obj.description = document.querySelector('#description').value;
    obj.bankAccountID = document.querySelector('#bank-select').value;
    obj.contractStart = document.querySelector('#contract-start').value;
    obj.numOfMnthlyPayments = document.querySelector('#num-of-monthly-payments').value;
    obj.firstPayment = document.querySelector('#first-payment').value;

    //the tariff
    obj.tariffID = accountObj.tariffID;
    obj.monthlyCharge = document.querySelector('#monthly-charge').value;
    obj.dailyCharge = document.querySelector('#daily-charge').value; //standing daily charge
    obj.usageRate = document.querySelector('#usage-rate').value;
    obj.usageUnits = document.querySelector('#usage-units').value;
    obj.taxRate = document.querySelector('#tax-rate').value;

    console.debug('you want to update, that is good')
    console.debug(obj)
    const json = await sendFormData( homebooksEP, obj );
    if( json.errors == 'none' ) {
      //close modal
      document.querySelector('#modal-container').innerHTML = ''; //nb there is function for this
      //show a snackbar
      showSnackBar('Updated', 3);
    } else {
      console.error('fucked up')
      console.error(json.errors)
    }
  }
});
function writePayableSpan( data ) {
  return `<span data-accountid="${data.accountID}" >${data.accountName}</span><button class="openModalBtn" >...</button>`
}
function createPayableModal( data ) {
  //save some data to obj
  accountObj.accountID = data.accountID;
  accountObj.bankAccountID = data.bankAccountID;
  accountObj.expenseAccountID = data.expenseAccountID;
  accountObj.supplierID = data.supplierID;
  accountObj.contractID = data.contractID;
  accountObj.tariffID = data.tariffID;
  accountObj.passwordID = data.passwordID;
  accountObj.personID = data.personID;
  accountObj.usageUnits = data.usageUnits;
  accountObj.numOfMnthlyPayments = data.numOfMnthlyPayments;

  return `
    <div class="bb-modal-container test" >
      <div class="bb-modal-content">
      
        <!-- buttons  -->
        <div id="buttons" >
          <button id="update-payable" class="bb-btn colour1 textcolour5" >Change</button>
          <button class="closeModalBtn" >&times;</button>
        </div>
        
        <h2>The company/person</h2>
        <fieldset>
          <label class="bb-label block" >Their account reference (Your customer number)</label>
          <input id="their-acc-number" type="text" class="bb-input" value="${data.theirAccNumber}" />

          <!-- handle people linkage here -->
          <label class="bb-label block" >Link to existing contact</label>
          <input id="search-people" list="people-datalist" type="text" class="bb-input hidden" placeholder="type to search" />
          <p id="existing-contact-notice" class="hidden" >There is contact data for this supplier</p>

          <!-- handle protected website linkage here -->
          <label class="bb-label block" >Link to existing website password?</label>
          <input id="search-passwords" list="password-datalist" type="text" class="bb-input hidden" placeholder="type to search" />
          <p id="existing-password-notice" class="hidden" > There is a password for this supplier</p>

          <label class="bb-label block" >Expense line</label>
          <select id="expense-select" class="bb-select" >
          <option selected value="0" >Choose</option>
          </select>

          <label class="bb-label block" >Needle</label>
          <p>One word to find it in your bank statement</p>
          <input id="needle" type="text" class="bb-input" value="${data.needle}" />

          <label class="bb-label block" >Replace needle with what?</label>
          <p>Replace the words in your bank account with these words</p>
          <input id="replace-needle" type="text" class="bb-input" value="${data.replaceNeedle}" /> 
        </fieldset>

        <h2>The contract</h2>
        <fieldset id="no-contract-fieldset" class="hidden">
          <p>There is no contract for this person you regularly pay</p>
          <button id="show-edit-contract-btn" class="bb-btn colour4 textcolour5" >Add</button>
        </fieldset>

        <fieldset id="contract-fieldset" class="hidden" >
    
            <label class="bb-label block" >Contract description</label>
            <input id="description" type="text" class="bb-input" value="${data.description}" />

            <label class="bb-label block" >Bank account</label>
            <select id="bank-select" class="bb-select" >
              <option selected value="0" >Choose</option>
            </select>

            <label class="bb-label block" >Contract start</label>
            <input type="date" id="contract-start" value="${data.contractStart}" />

            <label class="bb-label block" >Contract length</label>
            <select id="num-of-monthly-payments" class="bb-select" >
              <option value="null" >Open ended (rolling)</option>           
              <option value="3" >3 months</option>
              <option value="6" >6 months</option>
              <option value="12" >12 months</option>
              <option value="18" >18 months</option>
              <option value="24" >24 months</option>
              <option value="36" >36 months</option>
            </select>

            <label class="bb-label block" >First payment</label>
            <input id="first-payment" type="date" value="${data.firstPayment}" />


          <h2>The tariff</h2>
            
              <label class="bb-label block" >Monthly fixed charge?</label>
                <p>[explanation]</p>
                <input id="monthly-charge" type="number" step="0.01" min="0" value="${data.monthlyCharge}" class="bb-input" />
              <label class="bb-label block" >Daily fixed charge?</label>
                <p>Utilities typically have a daily standing charge. In pence or cents. Exclude local taxes (VAT)</p>
                <input id="daily-charge" type="number" step="0.01" min="0" value="${data.dailyCharge}" class="bb-input" />

                <label class="bb-label block" >What units are you charged for?</label>
                <select id="usage-units" class="bb-select" >
                  <option  selected >Choose</option> 
                  <option value='none' >No units charged</option> 
                  <option value="KWh" >Kilowatt hours (electric)</option>
                  <option value="m3" >Cubic meters of gas/water</option>
                  <option value="mB" >Megabytes of data (broadband/mobile)</option>
                  <option value="minutes" >Minutes of telephone calls</option>
              </select>

              <label class="bb-label block" >Charge for each unit?</label>
                <p>In pence or cents, for example 14.65. Exclude local taxes (eg VAT)</p>
                <input id="usage-rate" type="number" step="0.01" min="0" value="${data.usageRate}" class="bb-input" />

              <label class="bb-label block" >Tax rate?</label>
                <p>% in whole numbers, for example 20 for 20%. Nb Energy may be 5% in UK</p>
                <input id="tax-rate" type="number" min="0" max="100" step="1" value="${data.taxRate}" class="bb-input" />
          
          </fieldset>
        </div>    
    </div>`

}
function writeOptions( data ) {
  return `<option value="${data.accountID}" >${data.accountName}</option>`;
}
