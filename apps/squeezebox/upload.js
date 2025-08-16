/*
    upload.js
    to support upload.php
    uploading user music files already ripped from cd or downloaded from the net
*/
//elem def

//init on load
window.addEventListener('DOMContentLoaded', async () => {

    console.info("running initDevice()");
    await initDevice(); // hs.js
 
    //write in global audio formats ( arr of vals in hs.js)
    writeAudioFormats();
});
document.getElementById('check-mb').addEventListener('click', fetchReleaseList);
document.getElementById('parental-advisory-info').addEventListener('click', parentalAdvisoryInfo );
document.getElementById('audio-formats-info').addEventListener('click', audioFormatsInfo );
document.getElementById('file-select').addEventListener('input', handleFileSelect );
document.getElementById('try-again').addEventListener('click', fetchReleaseList);
document.getElementById('upload-btn').addEventListener('click', uploadTracks );
document.getElementById("file-select").addEventListener("change", function(event) {
  const file = event.target.files[0];
  if (file) {
    jsmediatags.read(file, {
      onSuccess: function(tag) {
        console.log("Title:", tag.tags.title); //we have all the song titles
        console.log("Artist:", tag.tags.artist);
        console.log("Album:", tag.tags.album);
        console.log("Year:", tag.tags.year);
        console.log("Genre:", tag.tags.genre);
        //pop the album and artist from the mp3 data
        if( document.getElementById("artist").value == "" ) document.getElementById("artist").value = tag.tags.artist;
        if( document.getElementById("title").value == "" ) document.getElementById("title").value = tag.tags.album;

        // Display album artwork if available
        if (tag.tags.picture) {
          const { data, format } = tag.tags.picture;
          let base64String = "";
          data.forEach(byte => {
            base64String += String.fromCharCode(byte);
          });
          const imageUrl = `data:${format};base64,${btoa(base64String)}`;
          document.body.innerHTML += `<img src="${imageUrl}" width="100" height="100">`;
        }
      },
      onError: function(error) {
        console.error("Error reading tags:", error);
      }
    });
  }
  //reveal the mb section
    document.getElementById("mb-section").classList.remove("hidden");

});
// SOME FUNCTIONS
async function initApp() {
    document.title = "Pre-ripped music upload";

    //add css
    createCSSlinks( "upload.css" );
}
function handleFileSelect(e) {

    //nb files object is an arr of files, each obj in the arr contains
    // lastModified => UNIX timestamp, eg 1471765382000
    // lastModifiedDate => a long date string eg Sun Aug 21 2016 08:43:02 GMT+0
    // name => a string eg "01 - Moby - Honey.mp3"
    // size => file size, an int in bytes eg 4419454
    // type => MIME type, eg "audio/mpeg"

    if( e.target.files[0].name.match(/mp3|ogg|opus|m4a/) === null  ) {
        //show transcode section if format is not playable in browser
        document.getElementById('transcode-section').classList.remove('hidden');
        console.log( "MIME type is ", e.target.files[0].type );
    }
}
async function uploadTracks() {
    //validate
    if( document.querySelector('#file-select').files.length == 0 ) {
        showSnackBar("select your music tracks first",3);
        return;
    }
    if( isInvalidInput( document.querySelector('#title') ) ) return;
    if( isInvalidInput( document.querySelector('#artist') ) ) return;
    //nb selectedRleaseId cannot be null, the files select UI doesn't show until it exists
    if( ! selectedReleaseId ) {
        showSnackBar("make a selection", 3);
        return;
    }
    //parental adv defaults to false
    //multi-vol defaults to none

    var serverData = new FormData();
    serverData.append("command", "upload-pre-ripped");
    serverData.append("title", document.getElementById('title').value );
    serverData.append("artist", document.getElementById('artist').value );
    serverData.append("mbReleaseID", selectedReleaseId);
    //either checked or not
    serverData.append("parentalAdvisory", document.querySelector('#parental-advisory').checked );
    //added 27 mar 2025, values 0,1,2.3.4
    serverData.append("multiVolume", document.getElementById('multi-volume-select').value );
    //options are 0, or a format (str)
    serverData.append("targetFormat", document.getElementById('format-select').value ); 
    console.log("sending this data, along with the files",serverData);

    //get a list of the selected music files
    var files = document.getElementById('file-select').files;
    //add the selected files
    for( i=0; i<files.length; i++ ) {
        //sanity check for non music tracks
        if( files[i].name.match(/m3u|jpg|jpeg|png/) ) {
            //skip m4u and image files etc
            continue;
        }
        serverData.append("tracks[]", document.getElementById('file-select').files[i] );
    }

    //start a spinner
    startSpinner( document.getElementById('spinner-container'), "Please be patient, I am working hard" );

    //send data
    //No timeout setting: fetch() by default waits indefinitely.
    const response = await fetch(epUrl, {
        method: "POST",
        body: serverData

    });
    //handle err
    if (!response.ok) {
        throw new Error(`Server error: ${response.status}`);
    }
    // Handle response
    const json = await response.json(); // Assuming server responds with JSON

    if( json.errors == 'none') {

        stopSpinner( document.querySelector('#spinner-container') );
        //handle addn report, after transcoding started
        if( json.report == "transcoding" && json.jobId ) {
            console.info(json.report);
            showSnackBar("transcoding started...");
            //add some description of what is going on
            displayTranscodeStatus("transcoding ... it's what I do...");
            //set a polling function running
            console.log("got a logId", json.jobId);
            checkTranscodeStatus(json.jobId);
        } else {
            //no transcoding, show a finish
            showFinish("<h2>Album uploaded</h2>");
        }
    } else if( json.errors == "duplicate") {
        stopSpinner( document.querySelector('#spinner-container') );
        showFinish("<h2>You have already uploaded this album</h2>");
    } 
    else {
        console.log(json);
        stopSpinner( document.querySelector('#spinner-container') );
    }
}
//iterated function
async function checkTranscodeStatus(jobId) {
    try {
        let response = await fetch(`ep.php?command=get-transcode-status&jobId=${jobId}`);
        let data = await response.json();
        if(data.errors == "none") {
            //we set status, now display it, before calling again
            document.getElementById('transcode-status').textContent = data.status;
            //call itself ev 5 sec
            setTimeout(() => checkTranscodeStatus(data.jobId), 5000); // Check again in 5 seconds            

        } else if ( data.errors == "error") {
            //we set status, now display it
            document.getElementById('transcode-status').textContent = data.status;
        }

    } catch (error) {
        console.error("Failed to check status", error);
    }
}
function displayTranscodeStatus(status) {
    document.querySelector('#main').innerHTML = `
    <div class="finished-container">
        <div>You are changing the format, it takes 10 minutes. You can either watch the progress here or you
        can leave and check by searching. Don't forget to wait 10 minutes.</div>
        <div id="transcode-status">${status}</div>
        <div><button onclick="window.location.reload()">Go again</button>
        <div><a href="index.php"><button>Squeezebox</button></a></div>
    </div>`;
}
