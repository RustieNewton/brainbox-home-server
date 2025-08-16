/*
    relationshipNames.js
*/

var relationshipObj = {};

document.addEventListener('click', async e => {

  //we clicked a modal button - existing relationship
  if(e.target.classList.contains('openModalBtn')) {

    //capture id
    relationshipObj.relationshipID = e.target.previousElementSibling.dataset.relationshipid

    //fetch required data
    var serverData = new Object();
    serverData.command = "fetch-relationship-by-id";
    serverData.relationshipID = relationshipObj.relationshipID;
    if(debugging == 2 ) console.log("sending this data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      //write the modal
      createModal( json.data[0] );
      //listeners
      document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
      document.querySelector('#update').addEventListener('click', updateRelationship );
      document.querySelector('#delete').addEventListener('click', deleteRelationship );

      //option list for groups
      let groupsSelect = document.querySelector('#modal-group-select');
      groupsSelect.innerHTML = groupsHtml;
      //select the relevant option
      groupsSelect.value = json.data[0].groupID;
      //write option list for permissions
      var permissionsSelect = document.querySelector('#modal-permissions-select');
      var permissionsOptions = writePermissionsOptions(); //hs.js
      permissionsSelect.innerHTML = permissionsOptions;
      //set the corr value
      permissionsSelect.value = json.data[0].groupPermissions;
    } 
    else {
      showSnackBar("could not fetch data", 2)
      console.log("got this message", json.errors)
    }
  }

  //open add modal
  if( e.target.id == 'open-add-relationship-modal' ) {
    if(debugging) console.log("opening modal")
    writeAddModal();
    
    //option list for groups
    let groupsOptions = document.querySelector('#modal-group-select');
    groupsOptions.innerHTML = groupsHtml;
    //write option list for permissions
    var permissionsSelect = document.querySelector('#modal-permissions-select');
    var permissionsOptions = writePermissionsOptions(); //hs.js
    permissionsSelect.innerHTML = permissionsOptions;
    //create listeners
    document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
    document.querySelector('#add-relationship').addEventListener('click', addRelationship );
  }

});
async function initApp() {

  createCSSlinks( cssUrl );
  //set the tab title
  document.title = "Relationships";
  //get the data
  relationshipsData = await fetchUserRelationships(); //rtns data
  if( relationshipsData.length > 0 ) {
    relationshipsData.forEach( appendRelationshipItem );
  } 
  else {
    reportEmptyList();
  }
  //fetch groups
  if(debugging == 2) console.log('fetching sharing groups' );
  groupsHtml = await getGroups();
  await sleep(500);


}
async function addRelationship() {
  //validate
  if( isInvalidInput(document.querySelector('#relationship-name')) ) return;
  if( isInvalidInput(document.querySelector('#modal-group-select')) ) return;
  if( isInvalidInput(document.querySelector('#modal-permissions-select')) ) return;

  //get data
  var serverData = new Object();
  serverData.command = "add-relationship";
  serverData.relationshipName = document.querySelector('#relationship-name').value;
  serverData.groupID = document.querySelector('#modal-group-select').value;
  serverData.groupPermissions = document.querySelector('#modal-permissions-select').value;
  if(debugging) console.log("sending this data ", serverData );
  //send
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    //get insertID
    var insertID = json.insertID;
 	  //add 2 bits of data to write to new row
    data = {}
    data.relationshipID = insertID;
    data.relationshipName = serverData.relationshipName;
    //add to html list
    appendRelationshipItem( data );
    //close modal
    closeModal();
    //report
    showSnackBar("Relationship added", 3 );  

  } 
  else {
    //report
    showSnackBar(json.errors, 3 );  

  }

}
async function updateRelationship() {

  if( debugging == 2 ) console.debug('updating relationship');
  //validate
  if( isInvalidInput(document.querySelector('#relationship-name')) ) return;
  if( isInvalidInput(document.querySelector('#modal-group-select')) ) return;
  if( isInvalidInput(document.querySelector('#modal-permissions-select')) ) return;

  //get data from the modal, nb we already captured relationshipID
  var serverData = new Object();
  serverData.command = "update-relationship";
  serverData.relationshipID = relationshipObj.relationshipID;
  serverData.relationshipName = document.querySelector('#relationship-name').value
  serverData.groupID = document.querySelector("#modal-group-select").value
  serverData.groupPermissions = document.querySelector("#modal-permissions-select").value
  console.debug( 'sending this data ',serverData )
  if(debugging) console.log("sending this data ", serverData );
  //send
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    updateRelationshipItem( serverData )
    //close modal
    closeModal();
    //report
    showSnackBar("Relationship updated", 3 );  

  } else {
    //report
    showSnackBar(json.errors, 3 );  
  }
}
async function deleteRelationship() {
  if( debugging == 2 ) console.debug('deleting relationship');
  //validate
  if( confirm("Are you sure?") === false ) return;

  //get data from the modal, nb we already captured relationshipID
  var serverData = new Object();
  serverData.command = "delete-relationship";
  serverData.relationshipID = relationshipObj.relationshipID;
  console.debug( 'sending this data ',serverData )
  if(debugging == 2) console.log("sending this data ", serverData );
  //send
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    deleteItem( serverData.relationshipID )
    //close modal
    closeModal();
    //report
    showSnackBar("Relationship delete", 3 );  

  } else {
    //report
    showSnackBar(json.errors, 3 );  
  }

}

