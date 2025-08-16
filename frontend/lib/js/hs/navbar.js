/*
  navbar.js
  to handle nav menu modal (hamburger)
  to handle notifications icon (bell)
  handle search box ?
  handle user location notification
  handle geolocation ?
  handles suggestion box, in the footer
  functions are in 

*/


document.addEventListener('click', async e => {
	var modal = document.querySelector('#modal-nav-container');

	//open menu modal
	if( e.target.classList.contains('open-nav-menu') ) {
		let modalHTML = writeMenuModal();
		modal.innerHTML = modalHTML;

	}
	//open notification modal
	if( e.target.classList.contains('open-nav-notif') ) {
		let modalHTML = writeNotificationModal();
		modal.innerHTML = modalHTML;
	}
	//open connection status modal
	if( e.target.id == 'connection-status' ) {
		let modalHTML = writeConnStatusModal();
		modal.innerHTML = modalHTML;
	}
	//footer suggestion button
	if( e.target.id == 'improve-page-btn' ) {
		let modalHTML = writeSuggestionModal(); //? where is this
		modal.innerHTML = modalHTML;
		//set up the editor
		new nicEditor().panelInstance('suggestion');
		//listener
		document.querySelector('#add-suggestion').addEventListener('click', addSuggestion );
	}

});
function writeMenuModal() {
	//set sing out or sign in button
	var signInNav;
	if( serverObj.timeRemaining == 0 ) {
		//offer sign in nav
		signInNav = `<a href="/auth/signIn.php" class="modalSpatialNavigationElement menu-bar-item"><i class="fa fa-sign-in fa-fw" ></i> Sign in</a>`
	} else {
		//offer sign out
		signInNav = `<a href="/auth/signOut.php" class="modalSpatialNavigationElement menu-bar-item"><i class="fa fa-sign-out fa-fw" ></i> Sign out</a>`
	}
	//write the html
	return `
	<div class="bb-modal-container viz" >
	    <div  class="bb-modal-content" >
		  <div class="closeModalBtn modalSpatialNavigationElement" onclick="closeModal(this)">&times;</div>
		  <a href="/apps.php" class="modalSpatialNavigationElement menu-bar-item" style="margin-top: 60px" ><i class="fa fa-th fa-fw"></i> Your apps</a>
		  <a href="/apps/" class="modalSpatialNavigationElement menu-bar-item"><i class="fa fa-android fa-fw"></i> Manage apps</a>
		  <a href="/backup/" class="modalSpatialNavigationElement menu-bar-item"><i class="fa fa-lock fa-fw" ></i> Backup</a>
		  <a href="/recover/" class="modalSpatialNavigationElement menu-bar-item"><i class="fa fa-undo fa-fw" ></i> Recover files & data</a>
		  <a href="/users/" class="modalSpatialNavigationElement menu-bar-item"><i class="fa fa-user fa-fw" ></i> Users</a>
		  <a href="/sharing/" class="modalSpatialNavigationElement menu-bar-item"><i class="fa fa-users fa-fw" ></i> Sharing</a>
		  <a href="/tweak/" class="modalSpatialNavigationElement menu-bar-item"><i class="fa fa-cog fa-fw" ></i> Tweak</a>
		  ${signInNav}
	    </div>
	</div>`
}
function writeNotificationModal() {
	//nb css for bb-modal-container.viz class is about ln67 in /lib/css/hs/homeServer.css the combination uses animation
	return `		
	    <div class="bb-modal-container viz" >
	      <div class="bb-modal-content" >
					<div class="modalSpatialNavigationElement closeModalBtn" onclick="closeModal(this)" >&times;</div>
					<div class="modalSpatialNavigationElement menu-bar-item"  style="margin-top: 50px" >item 1</div>
					<div class="modalSpatialNavigationElement menu-bar-item" >item 2</div>
					<div class="modalSpatialNavigationElement menu-bar-item"  >item 3</div>
	      </div>    
	    </div>`
}
function writeConnStatusModal() {
	//nb css for bb-modal-container.viz class is about ln67 in /lib/css/hs/homeServer.css the combination uses animation
	return `		
	    <div class="bb-modal-container viz" >
	      <div class="bb-modal-content" >
			<div class="modalSpatialNavigationElement closeModalBtn" onclick="closeModal(this)" >&times;</div>
			<h3>Server info</h3>
				<div class="modalSpatialNavigationElement menu-bar-item"  style="margin-top: 50px" >Public or private? ${serverObj.secure}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >The server ID: ${serverObj.serverID}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >The website address: ${serverObj.publicDomain}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Signed in?: ${serverObj.signedIn}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Signed in?: ${serverObj.timeRemaining}</div>

			<h3>Device info</h3>
				<div class="modalSpatialNavigationElement menu-bar-item"  >CPU cores: ${deviceObj.cores}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Device RAM (Gb): ${deviceObj.memory}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Geolocation avail?: ${deviceObj.geo}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Screen height: ${deviceObj.height}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Screen width: ${deviceObj.width}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Client is mobile?: ${deviceObj.isMobile}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Client is tracked?: ${deviceObj.isTracked}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Your language: ${deviceObj.lang}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Is screen orientation avail?: ${deviceObj.screenOrient}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Vibratate available?: ${deviceObj.vibrate}</div>

			<h3>Connection info</h3>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Background fetch avail?: ${connectionObj.backgroundFetch}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Browser (client) IP: ${connectionObj.clientIP}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Connection quality: ${connectionObj.connType}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Incoming data speed (Mb/sec): ${connectionObj.downlink}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Are we online?: ${connectionObj.isOnline}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Periodic sync avail?: ${connectionObj.periodicSync}</div>
				<div class="modalSpatialNavigationElement menu-bar-item"  >Network latency (millisec): ${connectionObj.returnTime}</div>
			</div> 
	    </div>`
}
//the suggestion modal button is in the footer but every footer always appears with a navbar header
//so I am putting the listener and function in the  navbarheader
function writeSuggestionModal() {
	return `
	<div class="bb-modal-container viz" >
	    <div  class="bb-modal-content" >
			<div class="closeModalBtn block modalSpatialNavigationElement" id="close-nav-menu" onclick="closeModal(this)" >&times;</div>
			
			<div id="modal-main" >
				<textarea id="suggestion" class="modalSpatialNavigationElement block" ></textarea>

				<p>Priority ( 1=low, 5=high ) </p>
				<div class="radioButtons" >
					<label>1</label><input class="modalSpatialNavigationElement" type=radio name=x value=1 checked /> |
					<label>2</label><input class="modalSpatialNavigationElement" type=radio name=x value=2 /> |
					<label>3</label><input class="modalSpatialNavigationElement" type=radio name=x value=3 /> |
					<label>4</label><input class="modalSpatialNavigationElement" type=radio name=x value=4 /> |
					<label>5</label><input class="modalSpatialNavigationElement" type=radio name=x value=5 /> 
				</div>

				<button id="add-suggestion" class="bb-btn colour4 textcolour5 block modalSpatialNavigationElement" >Submit</button>
			</div>
	    </div>
	</div>`
}
function finishSuggestion() {
	document.querySelector('#modal-main').innerHTML = `<h2>Thankyou for your feedback</h2><p>Your opinion will be shat on</p>`
}
async function addSuggestion() {
	//validate
	if( nicEditors.findEditor('suggestion').getContent() == '<br>' ) return;
	//special treatment for radio buttons FIXME put this into validity check in hs.js
	if( document.querySelector('input[name="x"]:checked') == null  ) return;

	var obj = new Object();
	obj.command = "add-suggestion";
	obj.suggestion = nicEditors.findEditor('suggestion').getContent();
	//obj.suggestion = document.querySelector('#suggestion').textContent; //the user's suggestion in a text area
	obj.url = window.location.pathname; //the UI we are on
	obj.priority = document.querySelector('input[name="x"]:checked').value; //radio select 1-5
	console.log("sending this data", obj);

	//may have to do mode=cors
	formData = new FormData();
	objectToFormData( formData, obj );
	const res = await fetch( datakeyEP, {
		method: "POST",
		mode: "cors",
		body: formData
	});
	const clone = res.clone();
	const json = await res.json();
	if( json.errors == 'none' ) {
		console.info("suggesion added with no errors");
		finishSuggestion(); //hs.js
	} else {
		const text = await clone.text();
		console.log("err ", text)
	}

}
