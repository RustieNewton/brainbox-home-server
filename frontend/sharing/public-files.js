//logs.js

var modalContainer = document.querySelector('#modal-container');
var spinnerContainer = document.querySelector('#spinner-container');

document.addEventListener( "DOMContentLoaded", initApp );

async function initApp() {
	console.debug( "running initApp for logs.php");
	//set the page title
	document.title = "Brainbox public files";

	//fetch a list of logs and display them
	await initFiles();
}
async function initFiles() {
	//fetch a list of log files
	var json = await fetchList();
	console.log(json);
	if( json.data ) {
		//display them
		json.data.forEach( createPublicFileItem );		
	} else {
		showSnackBar("cannot fetch logs");
	}
}
async function fetchList() {

	var serverData = new Object();
  	serverData.command= "get-public-list";
  	const json = await sendFormData( ep, serverData );
  	if ( json.errors == "none" ) {
  		//good rtn will be errors:none, data:[comma sep arr of file names for each log]
  		return json;
	} else {
		console.log('some kind of error ', json.errors );
	}
}
function createPublicFileItem( filename ) {

  var container = document.querySelector('#items-container');

  //span with a hyperlink inside it
  var eric = document.createElement('span');
  eric.textContent = filename;
  eric.dataset.filename = filename;
  //add a class to help spatial nav on TV
  eric.classList.add('arrowNavElement');
  //add span to container
  container.appendChild(eric);
  //button
  var pencil = document.createElement('button');
  pencil.classList.add('openModalBtn');
  pencil.textContent = "...";
  pencil.style.cursor = "pointer";
  //add listener
  pencil.addEventListener('click', handleClick )
  //add button next to span
  container.appendChild(pencil);
}

//fetch something if we click the public files
async function handleClick(e) {
		//get the span just before the button
		var spanElement = e.target.previousElementSibling;
		var filename = spanElement.dataset.filename;
		startSpinner(spinnerContainer, "hold on");
		await displayPublicDoc( filename );
		stopSpinner(spinnerContainer);
}
async function displayPublicDoc (filename) {
	//fetch log text
	var file = await fetchPublicFileContent( filename );

	//display it
	if( file ) {
		if(debugging) console.info("handle the fetched contents", file);

	} else {
		showSnackBar("Cannot fetch file contents", 3 );
	}
}
async function fetchPublicFileContent( filename ) {

	//send log filename to server with command get-log-content
	var serverData = new Object();
	serverData.command= "get-public-file-content";
	serverData.filename = filename;
	const json = await sendFormData( ep, serverData );

	if ( json.errors == "none" ) {
		//res ={ "errors": "none", "url": "dummy url", "fileContents": "dummy file contents" }
		if( json.url ) {
			if(debugging) console.info("handle a url");
		} 
		if( json.fileContents ) {
			if(debugging) console.info("handle file contents");
			writeFileContent(json.fileContents);
		}	
		return true;
	} else {
		console.log('some kind of error ', json.errors );
		return false;
	}
}
function writeFileContent( fileContents ) {

	modalContainer.innerHTML = 
	`<div class="bb-modal-container viz" >
		<div class="bb-modal-content">

			<span class="closeModalBtn" onclick="closeModal(this)" >&times;</span>
			<pre style="margin-top:90px" >
			${fileContents}
			</pre>
	
		</div>
	</div>`;

	//add a listener to close the modal with x button or esc key
	document.addEventListener('keydown', closeModalWithEsc ); //hs.js
}

