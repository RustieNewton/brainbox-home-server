/*
	IS THIS THE RIGHT ONE?
	CAPTURE USER SPEECH,
	getUserMedia api to open mic
	mediarecording to capture audio

	event 1	
	click to brain icon
	when user clicks ...
		grey foreground modal appears
		microphone icon flashes slowly
		instruction ""speak clearly"
			wait 1-2 sec before sending  //time to be programatically set
	capture audio stream into audio blob,
	event 2
	user clicks to submit the audio
	display "working, please wait ..."
	create a form
	convert audio blob to var
	append to form	
	AJAX to POST it to CGI script on server
	event 3
	on response from server
		if STT has got an answer array
			close the modal or leave it open for user to select
			1 the 5 options as drop down options in the input box
			add a button, "I wanted none of these"
			on user select, place that into the text input field

		if STT has no clear answer
			keep modal open, and display a statement saying 'I did not understand you, please try again'

	this is out of date, jun 2022
	it will be a C program or poss nodejs program taking an audio file as its input and returning an array of text strings in order of reducing prob
	for now (Jan 2020) it is a php test page, which writes the audio file to public fs dir
	the path is
			/usr/local/bin/brainbox/speech/audio2text.php
	the client will use the following, and apache will interpret the following uri 
		/cgi/speech/audio2text.php

	capturing audio
	If successful the API will return a Stream that will contain the data from either the camera or the microphone, and we can then either
		attach it to an <audio> element,
		attach it to a WebRTC stream,
		attach it to a Web Audio AudioContext, or
		save it using the MediaRecorder API.

*/

//the brain
const clickBrainBtn	= document.querySelector('svg');

/* search box */
const box 		= document.querySelector('#search-brainbox');
// box.autofocus = isTV ? false : true; // autofocus the box only on non TV devices
box.autocomplete = "off";
const lipsBtn = document.querySelector('#lips'); // was #searchButton
const helpBtn = document.querySelector('#help-btn');
const switchBtn = document.querySelector('#switch');
const searchBtn = document.querySelector('#search-bbx-btn');

const domain = window.location.host;
var socket; // to hold websocket obj
//var userHandle = "Alice"; //your name in chat window FIXME this is not being used
var mode = "elo"; // starting state is elo
var chatWindow = document.querySelector('#chat-window');
const botHandle = "Brainbox";
const userHandle = "You";

//loading
window.addEventListener( 'load', async () => {
	//are we signed in?
	console.info("running initDevice()");
	await initDevice(); // hs.js  
	await initApp();
});
//handle enter keypres
window.addEventListener('keydown', e => {

	if( e.target.code == "Enter" ) {
		e.preventDefault;
		//validate the input
		if( box.value == '' ) {
			speakTheWords("fill in the box before clicking the button");
			box.style.background = "yellow";
			return;
		}
		//send over open websocket
		if( connectionObj.isOnline === true ) {
			//get the search text
			var q = box.value;
			//send over websocket (it handles closed socket)
			sendMessage( mode, q, socket );	
		} 
		else {
			showSnackBar("You are not online, you are cancelled")
		}		
	}
});
//search with text button
searchBtn.addEventListener('click', e => {
	sendMessage( mode, socket );
});

//HELP button
helpBtn.addEventListener( 'click', function () {
	document.querySelector('#help-modal').innerHTML = writeHelpModal();
	document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
});
switchBtn.addEventListener('click', function() {
	if( document.querySelector('#write-question').classList.contains('hidden') ) {
		document.querySelector('#write-question').classList.remove('hidden');
		document.querySelector('#speak-question').classList.add('hidden');
		switchBtn.textContent = "Speak instead?";
	} else {
		document.querySelector('#write-question').classList.add('hidden');
		document.querySelector('#speak-question').classList.remove('hidden');
		switchBtn.textContent = "Type it instead?";
	}
});

