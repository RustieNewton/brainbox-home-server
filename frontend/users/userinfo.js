window.addEventListener('load', async e => {

    console.debug('running load function')
    //fetch a list of system labels for user, ie short readable name, postal address, best phone number, driving licence number,best email
    let url = `${epUrl}?command=fetch-data-labels`
    let res = await fetch( url )
    if( res.ok ) {
	let json = await res.json()
	if( json.errors == 'none') {
	    console.debug('got some user data labels')
	    console.debug( json.data )
	    //write the data labels to a select list 
	    document.querySelector('#labels-select-list').innerHTML = json.data.map( writeSelectList ).join('\n')
	}
    } else {
	console.debug('did not fetch server user id ')
    }
    //sleep 0.5 sec
    await sleep(500)
    console.debug('sleeping for 1/2 sec')

    //fetch the signed in user serveruserID
    url = `${epUrl}?command=fetch-user-data`
    res = await fetch( url )
    if( res.ok ) {
	json = await res.json()
	if( json.errors == 'none') {
	    console.debug( json.data[0] )
	    //save the data to global var
	    serveruserID = json.data[0].serveruserID
	}
    } else {
	console.debug('did not fetch server user id ')
    }

    //sleep 0.5 sec
    await sleep(500)
    console.debug('sleeping for 1/2 sec')

  //fetch the user's data
  url = `${epUrl}?command=get-user-data&serveruserID=${serveruserID}`
  res = await fetch( url )
  if( res.ok ) {
    json = await res.json()
    if( json.errors == 'none' ) {
      //handle data
      console.debug('got this user data ', json.data )
      //TODO write the data to some nice html
      document.querySelector('#items-container').innerHTML = json.data.map( writeItAllOut ).join('\n');

      showSnackBar('got some data', 3)
    } else {
      console.debug('got a reply, and got an error', json.errors )
    }
  } else {
    console.debug('did not get res.ok')
  }
  //TODO insert it into the static HTML above  or  write it dynamically, adding buttons where nec, loop it

 
});

//write the items
function writeItAllOut( data ) {

	switch(data.label) {
	  case "Best phone number":
	     return 
		`<fieldset>
		<legend>${data.label}</legend>
		<input type="tel" value="${data.value}" class="bb-input" >
		</fieldset>`
	     break;
	  case "Best email":
	     return `
		<fieldset>
		<legend>${data.label}</legend>
		<div contenteditable >${data.value}</div>
		</fieldset>`
	     break;
	  case "Passport Number":
	     return 
		`<fieldset><legend>${data.label}</legend>
		<div contenteditable >${data.value}</div>
		<a href="https://www.gov.uk/renew-adult-passport"><button class="w3-btn w3-round w3-margin-top colour1 textcolour5" >Renew</button></a>
		</fieldset>`
	     break;
	  case "National Insurance Number":
	     return 
		`<fieldset><legend>${data.label}</legend>
		<div contenteditable >${data.value}</div>
		<a href="https://www.gov.uk/renew-driving-licence"><button class="w3-btn w3-round w3-margin-top colour1 textcolour5" >Renew</button></a>
		</fieldset>`
	     break;
	  default:
	     return `<fieldset><legend>${data.label}</legend>
		<div contenteditable >${data.value}</div></fieldset>`

	}

}

//labels select list
function writeSelectList(data) {
    return `<option value="${data.id}" >${data.label}</option>`
}
