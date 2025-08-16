/*
    search.js
    for cashflow/search.php
*/
const epUrl = "/apps/homebooks/homebooks-ep.php"
const cssUrl = "cashflow.css"
var transactionObj = {}

//init on load
window.addEventListener('load', async e => {

  createCSSlinks( cssUrl )
  console.log('init- added css link')
  //set the tab title
  document.title = "Cashflow (Old)"

  //clear search input
  console.log('clearing search input')
  if(document.querySelector('#search-input') ) {
	document.querySelector('#search-input').value = ''
  }

});

//search
if(document.querySelector('#search-input')) {

	document.querySelector('#search-input').addEventListener('keyup', async e => {

	    //follow typing in the search bar, use groceries example
	    console.debug('keyCode is ', e.keyCode )
	    console.debug('key is  ', e.key )

	    //don't do owt if backspace = keyCode 8 , delete keyCode 46, space keyCode 32
	    if( e.keyCode == 8 || e.keyCode == 46 || e.keyCode == 32 ) return

	    //or search str less than 3 or more than 10, 
	    //search after every 2 letters entered
	    if( e.target.value.length > 3 &&  e.target.value.length < 10 ) {
		    if( e.target.value.length % 2 == 0 ) {
		    	await displaySearchedItems( e.target.value )
		    } 
	    }
	});
}

//when typing starts focus in search box
var typingStarted = false  //set a flag
window.addEventListener('keydown', e => {

  if( typingStarted === false ) {
      console.log('you have started typing')
      //focus in search input box
      if(document.querySelector('#search-input')) document.querySelector('#search-input').focus()
      typingStarted = true
    }

});

document.addEventListener('change', async e => {
	//TODO is this needed?

});


//clicks
document.addEventListener('click', async e => {

  //show modal button
  if(e.target.classList.contains('open-modal-btn')) {

    //get trans data
    transactionObj = {}
    //get trans id from prev elem
    transactionObj.id = e.target.previousElementSibling.dataset.id
    let url = `${epUrl}?command=get-cashflow-by-id&id=${transactionObj.id}`
    console.log('trying to fetch data using this url ', url )
    const res = await fetch( url )
    if(res.ok) {
      const json = await res.json();
      if( json.errors == 'none' ) { 
        console.log('got this data', json.data[0] )
        let modal = createModal( json.data[0] );
        document.querySelector('#modal-container').innerHTML = modal;
	//save the date in case of updating
	transactionObj = json.data[0]

      } else {
        console.log('some kind of error ', json.errors )
        showSnackBar("error fetching", 3 )
      }
    } else {
      const text = await res.text();
      console.log( 'search ping failed, server said ',text )
    }
  }

  //update existing contact and data
  if( e.target.id == "update") {

    //update data obj by reading from modal
    transactionObj.command = "update-cashflow"
    transactionObj.id = transactionObj.id
    transactionObj.description = document.querySelector('#description').value
    transactionObj.comment = document.querySelector('#comment').innerHTML //nb THIS is a content editable div .... TODO

    console.log( transactionObj )
    formData = new FormData()
    objectToFormData( formData, transactionObj )  //homeServer.js
    const res = await fetch( epUrl, {
      method: "POST",
      body: formData
    });

    if(res.ok) {
       const json = await res.json();
        if( json.errors == 'none' ) { 
	  updateItem( transactionObj )
          showSnackBar("Transaction updated", 3 )
        } else {
          showSnackBar("error, not updated", 3 )
	  console.debug( json )
        }  
    } else {
      showSnackBar("could not connect to server")
    }

  }

  //close modal
  if( e.target.classList.contains('closeModalBtn')) {
    //rm modal element
    document.querySelector('#modal-container').innerHTML='';
    //write the new list summary
  }

});

//display items matching search string
async function displaySearchedItems( q ) {

  let url = `${epUrl}?command=search-cashflow&q=${q}`
  console.log('sending search term to server, this url ', url )
  const res = await fetch( url )
  if(res.ok) {

    const json = await res.json();
    if( json.errors == 'none' ) { 
      console.log( json.data )
      //write the results to html
      document.querySelector('#items-container').innerHTML = json.data.map( createItem ).join('\n');
    } else {
      console.log('some kind of error ', json.errors )
    }
  } else {
    const text = await res.text();
    console.log( 'search ping failed, server said ',text )
  }

}

//write item html
function createItem( data ) {
  return `<span data-id=${data.id} >${data.date} ${data.description} </span><button class="open-modal-btn" >...</button>`
}

function createModal( data ) {

  return `
    <div class="bb-modal-container test" >
      <div class="bb-modal-content">
      <!-- buttons -->
      <button id="update" class="w3-btn w3-round-large colour1 textcolour5" >Confirm changes</button>
      <button class="closeModalBtn">&times;</button>
      <legend>Description</legend>
	<input type="text" id="description" value="${data.description}" style="width: 100%" />
      <legend>Comment</legend>
	<div id="comment" contentEditable="true" style="width:100%; min-height: 100px;border: 1px solid blue" >${data.comment}</div>
      <legend>Amount</legend>
	<div>${data.value}</div>
      <legend>Date</legend>
	<div>${data.date}</div>
      <legend>Tag 1</legend>
	<div>${data.tag1}</div>
      <legend>Tag 2</legend>
	<div>${data.tag2}</div>
      <legend>Account id</legend>
	<div>${data.accountID}</div>

      </div>    
    </div>`

}

function updateItem( transactionObj ) {
  //find the relevant span
  let spans = document.querySelectorAll('span')
  for( var i=0; i<spans.length; i++ ) {
    if( spans[i].getAttribute('data-id') == transactionObj.id ) {
      //update span 
      spans[i].innerHTML = updateSpan( transactionObj )
      break;
    }
  }
}

//update a span in a row
function updateSpan( data ) {
  return `<span data-id=${data.id} >${data.date} ${data.description}</span>`
}


