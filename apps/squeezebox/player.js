/*
	musicplayer.js
	for musicPlayer.php
	* credits: shuffle from Alexey Lebedev  https://stackoverflow.com/questions/7070054/javascript-shuffle-html-list-element-order#11972692

	//https://stackoverflow.com/questions/41945529/add-volume-bar-to-html-5-audio-player#41946845
	//audio object properties and methods here, https://www.w3schools.com/jsref/dom_obj_audio.asp
	//use nodeList.list(#) method to select a particular node item in a node
	//OR use nodeList[#] directly
	//activeTrack.childNodes[0].textContent => could use .firstChild property as well

*/

var tracks = []; //and array of loaded tracks 
let genres;
const GENRES_STORAGE_KEY = "genres"; // Key for storing genres {}

/*
	album str
	albumDuration str 
	albumID int
	amazonCode  str
	artist  str
	atime   UNIX timestamp
	backcoverPath  str url
	barcode  str (rep int)
	composer str
	ctime UNIX ts
	aliasPath  str url
	filesize  int
	firstRelease  str date
	frontcoverPath  str rul
	genre  str
	groupID
	groupPermissions  str
	isArchived bool 0/1
	isDeleted bool
	isScrambled  bool
	lyricist str
	mbArtistID  str  alphanum
	mbDiscID
	mbReleaseGroupID
	mbReleaseID 
	mbTrackID
	mtime  UNIX ts
	numOfTracks
	releaseDate  str date
	serveruserID
	thumbPath  str url
	title  str song title
	trackDate str date
	trackID  bbx tb id
	trackLength  str min sec
	trackNum  int number of the track
	url  str url, for resource on the net
	writer str song writer sim to composer and lyricist
*/ 
//usage tracks[ index ] rtns the currently playing track data
var index = 0; // where are we in tracks arr ?
var counter = 1; //how many tracks have been played?
var startedInTheMiddle = false;
var playerState; // playing,stopped,paused FIXME initialise??
var isRepeating = false; //are we repeating the curr track?
//nb looping whole album is handled by js audio player property 'loop'
var playlistElements; //node list of tracks taken from <li> when playlist modal is open
var autoStart = false; //may be set in url
var currentCoverDisplay = "front"; //which album cover is being displayed? values = "front" or "back" 
let trackOnLastExit;

//HTML5 audio elem
var audioPlayer = document.querySelector('#audioPlayer'); 
let modalContainer = document.getElementById('modal-container'); // HTML hardcoded

//UI
var pauseNotice = document.querySelector('#pauseNotice');
var volume = document.querySelector('#vol-slider');
var currentTime = document.querySelector('#current-time');
var trackDuration = document.querySelector('#track-duration');
var progressBar = document.querySelector('#progress-bar');
var albumImage = document.querySelector('#album-image') ;

//UI buttons
var nextBtn = document.querySelector('#next');
var prevBtn = document.querySelector('#previous');
var repeatAlbum = document.querySelector('#repeat-album');
var repeatTrack = document.querySelector('#repeat-track');
var muteBtn = document.querySelector('#muteBtn');
var playBtn = document.querySelector('#playPause');
var stopBtn = document.querySelector('#stop');
var shuffleBtn = document.querySelector('#random');
var playlistBtn = document.querySelector('#playlist-data');
var togglePlaylist = document.querySelector('#togglePlaylist');
var albumButton = document.querySelector('#album-data');
var artistButton = document.querySelector('#band-data');
var trackButton = document.querySelector('#track-data');

//album track and artist further info
var artistDiv = document.querySelector('#artist');
var albumDiv = document.querySelector('#album');
var genreDiv = document.querySelector('#genre');
var songTitle = document.querySelector('#song-title');

var debugging = null;
//init onload
window.addEventListener('DOMContentLoaded', async () => {
	//connect to local css	
  createCSSlinks( cssUrl );

  //get genres list
  let look = localStorage.getItem(GENRES_STORAGE_KEY);
  if( look ) {
  	genres = JSON.parse(look); //global
  	console.info("fetched locally stored genre list");
  } else {
  	//fetch
	  genres = await getGenres(); //genres is global, fetches an object with num keys
	  //store it
		localStorage.setItem(GENRES_STORAGE_KEY, JSON.stringify(genres));
		console.info("no genres stored locally, fetched genres from server");
  }

	//get param from url, in case we want to launch a search on loading
	params = getUrlData(); //nb this url decodes it
	console.info("url data is  ", params );

	//for playlists we can expect:
	// update this

	if( params.albumID ) {
		var obj = new Object();
		obj.command ="get-album-with-albumid";
		obj.albumID = params.albumID;
		const json = await sendFormData( epUrl, obj );
		if(json.errors == 'none') {
			tracks = json.data;
		} 
		else {
			console.error(json.errors);
		}		
	}
	//given album by given artist
	else if( params.artist && params.album ) {
		console.info("looking for artist and album", params);
		var obj = new Object();
		obj.command ="get-album-with-artist-and-album";
		obj.album = params.album;
		obj.artist = params.artist; //encodeURIComponent( params.artist );
		const json = await sendFormData( epUrl, obj );
		if(json.errors== 'none') {
			tracks = json.data;
		} 
		else {
			console.error(json);
		}
	}
	//fetch album data - with only album name
	else if( !params.artist && params.album ) {
		console.info("looking for album, without an artist name", params);

		var obj = new Object();
		obj.command ="get-album-without-artist";
		obj.album = encodeURIComponent( params.album ) ; //encoded
		const json = await sendFormData( epUrl, obj );
		if(json.errors== 'none') {
			tracks = json.data;
		}
		else {
			console.error(json);
		}
	}
	//album containing given track
	else if( params.trackID ) {
		console.log(`trying to fetch an album containing a song with a trackID`, params);
		var obj = new Object();
		obj.command ="get-album-with-trackid";
		obj.trackID = params.trackID; 
		const json = await sendFormData( epUrl, obj );
		if(json.errors== 'none') {
			//we might have to deal with track title collisions, 
			//the ep could send back some choices which we could display to disambig
			//we should check for a conflict flag in the replay
			
			tracks = json.data;
		} 
		else {
			showSnackBar("There was an error fetching",3);
			console.error(json);
		}
	}
	//play a random tracks, no genre
	else if( params.type == "playlist" && params.mode == "tracks" && !params.genreSelected ) {
		//generate a random playlist from tracks of say 12
		console.log(`fetching random playlist`, params);
		var obj = new Object();
		obj.command ="select-random-tracks";
		const json = await sendFormData( epUrl, obj );
		if(json.errors== 'none') {
			tracks = json.data;
		} 
		else {
			showSnackBar("There was an error fetching",3);
			console.error(json);
		}
	}
	//play a random album, no genre
	else if( params.type == "playlist" && params.mode == "album" && !params.genreSelected ){
		console.log("play a random album");
		var obj = new Object();
		obj.command ="select-random-album";
		const json = await sendFormData( epUrl, obj );
		if(json.errors== 'none') {
			tracks = json.data;
		} 
		else {
			showSnackBar("There was an error fetching",3);
			console.error(json);
		}		
	}
	//play a random tracks of a genre
	else if( params.type == "playlist" && params.mode=="tracks" && params.genreSelected ) {
		//generate a random playlist from tracks of say 12
		console.log(`play a random tracks of a genre`, params);
		var obj = new Object();
		obj.command ="select-random-tracks-by-genre";
		obj.primaryGenre = params.genreSelected;
		console.log("sending data", obj);
		const json = await sendFormData( epUrl, obj );
		if(json.errors== 'none') {
				tracks = json.data;
		} 
		else {
			showSnackBar("There was an error fetching",3);
			console.error(json);
		}
	}
	//play random album of a genre
	else if( params.type == "playlist" && params.mode == "album" && params.genreSelected ) {
		console.log("play random album of a genre");
		var obj = new Object();
		obj.command ="select-random-album-by-genre";
		obj.primaryGenre = params.genreSelected;
		console.log("sending data", obj);
		const json = await sendFormData( epUrl, obj );
		if(json.errors== 'none') {
				tracks = json.data;
		} 
		else {
			showSnackBar("There was an error fetching",3);
			console.error(json);
		}
	}
	//get user playlist
	else if( params.playlistID ) {
		console.log(`fetching a user playlist`, params);
		var obj = new Object();
		obj.command ="get-user-playlist";
		obj.playlistID = params.playlistID;
		const json = await sendFormData( epUrl, obj );
		if(json.errors== 'none') {
			tracks = json.data;
		} 
		else {
			showSnackBar("There was an error fetching",3);
			console.error(json);
		}
	} 
	else {
		showSnackBar("do not know what you want, please be clear",3);
		return;
	}
	console.info("got tracks", tracks);

	if( ! tracks ) {
		showSnackBar( "No tracks to play", 3);
		console.error("no tracks fetched");
	} else {
		//increment starting track by one more than saved track num
		setStartingTrackByNumber(tracks[0].currentTrack);

		//this will override setting the first track based on last heard, as above, which is fine
		//I could use an if else structure, but it is not nec and the flow is easy enough to follow
		if( params.title ) setStartingTrackByTitle(trackTitle);
		
		//set the UI
		initUI();

		//set audio player src
		audioPlayer.src = tracks[index].aliasPath;

		//track details to UI
		pauseNotice.textContent 		= "Track paused"; //right way rouhd?
		pauseNotice.style.display 	= "none";
		repeatAlbum.textContent 		= "Loop";
		repeatTrack.textContent 		= "Repeat";
		playBtn.textContent 				= "Play";
		muteBtn.textContent 				= "Mute";

		//audio player init
		audioPlayer.addEventListener('loadedmetadata', function (){
			progressBar.value = 0;
			progressBar.setAttribute('max', Math.floor(audioPlayer.duration));
			trackDuration.textContent  = toMMSS(audioPlayer.duration);
		});
		//auto play next track when player has reached the end of a track
		audioPlayer.addEventListener('ended', function() {
			
				console.log("track ended, using event listener to work out what to do next");
			
			//what happens here??
			if( audioPlayer.loop == true ) {
				changeActiveTrack("forward"); // it will play itself
			}
			else if( isRepeating == true ) {
				play(); //play it again Sam
			}
			//play next track if any more avail
			else if ( counter <= tracks.length ) {
				//go to next track
				changeActiveTrack("forward");
				play();	
			} 
			//stop if no more tracks
			else if (counter == tracks.length ) {
				console.log("reached the end of the line");
				stop();
				showSnackBar("album has finished", 3);
			}
			else {
				console.log("not sure what happened here");
			}
		});
		//track time progress display
		audioPlayer.addEventListener('timeupdate', function() {
			currentTime.innerHTML = toMMSS(audioPlayer.currentTime);
			progressBar.setAttribute('value', audioPlayer.currentTime);
		});
		//show spinning while loading and not playing (poor connection)
		audioPlayer.addEventListener("waiting", () => {
			startSpinner( modalContainer, "buffering...");
		});
		//rm spinner when playing
		audioPlayer.addEventListener("playing", () => {
			stopSpinner(modalContainer);
		});
	}

	console.log("musicplayer.js loaded");
});
//on leaving
window.addEventListener('visibilitychange', saveDataOnExit );

