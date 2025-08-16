//radio-recorder.js

var audioContext;
var sourceNode;
var gainNode;
var analyserNode;
var mediaRecorder;
var dest;
var audioBuffer =[];
var audioBlob;
var ctx; //canvas context
var recordingHasStopped;

const audioFormat = "ogg";
const visualiserBarsColour = "#75ff33"; //green 
const visualiserBarNumber = 100;
const visualiserElement = document.querySelector("#audio-visualiser");

document.querySelector('#reveal-recorder').addEventListener('click', revealRecorder );
document.querySelector('#record').addEventListener("click", e => {

       if( ! audioContext ) audioContext = new AudioContext();

      // Create a MediaElementAudioSourceNode
      //reroute audio elem output to processing graph of AudioContext
      //NB audio elem must have crossorigin="anonymous", else it will fail
      if( !sourceNode ) sourceNode = audioContext.createMediaElementSource(radioPlayer);

      //create a gain node
      if (! gainNode ) gainNode = audioContext.createGain(); //const gainNode = new GainNode( audioContext ); is better

      //create analyser
      if( ! analyserNode ) analyserNode = audioContext.createAnalyser(); //analyser Node method  const analyserNode = new AnalyserNode( audioContext );

      //get canvas elem
      if( ! ctx ) ctx = visualiserElement.getContext('2d'); //global

      //connect source to gain node
      sourceNode.connect( gainNode );

      //connect gain node to analyser node
      gainNode.connect( analyserNode );

      //https://developer.mozilla.org/en-US/docs/Web/API/AudioContext/createMediaStreamDestination
      if( ! dest ) dest = audioContext.createMediaStreamDestination();

      //connect the sourceNode with the dest stream
      analyserNode.connect( dest );

      // Create a new MediaRecorder object
      if( ! mediaRecorder ) mediaRecorder = new MediaRecorder(dest.stream);

      //connect the audio elem to the speaker H/W output
      analyserNode.connect( audioContext.destination );

      recordingHasStopped = false;
      frameLooper();

      // Add an event listener to the media recorder to capture the data
      mediaRecorder.addEventListener('dataavailable', event => {
        //data is available when the recorder has a stop event
        console.log("data avail")
        console.log(event.data)
        audioBuffer.push(event.data);
      });
      mediaRecorder.addEventListener('stop', function() {
        createBlob(); //this can be used
          // console.log( "preparing audio for download");
          // // Combine the recorded audio into a single Blob object
          // audioBlob = new Blob( audioBuffer, { type: "audio/ogg; codecs=opus" } ); //or just type: "audio/ogg"
          // console.log("blob is this size ", audioBlob )
      });

      // Start the media recorder
      mediaRecorder.start();
      
      //hide the record button
      e.target.classList.add('hidden');

      //show the stop button
      document.querySelector('#stop').classList.remove('hidden');
      //add stop button event listener
      document.querySelector('#stop').addEventListener('click', stopRecording );

      //document.querySelector('#download').addEventListener("click", downloadFile );
      //document.querySelector('#play-recording').addEventListener("click", playRecordedFile );
      //document.querySelector("#fade-record-in").addEventListener('click', fadeIn );
      //document.querySelector("#fade-record-out").addEventListener('click', fadeOut );

});

function fadeIn() {
	//reset recorder, start visualiser, start recorder
	gainNode.gain.exponentialRampToValueAtTime(1.0, audioContext.currentTime + 3 );
}
function fadeOut() {
  //FIXME this is very sudden, not a fade at all
  gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime +  3 );
}

function stopRecording(e) {
	mediaRecorder.stop();

  //hide the stop button
  e.target.classList.add('hidden');
  //show required user inputs
  document.querySelector('#recording-details').classList.remove('hidden');
  //populate the inputs with the now playing stuff
  document.getElementById('artist').value = nowPlayingArtist;
  document.getElementById('title').value = nowPlayingSong;

  //show the upload and reset buttons
  document.querySelector('#upload').classList.remove('hidden');
  document.querySelector('#reset').classList.remove('hidden');
  //set listeners for upload and reset
  document.querySelector('#upload').addEventListener("click", uploadFile ); //do not need to ref async here
  document.querySelector('#reset').addEventListener("click", reset );

	recordingHasStopped = true; //global flag should halt animiation
}
function revealRecorder(e) {
	document.querySelector('#recorder-container').classList.remove('hidden');
  e.target.classList.add('hidden');
	//document.querySelector('#reveal-recorder').classList.remove('hidden');  
}
function hideRecorder(){
  document.querySelector('#recorder-container').classList.add('hidden');
  document.querySelector('#reveal-recorder').classList.remove('hidden');  
}
function createBlob() {
  //audiobuffer is global
  console.log( "preparing audio for download");
  // Combine the recorded audio into a single Blob object
  audioBlob = new Blob( audioBuffer, { type: "audio/ogg; codecs=opus" } ); //or just type: "audio/ogg"
  console.log("blob is this size ", audioBlob )
}
async function uploadFile() {
        console.log("uploading file");
        const serverData = new Object();
        serverData.command = "save-radio-recording";
        //FIXME we could create the blob here, instead of after 'stop' event in media recorder
        serverData.radioRecording = audioBlob;
        console.log("do we have a blob? ", audioBlob );

        serverData.artist = document.querySelector('#artist').value;
        serverData.title  = document.querySelector('#title').value;
        serverData.format = audioFormat;
        const json = await sendFormData( radioEP, serverData );
        if( json.errors == 'none' ) {
          console.log("success");
          showSnackBar("recording uploaded", 3 );
          reset(); //destroy audio data
          hideRecorder(); //hide recorder elements
        } else {
          console.log( "errors! ", json.errors );
          showSnackBar(json.errors);
        }
}
function reset() {
	
  //hide all recording divs
  document.querySelector('#recording-details').classList.add('hidden');
  document.querySelector('#upload').classList.add('hidden');
  document.querySelector('#reset').classList.add('hidden');
  document.querySelector('#stop').classList.add('hidden');

  //show record div
  document.querySelector('#record').classList.remove('hidden');

	audioBuffer = [];
	audioBlob = false;
}

function frameLooper( ) {

	if( recordingHasStopped == false )  window.requestAnimationFrame( frameLooper );

  let bufferLen = analyserNode.frequencyBinCount;
  let dataArray = new Uint8Array( bufferLen );
  analyserNode.getByteFrequencyData( dataArray );
  ctx.clearRect( 0, 0, visualiserElement.width, visualiserElement.height );
  ctx.fillStyle = visualiserBarsColour;
  let bars = visualiserBarNumber;
  for( var i=0; i<bars; i++ ) {
    let bar_x = i * 3;
    let bar_width = 2;
    let bar_height = -( dataArray[i] / 2 );
    //write the bars
    ctx.fillRect( bar_x, visualiserElement.height, bar_width, bar_height );
  }
}

//LEAVE THESE HERE TO REMIND ME HOW TO DO THIS
// function downloadFile() {
//       // Create a download link for the audio file
//       const downloadLink = document.createElement('a');
//       downloadLink.href = URL.createObjectURL(audioBlob);
//       downloadLink.download = 'radio-recorded.ogg';
//       downloadLink.click();
// }
// function playRecordedFile() {
//     //stop the audio
//     radioPlayer.pause();
//     //to play the recorded file 
//     radioPlayer.src = URL.createObjectURL( audioBlob );
//     radioPlayer.play();

// }