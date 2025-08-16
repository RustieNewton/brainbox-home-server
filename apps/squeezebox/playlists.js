/*
    playlists.js to support playlists.php
*/

var playlistObj //container for modal data
var playlists = []; //arr of playlist names and data
var playlistTracks = []; // arr of tracks for selected playlist
var genres = [];

//init on load
window.addEventListener('DOMContentLoaded', async () => {

    console.info("running initDevice()");
    await initDevice(); // hs.js
    //serverObj created above
    if( serverObj.timeRemaining > 0 ) {
      //do some basic setup for UI
      console.info("you are signed in, running initApp()");
      await initApp();
    } 
    else {
      showSnackBar("You are signed out",3);
      console.info("you are signed out");
      displaySignedOut(); // in hs.js
    }
    //we don't have to be signed in for genre playlist
    await writeGenres();
});
//on typing event search 
document.querySelector('#search-input').addEventListener('keyup', async e => {
  
  //don't do owt if backspace = keyCode 8 , delete keyCode 46, space keyCode 32
  if( e.key == 'Backspace' || e.key == 'Delete' ) return

  //search str 3 or more letters and less than 10
  //search after every 2 letters entered
  if( e.target.value.length > 2 &&  e.target.value.length < 10 ) {
      if( e.target.value.length % 2 == 0 ) {
          var data = await displaySearchedItems( e.target.value );
          if( data ) {
                //write a datalist
                if( debugging ) console.debug("found matching tracks ", data );
                data.forEach( writeMatchingTracks ); // nb dont do this writeMatchingTracks()
          }
      } 
  }
});
//select change 
document.addEventListener('change', async e => {
    //there are 2 select lists 1. genres, 2. playlists
    if( e.target.id == 'playlist-select') {
        //reset 
        playlistObj = {};
        //get option selected
        var id = document.querySelector('#playlist-select').value;
        //clear displayed tracks
        clearDisplayedTracks();
        //get data
        await writePlaylistTracks(id);
    }
});
//watch for editing inputs (not search box)
document.addEventListener('input', e => {
    //if we are changing an input which is not search input, flag the change
    if( e.target.id != "search-input" ) {
      //flag changes
      hasChanged = true;
    }
});
//clicks
document.addEventListener('click', async e => {
    //random tracks, no genre
    if( e.target.id == 'play-random-playlist' ) {    
        var queryStr = `type=playlist&mode=tracks`;
        var url = `player.php?${queryStr}`;
        window.open( url, "blank" );
    }
    //random album, no genre    
    if( e.target.id == 'play-random-album' ) {
        var queryStr = `type=playlist&mode=album`;
        var url = `player.php?${queryStr}`;
        window.open( url, "blank" );
    }
    //random tracks of a genre
    if( e.target.id == 'play-genre-playlist' ) {
    
        //validate
        if( isInvalidInput(document.querySelector('#genre-select')) ) return;
        var selectedGenre = document.querySelector('#genre-select').value;

        //data = type  mode  selected
        var queryStr = `type=playlist&mode=tracks&genreSelected=${selectedGenre}`; 
        // the genres arr is an index int key with text string value
        var url = `player.php?${queryStr}`;
        window.open( url, "blank" );
    }
    //random album of a genre
    if( e.target.id == 'play-genre-album' ) {

        //validate
        if( isInvalidInput(document.querySelector('#genre-select')) ) return;
        var selectedGenre = document.querySelector('#genre-select').value;

        var queryStr = `type=playlist&mode=album&genreSelected=${selectedGenre}`; 
        var url = `player.php?${queryStr}`;
        window.open( url, "blank" );
    }
    //user def playlists
    if( e.target.id == 'play-selected-playlist' ) {

        //validate
        if( isInvalidInput(document.querySelector('#playlist-select')) ) return;

        //open window to player.php with data in the url
        var playlistID = document.querySelector('#playlist-select').value;
        //data = type  mode  playlistID
        var queryStr = `playlistID=${playlistID}`;
        var url = `player.php?${queryStr}`;
        window.open( url, "blank" );
    }
    if( e.target.id == 'delete-selected-playlist' ) {
        if( confirm("are you sure?") ) {
            //go on
            deleteSelectedPlaylist();
        } else {
            return;
        }
    }
    //open modal to add new playlist
    if( e.target.id == 'open-add-playlist-modal' ) {
        //blue button at page head
        //open a modal
        var modal = addPlaylistModal();
        //FIXME I don't need a separate container for add!
        document.querySelector('#add-container').innerHTML = modal;
        //add sharing groups options
        document.querySelector('#playlist-sharing').innerHTML = sharingGroupsHTML;
        //add event listener to close modal, closeModal() is in hs.js
        document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
        //add event listener for add
        document.querySelector('#add-new-playlist').addEventListener('click', addNewPlaylist );
    }
    //edit selected playlist
    if( e.target.id == 'edit-selected-playlist' ) {
        //get option selected
        var selectedOption = document.querySelector('#playlist-select').options.selectedOption;
        //get data
        playlistObj.playlistID = selectedOption.dataset.playlistid;
        playlistObj.title =selectedOption.dataset.title;
        playlistObj.comment =selectedOption.dataset.comment;
        playlistObj.sharing = selectedOption.dataset.groupid;
        //write modal html
        var modal = editPlaylistModal( playlistObj );
        //write to modal elem
        document.querySelector('#modal-container').innerHTML = modal;
        //add event listener to close modal, closeModal() is in hs.js
        document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
        //event listener to edit
        document.querySelector('#update-playlist').addEventListener('click', updatePlaylist );
    }
    //open modal to add track to playlist
    if( e.target.id == 'open-add-track-modal' ) {
        //make sure we have a selected  playlist
        if( document.querySelector('#playlist-select').value == 0 ) {
            showSnackBar("Please select a playlist", 3 );
            return;
        }
        //open a modal
        var modal = addTrackModal();
        //FIXME I don't need a separate container for add!
        document.querySelector('#add-container').innerHTML = modal;
        //add event listener to close modal, closeModal() is in hs.js
        document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
        //add event listener for add
        document.querySelector('#add-new-track').addEventListener('click', addTrackToPlaylist );

    }
    //detect click on searched track (add track to playlist)
    if( e.target.classList.contains('matchingTrack') ) {
        await addTrackToPlaylist(e.target);
    }
    //detect click to displayed playlist track (rm track from playlist)
    if( e.target.classList.contains('removeTrack') ) {
        //get the id from the prev elem ( a span )
        var playlistItemID = e.target.previousElementSibling.dataset.playlistitemid;
        if( typeof playlistItemID == 'undefined' ) {
            console.log("cannot read playlist item id, bailing ");
            return;
        }
        const json = await deleteTrackFromPlaylist(playlistItemID);
        if(debugging) console.log("server sent back this ", json );
        if( json.errors == 'none' ) {
            deleteTrack( playlistItemID );
            //FIXME show "no tracks report if tracks ==0"
            showSnackBar("Track deleted, you are so wonderful", 3 );
            if(debugging) console.log("track removed");
        } else {
            if(debugging) console.log(json);
        }
    }

});

