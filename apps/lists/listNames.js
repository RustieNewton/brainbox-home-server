/*
    listNames.js 
    for listNames.php
*/

//struct for lists  nb the obj properties are all lower case => data- cant handle  listID, only listId or listid
//the bb db has syntax listID, so keep it simple! TODO do I need serveruserID ?? don't think so

//container obj for list data
var listObj = {
  listID: null,
  listName: '',
  permissions: '',
  groupID: null,
  command: ''
}
var groups;
let container = document.querySelector('#items-container'); // fixme global please


//init
async function initApp() {

  createCSSlinks( cssUrl )
  console.log('init- added css link')

  //set the tab title
  document.title = "List names";
  
  //fetch sharing groups
  console.log('fetching sharing groups' );
  groups = await fetchAllGroups();
  console.debug( "groups fetched", groups);

  //get the existing lists and display
  let container = document.getElementById('items-container');
  await fetchLists(container); // common.js

  //add open add modal listener
  document.getElementById('open-add-modal').addEventListener('click', openAddModal);
}
async function openListModal(e) {
    //get data
    listObj.listID = e.target.previousElementSibling.dataset.listid;
    var json = await getListData();
    if(debugging) console.log("got some data ", json );
    if( json.errors == 'none') {
       writeListModal( json.data[0] );

    }
    else {
      showSnackBar("could not fetch list data", 2)
      console.log("got this message", json.errors)
    }
}
//modals
function writeListModal(data) {

      //write the modal
      let modal = writeListnameModal( data );
      document.querySelector('#modal-container').innerHTML = modal;  
          
      //option list for groups
      let selectListElem = document.querySelector('#modal-group-select');
      appendGroupOptions( selectListElem, groups );
      selectListElem.value = data.groupID;

      //write permissions options and set 
      let permissionsSelect = document.getElementById('modal-permissions-select');
      appendPermissionsOption( permissionsSelect );
      permissionsSelect.value = data.groupPermissions;
      // add listeners
      document.querySelector('#see-list').addEventListener('click', seeList );
      document.querySelector('#update').addEventListener('click', updateList );
      document.querySelector('#bin').addEventListener('click', binList );
      document.querySelector('#delete').addEventListener('click', deleteList );
}
function writeListnameModal( listObj ) {
  return `
  <div class="bb-modal-container" >
    <div class="bb-modal-content" >

      <!-- buttons -->
      <button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>
      <div style="margin-top: 60px" >
        <button id="update"  class="bb-btn colour2 textcolour5" >Change</button>
        <button id="delete"  class="bb-btn colour7 textcolour5">Delete</button>
        <button id="bin"     class="bb-btn colour3 textcolour5">Bin</button>
        <button id="see-list" class="bb-btn colour1 textcolour5">Get list</button>
      </div>
    
      <legend>List name</legend>
      <input id="list-name" value="${listObj.listName}" class="bb-input" type="text" />

      <!-- share select list -->
      <legend>Share with?</legend>
      <select id="modal-group-select" class="bb-select" ></select>

      <!-- permissions select list -->
      <legend>What can sharers do?</legend>
      <select id="modal-permissions-select" class="bb-select" ></select>

      <div>Time created: ${listObj.timeCreated} </div>
      <div>Time updated: ${listObj.timeUpdated} </div>

    </div>
  </div>`
}
function openAddModal() {

  //write modal
  var html = writeAddModal();
  document.querySelector('#modal-container').innerHTML = html;

  //write groups select
  let selectListElem = document.querySelector('#modal-group-select');
  appendGroupOptions( selectListElem, groups );

  //write permissions
  let permissionsSelect = document.getElementById('modal-permissions-select');
  appendPermissionsOption( permissionsSelect );

  //add event listeners
  document.querySelector('#add-list').addEventListener('click', addList );
}
function writeAddModal() {
  return `    
  <div class="bb-modal-container test" >
    <div class="bb-modal-content">
      <!-- buttons -->
      <button id="add-list" class="bb-btn  colour1 textcolour5" >Add</button>
      <button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>

      <div style="margin-top:60px" >
        <legend>List name</legend>
        <input id="list-name" class="bb-input" autocomplete="off" />

        <legend>Share with?</legend>
        <select id="modal-group-select" class="bb-select" ></select>

        <legend>What can sharers do with this note?</legend>
        <select id="modal-permissions-select" class="bb-select" ></select>
      </div>
    </div>
  </div>`;
}

