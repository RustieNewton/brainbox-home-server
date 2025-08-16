/*
    notes.js
    for notesApp.php
*/
var noteObj //container for modal data
var startedTyping = false;
const itemsContainer =document.querySelector('#items-container');

//close the modal with esc key
document.addEventListener('keydown', closeModalWithEsc ); //hs.js

//detect typing and autofocus
document.addEventListener('keydown', async () => {
  //if modal is open don't do anything
  if( document.querySelector('#modal-container').innerHTML != '' ) return;
  //we have started, don't do anything
  if( startedTyping ) return;
  if( !document.querySelector('#search-input') ) return;

  if ( document.querySelector('#search-input').value == '' ) {
    document.querySelector('#search-input').focus();
    startedTyping = true;
  }
});

//on typing event search 
document.querySelector('#search-input').addEventListener('keyup', async e => {

    //don't do owt if backspace = keyCode 8 , delete keyCode 46, space keyCode 32
    if( e.key == 'Backspace' || e.key == 'Delete' ) return

    //search str 3 or more letters and less than 10
    //search after every 2 letters entered
    if( e.target.value.length > 2 &&  e.target.value.length < 10 ) {
	    if( e.target.value.length % 2 == 0 ) {
	    	await displaySearchedItems( e.target.value )
	    } 
    }

});

//add btn
document.getElementById('add').addEventListener('click', function() {
      window.location = "add.php";
});

