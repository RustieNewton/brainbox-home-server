//js to support restart.php
const bbxContainer = document.getElementById("bbx-container");
const container = document.getElementById("services-container");
const modalContainer = document.getElementById("modal-container");
const spinnerContainer = document.getElementById("spinner-container");

//called by common.js
async function initApp() {
	console.info("running initApp()");
	  
	//add css
	createCSSlinks( cssUrl );

	//set the tab title
	document.title = "Services";

	//write in Brainbox itself
	createBrainboxItem();
	//fetch services
	const serverData = {
		command: "get-services"
	}
	console.info("sending data", serverData);
	const json = await sendFormData(ep, serverData );
	if( json.errors == "none") {
		console.info("got data", json.data);
		json.data.forEach( writeList );
	}
}
function createBrainboxItem(){
	/*
		<div class="serviceItem" >
			<h3>Brainbox service</h3>
			<p>Your clever box of tricks is called Brainbox.</p>
			<p>It was put together by Rustie Newton</p>
			<button onclick="confirmAndSendSystemAction(this)" class="bb-btn colour2 textcolour5">Restart</button>
			<button onclick="confirmAndSendSystemAction(this)" class="bb-btn colour2 textcolour5">Shut down</button>
		</div>
	*/
	bbxContainer.innerHTML = `		
	<div class="serviceItem" >
		<h3>Brainbox service</h3>
		<p>Your clever box of tricks is called Brainbox.</p>
		<p>It was put together by Rustie Newton</p>
		<p>You can also shutdown and restart with buttons on your box</p>
		<button onclick="confirmSystemAction(this)" class="bb-btn colour2 textcolour5">Restart</button>
		<button onclick="confirmSystemAction(this)" class="bb-btn colour2 textcolour5">Shut down</button>
	</div>`;
}
async function sendAction(e) {
	// get action and service from the button
	const action = e.target.textContent.toLowerCase();
	const service = e.target.dataset.service;
	const serverData = {
		command: "invoke-systemd",
		action: action,
		service_name: service
	}
	console.info("sending data", serverData);
	const json = await sendFormData(ep, serverData );
	if( json.errors == "none") {
		console.info(json);
		if( json.report ) {
			console.info("got data", json.report);
			writeModal(json.report);
		}
	} else {
		console.error(json.errors);
	}
}
function writeList(service){
	/*
		<div>
			<h3>service.service_name - service.short_description</h3>
			<p>service.long_description</p>
		 	<p>It was written by service.author </p>
		 	<p>website link</p>
			<button data.service="service.service_name" class="bb-btn colour2 textcolour5">Restart</button>
			<button data.service="service.service_name">Stop</button>
			<button data.service="service.service_name">Start</button>
			<button data.service="service.service_name">Status</button>
		</div>
	*/
	const div = document.createElement('div');
	div.classList.add( "serviceItem");

	const heading = document.createElement("h3");
	heading.textContent = `${service.service_name} - ${service.short_description}`;
	div.appendChild(heading);

	const longDesc = document.createElement("p");
	longDesc.textContent = service.long_description;
	div.appendChild(longDesc);

	const author = document.createElement("p");
	author.textContent = `It was written by ${service.author}`;
	div.appendChild(author);

	const linkContainer = document.createElement("p");
	const link = document.createElement("a");
	link.textContent = `Link to website`;
	link.href = service.link;
	link.target = "blank";
	linkContainer.appendChild(link);
	div.appendChild(linkContainer);

	["Restart", "Stop", "Start", "Status"].forEach(action => {
		//allow restart and status only for webserver
		if( service.service_name == "apache2" && action == "Stop" ) return; //nb syntax here
		if( service.service_name == "apache2" && action == "Start" ) return;

		const btn = document.createElement("button");
		btn.textContent = action;
		btn.dataset.service = service.service_name;
		btn.classList.add("bb-btn", "colour2", "textcolour5");
		btn.style = "margin-right: 10px";
		btn.addEventListener("click", sendAction);
		div.appendChild(btn);
	});
	container.appendChild(div);
}
function confirmSystemAction(e) {
	
	const buttonAction = e.textContent;
	action = null;
	if( buttonAction == "Restart" ) action = "reboot";
	if( buttonAction == "Shut down" ) action = "shutdown";
	if( action === null ) return;

	// CONFIRM 
	writeConfirmSystemActionModal(action);
}
function writeConfirmSystemActionModal(action){
	modalContainer.innerHTML = `    
	<div class="bb-modal-container test" z-index="1" >
		<div class="bb-modal-content">
			<button class="closeModalBtn"  onclick="closeModal(this)" >&times;</button>

			<!-- container for modal below the close modal btn -->
			<div style="margin-top: 50px" >
			    <h3 id="modal-title">Confirm Action</h3>
				<h4>You must be Administrator. It won't work unless you are</h4>

				<p id="modal-message">Are you sure you want to ${action} the server?</p>
				<p>Everyone will be signed out</p>
				<p>After clicking you will need to <b>sign in again</b> even if Brainbox does not stop or reboot</p>

				<button id="confirm-action" data-action="${action}"class="bb-btn colour2 textcolour5" >Yes, proceed</button>

			</div>
		</div>
	</div>`
	document.getElementById('confirm-action').addEventListener('click', sendAction );
}
async function sendAction(e){
	//close the modal
	closeModal();
	//get action
	const action = e.target.dataset.action;
	console.info("action was", action);

	// Destroy the PHP session cookie, PHP destroys serverside SESSION cookies too
	// NOTE this does NOT work because PHPSESSID is marked HttpOnly, meaning JavaScript can't read or modify it via document.cookie.
	// This is good for security — it protects the session ID from XSS.
	// But it also means you can't delete it with JavaScript.
	// it will be handled server-side more thoroughly
	// console.info("destroying client local session cookie");
    // document.cookie = "PHPSESSID=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";

    //prepare req
    const serverData = {
		command: "system-control",
		action: action // "shutdown" or "reboot"
	};
	console.info("sending req", serverData);

	//send req
	const json = await sendFormData(ep, serverData);
	startSpinner( spinnerContainer, `Doing this - ${action}`);

	//handle res 
	// returns are ...
	// errors=unauthorised, 
	// errors = malformed action, 
	// errors=failed, message=[system message]
	console.info(json);
	if (json.errors === "none") {
		stopSpinner(spinnerContainer);

		var message = `<h2>Your Brainbox is going to ${action}</h2>
		<p>If restarting please wait 20-30 seconds then try it again.</p>
		<p>If you have turned it off, you can turn it on from the box itself.</p>`;
		document.querySelector('#main').innerHTML = message;
		
	} else if (json.errors === "unauthorised" ) {
		showSnackBar(`You are not signed in as Administrator, you are a bit wicked`, 6);
	} else if ( json.errors === "malformed action") {
		showSnackBar(`You have been reported to the Stazi`, 6);
	} else {
		showSnackBar(`It didn't work: ${json.message}`, 6);
	}
}
function writeModal(report) {

	modalContainer.innerHTML = `    
	<div class="bb-modal-container test" z-index="1" >
		<div class="bb-modal-content">
			<button class="closeModalBtn"  onclick="closeModal(this)" >&times;</button>

			<!-- container for modal below the close modal btn -->
			<div style="margin-top: 50px" >
			${report}
			</div>
		</div>
	</div>`
}
function colourReport(report) {
	var coloured ="unchanged";
	//find the phrase "Active: failed"
	if( report.match(/failed/)) {
		console.log("found 'active: failed' words, trying to colour the report");
		coloured = report.replace("Active: failed", "<span style=\"font-weight:bold;color:red\">Active: failed</span>");
	}
	//find the word "Active: active (running)" FIXME I can't get it to match the whole phrase, tried match("phrase") and match(/phrase/)
	if( report.match(/(running)/)) {
		console.log("found 'active: running' words, trying to colour the report");
		coloured = report.replace("Active: active (running)", "<span style=\"font-weight:bold;color:green\">Active: active (running)</span>");
	}
	return coloured;
}