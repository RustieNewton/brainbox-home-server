//recordings.js
let modalContainer = document.getElementById('modal-container'); // HTML hardcoded
let selectedRecording ={}; //to hold a recording id and filePath when opened

window.addEventListener("DOMContentLoaded", getRecordings );

async function getRecordings(){
	//fetch a list of recordings in /srv/radio
	const serverData = new Object();
	serverData.command = "get-recordings";
	const json = await sendFormData( radioEP, serverData );
	if( json.errors == 'none' ) {
		//write out the recordings with links
		json.data.forEach( writeRows ) 
	}	
}
function writeRows(data) {

    /*
    	{
    	recordingID: 1,
    	fsID: 33665,
    	Title: 'weather forecast', 
    	Artist: 'bbc', 
    	filePath: '/hdd/radio/bbc_weather_forecast.ogg'
    	}
    */
	let container = document.querySelector('#items-container');
	let span = document.createElement('span');
	span.textContent = `${data.Artist}, ${data.Title}`;
	span.style.cursor = "pointer";
	span.dataset.recordingid = data.recordingID;
	span.dataset.filepath = data.filePath;
	container.appendChild(span);
	let button = document.createElement('button');
	button.classList.add("open-modal-btn");
	button.textContent = "...";
	container.appendChild(button);
	//add listener
	button.addEventListener('click', openModal);
	span.addEventListener('click', openLink);
}
function openModal(e) {
	//get span dataset
	selectedRecording.recordingID = e.target.previousElementSibling.dataset.recordingid;
	selectedRecording.filePath = e.target.previousElementSibling.dataset.filepath;
	console.info("opening modal");
	modalContainer.innerHTML = writeModal();
	//listener 
	document.getElementById('delete-recording').addEventListener('click', deleteRecording );
}
function writeModal(){
	return `    
	<div class="bb-modal-container viz" z-index="1" >
		<div class="bb-modal-content">
			<button class="closeModalBtn"  onclick="closeModal(this)" >&times;</button>

			<!-- container for modal below the close modal btn -->
			<div style="margin-top: 50px" >
				<button id="delete-recording" class="bb-btn colour1 textcolour5">Delete</button>
				<button id="download-recording" class="bb-btn colour2 textcolour5">Download</button>
			</div>
		</div>
	</div>`

}
function openLink(e){
	let recordingURL = e.target.dataset.filepath;
	//can we open the music player?
	//url = "/apps/squeezebox/player.php?url="+recordingURL;
	window.open(recordingURL, "blank");
}
async function deleteRecording(){
	let yes = confirm("are you sure?");
	if( yes ) {
		let serverData = new Object();
		serverData.command = "delete-recording";
		//serverData.recordingID = selectedRecording.recordingID;
		serverData.filePath = selectedRecording.filePath;
		console.info("sending data", serverData);
		let json = await sendFormData( radioEP, serverData );
		if( json.errors == "none" ) {
			closeModal();
			showSnackBar("recording deleted", 3);
			//rm from list
			deleteSpan(selectedRecording.recordingID);
		}
	} else {
		console.error(json.errors);
	}
}
//del item from span list
function deleteSpan( selectedRecordingID ) {
    console.debug('trying to delete the item from spans');
    //find the relevant span
    let spans = document.querySelectorAll('span');
    for( i=0; i<spans.length; i++ ){
      if( spans[i].dataset.recordingid == selectedRecordingID ) {
          //delete the button which follows first, otherwise we lose our place in the tree
          spans[i].nextElementSibling.remove();
          spans[i].remove();
        break;
      }
    }
}