//add new item
function appendRelationshipItem( data ) {
  if( debugging == 2 ) console.log(data);
  //get the container (it is a css grid container)
  var container = document.querySelector('#items-container');

	//make a new span
	var span = document.createElement('span');
	span.setAttribute('data-relationshipid', data.relationshipID );	
	span.textContent = data.relationshipName;
	container.appendChild( span );

	//make a new button
	var newButton = document.createElement('button');
	newButton.classList.add('openModalBtn');
	newButton.textContent = "...";
	container.appendChild( newButton );
  //the container is a css grid, which looks after the layout, we just have to append span+button
}
//update item
function updateRelationshipItem( serverData ) {

  if(debugging == 2 ) console.log("using this data to update span ", serverData );

  //data = relationshipid, relationshipName
	let spans = document.querySelectorAll('#items-container span') //TODO make sure you use 'All' you moron
  if(debugging == 2 ) console.log("found these spans ", spans );
	for( var i=0; i<spans.length; i++ ) {
		if( spans[i].dataset.relationshipid == serverData.relationshipID ) {
      if(debugging == 2 ) console.log("found a matching span with rel id ", serverData.relationshipID );
		    //spans[i].remove() //clear it first TODO use .remove() ? 
		    spans[i].textContent = serverData.relationshipName //createSpan( data )
		    break;
		}
	}
}
//modals
function writeAddModal() {
  document.querySelector('#modal-container').innerHTML = 
  `<div class="bb-modal-container test" >
    <div class="bb-modal-content" >

      <!-- buttons -->
      <button id="add-relationship" class="bb-btn colour1 textcolour5">Add</button>
      <button class="closeModalBtn">&times;</button>
    
      <legend>Relationship name</legend>
      <input id="relationship-name" value="" class="bb-input" type="text" placeholder="'Schoolfriends' for example"/>

      <!-- share select list -->
      <legend>Who will you share this group with?</legend>
      <select id="modal-group-select" class="bb-select" ></select>

      <!-- permissions select list -->
      <legend>What can sharers do with contacts in this group?</legend>
      <select id="modal-permissions-select" class="bb-select"  ></select>

    </div>
  </div>`;
}
function createModal( data ) {

  document.querySelector('#modal-container').innerHTML = 
  `<div class="bb-modal-container test" >
    <div class="bb-modal-content" >

      <!-- buttons -->
      <button id="update"  class="bb-btn colour2 textcolour5">Change</button>
      <button id="delete"  class="bb-btn colour7 textcolour5">Delete forever</button>
      <button class="closeModalBtn">&times;</button>
    
      <legend>Relationship name</legend>
      <input id="relationship-name" value="${data.relationshipName}" class="bb-input" type="text" />

      <!-- share select list -->
      <legend>Share with?</legend>
      <select id="modal-group-select" class="bb-select"  ></select>

      <!-- permissions select list -->
      <legend>What can sharers do?</legend>
      <select id="modal-permissions-select" class="bb-select"  ></select>

    </div>
  </div>`;


}
