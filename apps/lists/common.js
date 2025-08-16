/*
    lists functions
*/
//addresses
const epUrl = "ep.php"
const cssUrl = "lists.css"
const searchUrl = "https://duckduckgo.com"; //FIXME this should be central, or looked up
var itemData = {} ;//container for list item when clicked
var params = {}; //url data in key:val pairs
var groupsHtml; //sharing groups option list for dropdown select elem
var hasChanged = false; //editing flag
var debugging = true;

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


//fetch list of listnames
async function fetchLists(container) {

    //fetch current data
    let fetchUrl = `${epUrl}?command=fetch-lists`;
    console.log('fetching lists from this url ', fetchUrl );
    const res = await fetch( fetchUrl );
    if( res.ok ) {
      const json = await res.json();
      console.log( json );
      // update UI
      json.data.forEach((data) => writeListnameRows(data, container));
    }
}
//write listnames to spans
function writeListnameRows( data,container ) {
    //{listID: 46, timeCreated: '2021-02-10 18:47:19', timeUpdated: '2023-09-06 20:15:53', listName: 'Bucket list', groupID: null, …}
    let span = document.createElement('span');
    span.dataset.listid = data.listID || null;
    span.dataset.groupid = data.groupID;
    span.dataset.timecreated = data.timeCreated || null;
    span.dataset.timeupdated = data.timeUpdated || null;
    span.textContent = data.listName;
    container.appendChild(span);

    let button = document.createElement('button');
    button.textContent = "...";
    button.classList.add("openModalBtn");
    container.appendChild(button);
    //add listener
    button.addEventListener('click', openListModal);
}
//update listname span
function updateListnameItem( data ) {
      let spans = document.querySelectorAll('span') //TODO make sure you use 'All' you moron
      for( i=0; i<spans.length; i++ ) {
          if( spans[i].getAttribute('data-listid') == data.listID ) {
              //spans[i].remove() //clear it first TODO use .remove() ? 
              spans[i].innerHTML = data.listName //createSpan( data )
              break;
          }
      }
}
//write the listname span but not the button
function createListnameSpan( data ) {
    //takes obj with properties bookmarkID, url, title, type 
    return `<span data-listid=${data.listID} >${data.listName}</span>`
}
//delete the listname item from spans
function deleteListnameItem( id ) {
      //find the relevant span
      let spans = document.querySelectorAll('span')
      for( var i=0; i<spans.length; i++ ){
          if( spans[i].getAttribute('data-listid') == id ) {
              //delete the button which follows first, otherwise we lose our place in the tree
              spans[i].nextElementSibling.remove()
              spans[i].remove()
              break;
          }
      }
}
async function getLists() {
    //fetch all lists
    var obj = new Object();
    obj.command = "fetch-lists";
    json = await sendFormData( epUrl, obj );
    if( json.errors == "none" ) {
      var htmlStr = json.data.map( writeOptions ).join('\n') ;
      return htmlStr;   
    } 
    else {
        console.log(json);
        showSnackBar( json.errors, 3 );
        return false;
    }
  
    function writeOptions( data ) {
      return `<option value="${data.listID}" >${data.listName}</option>`
    }
}

