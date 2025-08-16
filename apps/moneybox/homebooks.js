/*
    homebooks.js
*/


//on typing event search 
document.addEventListener('keyup', async e => {

	//follow typing in the search bar, use groceries example
  console.debug('key to use is  ', e.key );
  console.debug('the element value is ... ', e.target.value )
	//don't do owt if backspace = keyCode 8 , delete keyCode 46, space keyCode 32
	if( e.key == 'backspace' || e.key == 'delete' || e.key == ' ' ) return;

	// ignore typing in comments box, it has not value property
	if(!e.target.value) return;
  
	/*if(document.querySelector('#items-container')) {
		//an items container means we can search transactions?
		if( document.querySelector('#set-select').value == false && document.querySelector('#set-select') ) { //nb == not ===
			//we have a set select and it is 0
			if(document.querySelector('#items-container').querySelectorAll('span').length == 0 ) {
				//write 1 warning message as user types
		      var span = document.createElement('span');
		      span.textContent = `You must select a set of accounts. Do not be alarmed.`
		      document.querySelector('#items-container').appendChild(span);  
		    }
		}
    return;
 	}*/
  
  //search str 3 or more letters and less than 10
  //search after every 2 letters entered, does not work with 4,6,8,10 length words becuase MATCH (col) AGAINST (query) works on whole words
  if( e.target.value.length > 3 &&  e.target.value.length < 20 && e.target.value.length % 2 ==0) {
      if( e.target.id == 'search-input' ) {
        if( window.location.pathname.match(/transactions-expenses/)) {
          console.debug('you want to search expense transactions, all is well');
          var obj = new Object();
          obj.command= 'search-transactions-by-header';
          obj.q = e.target.value;
          obj.setID = document.querySelector('#set-select').value;
          obj.header = 'expenses';
          var json = await sendFormData( homebooksEP, obj );
          if(json){
            console.log(json.data);
            if(json.data.length == 0 ) {
              document.querySelector('#items-container').innerHTML = `<span>Nothing found</span>`;
            } else {
              document.querySelector('#items-container').innerHTML = json.data.map( createItem ).join('\n');
            }
          } else {
            console.debug('error with data');
            console.debug(json);
          }
        }
        if( window.location.pathname.match(/transactions-income/)) {
          console.debug('you want to search expense transactions, all is well');
          var obj = new Object();
          obj.command= 'search-transactions-by-header';
          obj.q = e.target.value;
          obj.setID = document.querySelector('#set-select').value;
          obj.header = 'income';
          var json = await sendFormData( homebooksEP, obj );
          if(json){
            console.log(json.data);
            if(json.data.length == 0 ) {
              document.querySelector('#items-container').innerHTML = `<span>Nothing found</span>`;
            } else {
              document.querySelector('#items-container').innerHTML = json.data.map( createItem ).join('\n');
            }
          } else {
            console.debug('error with data');
            console.debug(json);
          }
        }
      }
  }
});

