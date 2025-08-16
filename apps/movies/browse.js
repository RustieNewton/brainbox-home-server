/* browse.js to support browse.php */

//nb items-container is a GRID with 2 cols  ( auto auto ) configuration
const itemsContainer = document.getElementById("items-container");
const threshold = 200; // Pixels from the bottom before triggering a fetch

//fetch stuff
const checkInterval = 2000 //ms 
let firstFetchCompleted = false;
let isFetching  = false; // Declare globally to preserve state
var offset      = 0;
const limit     = 10; //batches of 10

window.addEventListener( 'DOMContentLoaded' , initApp ); 

async function initApp() {

    createCSSlinks( cssUrl ); //common.js
  
    document.title = "Browse movies";
  
    await fetchMovies( offset, limit );          
}
async function fetchMovies() {

    var obj = new Object();
    obj.command = "fetch-all";
    obj.offset  = offset;
    obj.limit   = limit; //a glob const
    const json  = await sendFormData( epUrl, obj );
    if( json.errors == 'none' ) {
        console.debug(json.data);
        writeList(json.data);
    }  else {
       showSnackBar("some kind of error", 3);
       console.debug(json.errors);
    }  
}
function checkScroll() {

    const scrollPosition = window.scrollY + window.innerHeight; // Use window height
    const bottomPosition = document.body.scrollHeight; // Full page height

    //console.log({ scrollPosition, bottomPosition });

    if (!isFetching && scrollPosition >= ( bottomPosition - threshold ) ) {
        console.info(`scrollPostion = ${scrollPosition} bottomPosition = ${bottomPosition}, threshold = ${threshold}`);
        isFetching = true; 
        fetchMovies().then(() => isFetching = false);
    }
}
function writeList(data) {
    //write the results to html
    for( i=0;i<data.length;i++) {
        createMovieItem( data[i], itemsContainer ); //common.js
    }
    //advance offset
    console.log("offset before adv ", offset );
    offset = offset + limit;
    console.log("offset after adv ", offset );
    initSpatialNavigation(); //no args    
}
// check scroll every few seconds
setInterval(checkScroll, checkInterval ); //checkInterval is const 
