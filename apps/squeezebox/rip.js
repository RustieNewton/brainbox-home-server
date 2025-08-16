// js for ripCDapp.php
window.addEventListener('DOMContentLoaded', async () => {

    console.info("running initDevice()");
    await initDevice(); // hs.js
    //serverObj created above
    // if( serverObj.timeRemaining > 0 ) {
    //   //do some basic setup for UI
    //   console.info("you are signed in, running initApp()");
    //   initApp();
    // } 
    // else {
    //   showSnackBar("You are signed out",3);
    //   console.info("you are signed out");
    //   displaySignedOut(); // in hs.js
    // }
    
    //write in global audio formats ( arr of vals in hs.js)
    writeAudioFormats();
});
document.getElementById('parental-advisory-info').addEventListener('click', parentalAdvisoryInfo );
document.getElementById('audio-formats-info').addEventListener('click', audioFormatsInfo );
document.getElementById('rip').addEventListener('click', ripCD );

//write in global audio formats ( arr of vals in hs.js)
document.addEventListener('DOMContentLoaded', writeAudioFormats );

// SOME FUNCTIONS
async function initApp() {
    document.title = "Copy your music to Brainbox";

    //add css
    createCSSlinks( "upload.css" ); //could be renamed, shared by upload.php
}
async function ripCD() {
		//validate
		if( isInvalidInput(document.querySelector('#format-select')) ) return;

		const cdObj = new Object();
		cdObj.command="ripcd";
		cdObj.parentalAdvisory = ( document.querySelector('#parental-advisory').checked ) ? 1 : 0;
		cdObj.audioFormat = document.querySelector('#format-select').value;
		//we may or may not have a selectedReleaseId global
		if( selectedReleaseId ) cdObj.mbReleaseID = selectedReleaseId;

		console.debug('sending this data ', cdObj );
		//spinner
		startSpinner( document.getElementById('modal-container'), "hold on...");

		const json = await sendFormData( epUrl,cdObj );
		sleep(10000); //wait a few sec for a reply
		if(json == false ) {
			stopSpinner(document.getElementById('modal-container'));
			console.log(json);
			return;
		}

		switch (json.errors) {
			case "none":
				stopSpinner(document.getElementById('modal-container'));
				showFinish("<h2>All done, have a cup of tea</h2>");
				break;
			case "not signed in":
				stopSpinner(document.getElementById('modal-container'));
				showSnackBar("please sign in first",3);
				break;
			case 'cannot read CD':
				stopSpinner(document.getElementById('modal-container'));
				showSnackBar('Please insert CD or reinsert it', 3);
				break;
			case 'no data':
				stopSpinner(document.getElementById('modal-container'));
				handleMBerror();
				break;
			case 'duplicate':
				stopSpinner(document.getElementById('modal-container'));
				showFinish("<h1>Already uploaded !!</h1>");
				break;
			case 'could not add album data':
				stopSpinner(document.getElementById('modal-container'));
				showFinish("<h2>Could not get Musicbrainz data</h2>");
				break;
			case 'could not add track data':
				stopSpinner(document.getElementById('modal-container'));
				showFinish("<h2>Brainbox is in tears, it could not add track data</h2>");
				break;
			default:
				stopSpinner(document.getElementById('modal-container'));
				console.info("got a default reply", json);
				showSnackBar("something went wrong", 3);
		};
}
function handleMBerror() {
    console.log("no data found for this disc using discid, we need to offer inputs and search just like uploading music");
    //show release list search area and hide rip area
    document.getElementById('mb-section').classList.remove("hidden");
    document.getElementById('rip-section').classList.add("hidden");
    //add listener
    document.getElementById('check-mb').addEventListener('click', fetchReleaseList);
    document.getElementById('try-again').addEventListener('click', fetchReleaseList); //revealed after 1st release selection 
}