//select change 
document.addEventListener( 'change', async e => {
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
   
	//user wants transactions listed for selected expense line
  if( e.target.id == 'expense-select' && window.location.pathname.match(/transactions-expenses/) ) {
    console.debug('trying to get expense data')
    var obj = new Object();
    obj.command = "get-transactions-by-account";
    obj.accountID = e.target.value;
    const json = await sendFormData( homebooksEP, obj ); //function in hs.js
    console.debug('got some transaction expense data ', json.data );
    if( json.data.length > 0 ) {
      //write some spans into items-container
      document.querySelector('#items-container').innerHTML = json.data.map( createItem ).join('\n');
    } else {
      //report no items found
      document.querySelector('#items-container').innerHTML = `<span>Nothing found</span>`;
    }
  }
  //user wants transactions listed for selected income line
  if( e.target.id == 'income-select' && window.location.pathname.match(/transactions-income/) ) {
    console.debug('trying to get income transactions data')
    var obj = new Object();
    obj.command = "get-transactions-by-account";
    obj.accountID = e.target.value;
    const json = await sendFormData( homebooksEP, obj ); //function in hs.js
    console.debug('got some transaction income data ', json.data );
    if(json.data.length > 0 ) {
      //write some spans into items-container
      document.querySelector('#items-container').innerHTML = json.data.map( createItem ).join('\n');
    } else {
      //report no items found
      document.querySelector('#items-container').innerHTML = `<span>Nothing found</span>`;
    }
  }
	//we are selecting a supplier
	if( e.target.id == 'supplier-select' && window.location.pathname.match(/suppliers-transactions/)) {
	    //we want a function to fetch relevant transactions and display them in the right elem id=transactions-container
	    let transactions = await getTransactions()
	    document.querySelector('#transactions-container').innerHTML = transactions
	}
  //we are selecting suppliers for a given BS line, IN WHICH UI?? not for add page
  if( e.target.id == 'payable-template-select' && !document.location.pathname.match(/add/) ) {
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
//clicks
document.addEventListener('click', async e => {
  //mixed asset and expense tillrolls/ invoices
  if( e.target.id == 'add-asset-input' ) {
    //click the add asset btn
    var type = 'asset';
    createTxInput(type);
  }
  if( e.target.id == 'add-expense-input') {
    //click the add expense btn
    createTxInput(null);
  }
  //when delete-tx btn is clicked
  if( e.target.classList.contains('delete-tx') ) {
    //click to delete the tx inputs
    console.debug('trying to delete')
    e.target.parentNode.remove();  //is this ok?
  }
  //on submit of mixed asset and expense till roll
  if ( e.target.id == 'supplier-mixed-bank-payment' ) {

    //validate first, look for empty inputs
    if( !validateAccountSelectLists() ) {
      showSnackBar('You have missed something', 3 );
      return;
    }
    //collect all elem with class x, y and z into 4 node lists
    var ws = document.querySelectorAll('.w') //descriptions
    var xs = document.querySelectorAll('.x') //account or template id
    var ys = document.querySelectorAll('.y') // values
    //set the dest arr for input data
    var data = [];
    //loop the node lists of inputs and write it to data arr in the form data[i][description: string],['accountID': n],['value': n ]
    for( var i=0; i< ws.length; i++ ) {
      if(ws[i].dataset.id=='asset') {
        //inventory item
          data.push({description: ws[i].value, inventoryTemplateID: xs[i].value, expenseAccountID: 0, value: ys[i].value}); 
      } else {
        //expense item
          data.push({description: ws[i].value, inventoryTemplateID: 0, expenseAccountID: xs[i].value, value: ys[i].value}); 
      
      }
    }
    //print it out!
    console.log(data)
    
    //create an obj to send
    var obj = new Object();
    obj.data = data;
    obj.command = "add-multiple-tx";
    obj.setID = accountObj.setID;
    obj.supplierAccountID = document.querySelector('#supplier-select').value;
    obj.bankAccountID = document.querySelector('#bank-select').value;
    obj.date = document.querySelector('#date').value;
    obj.time =  document.querySelector('#time').value + ':00'; // add trailing seconds
    obj.method = document.querySelector('#method-select').value;
    //convert the obj to str to put in the body
    var jsonStr = JSON.stringify(obj)
    //set your fetch options
    var options = { method: "POST", headers: {'Content-Type': 'application/json', 'Custom-Ua':'BIGBOY' }, body: jsonStr };
    
    const send = await fetch( homebooksEP, options );
    if(send.errors == 'none' ) {
      //all good
      //snackbar
      //clear display
      //log to console
    }
  }
  //upload transactions
  if( e.target.id == 'import-transactions' ) {
    var obj = new Object();
    obj.command = "import-transactions";
    obj.setID = document.querySelector('#set-select').value;
    obj.bankAccountID = document.querySelector('#bank-select').value;
    obj.transactions = document.querySelector('#bankCsv').files[0]
    var json = await sendFormData( homebooksEP, obj );
    if( json.errors == 'none' ) {
      console.debug('got these duplicates');
      console.debug(json.duplicates);
    }

  }
	//adding a repeated payer
  if( e.target.id =='next-debtor-1') {
		//collect the data
		accountObj.setID = document.querySelector('#set-select').value;
		accountObj.templateID = document.querySelector('#receivable-template-select').value;
		accountObj.accountName = document.querySelector('#account-name').value;
		accountObj.command = "add-account";
		if(!accountObj.setID || !accountObj.templateID || !accountObj.accountName){
			showSnackBar('You have missed something', 3);
			return;
		}
		//ping the server with account data, get accountID back
		var json = await sendFormData( homebooksEP, accountObj ); //returns json as obj, or false
		//handle the response
		if(json) {
			if(json.errors == 'none' ){
				accountObj.accountID = json.accountID;
				//temp fix set these to null
				accountObj.passwordID = null;
				accountObj.personID = null;
				//remove properties we don't need, NB we need setID, for account select lists later
				delete accountObj.templateID;
				console.debug('the account object is now ', accountObj );
				//hide first input block, show second input block
				document.querySelector('#debtor-1').classList.add('hidden');
				document.querySelector('#debtor-4').classList.remove('hidden');
			} else {
				showSnackBar('cannot add account', 3 );
				console.debug(json)
			}
		} else {
			showSnackBar('cannot connect to server', 3);
		}
  }
  if( e.target.id =='next-debtor-2') {

		//PASSWORDS  add website authentication (for an employer or gove handouts )
		//collect the data
		accountObj.url = document.querySelector('#password-url').value;
		accountObj.userName = document.querySelector('#password-username').value;
		accountObj.cryptoPass1 = document.querySelector('#password').value;
		accountObj.hint1 = document.querySelector('#password-username').value;
		accountObj.apiUsername = document.querySelector('#api-username').value;
		accountObj.apiKey = document.querySelector('#api-key').value;
		accountObj.command = "add-password";
      //can't check for missing unless we have a 'skip' button, which we probably should
		//ping the server with account data, get accountID back
		var json = await sendFormData( passwordsEP, accountObj ); //returns json as obj, or false
		//handle the response
		if(json) {
			if(json.errors == 'none' ){
				accountObj.passwordID = json.passwordID;
				//remove properties we don't need, NB we need setID, for account select lists later
        delete accountObj.url;
        delete accountObj.userName;
        delete accountObj.cryptoPass1;
        delete accountObj.hint1;
        delete accountObj.apiUsername;
        delete accountObj.apiKey;
        delete accountObj.command;
        console.debug('the account object is now ', accountObj );
        
				//hide first input block, show second input block
				document.querySelector('#debtor-2').classList.add('hidden');
				document.querySelector('#debtor-3').classList.remove('hidden');
			} else {
				showSnackBar('cannot add password', 3 );
				console.debug(json)
			}
		} else {
			showSnackBar('cannot connect to server', 3);
		}

		
  }
  if( e.target.id =='next-debtor-3') {
    //todo fetch any value from search input
    //keep the value but and skip to the next input page, i don't think we need to send it to the server yet

    //if no value in the datalist ...
    //add a contact to people tb
    accountObj.personName = accountObj.accountName;
    accountObj.relationshipName = 'Account payable'; // TODO this isn't right NEED TO HANDLE THIS at endpoint, it expects id not name
    accountObj.url = document.querySelector('#debtor-url').value;
    accountObj.address = document.querySelector('#debtor-address').value;
    accountObj.email = document.querySelector('#debtor-email').value;
    accountObj.telephone = document.querySelector('#debtor-telephone').value;
    accountObj.command = "add-person";
		//ping the server with account data, get accountID back
		var json = await sendFormData( peopleEP, accountObj ); //returns json as obj, or false
		//handle the response
		if(json) {
			if(json.errors == 'none' ){
				accountObj.personID = json.personID;
				//remove properties we don't need, NB we need setID, for account select lists later
        delete accountObj.url;
        delete accountObj.address;
        delete accountObj.email;
        delete accountObj.telephone;
        delete accountObj.command;
        console.debug('the account object is now ', accountObj );
				//hide first input block, show second input block
				document.querySelector('#debtor-3').classList.add('hidden');
				document.querySelector('#debtor-4').classList.remove('hidden');
			} else {
				showSnackBar('cannot add contact data', 3 );
				console.debug(json)
			}
		} else {
			showSnackBar('cannot connect to server', 3);
		}
  }
  if( e.target.id =='next-debtor-4') {
    //add account receivable table data
    //nb we already have accountID,passwordID, personID
    accountObj.needle = document.querySelector('#needle').value;
    accountObj.replaceNeedle = document.querySelector('#replace-needle').value;
    accountObj.theirAccNumber = document.querySelector('#their-acc-number').value;
    accountObj.incomeAccountID = document.querySelector('#income-select').value;
    accountObj.command = "add-account-receivable";
    //ping the server with account data, get accountID back
		var json = await sendFormData( homebooksEP, accountObj ); //returns json as obj, or false
		//handle the response
		if(json) {
			if(json.errors == 'none' ){
				accountObj.debtorID = json.debtorID;
				delete accountObj.needle;
				delete accountObj.replaceNeedle;
				delete accountObj.theirAccNumber;
				delete accountObj.incomeAccountID;
				delete accountObj.passwordID;
				delete accountObj.personID;
				//leaving accountID alone, don't knw why
				//hide first input block, show second input block
				document.querySelector('#debtor-4').classList.add('hidden');
				document.querySelector('#debtor-5').classList.remove('hidden');
			} else {
				showSnackBar('cannot add account receivable data', 3 );
				console.debug(json)
			}
		} else {
			showSnackBar('cannot connect to server', 3);
		}    
  }
  if( e.target.id =='next-debtor-5') {
    //add contract data
    //collect data
    accountObj.bankAccountID = document.querySelector('#bank-select').value;
    accountObj.description = document.querySelector('#description').value;
    accountObj.dtstart = document.querySelector('#start').value;
    accountObj.dtend = document.querySelector('#end').value;
    accountObj.paymentDate = document.querySelector('#payment-date').value;
    accountObj.command ="add-contract-receivable";
		//ping the server with account data, get accountID back
		var json = await sendFormData( peopleEP, accountObj ); //returns json as obj, or false
		//handle the response
		if(json) {
			if(json.errors == 'none' ){
				accountObj.contractID = json.contractID;
				//remove properties we don't need, NB we need setID, for account select lists later
        delete accountObj.bankAccountID;
        delete accountObj.description;
        delete accountObj.dtstart;
        delete accountObj.dtend;
        delete accountObj.paymentDate;
        delete accountObj.command;
        console.debug('the account object is now ', accountObj );
				//hide first input block, show second input block
				document.querySelector('#debtor-5').classList.add('hidden');
				document.querySelector('#debtor-6').classList.remove('hidden');
			} else {
				showSnackBar('cannot add contact data', 3 );
				console.debug(json)
			}
		} else {
			showSnackBar('cannot connect to server', 3);
		}
  }
  if( e.target.id =='next-debtor-6' ) {
    //add contract tariff data
    accountObj.monthlyCharge = document.querySelector('#monthly-charge').value;
    accountObj.command ="add-tariff-receivable";
		//ping the server with account data, get accountID back
		var json = await sendFormData( homebooksEP, accountObj ); //returns json as obj, or false
		//handle the response
		if(json) {
			if(json.errors == 'none' ){
				accountObj.tariffID = json.tariffID;
				//hide first input block, show second input block
				document.querySelector('#debtor-6').classList.add('hidden');
				document.querySelector('#debtor-finish').classList.remove('hidden');
			} else {
				showSnackBar('cannot add contact data', 3 );
				console.debug(json)
			}
		} else {
			showSnackBar('cannot connect to server', 3);
		}
  }
	
  //show modal button
	if(e.target.classList.contains('openModalBtn')) {

    //the id we want may have 2 or more names
    if(e.target.previousElementSibling.dataset.transactionid) {
      modalObj.transactionID = e.target.previousElementSibling.dataset.transactionid;
    }
    //expense transaction modal
    if( window.location.pathname.match(/transactions-expenses/) ) {
      console.debug('you want to open a modal in the expenses transactions page, woopee!' );
      var obj = new Object();
      obj.command = "get-transaction-by-id";
      obj.transactionID = modalObj.transactionID;
      console.debug('got this data for the server ', obj );
      var json = await sendFormData( homebooksEP, obj );
      console.debug('got this data from the server ', json.data );
      document.querySelector('#modal-container').innerHTML = createListModal( json.data[0] );
      document.querySelector('#method').value = json.data[0].method;
      //copy expense accounts to the select list
      var fromSelectOptions = document.querySelectorAll('#expense-select option');
      var toSelect = document.querySelector('#debitAccountID');
      for( var i=0; i<fromSelectOptions.length; i++ ) {
        var option = fromSelectOptions[i].cloneNode(true); //NB cloneNode is nec
        toSelect.appendChild( option );
      }
      //set the account name in the expense acc select list
      document.querySelector('#debitAccountID').value = json.data[0].debitAccountID;
    }
    //income transaction modal
    if( window.location.pathname.match(/transactions-income/) ) {
      console.debug('you want to open a modal in the income transactions page, woopee!' );
      var obj = new Object();
      obj.command = "get-transaction-by-id";
      obj.transactionID = e.target.previousElementSibling.dataset.transactionid;
      console.debug('got this data for the server ', obj );
      var json = await sendFormData( homebooksEP, obj );
      console.debug('got this data from the server ', json.data );
      document.querySelector('#modal-container').innerHTML = createListModal( json.data[0] );
      document.querySelector('#method').value = json.data[0].method;
      //copy expense accounts to the select list
      var fromSelectOptions = document.querySelectorAll('#income-select option');
      var toSelect = document.querySelector('#creditAccountID');
      for( var i=0; i<fromSelectOptions.length; i++ ) {
        var option = fromSelectOptions[i].cloneNode(true); //NB cloneNode is nec
        toSelect.appendChild( option );
      }
      //set the account name in the expense acc select list
      document.querySelector('#creditAccountID').value = json.data[0].creditAccountID;
    }

  }
  //close modal
  if( e.target.classList.contains('closeModalBtn')) {
    closeModal();
  }
  //edit-person-link clicked
  if( e.target.id =='edit-person-link') {
    //open a new page
    document.location = `/apps/people/peopleApp.php?personID=${supplierData.personID}`;
  }
  //update a transaction
  if( e.target.id == 'update-transaction' ) {
    var obj = new Object();
    obj.command = "update-transaction";
    obj.description = document.querySelector('#description').value;
    obj.comment = cleanContentEditableText( document.querySelector('#comment').innerHTML ); //in hs.js
    obj.method = document.querySelector('#method').value;
    obj.debitAccountID = document.querySelector('#debitAccountID').value;
    obj.transactionID = modalObj.transactionID; //created when modal was opened
    //ping the server with person data, get personID back
		var json = await sendFormData( homebooksEP, obj ); //returns json as obj, or false
		//handle the response
		if(json) {
			if(json.errors == 'none' ){
        console.debug('you updated the transaction');
        //clear the modal
        document.querySelector('#modal-container').innerHTML='';
        //reset the modal obj
        modalObj ={};    
        showSnackBar('Transaction updated. Fuck me you are terrific');
      } else {
				showSnackBar('cannot add contact data', 3 );
				console.debug(json)
			}
		} else {
			showSnackBar('cannot connect to server', 3);
		}
  }
 
  //add asset page, with 'add data' button
  if( e.target.id =='add-data') {

    //create a parent, it help to capture data from siblings when buttons are clicked
    let parent = document.createElement('div')
    parent.classList.add('asset-data')
    document.querySelector('#deidre').appendChild(parent)

    let key = document.createElement('select')
    key.classList.add('w3-select')
    key.classList.add('label-select')

    //get the labels options
    var labelsOptionList = labelsObj.map( writeLabelOptions ).join('\n')   // function just below in this 'if' block
    key.innerHTML = labelsOptionList
    //add select list in
    parent.appendChild(key)

    let val = document.createElement('input')
    val.type = 'text'
    val.placeholder = 'type value here'
    val.classList.add('bb-input')
    val.classList.add('addressInput')
    parent.appendChild(val)

    //add confirm and delete btns for new data
    let deleteBtn = document.createElement('button')
    deleteBtn.classList.add('w3-btn', 'w3-round-large', 'colour7', 'textcolour5', 'removeDataBtn' )
    deleteBtn.style.padding = '10px'
    deleteBtn.style.margin = '5px'
    deleteBtn.textContent = 'Remove'
    deleteBtn.style.maxWidth = "70px"
    parent.appendChild(deleteBtn)

    //scroll to the select list for the new data
    key.scrollIntoView()
    //
    function writeLabelOptions( data ) {
	return `<option value="${data.label}" >${data.label}</option>`
    }
  }
  //add asset page, remove a newly added data item
  if( e.target.classList.contains( 'removeDataBtn' ) ) {
      console.debug('trying to delete new addr data')
      //get parent node, then querySelector(input).value
      let parent = e.target.parentNode
      //delete the parentNode
      parent.remove()
  }
  //add a new set of accounts
  if( e.target.id == 'add-set' ) {
      if(document.querySelector('#scheme-select').value == 'Choose') {
	      alert('you must select a scheme of accounts')
	      return
      }
      accountObj.schemeID = document.querySelector('#scheme-select').value
      accountObj.setName = document.querySelector('#set-name').value
      accountObj.companyID = document.querySelector('#company-select').value
      accountObj.yearEnd = document.querySelector('#year-end').value
      accountObj.groupID = document.querySelector('#group-select').value
      accountObj.groupPermissions = document.querySelector('#permissions-select').value
      accountObj.currencyID = document.querySelector('#currency-select').value

      formData = new FormData()
      objectToFormData( formData, accountObj )
      formData.append( "command", "add-set")  
	//INSERT INTO accounts.sets (schemeID,setName,companyID,yearEnd,serveruserID,groupID,groupPermissions,currencyID) VALUES (?,?,?,?,?,?)
      console.debug('collected this data ',accountObj)
      const res = await fetch(homebooksEP, {
         method: "POST",
         body: formData
      });
      if(res.ok) {
        const json = await res.json();
        if( json.errors == 'none' ) { 
            showSnackBar("New set of accounts created", 3 )
            //reset the input
            document.querySelector('#main').innerHTML = showFinish()

        } else {
            showSnackBar("Error, account not created for new asset", 3 )
        }  
      } else {
        showSnackBar("did not get a reply from the server")
        console.debug( res )
      }
      function showFinish() {
	return `
	<div>New set of accounts created</div>
	<a href="/homebooksLanding.php" ><button >Finish</button></a>
	`
      }
  }
  //add saver account
  if( e.target.id == 'add-saver-account' ) {
    if(document.querySelector('#set-select').value == 'Choose') {
      alert('you must select a set of accounts')
      document.querySelector('#set-select').style == "border: 2px solid red"
      return
    }
    if(document.querySelector('#tax-select').value == '') {
      alert('how is the tax paid, net or gross')
      document.querySelector('#tax-select').style == "border: 2px solid red"
      return
    }
    //TODO validate the savinings rate

    //data for new account creation
    accountObj.setID = document.querySelector('#set-select').value
    //templateID, we have already saved, after set was selected
    accountObj.myAccountName = document.querySelector('#product-name').value

    //data for savings tb
    if( document.querySelector('#people-datalist').options.length > 0 ) {
      accountObj.personID = document.querySelector('#people-datalist').options[0].dataset.id
    }
    if( document.querySelector('#password-datalist').options.length > 0 ) {
      accountObj.passwordID = document.querySelector('#password-datalist').options[0].dataset.id
    }
    accountObj.theirAccountName = document.querySelector('#their-account-name').value
    accountObj.theirAccNumber = document.querySelector('#their-account-number').value
    accountObj.sortCode = document.querySelector('#sort-code').value
    accountObj.productName = document.querySelector('#product-name').value
    accountObj.apiKey = document.querySelector('#api-key').value
    accountObj.savingsRate = document.querySelector('#savings-rate').value
    accountObj.paymentDate = document.querySelector('#payment-date').value
    accountObj.taxBasis = document.querySelector('#tax-select').value
    accountObj.needle = document.querySelector('#needle').value

    formData = new FormData()
    objectToFormData( formData, accountObj )
    formData.append( "command", "add-saver")
    console.debug('collected this data ',accountObj)
    const res = await fetch(homebooksEP, {
       method: "POST",
       body: formData
    });
    if(res.ok) {
      let t = res.clone()
      const json = await res.json();
      if( json.errors == 'none' ) { 
          showSnackBar("Saver account created", 3 )
          //reset the input
          document.querySelector('#main').innerHTML = addTransactionFinish('Finished')
      } else {
          showSnackBar("Error, account not created for new asset", 3 )
      }  
    } else {
      showSnackBar("did not get a reply from the server")
      console.debug( res )
    }
  }
  //add bank
  if( e.target.id == 'add-bank' ) {
      accountObj.iban = document.querySelector('#iban').value
      accountObj.swift = document.querySelector('#swift').value
      //make sure we have a value, else it will be undefined if no person id or password id
      //we may have found a person in people tb
      if( !accountObj.personID ) {
        accountObj.bankName = document.querySelector('#personID').value;
      }
      if( !accountObj.managerID ) {
        accountObj.managerName = document.querySelector('#managerID').value;
      }
      formData = new FormData()
      objectToFormData( formData, accountObj )
      formData.append( "command", "add-bank")
      console.debug('collected this data ',accountObj)
      const res = await fetch(homebooksEP, {
         method: "POST",
         body: formData
      });
      if(res.ok) {
        let t = res.clone()
        const json = await res.json();
        if( json.errors == 'none' ) { 
            showSnackBar("New bank created, if only it was that easy.", 3 )
            console.log('the new row has id ', json.bankID )
            //reset the input
            document.querySelector('#main').innerHTML = addTransactionFinish('Finished')
        } else {
            showSnackBar("Error, account not created for new asset", 3 )
        }  
      } else {
        showSnackBar("did not get a reply from the server")
        console.debug( res )
      }
  }
  //add bank account
  if( e.target.id == 'add-bank-account' ) {

    accountObj.bankID = document.querySelector('#bank-names-select').value;
    accountObj.theirAccNumber = document.querySelector('#their-acc-number').value;
    accountObj.theirAccName = document.querySelector('#their-acc-name').value;
    accountObj.myAccName = document.querySelector('#my-acc-name').value;
    accountObj.sortCode = document.querySelector('#sort-code').value;
    accountObj.apiKey = document.querySelector('#api-key').value;
    if(document.querySelector('#password-datalist').options.length > 0 ) {
      accountObj.passwordID = document.querySelector('#password-datalist').options[0].dataset.id;
    } else {
      accountObj.passwordID = null;
    }
    accountObj.command = "add-bank-account";
    console.debug('sending this data ',accountObj)
    const json = await sendFormData( homebooksEP, accountObj );
    if( json.errors == 'none' ) {
      showSnackBar("Account created for your bank account", 3 )
      console.log('the new row has id ', json )
      document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
    } else {
      showSnackBar("Error", 3 )
    }  
  }
  //add supplier account
  if( e.target.id == 'add-supplier-account' ) {
    accountObj.setID = document.querySelector('#set-select').value
    accountObj.templateID = document.querySelector('#line-select').value
    accountObj.accountName = document.querySelector('#account-name').value
    formData = new FormData()
    objectToFormData( formData, accountObj )
    formData.append( "command", "add-account")
    console.debug('collected this data ',accountObj)
    const res = await fetch(homebooksEP, {
       method: "POST",
       body: formData
    });
    if(res.ok) {
      const json = await res.json();
      if( json.errors == 'none' ) { 
        accountObj.accountID = json.accountID
        console.debug('got a new supplier account id, it is ', accountObj.accountID )
        showSnackBar("A new account created for your supplier", 3 )
        //show a link button to nav to add further details to the supplier, we need a new page
        let next = showNext_supplier()
        document.querySelector('#main').innerHTML = next
      } else {
        showSnackBar("Error, account not added for this supplier", 3 )
      }  
    } 
    else {
      showSnackBar("did not get a reply from the server")
      console.debug( res )
    }
  }
  //add supplier details to supplier acc TODO is this doing anything?
  if( e.target.id == 'add-supplier-details' ) {
    let urlParams = new URLSearchParams( window.location.search );  
    accountObj.accountID = urlParams.get('accountID')
    //accountObj.setID = urlParams.get('setID') not needed
    accountObj.expenseAccountID = document.querySelector('#expense-select').value
    //make sure we have a value, else it will be undefined if no person id or password id
    if( document.querySelector('#people-datalist').options.length > 0 ) {
      accountObj.personID = document.querySelector('#people-datalist').options[0].dataset.id
    }
    //password id  user datalist search
    if( document.querySelector('#password-datalist').options.length > 0 ) {
      accountObj.passwordID = document.querySelector('#password-datalist').options[0].dataset.id
    }
    accountObj.theirAccNumber = document.querySelector('#account-number').value
    accountObj.apiKey = document.querySelector('#api-key').value
    accountObj.needle = document.querySelector('#needle').value
    accountObj.command = "add-account-payable";
    formData = new FormData()
    objectToFormData( formData, accountObj )
    //these are added to accounts.suppliers
    console.debug('sending this data ',accountObj)
    const res = await fetch(homebooksEP, {
       method: "POST",
       body: formData
    });
    if(res.ok) {
      const json = await res.json();
      if( json.errors == 'none' ) { 
        accountObj.supplierID = json.supplierID
        console.debug('got a new supplier id, it is ', accountObj.supplierID )
        showSnackBar("Details added for your supplier", 3 )
        //show a link button to nav to add further details to the supplier, we need a new page
        let next = showNext_contract()
        document.querySelector('#main').innerHTML = next
      } else {
        showSnackBar("Error, supplier details not added for this supplier", 3 )
      }  
    } 
    else {
      showSnackBar("did not get a reply from the server")
      console.debug( res )
    }
  }
  //add supplier regular payment
  if( e.target.id == 'add-supplier-contract' ) {

    let urlParams = new URLSearchParams( window.location.search );  
    accountObj.supplierID = urlParams.get('supplierID')
    accountObj.bankAccountID = document.querySelector('#bank-select').value    
    accountObj.description = document.querySelector('#description').value
    accountObj.dtstart = document.querySelector('#start').value
    accountObj.dtend = document.querySelector('#end').value
    accountObj.command = "add-contract-payable";
    formData = new FormData()
    objectToFormData( formData, accountObj )
    console.debug('sending this data ',accountObj)
    const res = await fetch(homebooksEP, {
       method: "POST",
       body: formData
    });
    if(res.ok) {
      const json = await res.json();
      if( json.errors == 'none' ) { 
        accountObj.contractID = json.contractID
        console.debug('got a new contract id, it is ', accountObj.contractID )
        showSnackBar("Contract added for your supplier", 3 )
        //show a link button to nav to add further details to the supplier, we need a new page
        let next = showNext_tariff()
        document.querySelector('#main').innerHTML = next
      } else {
        showSnackBar("Error, contract not added for this supplier", 3 )
      }  
    } 
    else {
      showSnackBar("did not get a reply from the server")
      console.debug( res )
    }
  }
  //add tariff TODO where is this working from ??
  if( e.target.id == 'add-tariff') {

    //get contractID from the url
    let urlParams = new URLSearchParams( window.location.search );
    accountObj.contractID = urlParams.get('contractID');
    accountObj.monthlyCharge = document.querySelector('#monthly-charge').value
    accountObj.dailyCharge = document.querySelector('#daily-charge').value
    accountObj.usageRate = document.querySelector('#usage-rate').value
    accountObj.usageUnits = document.querySelector('#usage-units').value
    accountObj.taxRate = document.querySelector('#tax-rate').value
	 accountObj.command = "add-tariff";

    formData = new FormData()
    objectToFormData( formData, accountObj )
    console.debug('sending this data ',accountObj)
    const res = await fetch(homebooksEP, {
       method: "POST",
       body: formData
    });
    if(res.ok) {
      const json = await res.json();
      if( json.errors == 'none' ) { 
        accountObj.tariffID = json.tariffID
        console.debug('got a new tariff id, it is ', accountObj.tariffID )
        showSnackBar("New tariff added for your supplier contract", 3 )
        //show a link button to nav to add a smart meter to this contract
        let next = showNext_meters()
        document.querySelector('#main').innerHTML = next
      } else {
        showSnackBar("Error, tariff not added for this supplier", 3 )
      }  
    } 
    else {
      showSnackBar("did not get a reply from the server")
      console.debug( res )
    }
  }
  //add an asset page
  if( e.target.id == 'add-asset') {

    console.debug('trying to add an asset')
    if(document.querySelector('#set-select').value == 'Choose') {
	    alert('you must select a set of accounts')
	    return
    }
    if(document.querySelector('#line-select').value == 'Choose') {
	    alert('you must select an account')
	    return
    }
    let setID = document.querySelector('#set-select').value
    let templateID = document.querySelector('#line-select').value
    let accountName = document.querySelector('#name').value
    formData = new FormData()
    formData.append( "command", "add-asset")
    formData.append( "setID", setID )
    formData.append( "templateID", templateID )
    formData.append( "accountName", accountName )
    const res = await fetch(homebooksEP, {
      method: "POST",
      body: formData
    });
    if(res.ok) {
	    const json = await res.json();
	    if( json.errors == 'none' ) { 
	      showSnackBar("Account created for new asset", 3 )
	      //get the debitAccountID = account id just created
	      assetObj.debitAccountID = json.accountID
	      //write next input
	      document.querySelector('.inputForm').innerHTML = showNext_a()
	      //get some bank accounts creditAccountID
	      //fetch bank accounts
	      let list = await getBankAccounts( setID ) // setID taken from UI in the lines above
	      document.querySelector('#bank-account').innerHTML = list 

    	} else {
	      showSnackBar("Error, account not created for new asset", 3 )
	    }  
    } else {
	    showSnackBar("did not get a reply from the server")
	    console.debug( res )
    }
  }


  // BOOK INCOME TRANSACTIONS ~~~~~~~~~~~~~~~~~~~~~~~~~~~~
  //random income with cash
  if( e.target.id == 'random-cash-income' ) {
    //random-cash-income.php
    //collect data to fetch petty cash account
    var cashObj = new Object();
    cashObj.command = 'get-accounts-by-line2';
    cashObj.setID = document.querySelector('#set-select').value;
    cashObj.line1 = 'cash';
    cashObj.line2 = 'cash at hand';
  
    var obj = new Object();
    obj.command = "add-single-transaction";
    obj.method = 'cash';
    //validate account selection
    validateAccountSelectLists();
    obj.creditAccountID = document.querySelector('#income-select').value;
    var pettyCashData = await sendFormData( homebooksEP, cashObj ); //get petty cash account number
    if( pettyCashData.data.length == 0 ) {
      console.debug('response is ', pettyCashData)
      console.debug('cash obj is ', cashObj)
      return;
    }
    if( pettyCashData ) obj.debitAccountID = pettyCashData.data[0]['accountID'];
    //get transaction data
    var collected = validateInputData(obj);
    if( collected === false ) {
      showSnackBar('you haven\'t completed the form', 3 );
      return;
    }
    console.log('sending this data to the server ', obj )
    var json = await sendFormData( homebooksEP, obj );
    if(json) {
      if( json.errors == 'none' ) { 
        showSnackBar("Transaction booked", 3 )
        document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
    	} else {
	      showSnackBar("Error, transaction failed", 3 )
	      console.log(json)
	    }
    } else {
	    showSnackBar("did not get a reply from the server")
	    console.debug( res )
    }
  }
  //random income with bank account
  if( e.target.id == 'random-bank-income' ) {
    //non-supplier-bank-receipt.php
    var obj = new Object();
    obj.command = "add-single-transaction";
    validateAccountSelectLists();
    obj.creditAccountID = document.querySelector('#income-select').value;
    obj.debitAccountID = document.querySelector('#bank-select').value;
    //get transaction data
    var collected = validateInputData(obj);
    if( collected === false ) {
      console.debug('empty inputs');
      showSnackBar('you haven\'t completed the form', 3 );
      return;
    }
    console.log('sending this data to the server ', obj )
    var json = await sendFormData( homebooksEP, obj );
    if(json) {
      if( json.errors == 'none' ) { 
        showSnackBar("Transaction booked", 3 )
        document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
    	} else {
	      showSnackBar("Error, transaction failed", 3 )
	      console.log(json)
	    }
    } else {
	    showSnackBar("did not get a reply from the server")
	    console.debug( res )
    }
  }
  //regular income with cash
  if( e.target.id == 'regular-cash-income' ) {
    //regular-cash-income.php
    //collect data to fetch petty cash account
    var cashObj = new Object();
    cashObj.command = 'get-accounts-by-line2';
    cashObj.setID = document.querySelector('#set-select').value;
    cashObj.line1 = 'cash';
    cashObj.line2 = 'cash at hand';
    var pettyCashData = await sendFormData( homebooksEP, cashObj ); //get petty cash account number
  
    var obj = new Object();
    obj.command = "add-double-transaction";
    obj.method = 'cash';
    //validate account selection
    validateAccountSelectLists();
    obj.creditAccount1ID = document.querySelector('#income-select').value;  //PL income line
    obj.debitAccount1ID =  document.querySelector('#receivable-select').value; //BS accounts receivable
    obj.creditAccount2ID = document.querySelector('#receivable-select').value  //same
    obj.debitAccount2ID =  pettyCashData.data[0]['accountID'];  //BS petty cash line
    //get transaction data
    var collected = validateInputData(obj);
    if( collected === false ) {
      showSnackBar('you haven\'t completed the form', 3 );
      return;
    }
    console.log('sending this data to the server ', obj )
    var json = await sendFormData( homebooksEP, obj );
    if(json) {
      if( json.errors == 'none' ) { 
        showSnackBar("Transaction booked", 3 )
        document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
    	} else {
	      showSnackBar("Error, transaction failed", 3 )
	      console.log(json)
	    }
    } else {
	    showSnackBar("did not get a reply from the server")
	    console.debug( res )
    }
  }
  //regular income with bank account
  if( e.target.id == 'regular-bank-income' ) {
    //regular-bank-income.php
    var obj = new Object();
    obj.command = "add-double-transaction";
    validateAccountSelectLists();
    obj.creditAccount1ID = document.querySelector('#income-select').value;  //PL income line
    obj.debitAccount1ID =  document.querySelector('#receivable-select').value; //BS accounts receivable
    obj.creditAccount2ID = document.querySelector('#receivable-select').value  //same
    obj.debitAccount2ID =  document.querySelector('#bank-select').value;  //BS cash at bank line
    //get transaction data
    var collected = validateInputData(obj);
    if( collected === false ) {
      console.debug('empty inputs');
      showSnackBar('you haven\'t completed the form', 3 );
      return;
    }
    console.log('sending this data to the server ', obj )
    var json = await sendFormData( homebooksEP, obj );
    if(json) {
      if( json.errors == 'none' ) { 
        showSnackBar("Transaction booked", 3 )
        document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
    	} else {
	      showSnackBar("Error, transaction failed", 3 )
	      console.log(json)
	    }
    } else {
	    showSnackBar("did not get a reply from the server")
	    console.debug( res )
    }
  }
  // BOOK PAYMENTS ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
	//random cash payment
  if( e.target.id == 'random-cash-payment' ) {
   //validate account selection, if empty border and report
   var collected = validateInputData(obj);
   if( collected === false ) {
     showSnackBar('you haven\'t completed the form', 3 );
     return;
   }
    //all cash ATM withdrawals are to be written off against PL "unrecorded cash payments" reporting line
    var obj = new Object();
    obj.command = "add-single-transaction";
    obj.setID = accountObj.setID;
    obj.description = document.querySelector('#description').value;
    obj.method = "Notes and coins";
    obj.date = document.querySelector('#date').value;
    obj.time = document.querySelector('#time').value;
    obj.comment = cleanContentEditableText( document.querySelector('#comment').innerHTML ); //in hs.js
    obj.value = document.querySelector('#value').value;
    obj.creditAccountID = 'misc cash expense'; // flag to backend to find rel expense acc
    obj.debitAccountID = document.querySelector('#expense-select').value;
    console.log('sending this data to the server ', obj )
   var json = await sendFormData( homebooksEP, obj );
   if(json) {
     if( json.errors == 'none' ) { 
       showSnackBar("Transaction booked", 3 )
       document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
     } else {
       showSnackBar("Error, transaction failed", 3 )
       console.log(json)
     }
   } else {
     showSnackBar("did not get a reply from the server")
     console.debug( res )
   }
  }
  //random bank payment
  if( e.target.id == 'random-payment-bank' ) {
    //random-bank-payment.php
    var obj = new Object();
    obj.command = "add-single-transaction";
    validateAccountSelectLists();
    obj.creditAccountID = document.querySelector('#bank-select').value;
    obj.debitAccountID = document.querySelector('#expense-select').value;
    //get transaction data
    obj = collectInputData(obj);
    console.log('sending this data to the server ', obj )
    var json = await sendFormData( homebooksEP, obj );
    if(json) {
      if( json.errors == 'none' ) { 
        showSnackBar("Transaction booked", 3 )
        document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
    	} else {
	      showSnackBar("Error, transaction failed", 3 )
	      console.log(json)
	    }
    } else {
	    showSnackBar("did not get a reply from the server")
	    console.debug( res )
    }
  }  
  //credit card payment to random one-off
  if( e.target.id == 'random-creditcard-payment' ) {
    //random-credit-card.php
    var obj = new Object();
    obj.command = "add-single-transaction";
    obj.method = 'credit card';
    validateAccountSelectLists();
    obj.creditAccountID = document.querySelector('#card-select').value;
    obj.debitAccountID = document.querySelector('#expense-select').value;
    //get transaction data
    var collected = validateInputData(obj);
    if( collected === false ) {
      console.debug('empty inputs');
      showSnackBar('you haven\'t completed the form', 3 );
      return;
    }
    console.log('sending this data to the server ', obj )
    var json = await sendFormData( homebooksEP, obj );
    if(json) {
      if( json.errors == 'none' ) { 
        showSnackBar("Transaction booked", 3 )
        document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
    	} else {
	      showSnackBar("Error, transaction failed", 3 )
	      console.log(json)
	    }
    } else {
	    showSnackBar("did not get a reply from the server")
	    console.debug( res )
    }
  }
  //regular payment by cash
  if( e.target.id == 'supplier-cash-payment') {
    //supplier-cash-payment.php
    //collect data to fetch petty cash account
    var cashObj = new Object();
    cashObj.command = 'get-accounts-by-line2';
    cashObj.setID = document.querySelector('#set-select').value;
    cashObj.line1 = 'misc';
    cashObj.line2 = 'unallocated cash payments';
    var cashData = await sendFormData( homebooksEP, cashObj ); //PL unallocated cash payments (we are reversing part)
  
    var obj = new Object();
    obj.command = "add-double-transaction";
    obj.method = 'cash';
    //validate account selection
    validateAccountSelectLists();
    obj.debitAccount1ID = document.querySelector('#expense-select').value;  //PL expense line
    obj.creditAccount1ID =  document.querySelector('#supplier-select').value; //BS accounts payable
    obj.debitAccount2ID = document.querySelector('#supplier-select').value  //same
    obj.creditAccount2ID =  cashData.data[0]['accountID'];  //PL unalloc cash payments line
    //get transaction data
    var collected = validateInputData(obj);
    if( collected === false ) {
      showSnackBar('you haven\'t completed the form', 3 );
      return;
    }
    console.log('sending this data to the server ', obj )
    var json = await sendFormData( homebooksEP, obj );
    if(json) {
      if( json.errors == 'none' ) { 
        showSnackBar("Transaction booked", 3 )
        document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
    	} else {
	      showSnackBar("Error, transaction failed", 3 )
	      console.log(json)
	    }
    } else {
	    showSnackBar("did not get a reply from the server")
	    console.debug( res )
    }
  }
  //regular payment by bank DD or SO 
  if( e.target.id == 'supplier-bank-payment') {
    //supplier-bank-payment.php
    var obj = new Object();
    obj.command = "add-double-transaction";
    validateAccountSelectLists();
    obj.debitAccount1ID = document.querySelector('#expense-select').value;  //PL expense line
    obj.creditAccount1ID =  document.querySelector('#supplier-select').value; //BS accounts payable
    obj.debitAccount2ID = document.querySelector('#supplier-select').value  //same
    obj.creditAccount2ID =  document.querySelector('#bank-select').value;  //BS bank account line
    //get transaction data
    obj = collectInputData(obj);
    console.log('sending this data to the server ', obj )
    var json = await sendFormData( homebooksEP, obj );
    if(json) {
      if( json.errors == 'none' ) { 
        showSnackBar("Transaction booked", 3 )
        document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
    	} else {
	      showSnackBar("Error, transaction failed", 3 )
	      console.log(json)
	    }
    } else {
	    showSnackBar("did not get a reply from the server")
	    console.debug( res )
    }
  }  
  //regular credit card payments
  if( e.target.id == 'supplier-creditcard-payment' ) {
    //supplier-credit-card.php
    var obj = new Object();
    obj.command = "add-single-transaction";
    obj.method = 'credit card';
    validateAccountSelectLists();
    obj.debitAccountID = document.querySelector('#expense-select').value;  //PL expense line
    obj.creditAccountID =  document.querySelector('#card-select').value; //BS credit card accounts
    //get transaction data
    var collected = validateInputData(obj);
    if( collected === false ) {
      console.debug('empty inputs');
      showSnackBar('you haven\'t completed the form', 3 );
      return;
    }
    console.log('sending this data to the server ', obj )
    var json = await sendFormData( homebooksEP, obj );
    if(json) {
      if( json.errors == 'none' ) { 
        showSnackBar("Transaction booked", 3 )
        document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
    	} else {
	      showSnackBar("Error, transaction failed", 3 )
	      console.log(json)
	    }
    } else {
	    showSnackBar("did not get a reply from the server")
	    console.debug( res )
    }
  }
  //regular payment on credit
  if( e.target.id == 'supplier-on-credit') {
    //supplier-credit.php
    var obj = new Object();
    obj.command = "add-single-transaction";
    obj.method = 'credit';
    validateAccountSelectLists();
    obj.debitAccountID = document.querySelector('#expense-select').value;
    obj.creditAccountID = document.querySelector('#supplier-select').value;
    //get transaction data
    var collected = validateInputData(obj);
    if( collected === false ) {
      console.debug('empty inputs');
      showSnackBar('you haven\'t completed the form', 3 );
      return;
    }
    console.log('sending this data to the server ', obj )
    var json = await sendFormData( homebooksEP, obj );
    if(json) {
      if( json.errors == 'none' ) { 
        showSnackBar("Transaction booked", 3 )
        document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
    	} else {
	      showSnackBar("Error, transaction failed", 3 )
	      console.log(json)
	    }
    } else {
	    showSnackBar("did not get a reply from the server")
	    console.debug( res )
    }
  }
  if( e.target.id == 'settle-supplier-cash') {
    //supplier-settle-cash.php
    //collect data to fetch petty cash account
    var cashObj = new Object();
    cashObj.command = 'get-accounts-by-line2';
    cashObj.setID = document.querySelector('#set-select').value;
    cashObj.line1 = 'cash';
    cashObj.line2 = 'cash at hand';
    var pettyCashData = await sendFormData( homebooksEP, cashObj ); //get petty cash account number
    if( pettyCashData.data.length == 0 ) {
      console.debug('response is ', pettyCashData)
      console.debug('cash obj is ', cashObj)
      return;
    }

    var obj = new Object();
    obj.command = "add-single-transaction";
    obj.method = 'cash';
    validateAccountSelectLists();
    obj.debitAccountID = document.querySelector('#supplier-select').value;
    if( pettyCashData ) obj.creditAccountID = pettyCashData.data[0]['accountID'];
    //get transaction data
    var collected = validateInputData(obj);
    if( collected === false ) {
      console.debug('empty inputs');
      showSnackBar('you haven\'t completed the form', 3 );
      return;
    }
    console.log('sending this data to the server ', obj )
    var json = await sendFormData( homebooksEP, obj );
    if(json) {
      if( json.errors == 'none' ) { 
        showSnackBar("Transaction booked", 3 )
        document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
    	} else {
	      showSnackBar("Error, transaction failed", 3 )
	      console.log(json)
	    }
    } else {
	    showSnackBar("did not get a reply from the server")
	    console.debug( res )
    }
  }
  if( e.target.id == 'settle-supplier-bank') {
    //supplier-settle-bank.php
    var obj = new Object();
    obj.command = "add-single-transaction";
    validateAccountSelectLists();
    obj.creditAccountID = document.querySelector('#bank-select').value;
    obj.debitAccountID = document.querySelector('#supplier-select').value;
    //get transaction data
    var collected = validateInputData(obj);
    if( collected === false ) {
      showSnackBar('you haven\'t completed the form', 3 );
      return;
    }
    console.log('sending this data to the server ', obj )
    var json = await sendFormData( homebooksEP, obj );
    if(json) {
      if( json.errors == 'none' ) { 
        showSnackBar("Transaction booked", 3 )
        document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
    	} else {
	      showSnackBar("Error, transaction failed", 3 )
	      console.log(json)
	    }
    } else {
	    showSnackBar("did not get a reply from the server")
	    console.debug( res )
    }
  }
  //cash transfer
  if( e.target.id =='cash-transfer') {
    //transfer.php
    var obj = new Object();
    obj.command = "add-single-transaction";
    validateAccountSelectLists();
    obj.debitAccountID = document.querySelector('#debit-select').value;  //BS bank account
    obj.creditAccountID =  document.querySelector('#credit-select').value; //BS bank account
    //get transaction data
    var collected = validateInputData(obj);
    if( collected === false ) {
      console.debug('empty inputs');
      showSnackBar('you haven\'t completed the form', 3 );
      return;
    }
    console.log('sending this data to the server ', obj )
    var json = await sendFormData( homebooksEP, obj );
    if(json) {
      if( json.errors == 'none' ) { 
        showSnackBar("Transaction booked", 3 )
        document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
    	} else {
	      showSnackBar("Error, transaction failed", 3 )
	      console.log(json)
	    }
    } else {
	    showSnackBar("did not get a reply from the server")
	    console.debug( res )
    }
  }
  //cash deposit
  if( e.target.id == 'cash-deposit' )  {
    //cash-deposit.php

  }
  //cash withdrawal
  if( e.target.id == 'cash-withdrawal' )  {
    //validate transaction inputs, are we missing anything?
    validateInputData();

    //cash-withdrawal.php
    var obj = new Object();
    obj.command = "add-cash-withdrawal";
    obj.setID = document.querySelector('#set-select').value;
    obj.bankAccountID = document.querySelector('#bank-select').value;
    obj.value = document.querySelector('#value').value;
    obj.date = document.querySelector('#date').value;
    obj.time = document.querySelector('#time').value;
    console.log('sending this data to the server ', obj )
    var json = await sendFormData( homebooksEP, obj );
    if(json) {
      console.debug(json);
      if( json.errors == 'none' ) { 
        //showSnackBar("Transaction booked", 3 )
        //document.querySelector('#main').innerHTML = addTransactionFinish('Finished');
    	} else {
	      showSnackBar("Error, transaction failed", 3 )
	      console.log(json)
	    }
    } else {
	    showSnackBar("did not get a reply from the server")
	    console.debug( res )
    }    
  }
});
//write the span and the modal button
function createItem( data ) {
  //format date and time
  var transDate = getDateForDisplay(data.transactionTime);
  var transTime = getTimeForDisplay(data.transactionTime);
  return `<span data-transactionid="${data.transactionID}" >${transTime} ${transDate}: £${data.value}, ${data.description} </span><button class="openModalBtn" >...</button>`
}
function addTransactionFinish(message) {
  let thisPage = document.location.pathname;
  return `
  <div class="finished-container" >
    <h2>${message}</h2>
    <h3>You have finished, well done.</h3>
    <a href="/homebooksLanding.php" ><button class="finishBtn" >Accounts</button></a>
    <a href="${thisPage}" ><button class="finishBtn" >Another</button></a>
    <a href="/index.php" ><button class="finishBtn" >Finished</button></a>
  </div>`
}

function showNext_meters() {
	return `
  <div class="finished-container">
  <label class="bb-label block" >Does this supplier have a meter in your house?</label>
  <a href="suppliers-meters.php?tariffID=${accountObj.tariffID}" ><button class="finishBtn" >Yes</button></a>
  <a href="/homebooksLanding.php" ><button class="finishBtn" >No</button></a>
  </div>`
}
function showNext_a() {

	return `
	<label class="bb-label block" >How much did it cost?</label>
	<input id="value" type="number" step="any" />
	<label class="bb-label block" >How did you pay?</label>
	<select id="bank-select" ></select>
	<label class="bb-label block" >Description?</label>
	<input id="description" type="text" />
	<label class="bb-label block" >Comment?</label>
	<input id="comment" type="text" />
	<label class="bb-label block" >What was the date?</label>
	<input id="date" type="date" />`

}

//std write an span or option list

function writeSupplierSpans( data ) {
  return `<span data-supplierid="${data.supplierID}" >${data.accountName}</span><button class="openModalBtn" >...</button>`
}

// this may not be in use yet!
function createModal( data ) {
  var theirAccNumber = ( data.theirAccNumber == 'null') ? "": data.theirAccNumber;
  var apiKey = ( data.apiKey == 'null') ? "": data.apiKey;
  var url = ( data.url == 'null') ? "": data.url;
  var passwordID = (data.passwordID) ? data.passwordID : 'no password details have been saved';

  return `
    <div class="bb-modal-container test" >
      <div class="bb-modal-content">
      
        <!-- buttons -->
        <div id="buttons" >
          <button id="update" class="modalBtn colour1 textcolour5" >Change</button>
          <button id="bin" class="modalBtn colour3 textcolour5"  >Bin</button>
          <button id="delete" class="modalBtn colour7 textcolour5" >Delete</button>
          <button class="closeModalBtn" >&times;</button>
        </div>
        
        <label class="bb-label block" >Account name:</label>
        <input id="accountName"  type="text" class="bb-input" value="${data.accountName}" />

        <label class="bb-label block" >Your account number:</label>
        <div >${data.accountID}</div>

        <label class="bb-label block" >Their account number/reference:</label>
        <input id="theirAccNumber"  type="text" class="bb-input" value="${theirAccNumber}" />

        <label class="bb-label block" >Linked expense account: (need to get the name, as select list)</label>
        <div >${data.expenseAccountID}</div>
        
        <label class="bb-label block" >Linked person?</label>
        <input id="search-people" class="hidden bb-input" list="datalist" placeholder="type to search" />
        <button class="bb-btn hidden" id="add-person-link" >Add to contacts</button>
        <button class="bb-btn hidden" id="edit-person-link" >Update contact</button>

        <label class="bb-label block" >Website:</label>
        <a href="${url}" target="_blank" >Click to see webpage</a>
        <input id="url" type="url" class="bb-input" value="${url}" />

        <label class="bb-label block" >Website password:</label>
        <!-- offer to change and existing password, and login url, offer to search for existing -->
        <p>Found this password reference: ${passwordID}</p>
        <input id="passwordSearch" type="text" placeholder="type to find an existing account/login password" />

        <input id="websiteSearch" class="bb-input" placeholder="type to search for an existing password"/>

        <label class="bb-label block" >API key:</label>
        <input id="apiKey" type="text" value="${apiKey}" />

        <label class="bb-label block" >Bank account needle:</label>
        <input id="needle" type="text" class="bb-input" value="${data.needle}" />

      </div>    
    </div>`

}
function createListModal( data ) {
  var account,accountType;
  if(window.location.pathname.match(/transactions-expenses/)) {
    account = "debitAccountID";
    accountType = "Expense account";
    accountName = data.creditName;
  } 
  if(window.location.pathname.match(/transactions-income/)) {
    account = "creditAccountID";
    accountType = "Income account";
    accountName = data.debitName;
  }
  //format dates 
  var transactionTime = getTimeForDisplay( data.transactionTime ) + ' ' + getDateForDisplay( data.transactionTime );
  var timeCreated = getTimeForDisplay(data.timeCreated) + ' ' + getDateForDisplay(data.timeCreated);

  return `
    <div class="bb-modal-container test" >
      <div class="bb-modal-content">
      
        <!-- buttons -->
        <div id="buttons" >
          <button id="update-transaction" class="modalBtn colour1 textcolour5" >Change</button>
          <button class="closeModalBtn" >&times;</button>
        </div>
        
        <label class="bb-label block" >Description:</label>
        <input id="description" type="text" class="bb-input" value="${data.description}" />
        
        <label class="bb-label block" >Comment:</label>
        <div id="comment" contentEditable=true style="border: 1px solid blue; min-height: 50px" >
         ${data.comment}
        </div>
        <label class="bb-label block" >Account name</label>
        <div>${accountName}</div>

        <label class="bb-label block" >Transaction time:</label>
        <div>${transactionTime}</div>

        <label class="bb-label block" >${accountType}:</label>
        <select id="${account}" class="bb-select" ></select>

        <label class="bb-label block" >Method:</label>
        <select id="method" class="bb-select" >
          <option value="card" >Debit card</option>
          <option value="cheque" >Cheque</option>
          <option value="online" >Online</option>
          <option value="app" >App</option>
          <option value="credit" >On credit</option>
          <option value="credit card" >Credit or store card</option>
          <option value="cash" >Cash</option>
          <option value="gift" >Gift</option>
        </select>

        <label class="bb-label block" >Time created:</label>
        <div>${timeCreated}</div>

        </div>    
    </div>`

}

//tx inputs
function validateInputData(obj){
  //reset highlighting
  document.querySelector('#set-select').style.border = "1px solid slategrey";
  if( document.querySelector('#method-select') ) 	document.querySelector('#method-select').style.border = "1px solid slategrey";
  if( document.querySelector('#description') ) document.querySelector('#description').style.border = "1px solid slategrey";
  document.querySelector('#value').style.border = "1px solid slategrey";
  document.querySelector('#date').style.border = "1px solid slategrey";
  if( document.querySelector('#time') ) document.querySelector('#time').style.border = "1px solid slategrey";
  if( document.querySelector('#type-select') ) document.querySelector('#type-select').style.border = "1px solid slategrey";

  //validate
  if( document.querySelector('#set-select') && document.querySelector('#set-select').value == false ) {
    document.querySelector('#set-select').style.border = "1px solid red";
    return false;
  } 
  if( document.querySelector('#type-select') && document.querySelector('#type-select').value == false ) {
    document.querySelector('#type-select').style.border = "1px solid red";
    return false;
  } 
  if( document.querySelector('#method-select') && document.querySelector('#method-select').value == false ) {
    document.querySelector('#method-select').style.border = "1px solid red";
    return false;
  } 
  if( document.querySelector('#description') && document.querySelector('#description').value == false ) {
    document.querySelector('#description').style.border = "1px solid red";
    return false;
  } 
  //the follow must appear in all transactions
  if( document.querySelector('#value').value == false ) {
    document.querySelector('#value').style.border = "1px solid red";
    return false;
  } 
  if( document.querySelector('#date').value == false ) {
    document.querySelector('#date').style.border = "1px solid red";
    return false;
  } 
  if( document.querySelector('#time').value == false ) {
    document.querySelector('#time').style.border = "1px solid red";
    return false;
  } 
  return true;
}
function collectInputData( obj ) {
  //COLLECT THE DATA
  if(document.querySelector('#set-select')) obj.setID = document.querySelector('#set-select').value; 
  if(document.querySelector('#method-select')) obj.method = document.querySelector('#method-select').value;
  if(document.querySelector('#description')) obj.description = document.querySelector('#description').value;
  if(document.querySelector('#comment')) {
  		obj.comment = cleanContentEditableText( document.querySelector('#comment').innerHTML ); //in hs.js
  }
  if(document.querySelector('#value')) obj.value = document.querySelector('#value').value;
  if(document.querySelector('#date'))  obj.date =document.querySelector('#date').value;
  if(document.querySelector('#time'))  obj.time = document.querySelector('#time').value; //nb in format 13.45  but we do not need to add the sec, PHP does not mind
	return obj;

}
//what is this for??
async function createTxInput(type) {

  //add container div for inputs and btns
   var container = document.createElement('div');
 
  //ADD desc input
   var nextDesc = document.createElement('input');
   nextDesc.classList.add('w');
   nextDesc.classList.add('bb-input');
   nextDesc.type = 'text';
   container.appendChild(nextDesc);
 
   //ADD select list
   var nextSelect = document.createElement('select');
   nextSelect.classList.add('x');
   nextSelect.classList.add('bb-select');
   var htmlStr; //container for select list when we write it
   //start the list 
   htmlStr = `<option value="0" selected >Choose</option>`;
   if( type=='asset' ) {
   
		//add a flag to desciption element, for asset
	   nextDesc.dataset.id = 'asset'
      //we want TEMPLATE lines for 'inventory' NOT accounts, we are going to create an account for each asset with assoc templateID
      if( inventoryLines.length == 0 ) {
        //fetch inventory template lines
        let obj = new Object();
        obj.command = "get-lines-by-line1";
        obj.setID = accountObj.setID;
        obj.line1 = 'inventory';
        let json = await sendFormData( homebooksEP, obj );
        inventoryLines = json.data;
      }
      htmlStr += inventoryLines.map( writeTemplateOptions ).join('\n');

   } else {
   
		//add a flag to description element, for expense
	   nextDesc.dataset.id = 'expense';
      //expenseLines is global, if it is empty, fill it, we may need it more than once, it is an object and harder to show as empty!
      if( Object.keys(expenseLines).length === 0 && expenseLines.constructor === Object ) {
        //fetch PL expense lines
        let obj = new Object();
        obj.command = "get-expense-accounts";
        obj.setID = accountObj.setID;
        let json = await sendFormData( homebooksEP, obj );
        expenseLines = json.data;
      }
      htmlStr += writeOptgroupOptions( expenseLines );
   }
    nextSelect.innerHTML = htmlStr;
    container.appendChild(nextSelect);
 
   //ADD tx value
   var nextVal = document.createElement('input');
   nextVal.classList.add('y');
   nextVal.type = 'number';
   nextVal.min = 0; // ??
   nextVal.step = 'any'; // ??
   container.appendChild(nextVal);
 
   //add delete this elem button
   var btn = document.createElement('button');
   btn.classList.add('bb-btn');
   btn.classList.add('block');
   btn.classList.add('colour2');
   btn.classList.add('delete-tx'); //need listener for this
   btn.classList.add('textcolour5');
   btn.textContent = 'Delete';
   container.appendChild(btn);
 
   //add container fragment to UI
   document.querySelector('#tx-elements').appendChild(container);
 
}

