/*
	user groups sharing UI page
*/

var serverUsers; // pop by server fetch
var editableGroups;
const groupSelectElem = document.getElementById('group-select');
const dropzoneOUT = document.getElementById('dropzoneOUT');
const dropzoneIN = document.getElementById('dropzoneIN');
const dropzones = [document.getElementById('dropzoneIN'), document.getElementById('dropzoneOUT')];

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

    //init users
    serverUsers = await fetchUsers(); 
    //data fmt = [ {serveruserID: 77, serverUser: 'Eric Idle'} ], 
    // [{serveruserID: 77, serverUser: 'John Cleese'}] 
		initUsers(serverUsers); //create an icon and make it draggable
		// initCustomDrag(document.querySelectorAll('.userIcon'));

    // init sharing group select list
    editableGroups = await fetchCustomGroups(); //common.js

    //write it to select list
    writeSelectList(groupSelectElem, editableGroups);
		groupSelectElem.addEventListener('change', async (e)=> {
		groupID = e.target.value;
		if( groupID == 0 ) {
			return; //choose option has value 0
		}
		
		let usersInGroup = await getUsersInSelectedGroup(groupID);
		if( usersInGroup.length == 0 ) {
			//put all users listed in in the id="dropzoneOUT" elem 
			console.info("no users in this group")			
			showSnackBar("No users in this group", 4 );
		} 
		else {
			//put all users in the id="dropzoneIN" elem 
			console.info("found some users in this group");
			showSnackBar("Here are the users for this group", 4 );
		}
		sortUsers(usersInGroup);
	});

  console.log('usergroups.js has loaded');
}
function initCustomDrag(icons) {
	icons.forEach(icon => {
		const startDrag = (startX, startY, el, startZone, offsetX, offsetY) => {
			const onMove = (moveX, moveY) => {
				const newX = moveX - startZone.getBoundingClientRect().left - offsetX;
				const newY = moveY - startZone.getBoundingClientRect().top - offsetY;
				el.style.left = `${newX}px`;
				el.style.top = `${newY}px`;
			};

			const onEnd = async (endX, endY) => {
				document.removeEventListener('mousemove', mouseMove);
				document.removeEventListener('mouseup', mouseUp);
				document.removeEventListener('touchmove', touchMove);
				document.removeEventListener('touchend', touchEnd);

				let finalZone = null;
				for (const zone of dropzones) {
					const rect = zone.getBoundingClientRect();
					if (
						endX >= rect.left && endX <= rect.right &&
						endY >= rect.top && endY <= rect.bottom
					) {
						finalZone = zone;
						break;
					}
				}

				if (finalZone) {
					finalZone.appendChild(el);
					const zoneRect = finalZone.getBoundingClientRect();
					const newX = endX - zoneRect.left - offsetX;
					const newY = endY - zoneRect.top - offsetY;
					el.style.left = `${newX}px`;
					el.style.top = `${newY}px`;
				} else {
					startZone.appendChild(el);
					el.style.left = originalLeft;
					el.style.top = originalTop;
					finalZone = startZone;
				}

				await updateGroup({
					userId: el.dataset.userId,
					startZone: startZone.id,
					finalZone: finalZone.id
				});
			};

			// Mouse events
			const mouseMove = e => onMove(e.clientX, e.clientY);
			const mouseUp = e => onEnd(e.clientX, e.clientY);

			// Touch events
			const touchMove = e => {
				const touch = e.touches[0];
				onMove(touch.clientX, touch.clientY);
			};
			const touchEnd = e => {
				const touch = e.changedTouches[0];
				onEnd(touch.clientX, touch.clientY);
			};

			document.addEventListener('mousemove', mouseMove);
			document.addEventListener('mouseup', mouseUp);
			document.addEventListener('touchmove', touchMove, { passive: false });
			document.addEventListener('touchend', touchEnd);
		};

		// Start drag on mouse
		icon.addEventListener('mousedown', e => {
			e.preventDefault();

			const el = e.currentTarget;
			//add some drag styling
			el.classList.add('dragging');
			const startZone = el.parentElement;
			const originalLeft = el.style.left;
			const originalTop = el.style.top;
			const iconRect = el.getBoundingClientRect();
			const offsetX = e.clientX - iconRect.left;
			const offsetY = e.clientY - iconRect.top;
			startDrag(e.clientX, e.clientY, el, startZone, offsetX, offsetY);
		});

		// Start drag on touch
		icon.addEventListener('touchstart', e => {
			e.preventDefault();
			const touch = e.touches[0];
			const el = e.currentTarget;
			//add some drag styling
			el.classList.add('dragging');
			const startZone = el.parentElement;
			const originalLeft = el.style.left;
			const originalTop = el.style.top;
			const iconRect = el.getBoundingClientRect();
			const offsetX = touch.clientX - iconRect.left;
			const offsetY = touch.clientY - iconRect.top;
			startDrag(touch.clientX, touch.clientY, el, startZone, offsetX, offsetY);
		}, { passive: false });
	});
}
async function updateGroup(data){
	/*	
		data.userId = serveruserID,
		data.startZone: dropzoneIN or dropzoneOUT
		data.finalZone: dropzoneIN or dropzoneOUT
	*/
	//the logic follows
	console.info("handle user icon move", data);
	//ignore move if no group has been selected 
	if( groupSelectElem.value ==  0 ) {
		showSnackBar("Select a group first",3);
		return;
	}
	//handle the data
	if( data.startZone == "dropzoneOUT" && data.finalZone == "dropzoneIN") {
		if( debugging ) console.info("user placed IN to the group");
		const serverData = {
			command: "add-user-to-group",
			serveruserID: data.userId,
			groupID: groupSelectElem.value
		};
		const json = await sendFormData( ep, serverData );
		if( json.errors == "none" ){
			if( debugging ) console.info("db updated");
			showSnackBar("Updated",3);
		} 
		else {
			if( debugging ) console.info("db updated");
			showSnackBar("Not updated",3);
			//mv the icon back to the startZone

		}
	}

	if( data.startZone == "dropzoneIN" && data.finalZone == "dropzoneOUT") {
		if( debugging ) console.info("user placed OUT of the group");
		const serverData = {
			command: "delete-user-from-group",
			serveruserID: data.userId,
			groupID: groupSelectElem.value
		};
		const json = await sendFormData( ep, serverData );
		if( json.errors == "none" ){
			if( debugging ) console.info("db updated");
			showSnackBar("Updated",3);
		} 
		else {
			if( debugging ) console.info("db updated");
			showSnackBar("Not updated",3);
			//mv the icon back to the startZone

		}
	}
	// every other move is ignored
}
function initUsers(users) {
	//an arr of 8 colours assuming no more than 8 users
	const colours = ['green', 'indigo', 'pink', 'yellow', 'blue', 'red','orange','violet'];

	const ICON_SIZE = 80;
	const PADDING = 10;
	const MAX_TRIES = 100;
	const usedPositions = [];

	const zoneWidth = dropzoneOUT.clientWidth;
	const zoneHeight = dropzoneOUT.clientHeight;

	const icons = [];

	for (let i = 0; i < users.length; i++) {
		const user = users[i];
		const userIcon = document.createElement('div');
		userIcon.draggable = true;
		userIcon.style.background = colours[i % colours.length];
		userIcon.classList.add('userIcon');
		userIcon.dataset.userId = user.serveruserID;
		userIcon.innerHTML = user.serverUser.replace(' ', '<br>');

		// Random non-overlapping position
		let placed = false;
		for (let tries = 0; tries < MAX_TRIES && !placed; tries++) {
			const x = Math.floor(Math.random() * (zoneWidth - ICON_SIZE - PADDING));
			const y = Math.floor(Math.random() * (zoneHeight - ICON_SIZE - PADDING));

			const overlap = usedPositions.some(pos => {
				const dx = pos.x - x;
				const dy = pos.y - y;
				return Math.abs(dx) < ICON_SIZE && Math.abs(dy) < ICON_SIZE;
			});

			if (!overlap) {
				userIcon.style.left = `${x}px`;
				userIcon.style.top = `${y}px`;
				usedPositions.push({ x, y });
				placed = true;
			}
		}

		if (!placed) {
			console.warn('Could not place user without overlap:', user.serverUser);
			userIcon.style.left = '0px';
			userIcon.style.top = '0px';
		}

		dropzoneOUT.appendChild(userIcon);
		icons.push(userIcon); // save the actual icon
	}

	// Now pass DOM icons to drag init
	initCustomDrag(icons);
}
function sortUsers(usersInGroup) {
	console.info("sorting users");

	const iconSize = 80; // assumes .userIcon is 80x80
	const padding = 10;

	document.querySelectorAll('.userIcon').forEach(icon => {
		const userId = parseInt(icon.dataset.userId);
		const isInGroup = usersInGroup.some(u => u.serveruserID === userId);

		const targetZone = isInGroup ? dropzoneIN : dropzoneOUT;
		targetZone.appendChild(icon);

		const zoneWidth = targetZone.clientWidth;
		const zoneHeight = targetZone.clientHeight;

		const maxX = zoneWidth - iconSize - padding;
		const maxY = zoneHeight - iconSize - padding;

		const randomX = Math.floor(Math.random() * maxX);
		const randomY = Math.floor(Math.random() * maxY);

		icon.style.left = `${randomX}px`;
		icon.style.top = `${randomY}px`;
	});
}
function writeSelectList( container, data ) {
	//append none option
	writeChooseOption( container ); //hs.js
	data.forEach(appendOptions)
	//add other options from editableGroups
	function appendOptions( item ) {
		var elem = document.createElement("option");
        elem.value = item.groupID;
        elem.textContent = item.groupName;
		container.appendChild(elem);
	}	
}
async function getUsersInSelectedGroup(groupID) {
	const serverData = {
		command: "fetch-users-in-group",
		groupID: groupID
	}
	console.info("sending data", serverData);
	const json = await sendFormData(ep, serverData );
	if( json.errors == "none") {
		console.info(json);
		return json.data;
	} else {
		console.error(json.errors);
	}
}
