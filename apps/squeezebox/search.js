/*
    music.js
    for musicList.php
*/

//define html elements
const searchInput = document.getElementById("search-input");
const clearBtn = document.getElementById("clear-btn");
const itemsContainer =document.querySelector('#items-container');

//init on load
window.addEventListener('DOMContentLoaded', async e => {

  //createCSSlinks( cssUrl )
  console.log('init- added css link')
  //set the tab title
  document.title = "Music"
  //clear search input
  console.log('clearing search input');
  clearSearchBox();

  //get param from url, in case we want to launch a search on loading
  var params = new URLSearchParams(window.location.search);
  var artist = params.get('artist');
  var album = params.get('album');
  var title = params.get('title');
  var genre = params.get('genre');
  //console.debug(`album:${album} artist:${artist} title:${title} genre:${genre}`);
  
  if( artist ) {
		console.debug('need to look for an artist')
		var obj = new Object();
		obj.command = "search-by-artist";
		obj.artist = encodeURIComponent( artist ); // eg Alison Krauss & Union Station
		const json = await sendFormData( epUrl, obj );
		if( json.errors == 'none' ) {
			console.debug(json);
			//write the results to html
      	document.querySelector('#items-container').innerHTML = json.data.map( createItem ).join('\n');				
		}    
  }
  if( album ) {
		console.debug('need to look for an album')
		var obj = new Object();
		obj.command = "search-by-album";
		obj.album = encodeURIComponent( album ); //album;
		const json = await sendFormData( epUrl, obj );
		if( json.errors == 'none' ) {
			console.debug(json);
			//write the results to html
      	document.querySelector('#items-container').innerHTML = json.data.map( createItem ).join('\n');				
		}    
  }
  if( title ) {
		console.debug('need to look for a song title')
		var obj = new Object();
		obj.command = "search-by-title";
		obj.title = encodeURIComponent( title ); //title;
		const json = await sendFormData( epUrl, obj );
		if( json.errors == 'none' ) {
			console.debug(json);
			//write the results to html
      	document.querySelector('#items-container').innerHTML = json.data.map( createItem ).join('\n');				
		}    
  }

  if( genre ) {
		console.debug('need to look for a genre')
		var obj = new Object();
		obj.command = "search-by-genre";
		obj.genre = genre;
		const json = await sendFormData( epUrl, obj );
		if( json.errors == 'none' ) {
			console.debug(json);
			//write the results to html
      	document.querySelector('#items-container').innerHTML = json.data.map( createItem ).join('\n');				
		}    
  }

  //clear btn behaviour after input
  searchInput.addEventListener("input", function() {
      clearBtn.style.display = this.value ? "block" : "none";
  });

  clearBtn.addEventListener("click", function() {
      //clear the search text
      searchInput.value = "";
      //cursor reset
      searchInput.focus();
      //hide the clear button 
      clearBtn.style.display = "none";
      //we should clear any existing search results
      removeChildren( itemsContainer );
  });
  searchInput.addEventListener('keyup', handleTyping );
});

async function handleTyping(e){
  //don't do owt if backspace = keyCode 8 , delete keyCode 46, space keyCode 32
  if( e.key == 'backspace' || e.key == 'delete' || e.key == ' ' ) return;
  
  //search after every 2 letters entered
  if( e.target.value.length >= 2 ) {
     if( e.target.value.length % 2 == 0 ) {
       await displaySearchedItems( e.target.value )
     } 
  }
}
//display items matching search string
async function displaySearchedItems( q ) {

  let url = `${epUrl}?command=search&q=${q}`
  const res = await fetch( url )
  if(res.ok) {
    const json = await res.json();
    if( json.errors == 'none' ) { 
      console.log( json.data );
      //write the results to html
      itemsContainer.innerHTML = json.data.map( createItem ).join('\n');
    } else {
      console.log('some kind of error ', json.errors )
    }
  } 
  else {
    const text = await res.text();
    console.log( 'search ping failed, server said ',text )
  }
}
function clearSearchBox() {

  if( typeof searchInput != 'undefined' ) {
    searchInput.value = '';
    searchInput.autocomplete = "off"; //belt and braces
  }
}
//write the span and the button
function createItem( data ) { 
  //nb i removed data.title ie song as i am now showing results filtered by album, not all tracks on an album
  return `<span data-albumid="${data.albumID}" data-album="${data.album}" data-artist="${data.artist}" >${data.album} (${data.artist})</span>
  <button class="open-modal-btn" onclick="openPlayer(this)" >Play</button>`
}
function openPlayer(e) {
  //nb using onclick=openPlayer(this) means that e = the elem, no need to use e.target
    //get data from elem    
  let albumID = e.previousElementSibling.dataset.albumid
    // var album = e.target.previousElementSibling.dataset.album
    // var artist = e.target.previousElementSibling.dataset.artist
    //var title = e.target.previousElementSibling.dataset.title

    //decision -if user searching for a title, just give them the whole album, we
    //can't tell whether they want an album called Red or a track called Red
    //also easier to set last track listened to

    //encode
    // album = encodeURIComponent( album ); 
    // artist = encodeURIComponent( artist );
    // title = encodeURIComponent( title );  

    //var uri = `${playerUrl}?album=${album}&artist=${artist}`;
    let uri = `${playerUrl}?albumID=${albumID}`;

    window.open(uri); //open new window 
}