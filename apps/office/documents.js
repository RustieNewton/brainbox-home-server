/*
    documents.js
    for documentsApp.php and add.php

*/

//addresses
const epUrl = "documents-ep.php"
const shareEP = "/sharing/sharing-ep.php"
const cssUrl = "documents.css"
//container for list item when clicked
var docData = {}
var groupsObj = {} //NB we don't need sharing or permissions for documents, it is handled at the whole list level, not list item level
var permissionsObj = {} //[{permission:"r-"}, {permission:"rw"} ];
var foldersObj = {} //to hold document sub directories in an array

//init on load
window.addEventListener('DOMContentLoaded', async e => {
  console.info("loading page");

  createCSSlinks( cssUrl )

  //fetch groups + permissions in 1 go
  console.info('fetching sharing groups and permissions' )
  var res = await fetch( `${shareEP}?command=fetch-groups-and-permissions` );
  if( res.ok ) {
    var jsonObj = await res.json()
    groupsObj = jsonObj.groups 
    permissionsObj = jsonObj.permissions 
    console.debug('group retrieved ', groupsObj)
    console.debug('permissions retrieved ', permissionsObj)
  }
  console.debug('sleeping for 1 sec, tested and working')
  await sleep(1000);
  //write group select list if approp
  if( document.location.href.match(/add.php/)) {
    //set the tab title
    document.title = "Add document"
    writeGroupsOptions();
  }
  //fetch doc sub dir - if we are on listing UI
  if( document.location.href.match(/documentsApp/)) {
    //set the tab title
    document.title = "Search documents"
    //clear search input
    document.querySelector('#search-input').value = ''
    //add search on keypress function
    document.querySelector('#search-input').addEventListener('keyup', searchOnKeypress );

    console.log('fetching document directories' );
    res = await fetch( `${epUrl}?command=fetch-folders` )
    if( res.ok ) {
      jsonObj = await res.json()
      foldersObj = jsonObj.data 
      console.debug('found some folders ' )
      console.debug(foldersObj)
    }
  
    //write sub dir into a select list
    writeFolderOptions();

    //folders select list change
    document.querySelector('#folders-select').addEventListener('change', async e => {
      //load selected list
      let folderName = e.target.value
      await fetchDocumentData( folderName )
    });
    //focus in search box when typing starts
    var typingStarted = false
    document.querySelector('#search-input').addEventListener('keydown', e => {
        if( typingStarted === false ) {
          console.log('you have started typing')
          //focus in search input box
          document.querySelector('#search-input').focus()
          typingStarted = true
        }
    });

  }

});
//clicks
document.addEventListener('click', async e => {

  if( e.target.id == 'new-document' ) {
    var obj = new Object();
    obj.command = "new-document";
    obj.ext = document.querySelector('#ext-select').value;
    obj.subject = document.querySelector('#subject').value;
    obj.groupID = document.querySelector('#group-select').value;
    obj.groupPermissions = document.querySelector('#permissions-select').value;
    obj.tags = document.querySelector('#tags');
    const json = await sendFormData( epUrl, obj );
    if( json.errors == 'none') {
      //handle ok
      showSnackBar("Document added", 3 );
      //show a nice link to open the freshly minted document
      var hyperlink = json.hyperlink;
      showFinish( hyperlink );
      console.info( hyperlink ); //show the hyperlink returned

    } else {
      //handle error
      console.debug( json );
      showSnackBar("problem at mill", 3 );
    }
  }
  //add button from list UI
  if( e.target.id == 'add-document' ) {
    //open the new page
    window.location.href = `add.php`
  }
  //close modal
  if( e.target.classList.contains('closeModalBtn')) {
    //rm modal element
    document.querySelector('#modal-container').innerHTML='';
    //write the new list summary
  }
  //show modal button
  if(e.target.classList.contains('open-modal-btn')) {

    //fetch data from the server 
    docData = {}  //reset obj
    docData.documentID = e.target.previousElementSibling.dataset.documentID
    let url = `${epUrl}?command=fetch-by-id&documentID=${docData.documentID}`
    console.log('trying to fetch document data using this url ', url )
    const res = await fetch( url )
    if(res.ok) {
      const json = await res.json();
      if( json.errors == 'none' ) { 
		console.log('got this data', json.data )
		//write HTML modal
		let modal = createModal( json.data[0] )
		document.querySelector('#modal-container').innerHTML = modal;
      } else {
	console.error('did not get json.errors=none')
	console.error( json )
      }

    } // end if res.ok
  }
  //change
  if( e.target.id == "update") {

    //update data obj by reading from modal
    //nb we have already captured documentID  nb only need to add summary, not all the the data that follows, only need id and summary for updateItem()
    docData.command	  = "update-item"
/*
 TODO use cols from tb
   docData.summary      = document.querySelector("#summary").value
    docData.description  = document.querySelector("#description").innerHTML
    docData.url          = document.querySelector("#url").value
    docData.d            = document.querySelector("input[name='d']").value
    docData.t1           = document.querySelector("input[name='t1']").value
    docData.t2           = document.querySelector("input[name='t2']").value
    docData.tags     	  = document.querySelector("#tags").value
    docData.geoLocation  = document.querySelector("#geoLocation").value
*/  
  console.log('item data capture is ', docData)

    formData = new FormData()
    objectToFormData( formData, docData )  //homeServer.js
    const res = await fetch( epUrl, {
      method: "POST",
      body: formData
    });

    if(res.ok) {
        const json = await res.json();
        if( json.errors == 'none' ) { 
		console.log('no errors, full reply was ', json)
		showSnackBar("Document updated", 3 )
		//update the span TODO needs only 'documentID' and 'title' to update display
		updateItem( docData )
        } else {
          console.error('db error', json.dberror )
          console.error("data recd was ", json.dataRecd )
          showSnackBar("error, not updated", 3 )
        }  

    } else {
      showSnackBar("could not connect to server", 3)
    }
  }
  //delete
  if( e.target.id == "delete") {

    console.log("deleting")
    let url = `${epUrl}?command=delete-item&documentID=${docData.documentID}`
    console.log('trying to delete using this url ', url )
    const res = await fetch( url )
    if(res.ok) {
      const json = await res.json();
      if( json.errors == 'none' ) { 
        //need to delete from the ui
        showSnackBar("you have deleted it forever", 3 )
        deleteItem( docData )
 
      } else {
        console.log('some kind of error ', json.errors )
        showSnackBar("error deleting", 3 )
      }
    } else {
      const text = await res.text();
      console.log( 'search ping failed, server said ',text )
    }
  }
  //bin item
  if( e.target.id == "bin") {

    console.log("binning but not deleting")
    let url = `${epUrl}?command=bin-item&documentID=${docData.documentID}`
    const res = await fetch( url )
    if(res.ok) {  
      const json = await res.json();
      if( json.errors == 'none' ) { 
        showSnackBar("you have binned it, not deleted", 3 )
        deleteItem( docData )
      } else {
        console.log('some kind of error ', json.errors )
        showSnackBar("error, not put in the bin", 3 )
      }
    } else {
      const text = await res.text();
      console.log( 'search ping failed, server said ',text )
    }  
  }

}); //end of click handler

