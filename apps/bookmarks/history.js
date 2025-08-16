/*
    history.js
    for historyApp.php
*/
var typesArr; //not used, but could hold website types from server

//search
if( document.querySelector('#search-input') ) {
	document.querySelector('#search-input').addEventListener('keyup', async e => {

	    //follow typing in the search bar, use groceries example
	    console.debug('keyCode is ', e.keyCode )
	    console.debug('key is  ', e.key )

	    //don't do owt if backspace = keyCode 8 , delete keyCode 46, space keyCode 32
	    if( e.keyCode == 8 || e.keyCode == 46 || e.keyCode == 32 ) return

	    //search str 3 or more letters and less than 10
	    //search after every 2 letters entered
	    if( e.target.value.length > 2 &&  e.target.value.length < 10 ) {
		    if( e.target.value.length % 2 == 0 ) {
		    	await displaySearchedItems( e.target.value )
		    } 
	    }
	});
}
//select list change 
document.querySelector('#interval-select').addEventListener('change', async e => {
  var days = e.target.value;
  var json = await fetchHistory( days );
  if( json.errors == 'none' ) {
    document.querySelector('#items-container').innerHTML = json.data.map( createItem ).join('\n');
  }
});


async function initApp() {

  createCSSlinks( cssUrl )

  //set the tab title
  document.title = "Websites (history)"

  //clear search input
  clearSearchInput( document.querySelector('#search-input') );

  // typesArr = await getTypes();
  // if( document.querySelector('#type-select') ) {
  //   document.querySelector('#type-select').innerHTML += writeTypeOptions( typesArr );
  // }

}

async function fetchHistory( days ) {
  var obj = new Object();
  obj.command = "fetch-history-by-days";
  obj.days = days;
  console.info( "sending this data ", obj );
  var json = await sendFormData( ep, obj );
  if( json.errors == 'none' ) {
    return json;
  }
  else {
    showSnackBar("Can't fetch history", 3 );
    console.error( json.errors );
  }
}

//display items matching search string
async function displaySearchedItems( q ) {
  var obj = new Object();
  obj.command = "search-history";
  obj.q = q;
  //identify the browser
  obj.deviceStr = deviceObj.deviceIDStr;
  console.log("sending data ", obj )
  const json = await sendFormData( ep, obj );
  if( json.errors == 'none' ) {
    console.log( json.data )
    //write the results to html
    document.querySelector('#items-container').innerHTML = json.data.map( createItem ).join('\n');
  } else {
     console.log('some kind of error ', json.errors )
  }
}

//write the span and the button
function createItem( data ) { 
  return `
  <span data-id=${data.historyID} >
  <a href="${data.url}" target="_blank" >${data.url}</a>
  </span>
  <button class="delete-item-btn" >X</button>`
}

//write the span but not the button
function createSpan( data ) {
  //takes obj with properties bookmarkID, url, title, type 
  return `<span data-id=${data.bookmarkID} ><a href="${data.url}" target="_blank" >${data.title} (${data.type})</a></span>`
}
// function deleteUIItem( elem ) {
    
// 	//find the relevant span
// 	let spans = document.querySelectorAll('span')
// 	for( var i=0; i<spans.length; i++ ){
// 		if( spans[i].getAttribute('data-id') == id ) {
// 			//delete the button which follows first, otherwise we lose our place in the tree
// 			spans[i].nextElementSibling.remove()
//             spans[i].remove()

//             return true;
// 			break;
// 		}
//     }
//     return false;
// }