//shuffle btn event
shuffleBtn.addEventListener('click', function() {
		// this needs to operate on the tracks obj, not the modal
		let tmparr = [];
		while( tracks.length !== 0 ) {
			let randomIndex = Math.floor(Math.random() * tracks.length );
			tmparr.push( tracks[randomIndex]);
			tracks.splice( randomIndex, 1 );
		}
		tracks = tmparr;
		
		//reset counter and index
		index = 0;
		counter = 1;
		//set url and UI
		updateUI();
		//set new audio src
		audioPlayer.src = tracks[0].aliasPath;
});
//play or pause
playBtn.addEventListener('click', function() {
  if( audioPlayer.paused || audioPlayer.ended || playerState == "stopped" ) {
    play();
  } else {
	pause();
  }
});
//stop
stopBtn.addEventListener('click', function () {
	stop(); //our own function
});
//prev button
prevBtn.addEventListener('click', function() {
  changeActiveTrack("backward");
  play();
});
//next button
nextBtn.addEventListener('click', function () {
	changeActiveTrack("forward");  
	play();
});
//loop album
repeatAlbum.addEventListener('click', function() {
	if ( audioPlayer.loop == false ) {
		repeatAlbum.textContent = "No loop";
		audioPlayer.loop = true;
	} 
	else {
		repeatAlbum.textContent = "Loop";
		audioPlayer.loop = false;
	}
});
//repeat track btn
repeatTrack.addEventListener('click', function(){
	if( isRepeating == false ) {
		repeatTrack.textContent = "No rpt"; //set next action /choice
		isRepeating = true;
	} 
	else {
		repeatTrack.textContent = "Repeat";
		isRepeating = false;
	}
});
//mute player when user clicks mute, and unmute on next click
muteBtn.addEventListener('click', function() {
	if(audioPlayer.muted == true) {
		audioPlayer.muted = false;
		muteBtn.textContent = "Mute";
	} else {
		audioPlayer.muted = true
		muteBtn.textContent = "Sound";
	}
});
//volume display
volume.addEventListener('input', function() {
    audioPlayer.volume = parseInt(this.value) / 10;
    step = 0.01;
    min = 0;
    max = 1;
    value = 1; // WHAT IS THIS DOING?
});
//open playlist modal
playlistBtn.addEventListener('click', function() {

	//open a modal
	document.querySelector('#playlist-modal').innerHTML = writePlaylistModal();

	//add track numbers if they dont exist
	if( tracks[0].trackNum == 0 ) {
		for( i=0; i<tracks.length; i++ ) {
			tracks[i].trackNum = i+1;
		}
		console.info("added track numbers, as we didn't have any. The world is not perfect");
	}

	//write tracks to playlist container for tracks)
	document.querySelector('#ordered-list-container').innerHTML = tracks.map(writePlaylist).join('\n');
	//capture list elements to a node list
	playlistElements = document.querySelectorAll('li');
	//set current track active
	playlistElements[index].classList.add('active');

	//change track on clicking item in playlist, we have a nodelist so must add to each elem sep
	let list = document.querySelectorAll('.playlist-track');
	function addEventListenerList(list) {
    for (var i = 0, len = list.length; i < len; i++) {
        list[i].addEventListener("click", playClickedTrack, false);
    }
	}
	addEventListenerList( list );
	//listen for close modal
	//document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
});
//open a track data modal
trackButton.addEventListener('click', openTrackModal );
//open an band and artist data modal
artistButton.addEventListener('click', openArtistModal );
//open an album data modal
albumButton.addEventListener('click', openAlbumModal );

