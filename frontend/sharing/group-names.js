/*
    group.js
*/

var editableGroups;
var container = document.getElementById('items-container');
var reportContainer = document.getElementById('report-container');
var modalContainer = document.getElementById('modal-container');
var spinnerContainer = document.getElementById('spinner-container');
var hasGroups = false; // flag to control display in report container

//on load, fetch groups the user owns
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

async function initApp() {
	document.title = "Manage sharing groups";

  //add css
  createCSSlinks( "sharing.css");

  // init sharing group select list
  editableGroups = await fetchCustomGroups(); //common.js
	if( editableGroups.length > 0 ) {
		editableGroups.forEach( appendItem );
		hasGroups = true;
	} else {
		reportEmptyList();
		hasGroups = false;
	}
	//listener for add butn
	document.getElementById('add-group').addEventListener('click', writeAddModal );

  console.log('group-names.js has loaded');
}
async function updateGroup(groupid, groupname){
	if (debugging) console.log("updating group");
	var obj = new Object();
	obj.command = "update-group";
	obj.groupID = groupid; // passed
	obj.groupName = groupname; //passed
	const json = await sendFormData( ep, obj ); //ep def in common.js
	startSpinner( spinnerContainer, "Hold on" );
	if( json.errors == 'none') {
		console.log( json );
		showSnackBar( "Group updated", 3 );
		//update UI
		let spans = document.querySelectorAll('span');
		for( i=0;i<spans.length;i++) {
			if( spans[i].dataset.groupid == groupid ) {
				spans[i].textContent = obj.groupName;
				break;
			}
		}
		stopSpinner(spinnerContainer);
		closeModal();
	} 
	else {
		console.log(json)
		showSnackBar("Error updating", 3 );
	}
}
async function deleteGroup(groupid) {
	if (debugging) console.log("deleting group");
	var obj = new Object();
	obj.command = "delete-group";
	obj.groupID = groupid; //passed
	const json = await sendFormData( ep, obj );
	if( json.errors == 'none') {
		console.log( json );
		showSnackBar( "Group deleted", 3 );
		//update UI
		let spans = document.querySelectorAll('span');
		for( i=0;i<spans.length;i++) {
			if( spans[i].dataset.groupid == groupid ) {
				spans[i].nextElementSibling.remove(); //rm button first
				spans[i].remove();
				break;
			}
		}
		//check for empty list 
		if( container.innerHTML == '' ) {
			reportEmptyList();
			hasGroups = false;
		}
		closeModal();

	} 
	else {
		console.log(json);
		showSnackBar("Delete failed", 3);
	}
}
async function addGroup(groupname) {
	if (debugging) console.log("adding group");
	var obj = new Object();
	obj.command = "add-group";
	obj.groupName = groupname;
	const json = await sendFormData( ep, obj );
	if( json.errors == 'none') {
		console.log( json );
		obj.groupID = json.insertID;
		showSnackBar( "Group added", 3 );
		//update ui
		appendItem(obj);
		//clear no items report
		reportContainer.innerHTML = "";
		//close modal
		closeModal();
	} 
	else if(json.errors == "unauthorised" ) {
		reportContainer.innerHTML = "You are administrator, you can't add a sharing group";
		showSnackBar("Cannot add group", 4);
	}
	else {
		console.log(json);
		showSnackBar("Group was not added",4);
	}
}
function reportEmptyList() {
	if (debugging) console.log("reporting empty group");
	reportContainer.innerHTML = `<h3>You are not sharing with other users</h3>
	<p>Click the + button to share with someone<p/>`;
}
//add new item to display
function appendItem( data ) {
	// data = `groupID`,`groupName`
	if( debugging ) console.log(data);

	//make a new span
	var span = document.createElement('span');
	span.setAttribute('data-groupid', data.groupID ); //add data
	span.textContent = data.groupName;
	container.appendChild( span );

	//make a new button
	var newButton = document.createElement('button');
	newButton.classList.add('openModalBtn');
	newButton.textContent = "...";
	newButton.addEventListener('click', handleClick );
	container.appendChild( newButton );
}

function handleClick(e) {
	if( debugging ) console.info("handling click to button");
	let previous = e.target.previousElementSibling;
	let groupid = previous.dataset.groupid;
	let groupname = previous.textContent;
	writeModal(groupid,groupname);
}
function writeModal(groupid, groupname) {
	if (debugging) console.info("writing a modal", { groupid, groupname });

	modalContainer.innerHTML =
		`<div class="bb-modal-container viz">
			<div class="bb-modal-content">
				<button id="update" class="bb-btn colour4 textcolour5">Update</button>
				<button id="delete" class="bb-btn colour7 textcolour5">Delete</button>
				<button class="closeModalBtn" onclick="closeModal(this)">&times;</button>
				<div style="margin-top: 50px">
					<p>Retype the name if you want to change it</p>
					<input id="group-name-input" class="bb-input" value="${groupname}" autocomplete="off" />
				</div>
			</div>
		</div>`;

	const input = modalContainer.querySelector('#group-name-input');

	document.getElementById('update').addEventListener('click', async () => {
		const newName = input.value.trim();
		try {
			await updateGroup(groupid, newName);
		} catch (err) {
			console.error("Update failed:", err);
			showSnackBar("Failed to update group. Please try again.", 4);
		}
	});

	document.getElementById('delete').addEventListener('click', async () => {
		if (!confirm("Are you sure you want to delete this group?")) return;
		try {
			await deleteGroup(groupid);
		} catch (err) {
			console.error("Delete failed:", err);
			showSnackBar("Failed to delete group. Please try again.", 4);
		}
	});
}
function writeAddModal() {
	if (debugging) console.log("opening add modal");
	modalContainer.innerHTML =
   	`<div class="bb-modal-container viz" >
	    <div class="bb-modal-content">
			<button id="add" class="bb-btn colour4 textcolour5" >Add</button>
			<button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>

	    	<div style="margin-top: 50px" >
			      <legend>New group name</legend>
			      <input id="group-name" class="bb-input" autocomplete="off" />
	    	</div>
	    </div>
  	</div>`;
 	 //add listeners
	const input = modalContainer.querySelector('#group-name');
	document.getElementById('add').addEventListener('click', async () => {
		const newName = input.value.trim();
		try {
			await addGroup(newName);
		} catch (err) {
			console.error("Add failed:", err);
			showSnackBar("Failed to add group. Please try again.", 4);
		}
	});
}