//flag for first starting to type
var startedTyping = false;
document.addEventListener('keydown', e => {
	// Don't do anything when yon tv
	if(isTV === true) {
		return
	}

	if( e.key === "Enter") {
		sendMessage( mode, socket )
	}
	if( e.key.match(/[a-z]|[A-Z]|[0-9]/)) {
		if( !startedTyping ) {
			box.focus();
			startedTyping = true;
		}
	}
});
//clicking the brain icon, open modal and start up recorder
lipsBtn.addEventListener('click', async () => speakToTheBox() );

async function initApp() {

	//make some noise
	// console.info("trying to make star trek communicator sound");
	// //FIXME use audio api, otherwise some browsers don't like making a sound when 
    // var soundElement = document.createElement('audio');
    // soundElement.src = "/sounds/startrek-intercom.ogg";
    // //reduce the volume in case system vol is high
    // soundElement.volume = 0.5; //between 0 and 1
    // soundElement.play();
	
	//add the manifest rel link, 
	//we don't add it to the HTMLheader.php because we only want it for index.php
	//this is the html we are writing to the <head> section... <link rel="manifest" href="/manifest.json">
	let manifest = document.createElement('link');
	manifest.rel = "manifest";
	manifest.href = "/manifest.json";
	document.head.appendChild(manifest);

	//WEB APP register a service worker for PWA purposes
	if ('serviceWorker' in navigator) {
		navigator.serviceWorker.register('/sw.js')
		.then( reg => console.info('Service worker registered',reg))
		.catch( err => console.error('SW did not install', err));
	}
	//dynamically change the brain icon colour
	colourSVGimage(document.querySelector('#lips'));

	//make a websocket connection
	// var wsUrl = `wss://${domain}/wss/chatterbox`; //path is defined in apache sites-avail config 
	// console.log("connecting to this url, ", wsUrl ); //ProxyPass "/chatterbox" "ws://newton.house/apps/chatterbox"
	// socket = new WebSocket(wsUrl); //global
	// socket.onopen = function(evt) {
	// 	onOpen(evt);
	// };
	// socket.onclose = function(evt) {
	// 	onClose(evt);
	// };			
	// socket.onerror = function(evt) {
	// 	onError(evt);
	// };
	// socket.onmessage = function (evt) {
	// 	onMessage(evt);
	// }
	// //close socket when closing tab or browser
	// window.onbeforeunload = function () {
	// 	socket.close();
	// }
}
async function speakToTheBox() {

	//show the "speak to me" modal
	document.querySelector('#speak-modal').innerHTML = writeSpeakModal();	

	//set up the recorder
	await setupRecorder();
	showMessage( botHandle, "Speak your command and press 'send', or press 'try again'", "bot" );
}
//for random phrase (commented out as at jun 2022) FIXME this could go in hs.js
function generateRandomNumber() {
	return Math.floor( (Math.random() * 10) ) // 16 decimal float between 0 and 1
}
async function setupRecorder() {
	//FIXME this is rubbish, see app/chatterbox/deepspeech for a test front end for deepspeech speech engine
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

	await navigator.mediaDevices.getUserMedia( audioConfig )
	.then( function (stream) {

		var streamOptions = {
			mimeType: 'audio/webm'
		}
		//create the recorder
		const mediaRecorder = new MediaRecorder( stream, streamOptions ) // 

		//start recording
		mediaRecorder.start( chunkSeconds )  //collect data every 1 second

		var flashingMic		= document.querySelector('#flashing-mic-image')
		var closeModalBtn 	= document.querySelector('.closeModalBtn')
		var sendVoiceBtn 	= document.querySelector('#send-voice-command')
		var tryAgainBtn 	= document.querySelector('#try-again-btn')
		var pauseBtn 		= document.querySelector('#pause-voice-command')
		var chunkSeconds  	= 1000  //listen for 5 sec
		const audioChunks 	= [] //array to hold audio blob
		var n				= 0
	
		//try again
		tryAgainBtn.addEventListener('click', ()=> {

			mediaRecorder.stop()

			//reset the audio blob
			audioChunks.length = 0
			//reset listening timer counter
			n =0
			flashingMic.style.display = "block"
			//restart the recorder
			mediaRecorder.start( chunkSeconds )
		})

		//send audio
		sendVoiceBtn.addEventListener( 'click', ()=> {

			flashingMic.style.display = "none";
			//this triggers MediaRecorder.dataavailable event handler
			mediaRecorder.stop();

			const audioBlob = new Blob(audioChunks, {type: 'audio/wav'}); 

			//create AJAX obj  FIXME this is really old lang, try using fetch() and await
			var xhr = new XMLHttpRequest();

			xhr.onreadystatechange = function() {

				if (this.readyState == 4 && this.status == 200) {
					console.log(this.status);
					showMessage( userHandle, this.responseText, "user"  );
					console.log(this.responseText);
				}
			}

		 	//open and send, url is global const
			xhr.open( "POST", speechEP )
			xhr.setRequestHeader('Content-Type', 'application/octet-stream')
			xhr.setRequestHeader('Content-Disposition', 'attachment' ) //; filename="audioCommand" this is prob not nec, we capture a stream 
			xhr.send( audioBlob )

		} );

		//pause/carry on input
		pauseBtn.addEventListener( 'click', event => {

			if( event.target.textContent == 'Pause' ) {
				//change button label
				event.target.textContent = 'Carry on'
				//change microphone icon
				flashingMic.style.display = "none"
				//resume mediaRecorder
				mediaRecorder.pause()
				//inform user
				showMessage( userHandle, 'pausing, waiting for you to begin again ...', "user" )
			} else {
				//change button label
				event.target.textContent = 'Pause'
				//change microphone icon
				flashingMic.style.display = "block"
				//resume mediaRecorder
				mediaRecorder.resume()
				//inform user
				showMessage( userHandle, 'listening ...', "user" );
			}
		} );

		//close the modal, clear all
		closeModalBtn.addEventListener('click', () => {

			if(mediaRecorder.state == 'recording') {
				mediaRecorder.stop()
			}

			console.log('stopping the recorder')
			//this triggers MediaRecorder.dataavailable event handler
			audioChunks.length=0
			n = 0				
			//close the modal
			closeModal();

		})

		//listen for data and add it to the arr when avail
		mediaRecorder.addEventListener("dataavailable", event => {
			n++
			showMessage( userHandle, "listening for " +n+ " seconds", "user" ) //in browser modal
			audioChunks.push(event.data)
		})
	})
}
function colourSVGimage( elem ) {

	//colour the SVG brain randomly
	//get all path elements from svg element
	let colour = hexColourGenerator()
	let paths = elem.querySelectorAll('path');
	for(var i=0;i<paths.length;i++) {
		paths[i].style.fill = colour
	}

}
function hexColourGenerator() {   
	//generate random colours
	const r = Math.floor( ( Math.random() * 100000000000 ) % 255);
	const g = Math.floor( ( Math.random() * 100000000000 ) % 255); 
	const b = Math.floor( ( Math.random() * 100000000000 ) % 255);

	let red = rgbToHex(r)
	let green = rgbToHex(g)
	let blue = rgbToHex(b)

	function rgbToHex( colour ) { 
		let hex = Number(colour).toString(16)
		if (hex.length < 2) {
			hex = "0" + hex
		}
		return hex
	}

	//concat the strings
	return "#"+red+green+blue

}
function writeSpeakModal() {
	return `
	<!-- SPEAK YOUR COMMAND modal -->
	<div id="speak-modal" class="bb-modal-container viz" >
	
		<!-- Modal content -->
		<div class="bb-modal-content">
			<span class="closeModalBtn" >&times;</span>

			<div id="messageElement" style="margin-top: 60px" ></div>
			<!--<img id="flashing-mic-image" src="/images/mic-animate.gif" > -->
			<i id="flashing-mic-image" class="fa fa-microphone flashing-mic-image"  ></i>
			<button id="pause-voice-command" class="bb-btn colour1 textcolour5" >Pause</button>
			<button id="try-again-btn" class="bb-btn colour4 textcolour5" >Try again</button>
			<button id="send-voice-command" class="bb-btn colour2 textcolour5" >Send</button>
	
		</div>
	</div>`
}
function writeHelpModal() {
	return `
	<div id="help-hint" class="bb-modal-container viz" >
	<div class="bb-modal-content bb-animate-top">
		<div class="bb-padding colour3">
			<span class="closeModalBtn" >&times;</span>
			<h4>How to use it</h4>
		</div>
		<div class="inputForm">
			<p><strong>How do I ask?</strong>
			<p>write your question or command in the box <strong>or</strong> click the brain and speak</p>
			<p><strong>What can I ask or command?</strong></p>
			<p>use normal language (like you would Alexa) ... </p>
			<ul>
				<li>"show me all the films/DVDs/movies I have?"</li>
				<li>"put on the Pochahontas DVD"</li>
				<li>"I want to add a note/bookmark/contact/something to a list?"</li>
				<li>"I want to send an email to Bob Smith"</li>
				<li>"How much money have I got in my bank account?"</li>
				<li>"Show me my browsing history"</li>
				<li>"What can I have for lunch today?"</li>
				<li>"What's in my diary today?"</li>
			</ul>
		</div>
	</div>
</div>
`
}
//FIXME there are several clearing functions in hs.js
function clearInput( elem ) {
    elem.value = '';
}
function sendMessage( mode, socket ) {

	//get the search text
	var txStr = box.value;
	if(debugging) showSnackBar('Trying to submit: ' + box.value, 5)
	//validate the input
	if( txStr == '' ) {
		speakTheWords("fill in the box before clicking the button");
		box.style.background = "yellow";
		return;
	}
	if( connectionObj.isOnline === true ) {

		//send over websocket
		if ( socket.readyState === WebSocket.OPEN ){
			//send message
			var msg = new Object();
			msg.mode = mode; //def = elo
			msg.txStr = txStr;
			console.info("sending a message obj ", msg );
			socket.send( JSON.stringify( msg ) );
			//clear the input
			clearInput( box ); // search input def as const
			showMessage( userHandle, txStr, "user" );
	
		} else {
			speakTheWords("the websocket is not open")
		}
	} 
	else {
		showSnackBar("You are not online, you are cancelled", 10)
	}
}
function onMessage (e) {

    //parse the received data e.data {mode: ..., body: ... }
	var data = JSON.parse( e.data );
	
    if( data.mode == "redirect" ) {
        window.open( data.body, '_blank');
	}
	if( data.mode == "ask" ) {
		mode = "ask";
        showMessage( botHandle, data.body, "bot" );
        speakTheWords(data.body);
	}
	if( data.mode == "clarify" ) {
		mode = "clarify";
        showMessage( botHandle, data.body, "bot" );
        speakTheWords(data.body);
	}
    if(data.mode== "teach" ) {
        //chatterbox has acknowledged teaching mode
        mode = "teach";
        showMessage( botHandle, data.body, "bot"  );
        speakTheWords(data.body);  
    }
    if( data.mode=="chat" ) {
        mode = "chat";
        showMessage( botHandle, data.body, "bot"  );
        speakTheWords( data.body );
    }
    if( data.mode == "bye" ) {
        showMessage( botHandle, data.body, "bot"  );
        speakTheWords(data.body);
        mode = "elo"; //reset client mode
        socket.close();
    }
    if( data.mode=="error" ) {
        showMessage( botHandle, "there was some kind of error", "bot"  );
        speakTheWords("I got an error");
        mode = "clarify";
    }
}
function onError(evt) {
	speakTheWords("connection failed!");
    console.log("websocket connection failed, this is what we have", evt.data);
}
function onOpen(evt) {
	console.log("websocket opened ", evt);
	speakTheWords("you are connected");
    //outputDiv.textContent = "Connected!";
 }
function onClose(evt) {
	console.log("websocket closed", evt);
	speakTheWords("connection closed");
    //outputDiv.textContent = "Connection closed";
}
function showMessage( sender, message, agent ) {
	var p = document.createElement('p');
	if( agent == "user") {
		p.classList.add("user");
	} else {
		p.classList.add("bot");
	}

    //FIXME add some nice styling for alice and bob sender
    p.textContent = `${agent}: ${message}`;
    chatWindow.appendChild(p);
}