//~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
//modals
function openTrackModal() {
	//write modal to container
	document.querySelector('#track-modal').innerHTML = writeTrackModal();

	//listeners
	document.getElementById('get-lyrics').addEventListener('click', openLyricsModal );
	document.getElementById('bin-track').addEventListener('click', binTrack );
	document.getElementById('get-track-meta').addEventListener('click', displayRecordingData );
}
function openArtistModal() {
	document.querySelector('#band-modal').innerHTML = writeArtistModal();
	//listeners
	//document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
	document.querySelector('#get-discography').addEventListener('click', getDiscography );
}
function openAlbumModal() {
	document.querySelector('#album-modal').innerHTML = writeAlbumModal();
	//set parental advisory toggle
	if( tracks[0].parentalAdvisory == 1 ) {
		document.querySelector('.sliderX').classList.add('selected');
	}
	//write the genres into a select list
	const useThis = document.querySelector('#genres-select');
	writeGenreSelectList(useThis);
	//set a value
	if( tracks[index].primaryGenre == null ) {
		//select the choose option, the first in the arr of options
		useThis.options[0].selected = true;
	} else {
		//use primary genre in first track (all the same) and iter the option list
		selectOptionByText("genres-select", tracks[0].primaryGenre);// (id of select elem, text to match )
	}

	//add other listeners
	document.querySelector('#genres-select').addEventListener('change', updatePrimaryGenre );
	document.querySelector('#delete-album').addEventListener('click', deleteAlbum );
	document.querySelector('#buy-on-dbay').addEventListener('click', buyOnDbay );
	document.querySelector('#toggle-album-cover').addEventListener('click', toggleAlbumCover );
	document.querySelector('#email-link').addEventListener('click', openEmailModal );
	document.querySelector('#show-binned-tracks').addEventListener('click', showBinnedTracks );	
	//parental advisory toggle
	document.querySelector('.sliderX').addEventListener('click', toggleParentalAdvisory );
	document.querySelector('.outer').addEventListener('click', toggleParentalAdvisory );
}
function showBinnedTracks(){

	document.querySelector('#modal-container').innerHTML =
	`<div class="bb-modal-container test" >
		<div class="bb-modal-content">
			<button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>

			<!-- container for modal below the close modal btn -->
			<div style="margin-top: 50px" >
				<!-- items-container id creats a grid -->
				<div id="items-container" ></div>
			</div>

		</div>
	</div>`;
	const elemToAddTo = document.getElementById('items-container'); //grid css
	displayBinnedTracks(elemToAddTo);
}
function openLyricsModal() {
	//close existing modal
	//closeModal();
	//open a modal
	if( tracks[index].lyricsText === null || tracks[index].lyricsText == '0' ) {
		//we have no lyrics
		document.querySelector('#modal-container').innerHTML = writeAddLyricsModal();
		//add listener for add lyrics button
		document.querySelector('#add-lyrics').addEventListener('click', addLyrics );
	} 
	else {
		//we have lyrics, show them
		if( tracks[index].isHTML == 1 ) {
			//we have edited the lyrics and have html
			document.querySelector('#modal-container').innerHTML = writeHTMLLyricsModal();
		} else {
			document.querySelector('#modal-container').innerHTML = writeLyricsModal();			
		}
	}
}
function openEmailModal() {
		//closeModal(); //close album modal
		document.querySelector('#modal-container').innerHTML = writeEmailModal();
		//listeners
		//document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
		document.querySelector('#send-album-link').addEventListener('click', emailAlbumLink );
		document.querySelector('#email-for-album-link').addEventListener('keyup', searchForEmails );
}
function writeLyricsModal() {
	return `    
	<div class="bb-modal-container test" z-index="2" >
		<div class="bb-modal-content">
			<button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>

			<!-- container for modal below the close modal btn -->
			<div style="margin-top: 50px" >
				<button class="bb-btn colour4 textcolour5" onclick="initEditLyrics()" >Edit lyrics</button>
				<pre style="border: 2px solid black" >${tracks[index].lyricsText}</pre>
			</div>
		</div>
	</div>`
}
function writeHTMLLyricsModal() {
	return `    
	<div class="bb-modal-container test" z-index="2" >
		<div class="bb-modal-content">
			<button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>

			<!-- container for modal below the close modal btn -->
			<div style="margin-top: 50px" >

				<!--  AN EDITABLE DIV -->
				<p>These lyrics have been edited, you can do more if you wish</p>
				<button class="bb-btn colour4 textcolour5" onclick="submitEditedLyrics()" >Save changes</button>
				<hr/>
				<div contentEditable=true id="edited-lyrics-container" >${tracks[index].lyricsText}</div>
			</div>
		</div>
	</div>`
}
function initEditLyrics() {
	//get pre elem
	const e = document.querySelector('pre');
	//create new div
	var d = document.createElement('div');
	d.style="border: 1px solid gray";
	d.innerHTML = e.innerHTML;
	//make it editable
	d.contentEditable = true;
	//give it an id
	d.id = "edited-lyrics-container";
	//convert div content to HTML format
	d.innerHTML = d.innerHTML.replaceAll("\n","<br\>");
	//replace pre node with new div
	e.parentNode.replaceChild(d, e);

	//create button with an id to submit changes
	const newButton = document.createElement('button');
	newButton.id = "submit-edited-lyrics";
	newButton.classList.add("colour2");
	newButton.classList.add("textcolour5")
	newButton.classList.add("bb-btn");
	newButton.textContent="Submit"
	d.before(newButton);//add before <pre>  use elem.after(newButton) to add after <pre> elem

	//add instructions
	var instructions = document.createElement('p');
	instructions.textContent ="Instructions: Use cntl +b for bold, ctl + i for ital, add text and press 'Enter' for new lines";
	newButton.after(instructions);

	//add listener
	newButton.addEventListener('click', submitEditedLyrics );
}
async function submitEditedLyrics() {

	//get edited text
	// var elem;
	// if( document.querySelector('pre') === null ) {
	// 	//we have a content editable div, we gave it an id in writeHTMLLyricsModal()
	// 	elem = document.querySelector('#html-lyrics-container');
	// } else {
	// 	elem = document.querySelector('pre');
	// }
	var editedLyrics = document.querySelector('#edited-lyrics-container').innerHTML;

	//update tracks[index];
	tracks[index].lyricsText = editedLyrics;
	tracks[index].isHTML = 1;

	//update the server
	const serverData = new Object();
	serverData.command = "update-lyrics";
	serverData.lyricsID = tracks[index].lyricsID;
	serverData.lyricsText = editedLyrics;
	console.log("sending data ", serverData );
	const json = await sendFormData( epUrl, serverData );
	if( json.errors == "none") {
		console.debug("all done");
		//snackbar
		showSnackBar( "Lyrics updated, you are inspiring" , 3);		
	} else {
		showSnackBar( "Lyrics not updated" , 3);
		console.error(json.errors);
	}

	//rm submit edit lyrucs listener
	document.querySelector('#submit-edited-lyrics').removeEventListener('click', submitEditedLyrics );

	//close the modal
	closeModal();
}
function writeAddLyricsModal() {
	return `    
	<div class="bb-modal-container test" z-index="2" >
		<div class="bb-modal-content">
			<button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>

			<!-- container for modal below the close modal btn -->
			<div style="margin-top: 50px" >
				<h3>Add some lyrics</h3>
				<p>You don't have any lyrics saved, search for some, copy and paste them here, then save</p>
				<textarea id="add-lyrics-text" placeholder="paste copied lyrics here" ></textarea>
				<button id="add-lyrics" class="bb-btn colour4 textcolour5" >Add lyrics</button> 
				<button class="bb-btn colour2 textcolour5" onclick="createLyricUrlForGeniusMusic()" >Search</button>
			</div>
		</div>
	</div>`
}
function writeTrackModal() {
	var formattedTrackDate = getDateForDisplay( tracks[index].trackDate );
	return `    
	<div class="bb-modal-container test" z-index="1" >
		<div class="bb-modal-content">
			<button class="closeModalBtn"  onclick="closeModal(this)" >&times;</button>

			<!-- container for modal below the close modal btn -->
			<div style="margin-top: 50px" >

				<p>Date: ${formattedTrackDate} </p>
				<p>Track length: ${tracks[index].trackLength} </p>
				<button id="get-track-meta" class="bb-btn colour1 textcolour5">Recording info</button>
				<button id="get-lyrics" class="bb-btn colour4 textcolour5" >Show lyrics</button>  
				<button id="bin-track" class="bb-btn colour2 textcolour5">Bin this track</button>

			</div>
		</div>
	</div>`
}
function writeAlbumModal() {
	//set up some output var
	var releaseDate;
	if( tracks[index].releaseDate == null ) {
		releaseDate = "Unknown";
	} else {
		releaseDate = getDateForDisplay( tracks[index].releaseDate );
	} 
	var firstRelease;
	if( tracks[index].firstRelease == null ) {
		firstRelease = "Unknown";
	} else {
		firstRelease = getDateForDisplay( tracks[index].firstRelease );
	} 
	var lastListened;
	if( tracks[index].lastListened == "0000-00-00 00:00:00") {
		lastListened = "This is the first time";
	}  
	else {
		lastListened = getDateForDisplay( tracks[index].lastListened );
	}
	let releaseID = tracks[index].mbReleaseID;
	let albumUrl = `https://musicbrainz.org/release/${releaseID}`;
	let primaryGenre = tracks[index].primaryGenre;
	let country = (tracks[0].country) ? tracks[0].country : "Unknown";

	return `
	<div class="bb-modal-container test" z-index=1 >
		<div class="bb-modal-content">

			<button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>

			<!-- container for modal below the close modal btn -->
			<div style="margin-top: 50px" >
				<p>Full album info here:&nbsp; <a href="${albumUrl}" target="blank" >Lots of info</a></p>
				<p>Album name: ${tracks[0].album}</p>
				<p>Artist: ${tracks[0].artist}</p>
				<p>Number of tracks: ${tracks[0].numOfTracks}</p>
				<p>Album runtime: ${tracks[0].albumDuration}</p>
				<p>First release: ${firstRelease}</p>
				<p>Release date: ${releaseDate}</p>
				<p>Country: ${country}</p>

				<h4>Genre</h4>
				<p>Users think this is : ${tracks[0].genre}</p>
				<p>Main genre: ${primaryGenre}</p>
				<p>Change the main genre if you like</p>
				<select id="genres-select" class="bb-select" ></select>

				<p>How many times have you listened?: ${tracks[0].hits}</p>
				<p>When did you last hear it?: ${lastListened}</p>

				<h4>Not sure why you might need these, you've already bought it</h4>
				<p>You could send this to a friend</p>
				<p>Amazon code: ${tracks[0].amazonCode}</p>
				<p>Barcode: ${tracks[0].barcode}</p>

				<!-- hide url until I know what it was intended for
				<p>what is the url for?</p>
				<p>Url: ${tracks[0].url}</p>
				-->

				<h4>Parental advisory</h4>
				<div class="slider-container">
					<span>Off</span>
					<div class="outer">
	    			<div class="sliderX"></div>
					</div>
					<span>On</span>
				</div>

				<button id="toggle-album-cover" class="bb-btn colour1 textcolour5" >Show the other cover</button>
				<button id="email-link" class="bb-btn colour2 textcolour5" >Email album link</button>
				<button id="show-binned-tracks" class="bb-btn colour1 textcolour5">Show binned tracks</button>
				<button id="delete-album" class="bb-btn colour7 textcolour5" >Permanently delete</button>

				<h4>Look for something similar on dBay</h4>
				<button id="buy-on-dbay" class="bb-btn colour1 textcolour5" >dBay</button>
			
			</div>
		</div>
	</div>`
}
function writeArtistModal() {
	return `    
	<div class="bb-modal-container test" z-index=1 >
		<div class="bb-modal-content">
			<button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>

			<!-- container for modal below the close modal btn -->
			<div style="margin-top: 50px" >
				
				<button id="get-discography" class="bb-btn colour4 textcolour5" >Discography</button>

			</div>
		</div>
	</div>`
}
function writePlaylistModal() {
	return `    
	<div class="bb-modal-container test" z-index="1" >
		<div class="bb-modal-content">
			<button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>
			<div class="playlist-wrapper" style="margin-top: 50px" >
			<div id="playlist-container"  >
				<!-- list tracks here -->
				<ul id="ordered-list-container"></ul>
			</div>
		</div>  
			</div>
	</div>`
}
function writeEmailModal() {
	return `    
	<div class="bb-modal-container test" z-index="2"  >
		<div class="bb-modal-content">
			<button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>

				<p>Instructions: type email into the box, add a message and click "Send"</p>

				<!-- some inputs and button for emailing the album link, did this for movies -->
				<input class="bb-input" id="email-for-album-link"  type="email" list="datalist-container" autocomplete="off" />
				<textarea id="message-for-album-link" height="100px" ></textarea>
				<button class="bb-btn colour4 textcolour5" id="send-album-link" >Send</button>

	
		</div>
	</div>`
}
function writePlaylist( data ) {
	//don't display binned tracks in playlist, but they ARE in the tracks arr, so we can get them back
	if( data.isBinned == 1 ) return;

	//TODO THE DATA in the li elem is prob not nec any more, i leave the data in tracks arr
	return `<li class="playlist-track" data-filepath="${data.aliasPath}" data-title="${data.title}" data-writer="${data.writer}" data-tracklen="${data.trackLength}" >
	${data.trackNum} ${data.title} 
	</li>`
}
function createDiscographyModal() {
	//this has a grid defined by id items-container, same as all search list containers
	const modalContainer = document.querySelector('#modal-container');
	//this is done lots
	modalContainer.innerHTML = 
	`<div class="bb-modal-container test" z-index="2" >
		<div class="bb-modal-content">
			<button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>
			<!-- container for modal below the close modal btn -->
			<div id="items-container" style="margin-top: 50px" ></div>
		</div>
	</div>`
}
function displayBinnedTracks(elem) {
	
	for( i=0; i<tracks.length; i++ ) {
		console.log(tracks[i].title );
		if( tracks[i]['isBinned'] == 1 ) {
			//add it to container
			let span = document.createElement('span');
			span.textContent = tracks[i]['title'];
			span.dataset.index = i; //needs to be index of track
			span.dataset.trackid = tracks[i]['trackID']; 
			elem.appendChild(span);
			let button = document.createElement('button');
			button.textContent = "Restore";
			button.addEventListener('click', restoreBinnedTrack );
			elem.appendChild(button);
		}
	}
}
function writeTrackMetadataModal() {
	//nb return keyword has to be inline with the html start in side ``
	return `<div class="bb-modal-container test" z-index="2" >
		<div class="bb-modal-content">
			<button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>

			<!-- container for modal below the close modal btn -->
			<div id="metadata-container" style="margin-top: 50px" >
				
			</div>
		</div>
	</div>`
}
//tracks
function changeActiveTrack(direction) {
	//stop active track
	audioPlayer.load(); //there is no stop

	//if playlist modal is open, rm "active" class from current track elem
	if( playlistElements ){
		//rm active class from curr track element
		playlistElements[index].classList.remove("active");	
	}
	if( direction == 'forward') {
		advanceCounter();
	}
	if( direction == 'backward') {
		retardCounter();
	}
	//set new playlist elem to 'active'
	if( playlistElements ) {
		playlistElements[index].classList.add("active");	
	}

	//write new track to UI
	updateUI();

	//set new audio src
	audioPlayer.src = tracks[index].aliasPath;
}
function play() {
	console.info(`playing new track, index=${index}, counter=${counter}`);
	audioPlayer.play();	  
	playBtn.textContent = "Pause"; //next action
	playerState = "playing"
	pauseNotice.style.display = "none"; //hide pause message
}
function pause() {
	audioPlayer.pause();
	playBtn.textContent = "Play"; //set next action
	playerState = "paused";
	pauseNotice.style.display = "block";
}
function stop() {
	audioPlayer.load(); //there is no stop, we just reload, in case user wants to replay
	playerState = "stopped"; //audioPlayer.ended = true?
	playBtn.textContent = "Play";
}
function playClickedTrack(e) {

		//remove active class from curr track elem
		playlistElements[index].classList.remove('active'); // index var is global
		
		//get new index (elem clicked)
		index = Array.prototype.indexOf.call( playlistElements, e.target ); //haystack, needle
		
		//set new clicked elem to active
		playlistElements[index].classList.add('active');

		//update the counter (we can't use advanceCounter() which increments )
		counter = index + 1;
		
		//capture track data
		console.debug('index of clicked playlsit element is  ', index );

		//write the UI
		updateUI();

		//set the new source and play
		audioPlayer.src = tracks[index].aliasPath;
		play();
}
//UI
function initUI() {

	albumImage.src 					= tracks[0].frontCoverPath; //default is front cover
	artistDiv.textContent	 	= tracks[0].artist;
	albumDiv.textContent 		= tracks[0].album;
	//var firstReleaseDiv = document.querySelector('#first-release');
	//firstReleaseDiv.textContent 	= formattedDate;
	//genreDiv.textContent 			= tracks[index].genre;
	updateUI();
}
function updateUI () {
	//update page title
	document.title = "SqueezeBox: " + tracks[index].title;
	//return a str to display
	songTitle.textContent = `${tracks[index].title} (${counter} of ${tracks.length})`;
}
function toggleAlbumCover() {
	//coverside is a global state var denoting which side of the album is being displayed
	//the options are "front" or "back"
	if( currentCoverDisplay == "front" ) {
		//set current cover to "back"
		currentCoverDisplay = "back"; //global state var
		//set the img src
		albumImage.src 	= tracks[0].backCoverPath;
	} 
	else {
		//set the current cover display to "front"
		currentCoverDisplay = "front"; //global state var
		//set the img src to the back cover
		albumImage.src 	= tracks[0].frontCoverPath;
	}
	//closeModal();
}

