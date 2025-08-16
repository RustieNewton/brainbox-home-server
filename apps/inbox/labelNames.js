/* supporting labelNames.php   labelNames.js */


//container obj for label data
//FIXME this doesn't really help much
var labelObj = {
  labelID: null,
  labelName: ''
}
//init on load
window.addEventListener('load', async e => {

    //set the tab title
    document.title = "Email labels";

    createCSSlinks( cssUrl );

    //get the lists data
    var labelData = await getLabels();
    writeLabels(labelData);
 
    //clear the add new email label input, just in case
    document.querySelector( "#newLabelName" ).value = "";
 
});

document.addEventListener('click', async e => {

  //we clicked a modal button
  if(e.target.classList.contains('openModalBtn')) {

    labelObj = {} //reset data
    labelObj.labelID   = e.target.previousElementSibling.dataset.labelid;
    labelObj.labelName = e.target.previousElementSibling.innerText;
    //write modal html with list data
    createModal( labelObj );
  }

  //load emails for selected label
  if( e.target.id == 'see-emails' ) {
    let url = `emailApp.php?labelID=${labelObj.labelID}`
    //load new window
    window.location = url;    
  }

  //add label
  if( e.target.id == 'add' ) {
    //validate
    if( isInvalidInput( document.querySelector('#newLabelName') ) ) return;

    //collect data
    let newName = document.querySelector("#newLabelName").value;
    var serverData = new Object();
    serverData.command = "add-label";
    serverData.labelName = newName;
    const json = await sendFormData( ep, serverData );
    if( json.errors == 'none' ) {
      showSnackBar( "Label added", 3 );
      //capture new insert id
      serverData.labelID = json.insertID;
      //update UI
      addLabel(serverData);
      //clear input
      document.querySelector('#newLabelName').value = "";
    }
  }

  //update label
  if( e.target.id == 'update' ) {

    console.debug('updating label')
    //get data from the modal
    labelObj.command = "update-label"
    labelObj.labelName = document.querySelector('#labelName').value
    labelObj.labelID = labelObj.labelID
    console.debug( 'using this object ',labelObj )

    //write obj to form data
    formData = new FormData()
    objectToFormData( formData, labelObj )  //homeServer.js
    const res = await fetch( ep, {
      method: "POST",
      body: formData
    });

    if(res.ok) {
        const json = await res.json();
        if( json.errors == 'none' ) { 
          showSnackBar("Label updated", 3 )
          updateItem( labelObj )

        } else {
          console.log('db error', json.dberror )
          console.log("data recd was ", json.dataRecd )
          showSnackBar("error, list not updated", 3 )
        }  

    } else {
      showSnackBar("could not connect to server")
    }
  }
 
  //delete label
  if( e.target.id == 'delete' ) {
    if( confirm( "Are you sure?") == false ) return;

    let url = `${ep}?command=delete-label&labelID=${labelObj.labelID}`;
    const res = await fetch( url );
    if( res.ok ) {
      const json = await res.json();
      console.log( json )
      //display snackbar ok message
      if( json.errors == 'none') {
        console.log("deleting lable with this id ", labelObj.labelID)
        deleteItem( labelObj.labelID );
        closeModal();
        showSnackBar("Label deleted", 3 );
        //reset the modal obj
        labelObj = {};
      } 
      else {
        showSnackBar("could not delete label", 2)
        console.log("got this message", json.errors)
      }
    } else {
      const text = await res.text()
      console.log('raw response message is ', text )
    }  
  }

});

async function initApp() {
  console.log("labelNames.js loaded, initApp() not doing much ")
}
function createModal( labelObj ) {

  const html = `
    <div class="bb-modal-container" >
      <div class="bb-modal-content" >

        <!-- buttons -->
        <button id="update"  class="bb-btn colour2 textcolour5">Change</button>
        <button id="delete"  class="bb-btn colour7 textcolour5">Delete</button>
        <button id="see-emails" class="bb-btn colour1 textcolour5">See emails</button>
        <button class="closeModalBtn">&times;</button>
      
        <legend>Label name</legend>
        <input id="labelName" value="${labelObj.labelName}" class="bb-input" type="text" />

      </div>
    </div>`;
    document.querySelector('#modal-container').innerHTML = html;
    //add close modal event listener
    document.querySelector('.closeModalBtn').addEventListener('click', closeModal );

}
function writeLabels(labelData) {

  var html = labelData.map( writeRow ).join('\n') 
  document.querySelector('#items-container').innerHTML = html;
  return;

}
function writeRow( data ) {
  return `
  <span class="items" data-labelid="${data.labelID}" >${data.labelName}</span> 
  <button class="openModalBtn" >...</button>`
}
function addLabel( data) {
  var html = writeRow( data );
  document.querySelector('#items-container').innerHTML += html;
}
function updateItem( data ) {
	let spans = document.querySelectorAll('span') //TODO make sure you use 'All' you moron
	for( var i=0; i<spans.length; i++ ) {
		if( spans[i].getAttribute('data-labelid') == data.labelID ) {
		    spans[i].innerHTML = data.labelName
		    break;
		}
	}
}
function deleteItem( id ) {
	//find the relevant span
	let spans = document.querySelectorAll('span');
	for( var i=0; i<spans.length; i++ ){
		if( spans[i].getAttribute('data-labelid') == id ) {
      console.log("deleting label span");
			//delete the button which follows first, otherwise we lose our place in the tree
			spans[i].nextElementSibling.remove();
			spans[i].remove();
			break;
		}
	}
}