//list item modal
async function getListItems(listID) {

    //load items for selected list
    var obj = new Object();
    obj.command = "fetch-items";
    obj.listID = listID;
    console.log("sending data ", obj );
    var json = await sendFormData( epUrl, obj );
    console.log("got data ", json );
    if( json.errors == 'none' ) {
        if( json.data.length > 0 ) {
          //write spans to container
          document.querySelector('#items-container').innerHTML = json.data.map( createListItem ).join('\n');  
        }
        else {
          document.querySelector('#items-container').innerHTML = "Nothing to show"
        }
    } else {
      console.error(json);
      showSnackBar("Error fetching data", 3);
    }

}
function createListModal( data ) {
  
    //TODO can i format date before display, or just get PHP to get
    let displaynotes = '';
    if( itemData.hasNotes ) {
        displaynotes = `<p>There are research notes for this item, life is good</p>`
    } else {
        displaynotes = `<p>There are NO NOTES for this list item</p>`
    }
    //if we are in the shopping list, add a 'bought it' button
    if( document.querySelector('#lists-select').options[document.querySelector('#lists-select').selectedIndex].text == 'Shopping') {
    }
    return `
      <div class="bb-modal-container test" >
        <div class="bb-modal-content">
        
        <!-- buttons -->
        <button class="closeModalBtn" >&times;</button>	
        <div style="margin-top: 60px" >
          <button id="update" class="bb-btn colour1 textcolour5" >Change</button>
          <button id="done" class="bb-btn colour2 textcolour5" >Done</button>
          <button id="bin" class="bb-btn colour3 textcolour5"  >Bin</button>
          <button id="delete" class="bb-btn colour7 textcolour5" >Delete</button>
          <button id="search-web" class="bb-btn colour4 textcolour5" >Search web</button>
          <button id="add-research" class="bb-btn colour1 textcolour5" >Add research</button>
        </div>

      <legend>Summary:</legend>
      <input id="summary"  type="text" class="bb-input" value="${data.summary}" />
  
      <legend>Description:</legend>
      <div id="description" style="width:100%;border:1px solid black" contenteditable=true >${data.description}</div>
  
      <legend>Research notes:</legend>
      ${displaynotes}
      
      <legend>Web link:</legend>
      <a href="${data.url}" target="_blank" >Click to see webpage</a>
      <input id="url" type="url" class="bb-input" value="${data.url}" />
  
      <legend>Date:</legend>
      <input name="d" type="date"  value="${data.d}" />
  
      <legend>Time:</legend>
      <input name="t1" type="time" value="${data.t1}" /> 
         <input name="t2" type="time" value="${data.t2}" />
  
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
//add new item to a list from listsApp.php
function createAddModal(){
    return `
    <div class="bb-modal-container test" >
      <div class="bb-modal-content">
    
      <!-- buttons -->
      <button class="closeModalBtn" >&times;</button>	
      <button id="add-list-item" class="bb-btn colour4" >Add</button>
  
      <legend>Choose a list</legend>
      <select id="modal-lists-select" class="bb-select" ></select>
  
      <legend>Summary:</legend>
      <input id="summary"  type="text" class="bb-input" value="" />
  
      <legend>Description?</legend>
      <div id="description" class="editable" style="width:100%;border:1px solid black" contenteditable=true ></div>
  
      <legend>Web link?</legend>
      <input id="url" type="url" class="bb-input" placeholder="type to search your bookmarks"/>
  
      <legend>Date?</legend>
      <input id="d" type="date"  value="" />
  
      <legend>Time?</legend>
      <input id="t1" type="time" value="" /> 
      <input id="t2" type="time" value="" />
  
      <legend>Hashtags?</legend>
      <input id="tags" type="text" class="bb-input" value="" />
  
      <legend>Where is it?</legend>
      <input id="geoLocation" type="text" class="bb-input" value="" />
  
    </div>    
  </div>`;
}
// add an item to the display
function createListItem( data ) {
      return `<span data-listitemid="${data.listItemID}" >${data.summary}</span>
      <button class="openModalBtn" >...</button>`
}
//rewrite span
function updateListSpan( data ) {
   
    //get all spans
    let spans = document.querySelectorAll('span')
    //loop until finished
    for( i=0; i<spans.length; i++ ) {
  
      if( spans[i].getAttribute('data-listitemid') == data.listItemID ) {
        //update span but not the button!
        spans[i].innerHTML = createListSpan( data )
        break;
  
      }
    }
}
//write the span but not the button
function createListSpan( data ) {
    //takes obj with properties bookmarkID, url, title, type 
    return `<span data-listitemid=${data.listItemID} >${data.summary}</span>`
}
//del item from span list
function deleteListSpan( data ) {
    console.debug('trying to delete the item from spans')
    //find the relevant span
    let spans = document.querySelectorAll('span');
    for( i=0; i<spans.length; i++ ){
      if( spans[i].getAttribute('data-listitemid') == data.listItemID ) {
          //delete the button which follows first, otherwise we lose our place in the tree
          spans[i].nextElementSibling.remove()
          spans[i].remove()
        break;
      }
    }
}
function showAddFinish(message) {
  var html = `
  <div class="finished-container">
    <h3>${message}</h3>
    <a href="index.php" ><button class="finishBtn" >Lists</button></a>
    <a href="/index.php" ><button class="finishBtn" >Finish</button></a>
  </div>`;
  document.querySelector('#main').innerHTML = html;
}
function searchWeb() {
  //get the summary
  let summary = document.querySelector('#summary').value;
  let searchUrl = `${searchUrl}?q=${summary}`;
  window.open( searchUrl );
}
async function addListItem() {
    //validate required data first
  if( isInvalidInput(document.querySelector('#modal-lists-select')) ) return;
  if( isInvalidInput(document.querySelector('#summary')) ) return;
  if( isInvalidInput(document.querySelector('#description')) ) return;

  //get data
  var obj = new Object();
  obj.command = "insert-item";
  obj.listID = document.querySelector('#modal-lists-select').value;
  obj.summary = document.querySelector('#summary').value;
  //get the free text stuff
  //obj.description = document.querySelector('#description').innerHTML;
  obj.description= nicEditors.findEditor('description').getContent(); //for, use saveContent() for textarea
  obj.d = document.querySelector('#d').value;
  obj.t1 = document.querySelector('#t1').value;
  obj.t2 = document.querySelector('#t2').value;
  obj.tags = document.querySelector('#tags').value;
  obj.url =  document.querySelector('#url').value;
  obj.geoLocation = document.querySelector('#geoLocation').value;
  if(debugging) console.log("sending this data ", obj );
  //send
  const json = await sendFormData( epUrl, obj );
  if( json.errors == 'none' ) {
    //add the insert id to our data
    obj.listItemID = json.insertID;
    console.log("got a new list item id ", json.insertID )
    showSnackBar("Item added", 3 );
    //clear the modal
    closeModal();
    //add the item to the list
    document.querySelector('#items-container').innerHTML += createListItem( obj );
  } 
  else if (json.errors == 'permission denied' )  {
    console.log("You not have permission to add an item to this list, speak to the list owner" );
    showSnackBar("You don't have permssion to add to this list, speak to the list owner", 3 );
  }
  else {
    if(debugging) console.log(json);
  }  
}
async function updateListItem() {
      //update data obj by reading from modal
    //nb we have already captured listItemID  nb only need to add summary, not all the the data that follows, 
    //only need id and summary for updateListItem()
    itemData.command	  = "update-item"
    itemData.listID     = document.querySelector('#lists-select').value; //needed to validate permissions
    itemData.summary      = document.querySelector("#summary").value
    itemData.description  = document.querySelector("#description").innerHTML; //s/be nicedit  
    itemData.url          = document.querySelector("#url").value
    itemData.d            = document.querySelector("input[name='d']").value
    itemData.t1           = document.querySelector("input[name='t1']").value
    itemData.t2           = document.querySelector("input[name='t2']").value
    itemData.tags     	  = document.querySelector("#tags").value
    itemData.geoLocation  = document.querySelector("#geoLocation").value
    console.log('sending this data ', itemData);
    const json = await sendFormData( epUrl, itemData );
    if( json.errors == 'none' ) { 
      showSnackBar("Item updated", 3 )
      //update display
      updateListSpan( itemData )
      closeModal();	
    } 
    else if (json.errors == 'permission denied' )  {
      console.log("You not have permission to add an item to this list, speak to the list owner" );
      showSnackBar("You don't have permssion to add to this list, speak to the list owner", 3 );
    }
    else {
      console.error('db error ', json );
      showSnackBar("error, not updated", 3 )
    } 
}
async function deleteListItem() {

  console.log("deleting")
  var obj = new Object();
  obj.command = "delete-item";
  obj.listItemID = itemData.listItemID;
  obj.listID = itemData.listID; //for permissions check
  console.debug("sending data ", obj );
  const json = await sendFormData( epUrl, obj );
  if( json.errors == 'none' ) {
    //need to delete from the ui
    deleteListSpan( itemData );
    closeModal(); 
    showSnackBar("you have deleted it forever", 3 )
  } else {
    console.log('some kind of error ', json.errors )
    showSnackBar( json.errors, 3 )
  }
}
async function binListItem() {
  console.log("binning item");
  var obj = new Object();
  obj.command = "bin-item";
  obj.listItemID = itemData.listItemID;
  obj.listID = itemData.listID; //for permissions check
  console.debug("sending data ", obj );
  const json = await sendFormData( epUrl, obj );
  if( json.errors == 'none' ) {
    //need to delete from the ui
    deleteListSpan( itemData );
    closeModal(); 
    showSnackBar("you have binned it temporarily", 3 );
  } else {
    console.log('some kind of error ', json.errors )
    showSnackBar( json.errors, 3 )
  }
}
async function flagAsDone() {
  console.log("flagging item as done");
  var obj = new Object();
  obj.command = "item-done";
  obj.listItemID = itemData.listItemID;
  obj.listID = itemData.listID; //for permissions check
  console.debug("sending data ", obj );
  const json = await sendFormData( epUrl, obj );
  if( json.errors == 'none' ) {
    //need to delete from the ui
    deleteListSpan( itemData );
    closeModal(); 
    showSnackBar("you have marked the item as done", 3 );
  } else {
    console.log('some kind of error ', json.errors )
    showSnackBar( json.errors, 3 )
  }
}
function addResearchNote() {
  if( debugging) console.debug('you want to add a research note, that is laudable');
	//write a modal, or direct to the page
	window.open(`/apps/research/index.php?listItemID=${itemData.listItemID}`);
}