//policy delete album OK bin album NO
//policy delete track NO bin track OK
async function binTrack() {
	//set isBinned in db to 1, pass curr track index
	const result = updateDbforBinnedTrack(index, 1); //2 args
	if(result) {
		showSnackBar("track binned. You can reinstate it", 3);
		//update tracks arr 
		tracks[index].isBinned =1;
		//advance to next track
		changeActiveTrack("forward");

	} else {
		showSnackBar("could not bin the track",3);
	}
}
async function restoreBinnedTrack(e) {
	//restore btn clicked
	//get previous sibling and data track id and track arr index 
	let trackIndex = e.target.previousElementSibling.dataset.index;
	console.log("got a track index ", trackIndex );
	//set isBinned in db to 0
	const result = updateDbforBinnedTrack( trackIndex, 0 );
	if(result) {
		showSnackBar("Track restored.", 3);
		//update tracks arr 
		tracks[trackIndex].isBinned =0;
	} else {
		showSnackBar("could not restore the track",3);
	}
}
async function deleteAlbum() {

	var yup = confirm("Are you sure you want to delete this album forever??");
	if( yup == false ) return;

	console.debug("deleting album");
	var serverData = new Object();
	serverData.command = "delete-album";
	serverData.albumID = tracks[0].albumID; //pick any track .!
	serverData.firstTrackPath = tracks[0].aliasPath;
	console.debug("sending data ", serverData );
	const json = await sendFormData( epUrl, serverData );
	if( json.errors == 'none' ) {
		console.log( "album deleted ");
		//close modal
		closeModal();
		//clear the page
		window.close();
		//document.querySelector('#audio-container').innerHTML = "";
		//document.querySelector('#audio-container').innerHTML = "<h2>Album deleted, you can close the window now. It's draughty.</h2>";
	} else {
		console.error( json.errors );
		showSnackBar( "Could not delete the album, check the logs", 3);
	}
}
async function saveDataOnExit() {

	const serverData = new Object();
	serverData.command = "save-data-on-exit";
	serverData.albumID = tracks[0].albumID; //each track property has the albumID, so we may select any one

	//we need to check that the starting track has actually been played, else we will keep incrementing 
	//every time we open an album but don't play it
	//tracks[n].currentTrack is the same for every track and is the saved track num on last exit
	if( counter == tracks[0].currentTrack ) {
		//reset it. null means fresh start
		serverData.currentTrack = null;
	} 
	else {
		//the saved track num is different to the current playing track num, so save curr track num
		serverData.currentTrack = counter;
	}
	
	await sendFormData( epUrl, serverData);
}
async function emailAlbumLink() {

	var emailAddressForAlbumLink = document.querySelector('#email-for-album-link');
	var emailMessageForAlbumLink = document.querySelector('#message-for-album-link');
	//validate the inputs
	if( isInvalidInput( emailAddressForAlbumLink ) ) return;
	if( isInvalidInput( emailMessageForAlbumLink ) ) return;
	//OS - validate the email format, at present it accepts micky@bb - no tld

	const serverData = new Object();
	serverData.command = "email-album-link";
		//capture the link of the album
	serverData.link = window.location.href;
		//capture the email to send to
	serverData.toEmail = emailAddressForAlbumLink.value;
	//capture to Name
	serverData.toName = emailAddressForAlbumLink.dataset.toname;
	//capture message in textarea
	serverData.message = emailMessageForAlbumLink.value;
	console.info("sending this data to server",serverData);
	//send to ep API
	const json = await sendFormData( epUrl, serverData );
	//ep to create and send an email
	//get result and print it
	console.info("got this reply ", json.errors );
	//close modal whether success or fail
	closeModal();
	if( json.errors == "cannot do this yet, give me a bit more time" ) {
		showSnackBar("Email sent - you are amazing", 4 );
	} else {
		showSnackBar("Email not sent - we must press on and ignore the haters", 4 );
	}
}
async function searchForEmails( e ) {
	console.debug( "searching for emails matching this ", e.target.value );
	console.debug("key pressed is ", e.key );
	if( e.key == "Backspace" ) {
		console.log("backspace pressed, aborting");
		return;
	}
	if( e.target.value.length %2 == 1 ) {
		console.debug("got an odd number of char, aborting");
		return;
	}
	//peopleEp is now in common.js, OS it should put in hs.js, though it means 
	await getDatalist( e.target.value, "match-email", document.querySelector('#datalist-container'), peopleEp ); //hs.js
}
async function toggleParentalAdvisory(e) {
	if( e.target.classList.contains("sliderX") ) {
	  if ( e.target.classList.contains('selected') ) {
	  	var finished = await updateDbforParentalAdvisory(0);
	  	if( finished ) { 
	  		e.target.classList.remove('selected');
	  		//update tracks[]
	  		tracks[0].parentalAdvisory = 0;
	  	} else {
	  		showSnackBar("could not update parental controls", 3 );
	  	}
	  } 
	  else {
	  	var finished = await updateDbforParentalAdvisory(1);
	  	if( finished ) { 
	  		e.target.classList.add('selected');
	  		//update tracks[]
	  		tracks[0].parentalAdvisory = 1;	  		
	  	} else {
	  		showSnackBar("could not update parental controls", 3 );
	  	}
	  }
	}
	//user clicked outer bit
	if( e.target.classList.contains("outer") ) {
    //toggle the slideX div class, it is first and only child
  	if( e.target.firstElementChild.classList.contains('selected') ) {
	  	var finished = await updateDbforParentalAdvisory(0);
	  	if( finished ) { 
	      e.target.firstElementChild.classList.remove('selected');
	  		//update tracks[]
	  		tracks[0].parentalAdvisory = 0;	      
	  	} else {
	  		showSnackBar("could not update parental controls", 3 );
	  	}
    } 
    else {
	  	var finished = await updateDbforParentalAdvisory(1);
	  	if( finished ) { 
	      e.target.firstElementChild.classList.add('selected');
	  		//update tracks[]
	  		tracks[0].parentalAdvisory = 1;	      
	  	} else {
	  		showSnackBar("could not update parental controls", 3 );
	  	}
    }
  }
}
async function updateDbforParentalAdvisory(data) {
	//validate
	if( !tracks[0].albumID ) {
		console.debug("no album id")
		return 0;
	}
	if( data !=0 && data !=1 ) {
		console.debug("data is not 0 or 1");
		console.debug(data)
		return 0;
	}
	const serverData = new Object();
	serverData.command = "update-parental-advisory";
	serverData.parentalAdvisory = data; // 1 or 0
	serverData.albumID = tracks[0].albumID;
	console.debug("sending this data ", serverData );
	const json = await sendFormData( epUrl, serverData );
	return ( json.errors == "none" ) ? true : false;
	//var result = json.errors === "none" ? true : false;
	//return result;
}
async function updateDbforBinnedTrack(trackIndex, data) {
	//validate
	if( ! trackIndex ) {
		console.debug("no track id")
		return 0;
	}
	if( data !=0 && data !=1 ) {
		console.debug("data is not 0 or 1");
		console.debug(data)
		return 0;
	}
	const serverData = new Object();
	serverData.command = "update-binned-track";
	serverData.isBinned = data; // 1 or 0. passed as arg
	serverData.trackID = tracks[trackIndex].trackID; //index passed as arg
	console.debug("sending this data ", serverData );
	const json = await sendFormData( epUrl, serverData );
	if( json.errors == "none" ) {
		return true;
	} else {
		return false;
	}
}
async function updatePrimaryGenre(e) {
	console.info("got this value from genre select list ", e.target.value);
	const serverData = new Object();
	serverData.command = "update-genre";
	serverData.primaryGenre =  e.target.value;
	serverData.albumID = tracks[0].albumID;
	console.debug("sending this data ", serverData );
	const json = await sendFormData( epUrl, serverData );
	if ( json.errors == "none" ) {
		console.log("genre updated");
	} else {
		console.error(json.errors)
	}
}
async function addLyrics() {

	const serverData = new Object();
	serverData.command = "add-lyrics";
	serverData.trackID = tracks[index].trackID;
	serverData.song =tracks[index].title;
	serverData.artist = tracks[index].artist;
	serverData.album = tracks[index].album;
	serverData.lyricsText = document.querySelector('textarea').value; // there is only 1 textarea
	console.debug("sending this data ", serverData );
	const json = await sendFormData( epUrl, serverData );
	if( json.errors == "none" ) {
		//add lyrcics to tracks arr
		tracks[index].lyricsText = serverData.lyricsText;
		tracks[index].lyricsID = json.insertID;
		closeModal();
		showSnackBar("lyrics added, you are amazing", 3 );
	} else {
		showSnackBar("could not add lyrics, quit while you are ahead", 3);
		console.error(json.errors);
	}
}
function createLyricUrlForGeniusMusic(){
	//target is this
	//https://genius.com/Bon-jovi-in-and-out-of-love-lyrics  // nb no .html 

	var artist = tracks[index].artist;
	var title = tracks[index].title;

	const urlRoot = "https://genius.com";
	const urlTail = "-lyrics";

	artist = artist.toLowerCase(artist);
	//Capitalise first letter of artist str
	artist = artist.charAt(0).toUpperCase() + artist.slice(1);

	title = title.toLowerCase(title);
	title = title.replace("&", "and" );

	//add artist and title into a single str with spaces between each token
	var songStr = `${artist} ${title}`;
	//replace whitespace with dashes (tack)
	songStr = songStr.replaceAll(" ", "-");
	//add the tail
	songStr = songStr + urlTail;

	//put it all together
	const fullUrl = `${urlRoot}/${songStr}`;
	window.open(fullUrl);
}
//external calls
function buyOnDbay() {
	showSnackBar("coming soon", 3);
}
async function getLyrics() {
	//try genius lyrics
	//there is a lot we can do with this
	console.info("not wired in yet");
	showSnackBar("coming soon", 3 );
}
//a function to fetch and parse albums and dates in date order, write to a modal
async function getDiscography() { 
	var artistMbID = tracks[0].mbArtistID; //we can take any index
	var offset=0; //db rows starting index
	var limit=100; //how many results
	var releaseType="Album"; //alternative is "Single"
	var format= "json";
	const url = `https://musicbrainz.org/ws/2/release-group?fmt=${format}&limit=${limit}&offset=${offset}&artist=${artistMbID}`;
	const response = await fetch(url);
	const json = await response.json();

	// the response is an object of 3 objects called release-group-count, release-group-offset, release-groups
	//the release-groups obj is an ARRAY of objects
	const data = json['release-groups'];

	//reorder in date order
	//https://chatgpt.com/c/67ab23ee-bb14-800d-81f0-260e198dc190
	//[...data] is a "Spread Operator" => creates a new arr
	//the sort() method takes a and b, to create date order ascending, oldest first newest last
	const sortedData = [...data].sort((a, b) => new Date(a['first-release-date']) - new Date(b['first-release-date']));

	//close existing modal
	//closeModal();

	//open a modal
	createDiscographyModal();

	//define the sub container 
	const container = document.querySelector('#items-container');

  // Loop through the array
  sortedData.forEach( item => {
   	if( item['primary-type'] == releaseType ) {
     		writeDiscographyList( item, container ); //inside this function
   	}
  });
  function writeDiscographyList( item, container ) {
	
		//write some html
		let releaseDate;
    //some release dates are empty strings, the data is a bit rubbish
    if( item['first-release-date'] ) {
    	releaseDate = getDateForDisplay( item['first-release-date'] );
    } else {
    	releaseDate = "Year unknown";
    }
 
    let newSpan = document.createElement('span');
    newSpan.textContent = `${item['title']} (${releaseDate})`;
    container.appendChild(newSpan);
    let newBtn = document.createElement('button');
    newBtn.textContent = "More";
    newBtn.class = "open-modal-btn colour4 textcolour5";
    container.appendChild(newBtn);
    //we create the following, the container class arranges it into two cols
    //<span>Red (2011)</span><button class="open-modal-btn colour4 textcolour5" >More</button>
	}
	//listeners
	//document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
}
//helper functions
function setStartingTrackByNumber() {
	//trackOnLastExit is the track number in use when the app was closed
	//sanity check
	if( Number(tracks[0].currentTrack) > tracks.length ) {
		//something went wrong with saving the last listened track, reset all
		counter = 1;
		console.info(`last saved track num beyond the last track, resetting counter to 1`);
	} else {
		//sadly currentTrack is returned as a string
		counter = Number( tracks[0].currentTrack ) +1;
		//cycle back if nec
		if( counter > tracks.length ) counter = 1;
		console.info(`last saved track num was ${tracks[0].currentTrack}`);
	}
	console.info(`advancing counter to ${counter}`);

	//index is global, index of tracks array
	index = counter -1;
	console.info(`setting track index to ${index}`);

	//set nec state var 
	if( index > 0 ) startedInTheMiddle = true;
	console.info("started in the middle flag is", startedInTheMiddle );
}
function setStartingTrackByTitle( trackTitle ) {
	//loop the tracks and id which one was selected
	//tracks arr is global
	for( i=0; i<tracks.length; i++ ) {
		if( tracks[i].title.toLowerCase() == params.title.toLowerCase() ) {
			index = i;
			counter = index + 1;
			if( index > 0 ) startedInTheMiddle = true;
			break;
		}
	}
}
async function getGenres() {
	let serverData = new Object();
	serverData.command = "get-genres";
	const json = await sendFormData( epUrl, serverData );
	if( json.errors == "none" ) {
		return json.data; 
	} else {
		console.error("failed to fetch genres ", json.errors );
	}
}
function writeGenreSelectList(selectListElem) {
    // Clear any existing options
    selectListElem.innerHTML = "";

    // Create and append the default "Choose" option
    var choice = document.createElement('option');
    choice.value = ""; // Empty value for default
    choice.textContent = "Choose";
    //choice.disabled = true; // Prevent selection
    choice.selected = true; // Default selection
    selectListElem.appendChild(choice);

    // Add each genre to the select list
    Object.values(genres).forEach(genre => {
    	//console.info(genre)
        const option = document.createElement('option'); // Create an option element
        option.value = genre;  //.toLowerCase().replace(/\s+/g, '-'); // Format value
        option.textContent = genre; // Set visible text
        selectListElem.appendChild(option); // Append option to select
    });
}