/*
 ****************************************
	FUNCTIONS 
  **************************************
*/
//search
async function searchOnKeypress(e) {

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
}
//display items matching search string
async function displaySearchedItems( q ) {

  let url = `${epUrl}?command=search&q=${q}`
  console.log('sending search term to server, this url ', url )
  const res = await fetch( url )
  if(res.ok) {

    const json = await res.json();
    if( json.errors == 'none' ) { 
      //write the results to html
      document.querySelector('#items-container').innerHTML = json.data.map( createDocumentItem ).join('\n');
    } else {
      console.log('some kind of error ', json.errors )
    }
  } else {
    const text = await res.text();
    console.log( 'search ping failed, server said ',text )
  }

}

//fetch and display list items
async function fetchDocumentData( directory ) {

    let url = `${epUrl}?command=fetch-filepaths&directory=${directory}`
    console.debug('fetching sub directories from this url ', url )
    const res = await fetch( url );
    if( res.ok ) {
      const json = await res.json();
      //write data to html
      if( json.errors == "none") {
		if( json.data.length > 0 ) {
			  htmlStr = json.data.map( createDocumentItem ).join('\n') 
			  //write spans to container
			  document.querySelector('#items-container').innerHTML = htmlStr  
		} else {
			  document.querySelector('#items-container').innerHTML = "Nothing to show"
		}
      } else {
	console.error('got an error')
	console.error( json.errors )
      }

    } else {
	const text = await res.text()
	console.log('raw response is ',text)
    }
}

//write the span and the modal button
function createDocumentItem( data ) {
 
  return `<span><a href="${data}" target="_blank" >${data}</a></span><button class="open-modal-btn" >...</button>`
}

