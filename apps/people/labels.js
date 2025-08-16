/*
    labels.js for
    labels.php
*/

var labelObj = {};
var labelsData = [];

document.addEventListener('click', async e => {

  //we clicked a modal button
  if(e.target.classList.contains('openModalBtn')) {

    //capture id
    labelObj.labelID = e.target.previousElementSibling.dataset.labelid

    //fetch required data
    var serverData = new Object();
    serverData.command = "fetch-label-by-id";
    serverData.labelID = e.target.previousElementSibling.dataset.labelid;
    if(debugging == 2 ) console.log("sending this data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      if( debugging ) console.debug( "got some data ", json );
        //write the modal
        //NB data is an array of 1, index =0
        createModal( json.data[0] );
        //listen for close modal
        document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
        document.querySelector('#update').addEventListener('click', updateLabel );
        document.querySelector('#delete').addEventListener('click', deleteLabel );

    } 
    else {
      showSnackBar("could not fetch data", 2)
      console.log("got this message", json.errors)
    }
  }

  //open add modal
  if( e.target.id == 'open-add-modal' ) {

    writeAddModal();
    //add listeners
    document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
    document.querySelector('#add-label').addEventListener('click', addLabel );

    // //write option list for permissions
    // var permissionsSelect = document.querySelector('#modal-permissions-select');
    // var permissionsOptions = writePermissionsOptions(); //hs.js
    // permissionsSelect.innerHTML = permissionsOptions;

    // //option list for groups
    // let groupsOptions = document.querySelector('#modal-group-select');
    // groupsOptions.innerHTML = groupsHtml;

  }

});
//send to server
async function addLabel() {
  //validate
  if( isInvalidInput(document.querySelector('#label-name')) ) return;
  //if( isInvalidInput(document.querySelector('#modal-group-select')) ) return;
  // if( isInvalidInput(document.querySelector('#modal-permissions-select')) ) return;

  //get data
  var serverData = new Object();
  serverData.command = "add-label";
  serverData.label = document.querySelector('#label-name').value;
  if(debugging) console.log("sending this data ", serverData );
  //send
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    //get insertID
    var insertID = json.insertID;
 	  //add 2 bits of data to write to new row
    data = {}
    data.labelID = insertID;
    data.label = serverData.label;
    //add to html list
    appendLabelItem( data );
    //close modal
    closeModal();
    //report
    showSnackBar("Label added", 3 );  

  } 
  else {
    //report
    showSnackBar(json.errors, 3 );  

  }

}
async function updateLabel() {

  if( debugging == 2 ) console.debug('updating label');
  //validate
  if( isInvalidInput(document.querySelector('#label')) ) return;

  //get data from the modal, nb we already captured labelID
  var serverData = new Object();
  serverData.command = "update-label";
  serverData.labelID = labelObj.labelID;
  serverData.label = document.querySelector('#label').value;
  if(debugging) console.log("sending this data ", serverData );
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    updateLabelItem( serverData );
    //close modal
    closeModal();
    //report
    showSnackBar("Label updated", 3 );  

  } 
  else {
    //report
    showSnackBar(json.errors, 3 );  
  }
}
async function deleteLabel() {

  if( debugging == 2 ) console.debug('deleting label');
  //validate
  if( confirm("Are you sure?") === false ) return;

  //get data from the modal, nb we already captured labelID
  var serverData = new Object();
  serverData.command = "delete-label";
  serverData.labelID = labelObj.labelID;
  console.debug( 'sending this data ',serverData )
  if(debugging == 2) console.log("sending this data ", serverData );
  //send
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    deleteLabelItem( serverData.labelID )
    //close modal
    closeModal();
    //report
    showSnackBar("Label deleted", 3 );  

  } 
  else {
    //report
    showSnackBar(json.errors, 3 );  
  }

}
async function initApp() {

  createCSSlinks( cssUrl );
  //set the tab title
  document.title = "Labels";
  //get the data
  labelsData = await fetchCustomLabels();
  if( labelsData.length > 0 ) {
    labelsData.forEach( appendLabelItem );
  } 
  else {
    reportEmptyList();
  }
  //fetch groups
  if(debugging == 2) console.log('fetching sharing groups' );
  groupsHtml = await getGroups();
  await sleep(500);

}

//add new label to UI
function appendLabelItem( data ) {
  if( debugging == 2 ) console.log(data);

  //get the container (it is a css grid container)
  var container = document.querySelector('#items-container');

	//make a new span
	var span = document.createElement('span');
	span.setAttribute('data-labelid', data.labelID );	
	span.textContent = data.label;
	container.appendChild( span );

	//make a new button
	var newButton = document.createElement('button');
	newButton.classList.add('openModalBtn');
	newButton.textContent = "...";
	container.appendChild( newButton );

}
//update label
function updateLabelItem( serverData ) {

  //data = labelid, label
	let spans = document.querySelectorAll('#items-container span') //TODO make sure you use 'All' you moron
	for( var i=0; i<spans.length; i++ ) {
		if( spans[i].dataset.labelid == serverData.labelID ) {
      if(debugging == 2 ) console.log("found a matching span with rel id ", serverData.labelID );
		    spans[i].textContent = serverData.label //createSpan( data )
		    break;
		}
	}
}
//delete label from UI
function deleteLabelItem( id ) {

  if(debugging == 2 ) console.log("using this data to update span ", serverData );

  //data = labelid, label
	let spans = document.querySelectorAll('#items-container span') //TODO make sure you use 'All' you moron
  if(debugging == 2 ) console.log("found these spans ", spans );
	for( var i=0; i<spans.length; i++ ) {
		if( spans[i].dataset.labelid == id) {
      if(debugging == 2 ) console.log("found a matching span with rel id ", id );
		    //spans[i].remove() //clear it first TODO use .remove() ? 
        spans[i].nextElementSibling.remove();//remove button
        spans[i].remove(); //rm span
		    break;
		}
	}
}
//add modal
function writeAddModal() {
  document.querySelector('#modal-container').innerHTML = 
  `<div class="bb-modal-container test" >
    <div class="bb-modal-content" >

      <!-- buttons -->
      <button id="add-label" class="bb-btn colour1 textcolour5">Add</button>
      <button class="closeModalBtn">&times;</button>
    
      <legend>Label name</legend>
      <input id="label-name" value="" class="bb-input" type="text" placeholder="'Work phone' for example"/>

      <!-- share select list 
      <legend>Who will you share this label with?</legend>
      <select id="modal-group-select" class="bb-select" ></select>
      -->

      <!-- permissions select list 
      <legend>What can sharers do with contacts in this group?</legend>
      <select id="modal-permissions-select" class="bb-select"  ></select>
      -->

    </div>
  </div>`
  
}
//label modal
function createModal( data ) {

  document.querySelector('#modal-container').innerHTML = 
  `<div class="bb-modal-container test" >
    <div class="bb-modal-content" >

      <!-- buttons -->
      <button id="update"  class="bb-btn colour2 textcolour5">Change</button>
      <button id="delete"  class="bb-btn colour7 textcolour5">Delete forever</button>
      <button class="closeModalBtn">&times;</button>
    
      <legend>Label name</legend>
      <input id="label" value="${data.label}" class="bb-input" type="text" />

      <!-- share select list 
      <legend>Share with?</legend>
      <select id="modal-group-select" class="bb-select"  ></select>
      -->

      <!-- permissions select list 
      <legend>What can sharers do?</legend>
      <select id="modal-permissions-select" class="bb-select"  ></select >
      -->
    </div>
  </div>`;


}