//convert seconds to min:sec to display
function toMMSS(seconds) {
	var sec;
	var min;
	sec = Math.floor(seconds);
	min = Math.floor(sec/60);
	min = min >= 10 ? min : '0' + min;
	sec = Math.floor(sec % 60);
	sec = sec >= 10 ? sec : '0' + sec;
	var time = min + ":" + sec;
	return time;    
}
//advance counter, called when cycling
function advanceCounter() {
	index++ % tracks.length; //cycle to the front 
	counter++;

	//test if new track is a binned track, if so advance again
	if( tracks[index].isBinned == 1 ) advanceCounter();
	console.debug('advanced the counter to ', counter )
	console.debug('new index is ', index )
}
function retardCounter() {
	index-- % tracks.length;
	counter--;
	//deal with cycling fwd, go back to track 1 if user started in the middle or loop
	if (counter ==0 ) {
		counter = tracks.length;
	}
	//if selected track is binned, go back again
	if( tracks[index].isBinned == 1 ) retardCounter();
}
function selectOptionByText(selectId, text) {
    let select = document.getElementById(selectId);
    for (let option of select.options) {
        if (option.text.trim() === text.trim()) {
            option.selected = true;
            break;
        }
    }
}

//~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
//  track METADATA
// ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
//fires with click on id=get-track-meta button
async function displayRecordingData() {

	//we need a recordingID and a workID
	//we prob have neither

	let currentTrackRecordingID = tracks[index].mbRecordingID; //str or null
	let currentTrackWorkID 			= tracks[index].mbWorkID; //str or null

	let extractedRecordingData =null;
	let extractedWorkData = null;
	let rawRecordingData 	= null;
	let rawWorkData 			= null;

	/* no recording id - get one */
	if( ! currentTrackRecordingID ) {
		try {
			//get a recording id from release id
			let mbReleaseID = tracks[index].mbReleaseID;
			currentTrackRecordingID = await fetchRecordingID(mbReleaseID);
			console.log("got a recording id", currentTrackRecordingID);
			sleep(2000);
      //if we get a result 
      if(currentTrackRecordingID) {
      	//save it to tracks arr
      	console.log("saving to tracks arr");
      	tracks[index].mbRecordingID = currentTrackRecordingID;
      } 
      else {
          console.error("Error fetching recording data with release ID:");
      } 
		} 
		catch(error) {
			showSnackBar("No data avail. I'm crying", 3);
			console.error("Error fetching recording data with recording ID:", error);
      extractedRecordingData = null;
		}
	}
	/* no mbWorkID - get one */
	if( ! currentTrackWorkID ) {
		//get it with recording id
		currentTrackWorkID = await fetchWorkID(currentTrackRecordingID);
		console.log("got a work id", currentTrackWorkID);
		//save to tracks
		tracks[index].mbWorkID = currentTrackWorkID;
	} 
	if( currentTrackRecordingID == null && currentTrackWorkID == null ){
		console.log("no recording id and work id, bailing out");
		showSnackBar("no data available");
		return;
	}

	//fetch some data
	if( currentTrackRecordingID ) rawRecordingData = await fetchRecordingData(currentTrackRecordingID); //rtn data or null
	if( currentTrackWorkID ) rawWorkData = await fetchWorkData(currentTrackWorkID);
	//console.info("raw recording data", rawRecordingData);
	//console.info("raw work data", rawWorkData);

	//extract data
	extractedRecordingData 	= extractRecordingData( rawRecordingData );
	extractedWorkData 			= extractWorkData( rawWorkData );
	console.info("extracted recording data", extractedRecordingData);
	console.info("extracted work data", extractedWorkData);

	//write data to modal
	openTrackRecordingModal();
	let recordingDataContainer = document.getElementById('recording-data-container');
	recordingDataContainer.innerHTML = writeDataToTrackRecordingModal(extractedRecordingData,extractedWorkData);
}