async function initApp() {

  //add css
  createCSSlinks( cssUrl )

  //fetch groups
  console.log('fetching sharing groups' );
  groupsHtml = await fetchGroups(); //hs.js, get sharing group

  //get url data
  params = getUrlData();

  //set the tab title
  document.title = "Notes";
    
  //clear search
  clearSearchInput(document.querySelector('#search-input'));
}
async function getNote( noteID ) {
  let url = `${epUrl}?command=fetch-by-id&noteID=${noteID}`
  console.log('trying to fetch addr data using this url ', url )
  const res = await fetch( url )
  if(res.ok) {
    const json = await res.json();

    if( json.errors == 'none' ) { 
      console.log('got this data', json.data )
      return json.data[0];
    } 
    else {
      console.log('some kind of error ', json.errors )
      showSnackBar("error fetching", 3 )
    }

  } 
  else {
      const text = await res.text();
      console.log( 'search ping failed, server said ',text )
}
}
async function updateNote() {
  var serverData = new Object();
  serverData.command = "update-note";
  serverData.noteID = noteObj.noteID;
  serverData.title = document.querySelector("#title").value;
  serverData.content = nicEditors.findEditor('content').getContent(); 
  serverData.url = document.querySelector("#url").value;
  serverData.tags = document.querySelector("#tags").value;
  serverData.groupID =document.querySelector("#modal-groups-select").value;
  serverData.groupPermissions = document.querySelector("#modal-permissions-select").value;  
  console.debug('trying to update with this data ', serverData );
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    //update the span
    updateItemUI( serverData );
    //report
    showSnackBar("Item updated", 3 );
  } 
  else {
    showSnackBar("error, not updated", 3 );
  }
}
async function deleteNote() {
    console.log("deleting")
    let url = `${epUrl}?command=delete-note&noteID=${noteObj.noteID}`
    console.debug('pinging this url ', url )
    const res = await fetch( url )
    if(res.ok) {
      const json = await res.json()
      if( json.errors == 'none' ) { 
        //need to delete from the ui
        showSnackBar("you have deleted it forever", 3 )
        deleteItemUI( noteObj.noteID );
        closeModal();
      } else {
        console.log('some kind of error ', json.errors )
        showSnackBar("error deleting", 3 )
      }
    } else {
      const text = await res.text();
      console.log( 'search ping failed, server said ',text )
    }
}
async function binNote() {
    console.log("binning but not deleting")
    let url = `${epUrl}?command=bin-note&noteID=${noteObj.noteID}`
    const res = await fetch( url )
    if(res.ok) {  
      const json = await res.json();
      if( json.errors == 'none' ) { 
        showSnackBar("Note is in the bin", 3 )
        //delete from spans
        deleteItemUI( noteObj.noteID );
        closeModal();

      } else {
        console.log('some kind of error ', json.errors )
        showSnackBar("error, not put in the bin", 3 )
      }
    } else {
      const text = await res.text();
      console.log( 'search ping failed, server said ',text )
    }  
}
//display items matching search string
async function displaySearchedItems( q ) {
  var obj = new Object();
  obj.command = "search-notes";
  obj.q = q;
  obj.deviceStr = deviceObj.deviceIDStr;
  console.log("sending data ", obj )
  const json = await sendFormData( epUrl, obj );
  if( json.errors == 'none' ) {
    console.log( json.data )
    //write the results to html
    json.data.forEach( createItem );
  } else {
    console.log('some kind of error ', json.errors )
  }
}
async function openNoteModal(e) {
    //reset note data
    noteObj = {}
    //reset edit flag (in case we forgot)
    hasChanged = false;
    //get noteID from the button
    noteObj.noteID = e.target.previousElementSibling.dataset.noteId  //nb l/c Id
    let data = await getNote( noteObj.noteID ); //fetch data and display modal
    createNoteModal( data );
    //add listeners for buttons
    document.getElementById('delete').addEventListener('click', deleteNote );
    document.getElementById('bin').addEventListener('click', binNote );
    document.getElementById('update').addEventListener('click', updateNote );
}
function createNoteModal( data ) {
  //format the dates
  var d1 = new Date( data.timeCreated );
  var d2 = new Date( data.timeUpdated );
  var openLinkHTML;
  if( !data.url ) { //seems to recognise a bool null, not str
    data.url = '';
    openLinkHTML = '';
  } 
  else {
    openLinkHTML = `<div>Open link: <a href="${data.url}" target=blank >OPEN</a></div>`
  }
  //modal HTML
  var modalHTML = `
  <div class="bb-modal-container test" >
    <div class="bb-modal-content">
    <!-- buttons -->
    <button id="update" class="bb-btn  colour1 textcolour5" >Change</button>
    <button id="bin" class="bb-btn colour4 textcolour5"  >Bin</button>
    <button id="delete" class="bb-btn colour7 textcolour5" >Delete</button>
    <button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>

    <legend>Title</legend>
    <input id="title" value="${data.title}" class="bb-input" />

    <div id="content" style="height:auto;margin-top:10px;margin-bottom:10px;border:solid black 1px;padding:5px" contenteditable >${data.content}</div>

    <legend>Url</legend>
    <input id="url" type="url" value="${data.url}" class="bb-input" />
    ${openLinkHTML}

    <legend>Tags</legend>
    <input id="tags" value="${data.tags}" class="bb-input" />

    <legend>Share with?</legend>
    <select id="modal-groups-select" class="bb-select" ></select>

    <legend>What can sharers do with this note?</legend>
    <select id="modal-permissions-select" class="bb-select" >
      <option value="r-" >Just read it</option>
      <option value="rw" >Read and change it</option>
    </select>

    <div>Time created: ${d1} </div>
    <div>Time updated: ${d2} </div>

    </div>
  </div>`;
  //write the html to the modal container
  document.querySelector('#modal-container').innerHTML = modalHTML;
  //write option list for permissions
  let permList = document.querySelector('#modal-permissions-select');
  //set selected val to that in the db
  permList.value = data.groupPermissions;
  //option list for groups
  document.querySelector('#modal-groups-select').innerHTML = groupsHtml;
  //select the relevant option
  document.querySelector('#modal-groups-select').value = data.groupID;
  //text editor
  new nicEditor({fullPanel : true}).panelInstance('content', {hasPanel : true});
}
//write the span and the button
function createItem( data ) {
  span = document.createElement('span');
  span.dataset.noteId=data.noteID;
  span.textContent=data.title;
  itemsContainer.appendChild(span);
  let button = document.createElement('button');
  button.classList.add("openModalBtn");
  button.textContent = "...";
  itemsContainer.appendChild(button);
  button.addEventListener('click', openNoteModal );
}
function updateItemUI( data ) {
  //takes obj with properties noteID, title 
  let spans = document.querySelectorAll('span') //TODO make sure you use 'All' you moron
  for( i=0; i<spans.length; i++ ) {
    if( spans[i].getAttribute('data-note-id') == data.noteID ) {
        //createSpan function imm below
        spans[i].innerHTML = createSpan( data )
        break;
    }
}
//write the span but not the button
function createSpan( data ) {
  //takes obj with properties noteID, url, title, type 
  return `<span data-note-id=${data.noteID} >${data.title}</span>`
}

}
function deleteItemUI( id ) {
//find the relevant span
let spans = document.querySelectorAll('span')
for( var i=0; i<spans.length; i++ ){
  if( spans[i].getAttribute('data-note-id') == id ) {
    //delete the button which follows first, otherwise we lose our place in the tree
    spans[i].nextElementSibling.remove()
    spans[i].remove()
    break;
  }
}
}