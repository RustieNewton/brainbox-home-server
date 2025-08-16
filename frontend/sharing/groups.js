/*
    group.js
*/
const ep = "sharing-ep.php";

var groupObj = {}; //container for group data

//on load, fetch groups the user owns
window.addEventListener('DOMContentLoaded', async function() {
	const obj = new Object;
	obj.command = "fetch-groups";
	var json = await sendFormData( ep, obj );
	console.log(json)

	if( json.errors == 'none' ) {
		if( json.data.length > 0 ) {
			var rows = json.data.map( writeRow ).join('\n');
			document.querySelector('#items-container').innerHTML = rows;
		} else {
			document.querySelector('#items-container').innerHTML = `You have not created any groups yet, click the add button`
		}
	}
	else if ( json.errors == 'no permission') {
		showSnackBar("You are not signed in", 3)
	} else {
		showSnackBar("Error fetching data", 3 )
	}
});
document.addEventListener('click', async e =>{

	if( e.target.id == 'update' ) {

		var obj = new Object();
		obj.command = "update-group";
		obj.groupID = groupObj.groupID;
		obj.groupName = document.querySelector('#group-name').value;
		const json = await sendFormData( ep, obj );
		if( json.errors == 'none') {
			console.log( json );
			showSnackBar( "Group updated", 3 );
		} 
		else {
			console.log(json)
			showSnackBar("Error updating", 3 );
		}
		closeModal();
	}
	if( e.target.id == 'delete' ) {
		var obj = new Object();
		obj.command = "delete-group";
		obj.groupID = groupObj.groupID;
		const json = await sendFormData( ep, obj );
		if( json.errors == 'none') {
			console.log( json );
			showSnackBar( "Group deleted", 3 );
			var rows = document.querySelector('#rows').querySelectorAll('div');
			for( var i=0; i<rows.length; i++ ) {
				console.log(rows[i])
			}
		} 
		else {
			console.log(json)
		}
	}
	if ( e.target.classList.contains('openModalBtn')) {
		//fetch the data from the button datalist, there are only 2 datapoints
		groupObj.groupID = e.target.dataset.id;
		groupObj.groupName = e.target.dataset.group;
		document.querySelector('#group-modal').innerHTML = writeModal(groupObj);
	}
	if( e.target.classList.contains('inputBtn') ) {
		document.querySelector('#add-group-modal').innerHTML = writeAddModal();
	}
	if( e.target.id == 'add' ) {

		var obj = new Object();
		obj.command = "add-group";
		obj.groupName = document.querySelector('#group-name').value;
		obj.groupPermissions = document.querySelector('#permissions-select').value;
		const json = await sendFormData( ep, obj );
		if( json.errors == 'none') {
			console.log( json );
			data = {}
			data.groupID = json.insertID;
			data.groupName = obj.groupName;
			data.permission = obj.groupPermissions;
			document.querySelector('#rows').innerHTML += writeRow( data );
			showSnackBar( "Group added", 3 );
		} else {
			console.log(json)
		}

		
	}

});

function writeRow(data) {
	return `
		<span>${data.groupName}</span>
		<button data-id="${data.groupID}" data-group="${data.groupName}" class="openModalBtn" >...</button>`
}
function writeAddModal() {
	return `    
	<div class="bb-modal-container test" >
      <div class="bb-modal-content">
      <button id="add" class="bb-btn colour1 textcolour5" >Add</button>
      <button class="closeModalBtn">&times;</button>

      <legend>Group name</legend>
      <input id="group-name" type="text" class="bb-input" />

      <legend>Permissions</legend>
	  	<select id="permissions-select" class="bb-select" >
			<option value=0 selected >Choose</option>
			<option value="r-" >See only</option>
			<option value="rw" >See and change </option>
		</select>
      </div>
    </div>`;
}

function writeModal(data) {
    return 	`
    <div class="bb-modal-container test" >
    <div class="bb-modal-content">
		<button id="update" class="bb-btn colour4 textcolour5" >Update</button>
		<button id="delete" class="bb-btn colour2 textcolour5" >Delete</button>
		<button class="closeModalBtn">&times;</button>

		<legend>Group name</legend>
		<input id="group-name" type="text" class="bb-input" value="${data.groupName}" />

    </div>
  </div>`;

}