function openTrackRecordingModal() {
	modalContainer.innerHTML = 	`    
	<div class="bb-modal-container test" z-index="2" >
		<div class="bb-modal-content">
			<button class="closeModalBtn"  onclick="closeModal(this)" >&times;</button>

			<!-- container for modal below the close modal btn -->
			<div style="margin-top: 50px" id="recording-data-container"></div>
		
		</div>
	</div>`
}
function writeDataToTrackRecordingModal(recordingData, workData) {
	//sometimes mb returns 404, so we converted that outcome to recordingData=null
	console.info("working with recordingData", recordingData);
	console.info("working with workData", workData);

    let content = `<h2>Recording Credits</h2>`;
    // Main Section
    if (recordingData.artists.main.length > 0) {
        content += `<h3>Performers</h3><ul>`;
        recordingData.artists.main.forEach(person => {
            content += `<li>${person}</li>`;
        });
        content += `</ul>`;
    }
    // Vocalists Section
    if (recordingData.artists.vocalists.length > 0) {
        content += `<h3>Vocalists</h3><ul>`;
        recordingData.artists.vocalists.forEach(person => {
            content += `<li>${person}</li>`;
        });
        content += `</ul>`;
    }
    // Instrumentalists Section
    if (recordingData.artists.instrumentalists.length > 0) {
        content += `<h3>Instrumentalists</h3><ul>`;
        recordingData.artists.instrumentalists.forEach(person => {
            content += `<li>${person}</li>`;
        });
        content += `</ul>`;
    }
    // Producers Section
    if (recordingData.artists.producers.length > 0) {
        content += `<h3>Producers</h3><ul>`;
        recordingData.artists.producers.forEach(producer => {
            content += `<li>${producer}</li>`;
        });
        content += `</ul>`;
    }
    // Engineers Section
    if (recordingData.artists.engineers.length > 0) {
        content += `<h3>Engineers</h3><ul>`;
        recordingData.artists.engineers.forEach(engineer => {
            content += `<li>${engineer}</li>`;
        });
        content += `</ul>`;
    }
    // Recording Studios
    if (recordingData.artists.studios.length > 0) {
        content += `<h3>Recording Studios</h3><ul>`;
        recordingData.artists.studios.forEach(studio => {
            content += `<li>${studio}</li>`;
        });
        content += `</ul>`;
    }

    // Composition Credits
    content += `<h3>Composition Credits</h3>`;
    content +="<ul>";
    if( recordingData.works.length > 0 ){
		  recordingData.works.forEach(work => {
		     content += `<li>${work.type}: ${work.name}</li>`;
		   });
    }

	  if ( workData.composers ) {
		 	workData.composers.forEach( composer => {
	    	content += `<li>Music: ${composer}</li>`;
			});
    }
 	  if ( workData.lyricists ) {
		 	workData.lyricists.forEach( lyricist => {
	    	content += `<li>Lyrics: ${lyricist}</li>`;
			});
    }
    content += `</ul>`;

    // Related URLs
    if( recordingData.urls.length > 0 || workData.urls.length > 0 ){
      content += `<h3>Related URLs</h3><ul>`;
	    if (recordingData.urls.length > 0) {
	        recordingData.urls.forEach(url => {
	            content += `<li><a href="${url}" target="_blank">${url}</a></li>`;
	        });
	    }
	    if( workData.urls.length > 0 ) {
        workData.urls.forEach(url => {
            content += `<li><a href="${url}" target="_blank">${url}</a></li>`;
        });
	    }
      content += `</ul>`;
    }

    return content;
}

