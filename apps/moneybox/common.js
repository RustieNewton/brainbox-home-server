
/*
    common functions for accounts apps
*/
const homebooksEP 	= "ep.php"
const passwordsEP 	= "/apps/passwords/passwords-ep.php"; //for protected websites, eg supplier website login creds
const peopleEP 	 	= "/apps/people/people-ep.php"
const apiEP         	= "/apps/apis/api-ep.php"
const cssUrl        	= "homebooks.css"

var assetObj = {};//adding an inventory asset
var accountObj = {}
var labelsObj = {} 
var modalObj = {} //general purpose object when opening a modal
var bankLines = {}
var expenseLines = {}
var inventoryLines =[]
var params = {}
var debugging =2;
//set a flag for typing
var typingStarted = false;

//focus in search box when typing starts
window.addEventListener('keydown', e => {
  if(document.querySelector('#search-input')) {
    //if we have a search input
    if( typingStarted === false && document.querySelector('#search-input').value.length ==0 ) {
      //we have not started typing yet, and there is no input in search box
  		console.log('you have started typing in an input elem')
  		//focus in search input box
  		document.querySelector('#search-input').focus()
  		typingStarted = true
    }
  }
});
//input event
document.addEventListener('input', e => {
  if( e.inputType =="insertReplacementText" ) {
    console.debug('you have selected something from the datalist')
    if(e.target.id=='bankID') {
      accountObj.personID = document.querySelector('#people-datalist').options[0].dataset.id
      console.debug(`you selected ${e.target.value} with the id of `, accountObj.personID )
    }
    if(e.target.id=='managerID') {
      const newLocal = document.querySelector('#people-datalist').options[0].dataset.id
      accountObj.managerID = newLocal
      console.debug(`you selected a manger with the name ${e.target.value} and id of ${accountObj.managerID}` )
    }
    if(e.target.id=='passwordID') {
      accountObj.passwordID = document.querySelector('#password-datalist').options[0].dataset.id
      console.debug(`you selected ${e.target.value} with the id of `, accountObj.passwordID )
    }
  }
});
document.addEventListener('click', e => {
  /* NAVIGTION */
	//navigate forwards to next input panel
	if( e.target.classList.contains('next-btn') ) {
		//hide the parent of the btn
		e.target.parentElement.parentElement.classList.add('hidden');
		//unhide the next sibling of the parent
		e.target.parentElement.parentElement.nextElementSibling.classList.remove('hidden');		
	}
	//navigate backwards
	if( e.target.classList.contains('prev-btn') ) {
		//hide the parent of the btn
		e.target.parentElement.parentElement.classList.add('hidden');
		//unhide the prev sibling of the parent
		e.target.parentElement.parentElement.previousElementSibling.classList.remove('hidden');		
	}	

});
document.addEventListener('change', async e => {
  //we are selecting a set of accounts
	if( e.target.id == 'set-select' ) {

		//save the set id to accountObj
		accountObj.setID = e.target.value;
    
		if(document.querySelector('#expense-select')) {
      var htmlStr = await getExpenses( accountObj.setID );
      if( htmlStr ) {
        document.querySelector('#expense-select').innerHTML = htmlStr;
      } else {
        document.querySelector('#expense-select').style.border = "2px solid red";
        showSnackBar( "cannot fetch expense lines", 3 );
      }
    }
		if(document.querySelector('#income-select')) {
      var htmlStr = await getIncome( accountObj.setID );
      if( htmlStr ) {
        document.querySelector('#income-select').innerHTML = htmlStr;
      } else {
        document.querySelector('#income-select').style.border = "2px solid red";
        showSnackBar( "cannot fetch income lines", 3 );
      }
    }
		if(document.querySelector('#receivable-select')) {
      await getAccountsReceivable( accountObj.setID );
    }
		if(document.querySelector('#supplier-select')) {
      //await getSuppliers(accountObj.setID);
    }
		if( document.querySelector('#bank-select') ) {
      if(debugging ==2 ) console.log("fetching bank account data");
      //fetch data
      var data = await getBankAccounts(accountObj.setID);
      if( data ) {
        if( debugging == 2 ) console.log( "bank data get ", data );
        var container = document.querySelector('#bank-select');
        renderBankAccOptions( container, data );
      } else {
        if( debugging == 2 ) console.log( "bank data failed ");
      }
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
});

async function nextInit() {
      //set select
      if( document.querySelector('#set-select') ) {
        await getSets(); //get and write to select list      
      }
      //scheme select
      if( document.querySelector('#scheme-select') ) {
        let schemes = await getSchemes()  //SELECT schemeID,schemeName,description FROM schemes;
        document.querySelector('#scheme-select').innerHTML = schemes;
        await sleep(700);
      }
      //company select
      if( document.querySelector('#company-select') ) {
        let companies = await getCompanies()  //SELECT companyID,companyName,registeredNumber,registrationDate,registeredOffice
        document.querySelector('#company-select').innerHTML = companies
        await sleep(700);
      }
      //sharing groups select
      //should probabnly get this anyway
      if( document.querySelector('#groups-select') ) {
        let groups = await getGroups()  //sharing groups
        document.querySelector('#group-select').innerHTML = groups
        await sleep(700);
      }
      //currency select
      if( document.querySelector('#currency-select') ) {
        let currencies = await getCurrencies() //SELECT currencyID, currencyName,currencyCode FROM currencies
        document.querySelector('#currency-select').innerHTML = currencies
        await sleep(700);
      }
      //adding an asset to inventory
      if( window.location.href.match(/assets-add/) ) {
        //fetch labels for some 
        labelsObj = await fetchLabels()
      }  
}
//validation of data
function validateAccountSelectLists() {
  if( document.querySelector('#set-select') ) {
    //reset the validation border in case we are trying again
    document.querySelector('#set-select').style.border = '1px solid slategrey';
    if( document.querySelector('#set-select').value == false ) {
      document.querySelector('#set-select').style.border = '1px solid red';
      showSnackBar('please select a set of accounts', 3 );
      return false;
    }
  }
  if( document.querySelector('#income-select') ) {
    //reset the validation border in case we are trying again
    document.querySelector('#income-select').style.border = '1px solid slategrey';
    if( document.querySelector('#income-select').value == false ) {
      document.querySelector('#income-select').style.border = '1px solid red';
      showSnackBar('please select an income account', 3 );
      return false;
    }
  }
  if( document.querySelector('#expense-select') ) {
    //reset the validation border in case we are trying again
    document.querySelector('#expense-select').style.border = '1px solid slategrey';
    if( document.querySelector('#expense-select').value == false ) {
      document.querySelector('#expense-select').style.border = '1px solid red';
      showSnackBar('you fucked up, select an expense account', 3 );
      return false;
    }
  }
  if( document.querySelector('#receivable-select') ) {
    //reset the validation border in case we are trying again
    document.querySelector('#receivable-select').style.border = '1px solid slategrey';
    if( document.querySelector('#receivable-select').value == false ) {
      document.querySelector('#receivable-select').style.border = '1px solid red';
      showSnackBar('Please select an account receivable', 3 );
      return false;
    }
  }
  if( document.querySelector('#supplier-select') ) {
    //reset the validation border in case we are trying again
    document.querySelector('#supplier-select').style.border = '1px solid slategrey';
    if( document.querySelector('#supplier-select').value == false ) {
      document.querySelector('#supplier-select').style.border = '1px solid red';
      showSnackBar('Please select an account payable', 3 );
      return false;
    }
  }
  if( document.querySelector('#bank-select') ) {
    //reset the validation border in case we are trying again
    document.querySelector('#bank-select').style.border = '1px solid slategrey';
    if( document.querySelector('#bank-select').value == false ) {
      document.querySelector('#bank-select').style.border = '1px solid red';
      showSnackBar('you fucked up, select a bank account', 3 );
      return false;
    }
  }
  if( document.querySelector('#card-select') ) {
    //reset the validation border in case we are trying again
    document.querySelector('#card-select').style.border = '1px solid slategrey';
    if( document.querySelector('#card-select').value == false ) {
      document.querySelector('#card-select').style.border = '1px solid red';
      showSnackBar('Please select a credit card account', 3 );
      return false;
    }
  }
  if( document.querySelector('#method-select') ) {
    //reset the validation border in case we are trying again
    document.querySelector('#method-select').style.border = '1px solid slategrey';
    if( document.querySelector('#method-select').value == false ) {
      document.querySelector('#method-select').style.border = '1px solid red';
      showSnackBar('please select a payment method', 3 );
      return false;
    }
  }
  return true;
}
async function getSets() {

	//fetch all account sets
	let fetchUrl = `${homebooksEP}?command=get-sets`
	//console.log('fetching sets from this url ', fetchUrl )
	var res = await fetch( fetchUrl );
	if( res.ok ) {	
		
		var jsonObj = await res.json();
		let htmlStr = "<option value='0' selected >Choose</option>";
		htmlStr += jsonObj.data.map( writeOptions ).join('\n');
		document.querySelector('#set-select').innerHTML = htmlStr;
    function writeOptions( data ) {
      return `<option value="${data.setID}" >${data.setName}</option>`
    }  } 
  else {
   	const text = await res.text();
		console.log('raw response is ',text);
  }
  await sleep(600); //600ms to keep apache calm
    
}
//fetch sharing group names
async function getGroups() {
  
    let url = `${sharingEP}?command=fetch-groups` //nb fetch not get
    console.debug('fetching from this url ', url );
    const res = await fetch( url );
    if( res.ok ) {
    const json = await res.json();
    //write data to global obj
    if( json.errors == "none") {
        let htmlStr = "<option value=0 selected >Choose</option>";
        htmlStr += json.data.map( writeOptions ).join('\n') 
        return htmlStr
    } 
    else {
      //json.errors to handle
      console.log('some kind of error ', res )
    }
    } 
    else {
     const text = await res.text()
     console.log('raw response is ',text)
    }  
    function writeOptions( data ) {
	    return `<option value="${data.groupID}" >${data.groupName}</option>`
    }

}
//fetch account schemes
async function getSchemes() {
  
    let url = `${homebooksEP}?command=get-schemes`
    //console.debug('fetching from this url ', url );
    const res = await fetch( url );
    if( res.ok ) {
        const json = await res.json();
        if( json.errors == "none") {
            let htmlStr = "<option value=0 selected >Choose</option>";
            htmlStr += json.data.map( writeOptions ).join('\n') 
            return htmlStr
        } 
        else {
        //json.errors to handle
        console.log('some kind of error ', res )
        showSnackBar("error fetching labels", 3 )
        }
    } 
    else {
     const text = await res.text()
     console.log('raw response is ',text)
    
    }
    function writeOptions( data ) {
        return `<option value="${data.schemeID}" >${data.schemeName}</option>`
    }
    await sleep(600); //don't stress apache
}
//fetch companies
async function getCompanies() {
  
    let url = `${homebooksEP}?command=get-companies`
    //console.debug('fetching from this url ', url );
    const res = await fetch( url );
    if( res.ok ) {
        const json = await res.json();
        //write data to global obj
        if( json.errors == "none") {
            let htmlStr = "<option value=0 selected >Choose</option>";
            htmlStr += json.data.map( writeCompanyOptions ).join('\n') 
            return htmlStr
        } 
        else {
        //json.errors to handle
        console.log('some kind of error ', res )
        showSnackBar("error fetching labels", 3 )
        }
    } 
    else {
     const text = await res.text()
     console.log('raw response is ',text)
    }
    function writeCompanyOptions( data ) {
        return `<option value="${data.companyID}" >${data.companyName}</option>`
    }
     
}
//fetch account schemes
async function getCurrencies() {
  
  let url = `${homebooksEP}?command=get-currencies`
  console.debug('fetching from this url ', url );
  const res = await fetch( url );
  if( res.ok ) {
    const json = await res.json();
    //write data to global obj
    if( json.errors == "none") {
        let htmlStr = "<option value=0 selected >Choose</option>";
        htmlStr += json.data.map( writeCurrencyOptions ).join('\n') 
        return htmlStr
    } else {
      //json.errors to handle
      console.log('some kind of error ', res )
      showSnackBar("error fetching labels", 3 )
    }
   } else {
     const text = await res.text()
     console.log('raw response is ',text)
   }  
  function writeCurrencyOptions( data ) {
    return `<option value="${data.currencyID}" >${data.currencyName} (${data.currencyCode})</option>`
  }

}
async function getBanks() {
    //fetch bank names from banks tb
    var obj = new Object();
    obj.command = "get-banks";
    let json = await sendFormData( homebooksEP, obj );
    if( json.errors=='none' ) {
        var htmlStr = `<option selected value="0" >Choose</option>`;
        htmlStr += json.data.map( writeOptions ).join('\n');
        document.querySelector('#bank-names-select').innerHTML = htmlStr;
    }
    await sleep(600); //don't stress apache
    function writeOptions( data ) {
        return `<option value="${data.bankID}" >${data.personName}</option>`
    }
}
async function getBankAccounts() {
    //fetch BS bank accounts
    let obj = new Object();
    obj.command = "get-bank-accounts";
    obj.setID = accountObj.setID;
    var json = await sendFormData( homebooksEP, obj );
    if(json.errors == 'none' ) {
      if( json.data.length > 0 ) {
        //create href in link to new bank, using setID
        if(document.querySelector('#add-bank-link'))  {
          document.querySelector('#add-bank-link').href = `bank-add.php?setID=${accountObj.setID}`
        }

        return json.data
      } 
      else {
        return 0;
      } 
    } else {
      return json.errors;
    }
    
}
//rtn option group inner html for option elem
async function getSuppliers(expenseAccountID) {
    //fetch BS accounts payable
    let obj = new Object();
    obj.command = "get-accounts-payable-by-expense-line";
    obj.expenseAccountID = expenseAccountID;
    let json = await sendFormData( homebooksEP, obj );
    var htmlStr = `<option selected value="0" >Choose</option>`;
    htmlStr += writeCreditorOptions(json.data); //json.data.map( writeSupplierOptions ).join('\n');
    document.querySelector('#supplier-select').innerHTML = htmlStr; 
    //create href in link to new supplier, using setID
    if(document.querySelector('#add-supplier-link')) {
      document.querySelector('#add-supplier-link').href = `suppliers-add.php?setID=${accountObj.setID}`
    }
    await sleep(600); //don't stress apache
    function writeCreditorOptions(data){
    
      var line2=data[0].line2;
      var str = `<optgroup label="${line2}">`;
      
      for( var j=0; j<data.length; j++ ) {
        if( line2 == data[j].line2 ) {
          str += `<option value="${data[j].accountID}" >${data[j].accountName}</option>`;
        } else {
          line2 = data[j].line2;
          str += `</optgroup>`;
          str += `<optgroup label="${line2}">`;
          str += `<option value="${data[j].accountID}" >${data[j].accountName}</option>`;
        }
      }
      str += `</optgroup>`;
      return str;
    } 
}
async function getAccountsReceivable( setID ) {
    //fetch BS accounts receivable
    let obj = new Object();
    obj.command = "get-accounts-receivable";
    obj.setID = setID;
    let json = await sendFormData( homebooksEP, obj );
    var htmlStr = `<option value="0" selected >Choose</option>`;
    htmlStr += json.data.map( writeSupplierOptions ).join('\n'); //nb we can reuse supplier function
    document.querySelector('#receivable-select').innerHTML = htmlStr
    //create href in link to new expense line, using setID
    if(document.querySelector('#add-receivable-link'))  {
        document.querySelector('#add-receivable-link').href = `receivable-add.php?setID=${accountObj.setID}`
    }
    await sleep(800); //don't stress apache

}

async function getIncome( setID ) {
    var htmlStr;
    //fetch PL income lines
    let obj = new Object();
    obj.command = "get-income-accounts";
    obj.setID = setID;
    const json = await sendFormData( homebooksEP, obj); //rtns what?
    if( json.errors =='none') {
      console.debug(json.data);
      htmlStr = writeOptgroupOptions(json.data );// homeServer.js
      //create href in link to new expense line, using setID
      if(document.querySelector('#add-income-link'))  {
        document.querySelector('#add-income-link').href = `income-account-add.php?setID=${accountObj.setID}`
      }
    } else {
      console.error("failed to fetch, this is the err");
      console.error(json.errors);
      htmlStr = false;
    }
    await sleep(800); //don't stress apache
    return htmlStr;

}
async function getExpenses(setID) {

    //console.debug("getting expenses from ep, using get-expense-accounts command");
    //str to rtn
    var htmlStr;
    //fetch PL expense lines
    let obj = new Object();
    obj.command = "get-expense-accounts";
    obj.setID = setID;//this is avail globally in accountObj, but passed here for clarity
    let json = await sendFormData( homebooksEP, obj );
    if( json.errors = 'none') {
      //console.debug(json.data);
      htmlStr = writeOptgroupOptions(json.data );// homeServer.js
      //create href in link to new expense line, using setID
      if(document.querySelector('#add-expense-link'))  {
        //console.debug("amending the link to new expense line using set ID, elem id=add-expense-link")
        document.querySelector('#add-expense-link').href = `expense-account-add.php?setID=${accountObj.setID}`
      }
    } 
    else {
      console.error("failed to fetch, this is the err");
      console.error(json.errors);
      htmlStr = false;
    }

    await sleep(800); //don't stress apache
    return htmlStr;
          
}
async function getCreditCards() {
  //fetch BS credit card accounts
	var obj = new Object();
	obj.command = "get-credit-cards";
	obj.setID = accountObj.setID;
	let json = await sendFormData( homebooksEP, obj );
	if( json.errors == 'none' ) {
		htmlStr = `<option selected value="0" >Choose</option>`;
		htmlStr += json.data.map( writeOptions ).join('\n');
		document.querySelector('#card-select').innerHTML = htmlStr; 
	}	
	if(document.querySelector('#add-card-link'))  {
        document.querySelector('#add-card-link').href = `add-credit-card.php?setID=${accountObj.setID}`;        
  }
  function writeOptions( data ) {
        return `<option value="${data.accountID}" >${data.accountName} (${data.cardType})</option>`
  }
    
}
async function getInventoryLines(setID) {
  //fetch BS inventory lines
	var obj = new Object();
	obj.command = "get-lines-by-line1";
  obj.setID = setID;
  obj.line1 = "Inventory";
	const json = await sendFormData( homebooksEP, obj );
	if( json.errors == 'none' ) {
		htmlStr = `<option selected value="0" >Choose</option>`;
		htmlStr += json.data.map( writeOptions ).join('\n');
		document.querySelector('#inventory-select').innerHTML = htmlStr; 
	}	
  function writeOptions( data ) {
    return `<option value="${data.accountID}" >${data.accountName}</option>`
  }
  return false;
}
async function getAccountsPayableTemplates(setID) {
  //fetch BS account payable lines
	var obj = new Object();
	obj.command = "get-lines-by-line1";
  obj.setID = setID;
  obj.line1 = "accounts payable";
	const json = await sendFormData( homebooksEP, obj );
	if( json.errors == 'none' ) {
		htmlStr = `<option selected value="0" >Choose</option>`;
    htmlStr += json.data.map( writeTemplateOptions ).join('\n');
    return htmlStr;
		
	}	
  return false;
}
async function getAccountsReceivableTemplates(setID) {
  //fetch BS account payable lines
	var obj = new Object();
	obj.command = "get-lines-by-line1";
  obj.setID = setID;
  obj.line1 = "accounts receivable";
	const json = await sendFormData( homebooksEP, obj );
	if( json.errors == 'none' ) {
		htmlStr = `<option selected value="0" >Choose</option>`;
    htmlStr += json.data.map( writeTemplateOptions ).join('\n');
    return htmlStr;
	}	
  return false;
}
//fetch data labels
async function fetchLabels() {
  
  let url = `${homebooksEP}?command=fetch-labels`
  console.debug('fetching data labels from this url ', url );
  const res = await fetch( url );
  if( res.ok ) {
    const json = await res.json();
    //write data to global obj
    if( json.errors == "none") {
      return json.data
    } else {
      //json.errors to handle
      console.log('some kind of error ', res )
      showSnackBar("error fetching labels", 3 )
    }
   } else {
     const text = await res.text()
     console.log('raw response is ',text)
   }  
}
async function getLinesByLine1(line1, setID) {

  let fetchUrl = `${homebooksEP}?command=get-lines-by-line1&setID=${setID}&line1=${line1}`
  //console.log('fetching reporting lines from this url ', fetchUrl )
  var res = await fetch( fetchUrl );
  if( res.ok ) {
    var jsonObj = await res.json();
    let htmlStr = "<option value=0 selected >Choose</option>";
    htmlStr += jsonObj.data.map( writeTemplateOptions ).join('\n') 
    await sleep(600);
    return htmlStr
  } 
  else {
    const text = await res.text()
    console.log('raw response is ',text)
    return false
  }
}
//used generally
function writeTemplateOptions( data ) {
    return `<option value="${data.templateID}" >${data.line2}</option>`
}
async function getAccountsByLine1( line1, setID ) {

  let fetchUrl = `${homebooksEP}?command=get-accounts-by-line1&setID=${setID}&line1=${line1}`
  console.log('fetching accounts for given line1 from this url ', fetchUrl )
  var res = await fetch( fetchUrl );
  if( res.ok ) {
    var jsonObj = await res.json();
    let htmlStr = "<option value=0 selected >Choose</option>";
    htmlStr += jsonObj.data.map( writeAccountOptions ).join('\n') 
    return htmlStr
  } else {
    const text = await res.text()
    console.log('raw response is ',text)
    return false
  }
}
async function getLinesByHeader( header, setID ) {

  let fetchUrl = `${homebooksEP}?command=get-lines-by-header&setID=${setID}&header=${header}`
  console.log('fetching reporting lines from this url ', fetchUrl )
  var res = await fetch( fetchUrl );
  if( res.ok ) {
    var jsonObj = await res.json();
    let htmlStr = "<option value=0 selected >Choose</option>";
    htmlStr += jsonObj.data.map( writeLineOptions ).join('\n')
    return htmlStr  // send back the html

  } else {
    const text = await res.text()
    console.log('raw response is ',text)
    return false
  }

  function writeLineOptions( data ) {
    return `<option value="${data.templateID}" >${data.line1} - ${data.line2}</option>`
  }
}
async function getAccountsByHeader( header, setID ) {

  let fetchUrl = `${homebooksEP}?command=get-accounts-by-header&setID=${setID}&header=${header}`
  console.log(`fetching accounts for ${header} from this url `, fetchUrl );
  var res = await fetch( fetchUrl );
  if( res.ok ) {
    var jsonObj = await res.json();
    let htmlStr = "<option value=0 selected >Choose</option><option value=null >Could be anything</option>";
    htmlStr += jsonObj.data.map( writeOptions ).join('\n');
    await sleep(600);
    return htmlStr;  // send back the html
  } 
  else {
    const text = await res.text()
    console.log('raw response is ',text)
    return false
  }

  function writeOptions( data ) {
    return `<option value="${data.accountID}" >${data.line1} - ${data.line2}</option>`
  }
}
async function getDatalist( q, command, datalistElem, ep ) {

    let fetchUrl = `${ep}?command=${command}&q=${q}`;
    console.log('fetching at this url ', fetchUrl );
    var res = await fetch( fetchUrl );
    if( res.ok ) {
        //rtns an array called data, with id,description
        const jsonObj = await res.json();
        console.debug('got data');
        //console.debug(jsonObj.data)
        if(jsonObj.errors == 'none') {
            //clear datalist
            datalistElem.innerHTML = '';
            let dataStr = jsonObj.data.map( writeDataList ).join('\n');
            datalistElem.innerHTML = dataStr;
        }
    } 
    else {
        const text = await res.text()
        console.log('raw response is ',text)
    }
    function writeDataList( obj ) {
        let description = ''
        let id = ''
        if( obj.passwordID ) {
            console.debug('writing datalist for password')
            console.debug('data obj is ', obj)
            id = obj.passwordID
            description = obj.siteName
        }
        if( obj.personID ) {
            console.debug('writing datalist for contact')
            console.debug('data obj is ', obj)
            id = obj.personID
            description = obj.personName
        }
        return `<option value="${description}" data-id="${id}" >${description}</option>`
    }
}
//select options for all acc
function writeAccountOptions( data ) {
  return `<option value="${data.accountID}" >${data.accountName}</option>`
}
//generate bank accounts list
function renderBankAccOptions( container, banks ) {
  //add choose
  var opt = document.createElement('option');
  opt.value=0;
  opt.innerText = "Choose";
  container.appendChild(opt);    

  for( var i=0; i<banks.length; i++ ){
    if(debugging == 2 ) console.log( "adding a bank option ", banks[i] );
      var opt = document.createElement('option');
      opt.value=banks.bankAccountID;
      opt.innerText = banks.accountName;
      container.appendChild(opt);    
  }
}
