/*
    browse.js to support browse.php
*/
// NB In modern JavaScript development, let (and const) is preferred over var 
// because of its block-scoping and reduced risk of unintended side effects

//nb items-container is a GRID with 2 cols  ( auto auto ) configuration
const itemsContainer = document.getElementById("items-container");
const threshold = 200; // Pixels from the bottom before triggering a fetch
const checkInterval = 3000 //ms 
let isFetching = false; // Declare globally to preserve state
var offset = 0;
const limit = 10; //batches of 10

window.addEventListener( 'DOMContentLoaded' , initApp ); 
async function initApp() {

    createCSSlinks( cssUrl );
  
    //set the tab title
    document.title = "Browse music";

    await fetchAlbums();
}
function checkScroll() {

    const scrollPosition = window.scrollY + window.innerHeight; // Use window height
    const bottomPosition = document.body.scrollHeight; // Full page height

    //console.log({ scrollPosition, bottomPosition });

    if (!isFetching && scrollPosition >= bottomPosition - threshold) {
        isFetching = true; 
        fetchAlbums().then(() => isFetching = false);
    }
}
async function fetchAlbums() {

    const serverData = new Object;
    serverData.command = "fetch-for-browsing";
    serverData.limit = limit;
    serverData.offset = offset;
    if( debugging) console.info("sending data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {

        if(debugging) console.info("got data ", json.data);
        //`albumID`,`artist`,`album`,`primaryGenre`,`releaseDate`,`thumbPath`

        //write the results to html
        for( i=0;i<json.data.length;i++) {
            createAlbumItem( json.data[i] ); // TODO make sure to ref itemsContainer
        }

        if( ! debugging ) initSpatialNavigation(); //reset TV navigation, for new elements

        //advance offset
        if(debugging) console.log("offset before adv ", offset )
        offset = offset + limit;
        if(debugging) console.log("offset after adv ", offset )

    }  else {
       showSnackBar("error fetching more albums, check console", 3);
       if( debugging ) console.debug(json.errors);
    }
}
function createAlbumItem( data ) {
    /*
        my data is
            albumID
            artist,
            album,
            primaryGenre,
            releaseDate,
            thumbPath
    */

    //thumbnail
    var terry = document.createElement('img');
    terry.style = "border: 1px solid gray; width: 100px";
    terry.src = data.thumbPath;
    itemsContainer.appendChild(terry); //itemsContainer = global

    //span with a hyperlink inside it
    var eric = document.createElement('span');
    eric.style.cursor = "pointer";
    // SPATIAL NAV for TV
    eric.classList.add('arrowNavElement'); 

    var thom = document.createElement('span');
    let artist = data.artist;
    let album = data.album;
    let releaseDate = getDateForDisplay( data.releaseDate );
    let genre = data.primaryGenre;
    //add albumID to data
    thom.dataset.albumid = data.albumID;    
    //set visible text
    thom.textContent = `${album} by ${artist} (${releaseDate}, ${genre})`;
    eric.appendChild(thom);

    //add listener
    thom.addEventListener('click', openLink );
    //add span to container
    itemsContainer.appendChild(eric); //global
}
function openLink(e) {
    console.info("opening music player with albumID");
    let albumID = e.target.dataset.albumid;
    let url = `${playerUrl}?albumID=${albumID}`; 
    window.open( url ); // open player in new window 
}

// Start tracking scrolling
setInterval(checkScroll, checkInterval ); //checkInterval is const 