// GET DATA
//release data
async function fetchReleaseData(mbReleaseID) {
    if (!mbReleaseID) return;

    const url = `https://musicbrainz.org/ws/2/release/${mbReleaseID}?inc=artist-credits+recordings+work-rels+url-rels+annotation&fmt=json`;
    console.info("Fetching release metadata:", url);

    try {
        let response = await fetch(url);
        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
        return await response.json();
    } catch (error) {
        console.error("Error fetching release data:", error);
        return null;
    }
}
//recording data
async function fetchRecordingData(mbRecordingID) {
	if( mbRecordingID == null ) return;

 	const url = `https://musicbrainz.org/ws/2/recording/${mbRecordingID}?inc=artist-rels+work-rels+url-rels+annotation&fmt=json`;
  console.info("pinging for recording meta data, this url", url );

  try {
      let response = await fetch(url);
      if (!response.ok) { // != 200, ie 404 or such
      	throw new Error(`HTTP error! Status: ${response.status}`);
      	return null;
      } else {
        return await response.json();
      }
  } catch (error) {
      console.error("Error fetching recording data:", error);
      return null;
  }
}
//work data
async function fetchWorkData(mbWorkID) {
    if (!mbWorkID) return;

    const url = `https://musicbrainz.org/ws/2/work/${mbWorkID}?inc=artist-rels+url-rels+annotation&fmt=json`;
    console.info("Fetching work metadata:", url);

    try {
        let response = await fetch(url);
        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
        return await response.json();
    } catch (error) {
        console.error("Error fetching work data:", error);
        return null;
    }
}

