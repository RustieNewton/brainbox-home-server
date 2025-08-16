/*
    common var and functions for music app
*/
//debug
var debugging = true; //a const debugging is in hs.js

//resources
const epUrl = "ep.php";
const peopleEp = "/apps/people/ep.php";
const cssUrl = "player.css";
var playerUrl = "player.php";

var sharingGroupsHTML; // select list 
var hasChanged = false; // flag for editing
var params,artist,album,song;

let selectedReleaseId = null; // Global variable to store the selected release ID
let numOfTracksOnRelease = null; // how many tracks on the official release?
let releaseData = null; //testing

function checkNumOfTracks() {
    //compare num of selected files with num of tracks on the release
    let numOfFiles = document.querySelector('#file-select').files.length;
    if( numOfFiles == 0 ) return; //dont report until some files selected

    let report;
    if( numOfFiles < numOfTracksOnRelease ) {
        //this is ok as user have have ripped 8 of 10 tracks on an album
        //BUT needs a warning to check it
        report = `<p>You selected ${numOfFiles} music files</p>
        <p>There are ${numOfTracksOnRelease} tracks on the release you selected</p>
        <p>If you know you have incomplete tracks for this album, you are fine!</p>
        <p>If not, you must try again and choose a release with ${numOfFiles}</p> `;
    }
    else if( numOfFiles > numOfTracksOnRelease ) { // compare to global val in common.js
        //this won't work, there are more tracks than data
        report = `<p><strong> WARNING!!</strong></p>
        <p>There are too many tracks for the release you selected</p>
        <p>You must try again</p>`;
    } else {
        //update status
        report = `<p>You selected ${numOfFiles} music files</p>`;
    }
    //add it
    document.getElementById("files-status").innerHTML = report;
}
// functions related to selecting a release id from mb after searching with album and artist
async function fetchReleaseList( e, artist, album ) {

    //nb js passes the click event too, so I've called it e, so that this function
    //identifies artist and album correctly

    console.log("Trying to fetch releases from MusicBrainz...");

    //passing 1 arg (the click event e)
    if (arguments.length == 1) {
        // Get artist and album name from function args or input fields 
        console.info("no user args supplied, fetch from DOM");
        if( document.getElementById('artist') ) {
            artist = document.getElementById('artist').value;
        }
 
        if( document.getElementById('title') ) {
            album = document.getElementById('title').value; //nb id name
        }
    }
    //passing 1 arg is no good, it's 2 or none
    if( arguments.length == 2 ) {
        console.log("1 arg supplied - please enter both artist AND album.");
        showSnackBar("Please enter both artist and album", 3);
        return;        
    }
    //if 3 args then artist and alum are args 2 and 3, else bail
    if (!artist || !album) {
        console.log("no data found");
        showSnackBar("Please enter both artist and album", 3);
        return;
    }

    // Construct the MusicBrainz API URL
    const query = `artist:${artist} AND release:${album}`;
    const url = `https://musicbrainz.org/ws/2/release/?query=${encodeURIComponent(query)}&fmt=json`;
    console.info("this url",url);

    try {
        const response = await fetch(url);
        if (!response.ok) throw new Error("Failed to fetch data");

        const data = await response.json();

        if (data.releases && data.releases.length > 0) {
            releaseData = data.releases; // testing
            openReleasesModal(data.releases);

        } else {
            console.log("No matching release found.");
            showSnackBar("No matching release found on MusicBrainz", 3);
        }
    } catch (error) {
        console.error("Error fetching data:", error);
    }
}
function openReleasesModal(releases){
    //open a modal
    const modal = document.getElementById('modal-container');
    modal.innerHTML = writeReleaseModal();
    const releasesContainer = document.getElementById('releases-container');
    releasesContainer.innerHTML = writeReleaseList(releases);   
}
function writeReleaseModal(data) {
  
    //modal HTML
    return `
      <div class="bb-modal-container test" >
        <div class="bb-modal-content">

            <!-- empties the grandparent onclick -->
            <button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>

            <!-- write release details here, with button for user to select -->
            <div id="releases-container" style="margin-top:40px" ></div>

        </div>
      </div>`
}
function writeReleaseList(releases) {

    //print first 10 releases, with confirm button at the top

    let html = '<form id="release-form">';
    
    // Place the button at the top
    html += `
        <button id="confirm-release-btn" class="bb-btn colour1 textcolour5" type="button" onclick="confirmSelection()">Confirm Selection</button>
        <hr/>
    `;
    //first 10 only
    for (let index = 0; index < Math.min(releases.length, 10); index++) {
        const release = releases[index];
        const {
            id,
            country = "Unknown",
            date = "Unknown",
            packaging = "Unknown",
            score = "Unknown",
            status = "Unknown",
            "track-count": trackCount = "Unknown"
        } = release;

        const year = date !== "Unknown" ? date.split("-")[0] : "Unknown";
        //capture number of tracks in this release
        let numOfTracks = releases[index]['track-count'];
        html += `
            <label class="release-item">
                <input type="radio" name="release" data-tracks=${numOfTracks} value="${id}" ${index === 0 ? "checked" : ""} />
                <span><strong>Country:</strong> ${country}</span>
                <span><strong>Year:</strong> ${year}</span>
                <span><strong>Packaging:</strong> ${packaging}</span>
                <span><strong>Score:</strong> ${score}</span>
                <span><strong>Status:</strong> ${status}</span>
                <span><strong>Track Count:</strong> ${trackCount}</span>
            </label>
            <hr/>
        `;

        // Set the first release as the default selection
        if (index === 0) {
            selectedReleaseId = id;
        }
    }

    html += `</form>`;
    return html;
}
// Function to handle selection changes
// this works in both upload.php and rip.php
// called inline "onclick" in writeReleaseList()
//FIXME does the button have to be inside a form in the relase list?
function confirmSelection() {
    const selectedRadio = document.querySelector('input[name="release"]:checked');
    if (selectedRadio) {
        //capture num of tracks from data in elem
        numOfTracksOnRelease = selectedRadio.dataset.tracks;
        console.log("number of tracks on this release is ", numOfTracksOnRelease );
        selectedReleaseId = selectedRadio.value;
        console.log("Selected Release ID:", selectedReleaseId);
        
        //check the num of music files vs the num of tracks on the selected release
        checkNumOfTracks();

        //upload
        if( document.getElementById('upload-btn') ) {
            document.getElementById('upload-btn').classList.remove('hidden');
        }
        //rip (CD may be a stub, we handle it here)
        if( document.getElementById('rip-section') ) {
            document.getElementById('rip-section').classList.remove('hidden');
            //show the try again button
            document.getElementById('try-again').style="display: block"; //dont use class=hidden
        }
        //change UI 
        if( document.getElementById('files-section') ) {
            //upload
            // document.getElementById('files-section').classList.remove('hidden');
            //hide album and artist inputs    
            document.getElementById('mb-section').classList.add('hidden');
            //show the try again button
            document.getElementById('try-again').style="display: block";
            //more info section
            document.getElementById('more-info').classList.remove("hidden");

            //update tracks check
            checkNumOfTracks();
        } else {
            //rip cd 
            document.getElementById('mb-section').classList.add('hidden');
        }
    }
}
function writeAudioFormats() {
    let container = document.getElementById('format-select');
    //empty it in case
    container.innerHTML='';
    //write "choose" option
    writeChooseOption( container ); //hs.js
    audioFormats.forEach( format => { //audioFormats def in hs.js
        var elem = document.createElement("option");
        elem.value = format;
        elem.textContent = format;
        container.appendChild(elem);
    } );
}