// FUNCTIONS ~~~~~~~~~~~~~~~~~~~~~~~~
async function initApp() {
    
    document.title = "Playlists";
    //get playlists
    await writePlaylists();

    //sharing groups - we will need it 
    sharingGroupsHTML = await getGroups();

}
async function writePlaylists() {

    playlists = await getPlaylists(); //global

    if( debugging ) console.log( playlists);
    if( playlists.length > 0 ) {
        playlists.forEach( appendPlaylist );
    } else {
        var container = document.querySelector('#items-container');
        container.innerHTML = `<div>Nothing in your playlist. Click the blue + button to add one.</div>`
    }
    async function getPlaylists() {
        var serverData = new Object();
        serverData.command = "get-playlists";
        const json = await sendFormData( epUrl, serverData );
        if( json.errors == 'none' ) {
          return json.data;
        }
    }
    
}
async function writePlaylistTracks(id) {

    playlistTracks = await getPlaylistTracks(id);
    //validate result
    if( playlistTracks.length > 0 ) {
        playlistTracks.forEach( appendTrack );
    } else {
        showSnackBar("There are no tracks in this playlist" , 3 );
        if(debugging) console.log("no tracks for this playlist");
    }
    async function getPlaylistTracks( id ) {
        var serverData = new Object();
        serverData.command = "get-tracks-of-playlist";
        serverData.playlistID = id;
        const json = await sendFormData( epUrl, serverData );
        if( json.errors == 'none' ) {
          return json.data;
        }
    }
    
}
async function writeGenres() {

    //check local storage for genres
    //OS
    //if false get genres
    genres = await getGenres();
    //if(debugging) console.log("got some genres ", genres );
    if( genres[0] ) {
        for (const key in  genres ) {
            if(debugging) console.log( genres[key] );
            appendGenre( genres[key] );
        }
        //nb map and forEach don't allow us to iterate an objects properties
    } else {
        var container = document.querySelector('#items-container');
        container.innerHTML = `<div>Cannot fetch genres.</div>`
    }
    async function getGenres() {
        var serverData = new Object();
        serverData.command = "get-genres";
        const json = await sendFormData( epUrl, serverData );
        if( json.errors == 'none' ) {
            //nb THE data is returned as a single json obj with properties 0-99 ie json.data[0] == 'blues'
            //it is not an arr of JSON obj that we usually get back
            //it is read from an include PHP arr in /lib/data/
            return json.data;
        } else {
            console.error(json)
        }
    }
    //add to select list
    function appendGenre( genre ) {
        //add to select list
        var selectElem = document.querySelector('#genre-select');
        var option = document.createElement('option');
        option.value = genre;
        option.textContent = genre;
        selectElem.appendChild(option); 
    }
    
}
async function addNewPlaylist() {
    //validate
    if( isInvalidInput(document.querySelector('playlist-title')) ) return;
    if( isInvalidInput(document.querySelector('playlist-comment')) ) return;
    if( isInvalidInput(document.querySelector('playlist-sharing')) ) return;

    //create server obj
    var serverData = new Object();
    serverData.command = "add-playlist";
    serverData.title =     document.querySelector('#playlist-title').value;;
    serverData.comment =   document.querySelector('#playlist-comment').value;
    serverData.sharing =   document.querySelector('#playlist-sharing').value;
    //send data
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
        //get insert id
        serverData.playlistID = json.insertID;
        //update playlist select list 
        appendPlaylist( data );
        //report
        showSnackBar("Playlist added", 3 );
    } else {
        //report
        showSnackBar("Error: playlist not added", 3 );
        console.error( json );
    }
    //close the modal
    closeModal();

}
async function deleteSelectedPlaylist() {
    var serverData = new Object();
    serverData.command = "delete-playlist";
    serverData.playlistID = document.querySelector('#playlist-select').value;
    if(debugging) console.log("sending this ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
        //update select list
        //get selected index
        var selected = document.querySelector('#playlist-select').selectedIndex;
        //rm it
        document.querySelector('#playlist-select').options[selected].remove();
        //report
        showSnackBar("Playlist deleted, you are cool", 3 );
    } else {
        //report
        console.log(json);
        showSnackBar("Problem deleting playlist ", 3 );
    }
}
async function updatePlaylist() {
    var serverData = new Object();
    serverData.command = "update-playlist";
    serverData.title = '';
    serverData.comment  = '';
    serverData.groupID = '';
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
        //update option list with new data
        //OS

        //close modal
        closeModal();
        //report
        showSnackBar("Playlist updated, you are exceptional", 3 );

    } else {
        //report
        console.log(json);
        showSnackBar("Problem updating playlist ", 3 );
    }
}
//search for tracks on typing event
async function displaySearchedItems( q ) {

    var serverData = new Object();
    serverData.command = "search-tracks";
    serverData.q = q;
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
        if( json.data.length > 0 ) return json.data;
    }  else {
        console.log('some kind of error ', json.errors );
    }  
}
async function addTrackToPlaylist( elem ) {
    //get the id of track and playlist
    var serverData = new Object();
    serverData.command = "add-track-to-playlist";
    serverData.trackID = elem.dataset.trackid;
    serverData.playlistID = document.querySelector('#playlist-select').value;
    if(debugging) console.log("sending this data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if(debugging) console.log("server replied ", json );
    if( json.errors == 'none' ) {
        var obj = {};
        obj.playlistItemID = json.insertID;
        obj.title  = elem.dataset.title;
        obj.artist = elem.dataset.artist;
        obj.album  = elem.dataset.album;
        if(debugging) console.log( "updating playlist with this data ", obj );
        //data is title, album, artist, playlistItemID
        appendTrack( obj );
        closeModal();

    } else {
        console.log("error adding track ", json );
        showSnackBar("Error adding track ", 3 );
    }
}
async function deleteTrackFromPlaylist( id ) {
    var serverData = new Object();
    serverData.command = "delete-track-from-playlist";
    serverData.playlistItemID = id;
    const json = await sendFormData( epUrl, serverData );
    return json;
}
//modals
function editPlaylistModal(data) {
  
    //modal HTML
    return `
      <div class="bb-modal-container test" >
        <div class="bb-modal-content">
        <button id="delete-playlist" class="bb-btn colour7 textcolour5" >Delete</button>
        <button id="update-playlist" class="bb-btn colour4 textcolour5" >Update</button>
        <button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>

        <div class="avoidCloseModalBtn" >
            <legend>Playlist title</legend>
            <input id="playlist-title" type="text" class="bb-input" value="${data.title}" />
      
            <legend>Add a comment? (Optional)</legend>
            <div id="playlist-comment" contentEditable="true" style="border: 2px solid gray" >${data.comment}</div>
      
            <legend>Share with whom?</legend>
            <select id="playlist-sharing" class="bb-select" ></select>
        </div>
        </div>
      </div>`
  
}
function addPlaylistModal() {
  
    //modal HTML
    return `
      <div class="bb-modal-container test" >
        <div class="bb-modal-content">
   
        <button id="add-new-playlist" class="bb-btn colour1 textcolour5" >Add</button>
        <button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>

        <div style="margin-top:50px" >
            <legend>What do you want to call it?</legend>
            <input id="playlist-title" type="text"  class="bb-input" autocomplete="off" />
      
            <legend>Add a comment? (optional)</legend>
            <div id="playlist-comment" contentEditable="true" style="border: 2px solid gray" ></div>
      
            <legend>Share with whom?</legend>
            <select id="playlist-sharing" class="bb-select" ></select>
        </div>
        </div>
      </div>`
  
}
function addTrackModal() {
  
    //modal HTML
    return `
      <div class="bb-modal-container test" >
        <div class="bb-modal-content">
   
        <button id="add-new-track" class="bb-btn colour1 textcolour5" >Add</button>
        <button class="closeModalBtn">&times;</button>
  
        <legend>Search for track</legend>
        <input id="search-input" type="text" class="bb-input" placeholder="start typing" />
        <!-- search results here ?? -->
        <div id="track-search-results" ></div>

        </div>
      </div>`
  
}
function writeMatchingTracks( data ) {
    if(debugging) console.log(data);
    var container = document.querySelector('#track-search-results');
    var eric = document.createElement('div');
    eric.textContent = `${data.title} - ${data.artist} (${data.album})`;
    eric.dataset.trackid = data.trackID;
    eric.dataset.title = data.title;
    eric.dataset.artist = data.artist;
    eric.dataset.album = data.album;
    eric.style.cursor = "pointer";
    //add a class to help click handler
    eric.classList.add('matchingTrack');
    container.appendChild(eric);
}
//generalised function based on a table id, without naming it
function deleteTrack( id ) {
	//find the relevant span
    let spans = document.querySelectorAll('span');
    //iterate the spans
	for( var i=0; i<spans.length; i++ ){
        //find the matching id
		if( spans[i].dataset.playlistitemid == id ) {
			//FIRST delete the button which follows the span, otherwise we lose our place in the tree
			spans[i].nextElementSibling.remove();
			spans[i].remove();
			break;
		}
	}
}
//add playlist to select list (needs to be global, as used by 2 functions)
function appendPlaylist(data) {
    //add to select list
    var selectElem = document.querySelector('#playlist-select');
    var option = document.createElement('option');
    option.value = data.playlistID;
    option.dataset.groupid = data.groupID;
    option.dataset.comment = data.comment;
    option.textContent = data.title;
    selectElem.appendChild(option); 
}
//append track to display for given playlist (need to be global because it may be called by more than one function
function appendTrack(data) {
    //data will be playlistItemID, title, album, artist
    var container = document.querySelector('#items-container');
    var piglet = document.createElement('span');
    piglet.textContent = `${data.title} => ${data.album} => ${data.artist}`;
    piglet.dataset.playlistitemid = data.playlistItemID;
    container.appendChild(piglet);
    //button
    var tigger = document.createElement('button');
    tigger.innerHTML = '&times;';
    tigger.classList.add('openModalBtn');
    tigger.classList.add('removeTrack');
    container.appendChild(tigger);
}
function clearDisplayedTracks() {
    removeChildren(document.querySelector('#items-container')); //hs.js
}