//EXTRACT DATA
function extractRecordingData(rawData) {

    if ( !rawData.relations ) return { artists: {}, works: [], urls: [], annotation: "" };

    let artists = {
        main: [],          // Main recording artists (performers)
        vocalists: [],
        instrumentalists: [],
        producers: [],
        engineers: [],
        studios: [],
        lyricists: []      // For lyricists in case they are listed separately
    };
    let urls = [];
    let works = []; //prob dont need this
    let annotation = rawData.annotation || ""; // Extract annotation if available

    // Extract main recording artists from "relations"
    rawData.relations.forEach(relation => {

			//NB all names also have an mb id in relation.artist.id 

      // Extracting artists (main performers)
      if (relation.type === "artist") {
          if (relation.artist && relation.artist.name) {
              artists.main.push(relation.artist.name);
          }
      }

      // Extracting instrumentalists, producers, engineers, and studios from artist-relations
      if (relation.type === "instrument" && relation.artist) {
      	let name = relation.artist.name; //richard wright
      	let instruments=""; //piano arr ["farfisa","piano"]
      	for(i=0; i<relation.attributes.length; i++ ){
      		instruments += `${relation.attributes[i]} `;
      	} 
      	let str = `${name} (${instruments})`;
        artists.instrumentalists.push(str);
      } else if (relation.type === "vocal" ) {
      	let vocalRole = relation.attributes[0]; //lead vocals
      	let singerName = relation.artist.name; // Syd Barrett
      	let vocalist = `${singerName} (${vocalRole})`;
      	artists.vocalists.push(vocalist);
      } else if (relation.type === "producer" && relation.artist) {
          artists.producers.push(relation.artist.name);
      } else if (relation.type === "engineer" && relation.artist) {
          artists.engineers.push(relation.artist.name);
      } else if (relation.type === "recording location" && relation.artist) {
          artists.studios.push(relation.artist.name);
      }

      // Extract lyricists (if available)
      if (relation.type === "lyricist" && relation.artist) {
          artists.lyricists.push(relation.artist.name);
      }

      // Extract URL relations (Spotify, YouTube, etc.)
      if (relation.url && relation.url.resource) {
          urls.push(relation.url.resource);
      }

    });


    return { artists, urls, works, annotation };
}
function extractWorkData(rawWorkData) {
    if (!rawWorkData) return { composers: [], lyricists: [], urls: [], annotation: "" };

    let composers = [];
    let lyricists = [];
    let urls = [];
    let annotation = rawWorkData.annotation || "";  // If available, extract the annotation

    // Extract relations for composers, lyricists, and others
    if (rawWorkData.relations) {
        rawWorkData.relations.forEach(relation => {
            // Extract composers
            if (relation.type === "composer" && relation.artist) {
                composers.push(relation.artist.name);
            }

            // Extract lyricists
            if (relation.type === "lyricist" && relation.artist) {
                lyricists.push(relation.artist.name);
            }

            // Extract URLs
            if (relation.url && relation.url.resource) {
                urls.push(relation.url.resource);
            }
        });
    }

    return { composers, lyricists, urls, annotation };
}

//FETCH IDs 
//fetch recording id 
async function fetchRecordingID(mbReleaseID) {

		if( ! mbReleaseID ) {
			console.info("no mb release id, cannot continue");
			showSnackBar( "sorry, I can't help you", 3);
			return null;
		}

    const url = `https://musicbrainz.org/ws/2/release/${mbReleaseID}?inc=recordings&fmt=json`;
		console.info(`pinging musicbrainz for recording id with this url ${url}`);

    try {
        let response = await fetch(url);
        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
        let data = await response.json();

        // Ensure the response contains valid track data
        if (!data.media) return null;

        // Find the current track within the release
        for (let media of data.media) {
            if (media.tracks) {
                for (let track of media.tracks) {
                    if (track.title === tracks[index].title) {
                    	// {
							        //   "length": 153626,
							        //   "title": "The Horizon Has Been Defeated",
							        //   "number": "2",
							        //   "recording": {
							        //     "length": 153626,
							        //     "first-release-date": "2003-05-06",...
							        //     "id": "2db2afad-9377-4b88-ae58-7801e005443a" //here
							        //   },
							        //   "id": "97de32e4-1457-3c9d-84c6-4254d26548a4",
							        //   "position": 2
							        // }
                      // If track title matches the one in the global `tracks[index]` array
                      return track.recording.id; // Return its MusicBrainz Recording ID
                    }
                }
            }
        }

        return null; // If no match is found
    } catch (error) {
        console.error("Error fetching recording data:", error);
        return null;
    }
}
//fetch work id = alt way to find workID, using release id
async function fetchWorkFromRelease(mbReleaseID) {
    if (!mbReleaseID) return null;

    const url = `https://musicbrainz.org/ws/2/release/${mbReleaseID}?inc=recordings+artist-credits+work-rels&fmt=json`;
    console.info("Fetching release metadata:", url);

    try {
        let response = await fetch(url);
        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
        let data = await response.json();

        // Loop through tracks to find work relations
        for (let track of data.media?.flatMap(m => m.tracks) || []) {
            if (track.recording?.relations) {
                const workRelation = track.recording.relations.find(rel => rel.type === "performance" && rel.work);
                if (workRelation) {
                    console.info("Work ID found in release:", workRelation.work.id);
                    return workRelation.work.id;
                }
            }
        }

        console.warn("No work ID found in release.");
        return null;
    } catch (error) {
        console.error("Error fetching release data:", error);
        return null;
    }
}
//fetch work id = PROVED (chatgpt thing)
async function fetchWorkID(mbRecordingID) {
    if (!mbRecordingID) {
    	console.error("no mb recording id supplied");
    	return null;
    }

    const url = `https://musicbrainz.org/ws/2/recording/${mbRecordingID}?inc=artist-rels+work-rels+url-rels+annotation&fmt=json`;
    console.info("Fetching recording metadata:", url);

    try {
        let response = await fetch(url);
        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
        let data = await response.json();

        // Check if the recording has related works
        if (data.relations) {
            const workRelation = data.relations.find(rel => rel.type === "performance" && rel.work);
            if (workRelation) {
                return workRelation.work.id;
            }
        }

        console.warn("No work ID found in recording. Trying release...");
        return null;
    } catch (error) {
        console.error("Error fetching recording data:", error);
        return null;
    }
}

//SETTERS ( no in use 26 mar 2025)
async function setMbRecordingId(mbRecordingID){
    //save it locally and remotely
	const serverData = new Object();
	serverData.command = "set-recording-id";
	serverData.mbRecordingID = mbRecordingID;
	serverData.mbTrackID = tracks[index].mbTrackID;
	console.info("sending data ", serverData);
	const json = await sendFormData( epUrl, serverData );
	//ignore success, its in the backgroud
	if( json.errors == "none") {
		//add to local arr
		tracks[index].mbRecordingID = mbRecordingID;
	} else {
		console.error(json.errors);
	}
}

