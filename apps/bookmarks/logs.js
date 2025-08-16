//logs.js

//list logs on load, called in common.js
async function initApp() {
	console.debug( "running initApp for logs.php");
	//set the page title
	document.title = "Bookmark logs";

	//fetch a list of logs and display them
	await initLogs();
}
async function initLogs() {
	//fetch a list of log files
	var json = await fetchLogList();
	console.log(json);
	if( json.data ) {
		//display them
		json.data.forEach( createLogItem );
	} else {
		showSnackBar("cannot fetch logs");
	}
}
async function fetchLogList() {

	var serverData = new Object();
  	serverData.command= "get-log-list";
  	const json = await sendFormData( ep, serverData );
  	if ( json.errors == "none" ) {
  		//good rtn will be errors:none, data:[comma sep arr of file names for each log]
  		return json;
	} else {
		console.log('some kind of error ', json.errors );
	}
}
function createLogItem( filename ) {
	console.info("creating log item with filename ", filename );
	
  var container = document.querySelector('#items-container');

  //span with a hyperlink inside it
  var span = document.createElement('span');
  span.textContent = filename;
  span.dataset.filename = filename;
  //add a class to help spatial nav on TV
  span.classList.add('arrowNavElement');
  //add span to container
  console.log("appending span")
  container.appendChild(span);
  //button
  var button = document.createElement('button');
  button.classList.add('openModalBtn');
  button.textContent = "...";
  button.style.cursor = "pointer";
  //add button next to span
  console.log("appending button")
  container.appendChild(button);
  //add click handler
  button.addEventListener('click', showLogModal );
}
//modal
async function showLogModal(e) {
		//get the span just before the button
		var spanElement = e.target.previousElementSibling;
		var filename = spanElement.dataset.filename;
		await displayLog( filename );
}
async function displayLog (filename) {
	//fetch log text
	var logContentStr = await fetchLogContent( filename );

	//display it
	if( logContentStr ) {
		writeLogContent(logContentStr);
	} else {
		showSnackBar("Cannot fetch log contents", 3 );
	}
}
async function fetchLogContent( filename ) {

	//send log filename to server with command get-log-content
	var serverData = new Object();
	serverData.command= "get-log-content";
	serverData.filename = filename;
	const json = await sendFormData( ep, serverData );
	if ( json.errors == "none" ) {

		//rec errors:none, data: urlencoded str
		//decode the str
		var encodedLogStr = json.data;
		console.log("got an encoded data str ...", encodedLogStr );
		var logContentStr = decodeURIComponent(encodedLogStr);
		if( debugging ) console.log("decode str with decodeURIComponent is this ... ", logContentStr );
		if( debugging ) console.log( "decoded with decodeURI is this ", decodeURI( encodedLogStr ) );
		return logContentStr;
	 		
	} 
	else if (json.errors == "empty file" ) {
		showSnackBar("The log is empty",3);
		return false;
	}	
	else {
		console.log('some kind of error ', json.errors );
		return false;
	}
}
function writeLogContent( logContentStr ) {
	//open a modal and write contents to it
	writeModal( logContentStr );

	//add a listener to close the modal with x button or esc key
	document.addEventListener('keydown', closeModalWithEsc ); //hs.js
}
function writeModal(logContentStr) {
	var modalContainer = document.querySelector('#modal-container');
	modalContainer.innerHTML = 
	`<div class="bb-modal-container test" >
		<div class="bb-modal-content">

			<span class="closeModalBtn" onclick="closeModal(this)" >&times;</span>
			<pre style="margin-top:90px" >
			${logContentStr}
			</pre>
	
		</div>
	</div>`;
}