function parentalAdvisoryInfo() {
    //set the text
    const text = `We take parental responsibility seriously.\n
    Click this if you don't want your children to be able to find this album.\n
    Your children will not be able to find this album unless they are signed in as an adult.\n
    Your Brainbox server will try to fetch lyrics for the tracks, and it will search
    through the lyrics for unsuitable words, and flag the album as parental advisory if 
    it finds any. You can undo this by signing in as an adult and finding the album.
    `;

    //open a modal
    document.querySelector('#modal-container').innerHTML = 
    `<div class="bb-modal-container test" z-index="2"  >
        <div class="bb-modal-content">
            <button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>
            <pre style="margin-top: 40px" >${text}</pre>
        </div>
    </div>`
}
function audioFormatsInfo() {
    //set the text
    const text = `The audio formats supported by 
    all major browsers—Firefox, Chrome, Edge, Safari, and Opera—are:

    1. MP3 (.mp3) – Widely supported across all browsers due to its popularity and licensing resolutions.
    2. WAV (.wav) – Supported universally, but not ideal for web use due to large file sizes.
    3. AAC (.aac, .m4a) – Supported natively in all browsers, especially due to its use in HTML5 and streaming services.

    While OGG (.ogg, .opus) is supported by most modern browsers (including Firefox and Chrome), Safari does not support OGG formats natively.

    If you need maximum compatibility, MP3 is the safest choice for web-based audio.`;

    //open a modal
    document.querySelector('#modal-container').innerHTML = 
    `<div class="bb-modal-container test" z-index="2"  >
        <div class="bb-modal-content">
            <button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>
            <pre style="margin-top: 40px" >${text}</pre>
        </div>
    </div>`
}

function showFinish( message ) {
    document.querySelector('#main').innerHTML = `
    <div class="finished-container">
        <div>If you are uploading and changing format, or ripping a CD, it takes 20 minutes</div>
        <div>${message}</div>
        <div><a href="logs.php"><button>Check the logs for progress</button></a></div>
        <div><button onclick="window.location.reload()">Go again</button>
        <div><a href="index.php"><button>Squeezebox</button></a></div>
    </div>`;
}
