/*
    bookmarks.js
    for bookmarksApp.php
*/
//new chatgpt code
const clearBtn = document.getElementById("clear-btn");
const searchInput = document.getElementById('search-input');
let typesSelectElem = document.getElementById('type-select');
let container = document.querySelector('#items-container');

//flags
typingStarted = false;
var hasChanged = false;

//detect typing an focus on 
document.addEventListener('keydown', async () => {
  if ( typingStarted == false ) {
    if(searchInput) searchInput.focus();
    typingStarted = true;
  }
});

//search
searchInput.addEventListener('keyup', async e => {
  //new chatgpt code
  //show clear button
  clearBtn.style.display = e.target.value ? "block" : "none";

  clearBtn.addEventListener("click", function() {
      searchInput.value = "";
      searchInput.focus();
      clearBtn.style.display = "none";
  });
  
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

document.getElementById('new-bookmark-btn').addEventListener('click', function () {
    window.location.href = "add.php";
})

async function initApp() {

  createCSSlinks( cssUrl )

  //set the tab title
  document.title = "Websites (bookmarks)"

  //clear search input
  clearSearchInput( document.querySelector('#search-input') );

  //fetch sharing groups into html str, all pages
  console.info('fetching sharing groups and permissions' );
  sharingGroups = await fetchAllGroups(); // hs.js
  await sleep(700);

  typesArr = await getTypes();
  writeChooseOption( typesSelectElem ); //hs.js
  writeTypeOptions( typesArr, typesSelectElem ); //common.js


}
async function displayModal(e) {
  //data is in the button dataset
    let id = e.target.dataset.bookmarkId;
    const data = await getBookmark(id);
    console.log('got this data', data );

    //write some raw html
    let modal = writeModalHTML( data[0] );
    document.querySelector('#modal-container').innerHTML = modal;
    //fill in the details from data
    completeModal(data[0]);
}
async function getBookmark(id) {
	//get bookmark data
	bookmarkObj = {}
	//get bookmarkID from sibling span
  bookmarkObj.bookmarkID = id;
  var serverData = new Object();
  serverData.command = "fetch-by-id";
  serverData.bookmarkID = bookmarkObj.bookmarkID;
  const json = await sendFormData( ep, serverData );
	if( json.errors == "none" ) {
    return json.data;
  }
}
async function updateBookmark() {

  var obj = new Object();
  obj.command = "update-bookmark";
  obj.bookmarkID = bookmarkObj.bookmarkID;
  obj.title = document.querySelector("#title").value;
  bookmarkObj.title = obj.title;
  obj.url = document.querySelector("#url").value;
  bookmarkObj.url = obj.url;
  obj.tags = document.querySelector("#tags").value;
  obj.type = document.querySelector("#modal-type-select").value;
  bookmarkObj.type = obj.type;
  obj.groupID = document.querySelector("#modal-group-select").value;
  obj.groupPermissions = document.querySelector('#modal-permissions-select').value;
  console.info( "sending this data ", obj );
  var json = await sendFormData(ep, obj );
  if ( json.errors == 'none') {

    showSnackBar("Item updated", 3 )
    //update the span
    updateItem( bookmarkObj ) //properties bookmarkID, url, title, type 
  }
  else {
    showSnackBar("error, not updated", 3 )
    console.error(json )
  }
}
async function binBookmark() {
  var obj = new Object();
  obj.command = "bin-bookmark";
  obj.bookmarkID = bookmarkObj.bookmarkID;
  console.info( "sending this data ", obj );
  var json = await sendFormData( ep, obj );
  if( json.errors == 'none' ) {
    //need to delete from the ui
    showSnackBar("you have put it in the dustbin, it can be recovered", 3 );
    //update the bookmarks item list
    deleteItem( bookmarkObj.bookmarkID );
    //close the modal
    document.querySelector('#modal-container').innerHTML='';
  }
  else {
    showSnackBar("Bookmark was not binned", 3 );
    console.error( json.errors );
  }
}
async function deleteBookmark() {
  var obj = new Object();
  obj.command = "delete-bookmark";
  obj.bookmarkID = bookmarkObj.bookmarkID;
  console.info( "sending this data ", obj );
  var json = await sendFormData( ep, obj );
  if( json.errors == 'none' ) {
    //need to delete from the ui
    showSnackBar("you have deleted it forever", 3 );
    //update the bookmarks item list
    deleteItem( bookmarkObj.bookmarkID );
    //close the modal
    document.querySelector('#modal-container').innerHTML='';
  }
  else {
    showSnackBar("Bookmark was not deleted", 3 );
    console.error( json.errors );
  }
}
async function emailBookmark() {
  console.log("running email bookmark function");
}

//display items matching search string
async function displaySearchedItems( q ) {
  var obj = new Object();
  obj.command = "search-bookmarks";
  obj.q = q;
  obj.deviceStr = deviceObj.deviceIDStr;
  console.log("sending data ", obj )
  const json = await sendFormData( ep, obj );
  if( json.errors == 'none' ) {
    console.log( json.data )
    //write the results to html
    json.data.forEach( createItem );
    //document.querySelector('#items-container').innerHTML = json.data.map( createItem ).join('\n');
  } else {
     console.log('some kind of error ', json.errors )
  }
}
function createItem( data ) {
  console.info("creating bookmark item with this ",data);
  

  //span with a hyperlink inside it
  var span = document.createElement('span');
  let link = document.createElement('a');
  link.href = data.url;
  link.target = "blank";
  link.textContent = `${data.title} (${data.type})`;
  span.appendChild(link);
  container.appendChild(span);

  //button
  var button = document.createElement('button');
  button.dataset.bookmarkId = data.bookmarkID;
  button.classList.add('openModalBtn');
  button.textContent = "...";
  button.style.cursor = "pointer";
  container.appendChild(button);
  
  button.addEventListener('click', displayModal ); // click handler
}
function writeModalHTML( data ) {

  //modal HTML
  return `
    <div class="bb-modal-container test" >
      <div class="bb-modal-content">
      <!-- buttons -->
      <button id="update" class="bb-btn colour1 textcolour5" >Change</button>
      <button id="bin" class="bb-btn colour3 textcolour5"  >Bin</button>
      <button id="email" class="bb-btn colour4 textcolour5" >Email</button>
      <button id="delete" class="bb-btn colour7 textcolour5" >Delete</button>
      <button class="closeModalBtn" onclick="closeModal(this)">&times;</button>

      <legend>Title</legend>
      <input id="title" value="${data.title}" class="bb-input" />

      <legend>Internet address</legend>
      <input id="url"  value="${data.url}" class="bb-input" />

      <legend>Tags</legend>
      <input id="tags"  value="${data.tags}" class="bb-input" />

      <legend>Types</legend>
      <select id="modal-type-select"  class="bb-select" ></select>

      <legend>Group</legend>
      <select id="modal-group-select"  class="bb-select" ></select>

      <legend>Permissions</legend>
      <select id="modal-permissions-select" id="groupPermissions" class="bb-select" ></select>

      <div>Time created: ${data.timeCreated} </div>
      <div>Time updated: ${data.timeUpdated} </div>

      </div>
    </div>`
}
function completeModal(data) {
  //write option list for types
  let typesSelect = document.querySelector('#modal-type-select') //need this as a var
  typesSelect.innerHTML += writeTypeOptions( typesArr );
  typesSelect.value = data.type;

  //write option list for permissions
  var permissionsSelect = document.querySelector('#modal-permissions-select');
  permissionsSelect.innerHTML = writePermissionsOptions(); //hs.js
  permissionsSelect.value = data.groupPermissions;

  //write option list for sharing
  var groupsSelect = document.querySelector('#modal-group-select');
  groupsSelect.innerHTML = groupsOptionList;
  groupsSelect.value = data.groupID;

  //add event listeners
  document.querySelector('#update').addEventListener('click', updateBookmark );
  document.querySelector('#email').addEventListener('click', emailBookmark );
  document.querySelector('#bin').addEventListener('click', binBookmark );
  document.querySelector('#delete').addEventListener('click', deleteBookmark );
}
function updateItem( data ) {
	//takes obj with properties bookmarkID, url, title, type 
	let spans = document.querySelectorAll('span') //TODO make sure you use 'All' you moron
	for( i=0; i<spans.length; i++ ) {
		if( spans[i].getAttribute('data-bookmark-id') == data.bookmarkID ) {
		    spans[i].innerHTML = createSpan( data )
		    break;
		}
	}
}
//write the span but not the button
function createSpan( data ) {
  //takes obj with properties bookmarkID, url, title, type 
  return `<span data-bookmark-id=${data.bookmarkID} ><a href="${data.url}" target="_blank" >${data.title} (${data.type})</a></span>`
}
function deleteItem( id ) {
	//find the relevant span
	let spans = document.querySelectorAll('span')
	for(  i=0; i<spans.length; i++ ){
		if( spans[i].getAttribute('data-bookmark-id') == id ) {
			//delete the button which follows first, otherwise we lose our place in the tree
			spans[i].nextElementSibling.remove()
			spans[i].remove()
			break;
		}
	}
}