/* audio */
async function initApp() {
	document.title = "Record a note";
	await setupRecorder();
    console.log("audio ready");
} 
async function setupRecorder() {
    //define some elem
	var messageElement 	= document.querySelector('#messageElement');
    var startBtn 	= document.querySelector('#start-audio');
    var pauseBtn 	= document.querySelector('#pause-audio');
    var stopBtn 	= document.querySelector('#stop-audio');
    var retryBtn 	= document.querySelector('#retry-audio');
    var sendBtn 	= document.querySelector('#send-audio');
    //some audio var
    var chunkSeconds  	= 1000;  //divide into chunks of 1 sec
    var audioChunks 	= []; //array to hold audio blob
    var n			    = 0;

	displayMessage("Press start to record your note.")
	//hide the "try again" btn
	retryBtn.classList.add('hidden');

	//get the stream 16bit 16khz
	const audioConfig = {
		"audio": true,
		"sampleSize": 16,
		"sampleRate":16000,
		"channelCount": 1,
		"echoCancellation": true,
		"autoGainControl": true,
		"noiseSuppression": true
		}

	const stream = await navigator.mediaDevices.getUserMedia( audioConfig )
	.then( function (stream) {

		var streamOptions = {
			mimeType: 'audio/webm'   //TODO webm is a problem ?  play ok in browser, can it be read by STT? 
		}

		//create the recorder
		const mediaRecorder = new MediaRecorder( stream, streamOptions );

		//start recorder
		startBtn.addEventListener('click', event => {

			mediaRecorder.start( chunkSeconds )  //collect data every 1 second
			displayMessage("listening ... ") //in browser output

		})

		//try again
		retryBtn.addEventListener('click', event => {

			mediaRecorder.stop();

			//reset the audio blob
			audioChunks.length = 0;
			//reset listening timer counter
			n =0;
		
			//restart the recorder
			mediaRecorder.start( chunkSeconds );
		})

		//pause/carry on input
		pauseBtn.addEventListener( 'click', event => {

			if( event.target.textContent == 'Pause' ) {
				//change button label
				event.target.textContent = 'Carry on';
				//resume mediaRecorder
				mediaRecorder.pause();
				//inform user
				displayMessage('pausing, waiting for you to begin again ...');
			} 
			else {
				//change button label
				event.target.textContent = 'Pause';
				//resume mediaRecorder
				mediaRecorder.resume();
				//inform user
				displayMessage('listening ...');
			}
		} )

		//stop, clear data
		stopBtn.addEventListener('click', event => {

			if(mediaRecorder.state == 'recording') {
				mediaRecorder.stop();
			}

			displayMessage("recorder has stopped"); //in browser output

			//this triggers MediaRecorder.dataavailable event handler
			audioChunks.length=0;
			n = 0;		

		});

		//listen for data and add it to the arr when avail
		mediaRecorder.addEventListener("dataavailable", event => {

			n++
			displayMessage("listening for " +n+ " seconds") //in browser output
			audioChunks.push(event.data)

		});

		//send audio
		sendBtn.addEventListener( 'click', event => {

			//this triggers MediaRecorder.dataavailable event handler
			mediaRecorder.stop();

			//use BLOB API
			const audioBlob = new Blob(audioChunks, {type: 'audio/webm'}) ; //pcm or wav is not possible without recorder.js which can produce one ...

			//create AJAX API
			//FIXME this is very out of date
			var xhr = new XMLHttpRequest();

			xhr.onreadystatechange = function() {

				if (this.readyState == 4 && this.status == 200) {
					console.log(this.status)
					displayMessage(this.responseText)
				}
			}

			xhr.open( "POST", epUrl )
			//set blob headers
			xhr.setRequestHeader('Content-Type', 'application/octet-stream');
			xhr.setRequestHeader('Content-Disposition', 'attachment' ); //; filename="audioCommand" this is prob not nec, we capture a stream 
			xhr.send( audioBlob );

		} );


	})

	function displayMessage( text ) {
		messageElement.textContent = text
	}

}