function createModal( data ) {
  return `
    <div class="bb-modal-container test" >
      <div class="bb-modal-content">
      <!-- buttons -->
      <button id="update" class="w3-btn w3-round-large colour1" >Change</button>
      <button id="bin" class="w3-btn w3-round-large colour3"  >Bin</button>
      <button id="delete" class="w3-btn w3-round-large colour7" >Delete</button>
      <button class="closeModalBtn">&times;</button>

      <legend>Title:</legend>
      <input id="title"  type="text" class="bb-input" value="${data.title}" />

      <legend>Description:</legend>
      <div id="description" style="width:100%;border:1px solid black" contenteditable=true >${data.description}</div>

      <legend>Web link:</legend>
	<a href="${data.url}" target="_blank" >Click to see webpage</a>
	<input id="url" type="url" class="bb-input" value="${data.url}" />

      <legend>Tags:</legend>
      <input id="tags" type="text" class="bb-input" value="${data.tags}" />

      <legend>Geo location:</legend>
      <input id="geoLocation" type="text" class="bb-input" value="${data.geoLocation}" />

      <legend>Created:</legend>
      ${data.timeCreated}
      <legend>Last updated:</legend>
      ${data.timeUpdated}

      </div>    
    </div>`

}
//rewrite span
function updateItem( data ) {
 
  //get all spans
  let spans = document.querySelectorAll('span')
  //loop until finished
  for( var i=0; i<spans.length; i++ ) {

    if( spans[i].getAttribute('data-documentid') == data.documentID ) {
      //update span but not the button!
      spans[i].innerHTML = createSpan( data )
      break;

    }
  }
}
//write the span but not the button
function createSpan( data ) {
  //takes obj with properties bookmarkID, url, title, type 
  return `<span data-documentid=${data.documentID} >${data.summary}</span>`
}

//display a link to a newly created document on the box
function showFinish(hyperlink) {
  //container for report
  var report = document.createElement('div');
  // add some std report styling
  report.classList.add("finished-container");
  //some content
  var html = `
    <p>Your new document has been created</p>
    <a href="${hyperlink}" class="bb-btn colour4 textcolour5" >Edit</a>
    <a href="/documentsLanding.php" class="bb-btn colour2 textcolour5" >Document overview</a>
    <a href="/index.php" class="bb-btn colour1 textcolour5" >Finished</a>`
  report.innerHTML = html;
  var main = document.querySelector('#main');
  removeChildren( main ); //hs.js
  main.appendChild(report);
}
//del item from span list
function deleteItem( data ) {
  console.debug('trying to delete the item from spans')
  //find the relevant span
  let spans = document.querySelectorAll('span')
  for( var i=0; i<spans.length; i++ ){
    if( spans[i].getAttribute('data-documentid') == data.documentID ) {
	//delete the button which follows first, otherwise we lose our place in the tree
	spans[i].nextElementSibling.remove()
	spans[i].remove()
      break;
    }
  }
}
function writeGroupsOptions() {
	//option list for groups
	let groupsList = document.querySelector('#group-select') //need this as a var
	var groupsOptionList = groupsObj.map( writeOptions ).join('\n')
	function writeOptions( data ) {
	  return `<option value="${data.groupID}" >${data.groupName}</option>`
	}
	//write the HTML
	groupsList.innerHTML = groupsOptionList
}
function selectGroup(json) {
	//select the relevant option
	options = groupsList.options
	for( var i=0;i<options.length;i++) {
	  if( options[i].value == json.data[0].groupID ) {
	    groupsList.selectedIndex = i;
	    break;
	  }
	}
}
function writePermissionsOptions() {
	//write option list for permissions
	let permList = document.querySelector('#permissions-select') //need this as a var
	//permissionsObj is global
	var permOptionList = permissionsObj.map( writeOptions ).join('\n')
	function writeOptions( data ) {
	  return `<option value="${data.permission}" >${data.permission}</option>`
	}
	//write the HTML
	permList.innerHTML = permOptionList
}
function selectPermission(json) {
	//select the relevant option
	options = permList.options
	for( var i=0;i<options.length;i++) {
	  if( options[i].value == json.data[0].groupPermissions ) {
	    permList.selectedIndex = i;
	    break;
	  }
	}
}
function writeFolderOptions() {
	//write option list for types
	let folderList = document.querySelector('#folders-select') //need this as a var
	var foldersOptionList = foldersObj.map( writeOptions ).join('\n')
	function writeOptions( data ) {
	  return `<option value="${data}" >${data}</option>`
	}
	folderList.innerHTML = `<option selected >Choose a folder</option>`
	folderList.innerHTML += foldersOptionList
}
function selectFolder(json) {
    //select the relevant option
    var options = foldersList.options
    for( var i=0;i<options.length;i++) {
      if( options[i].value == json.data[0].folder ) {
        foldersList.selectedIndex = i;
        break;
      }
    }
}