//nav
function seeList() {
  let url = `listsApp.php?listID=${listObj.listID}`
  //load new window
  window.location = url;    
}
//change db
async function addList() {
    //validate
    if( isInvalidInput( document.querySelector('#list-name') ) ) return;
    if( isInvalidInput( document.querySelector('#modal-group-select') ) ) return;
    if( isInvalidInput( document.querySelector('#modal-permissions-select') ) ) return;

    //create serverObj
    var serverData = new Object();
    serverData.command = "insert-list";
    serverData.listName = document.querySelector('#list-name').value;
    serverData.groupID = document.querySelector('#modal-group-select').value;
    serverData.groupPermissions = document.querySelector('#modal-permissions-select').value;

    //send
    if(debugging) console.log("sending data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    //handle reply
    if( json.errors == 'none' ) {
      //pass id to data obj
      serverData.listID = json.insertID;
      // appendToDisplay( serverData );
      writeListnameRows( serverData, container );
      showSnackBar("list added", 2 );
    } else {
      showSnackBar("could not add list", 2)
      console.log("got this message", json.errors)
    }
}
async function getListData() {
  var serverData = new Object();
  serverData.command = "fetch-list-by-id";
  serverData.listID = listObj.listID;
  var json = await sendFormData( epUrl, serverData );
  return json;
}
async function updateList() {
  console.debug('updating list')
  //get data from the modal
  listObj.command = "update-list"
  listObj.listName = document.querySelector('#list-name').value
  listObj.groupID = document.querySelector("#modal-group-select").value
  listObj.groupPermissions = document.querySelector("#modal-permissions-select").value

  console.debug( 'using this object ',listObj )
  //write obj to form data
  formData = new FormData()
  objectToFormData( formData, listObj )  //homeServer.js
  const res = await fetch( epUrl, {
    method: "POST",
    body: formData
  });

  if(res.ok) {
      const json = await res.json();
      if( json.errors == 'none' ) { 
        showSnackBar("List updated", 3 );
        //update the rel span
        updateListnameItem( listObj );

      } else {
        console.log('db error', json.dberror );
        console.log("data recd was ", json.dataRecd );
        showSnackBar("error, list not updated", 3 );
      }  

  } else {
    showSnackBar("could not connect to server")
  }
}
async function binList() {
  let url = `${ep}?command=bin-list&listID=${listObj.listID}`;
  const res = await fetch( url );
  if( res.ok ) {
    const json = await res.json();
    if(debugging) console.log( json )
    //display snackbar ok message
    if( json.errors == 'none') {
      showSnackBar("list deleted", 3 )
      deleteListnameItem( listObj.listID )
    } else {
      showSnackBar("could not bin the list", 2)
      console.log("got this message", json.errors)
    }
  }     
}
async function deleteList() {
  var yes = confirm("Are you sure you want to delete this list?");
  if(yes === false ) return;

    //create serverObj
    var serverData = new Object();
    serverData.command = "delete-list";
    serverData.listID = listObj.listID;
    //send
    if(debugging) console.log("sending data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    //handle reply
    if( json.errors == 'none' ) {
      closeModal();
      deleteListnameItem( listObj.listID );
      showSnackBar("list deleted", 2 );
    } else {
      showSnackBar("could not add list", 2)
      console.log("got this message", json.errors)
    } 
}
