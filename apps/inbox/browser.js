/*
  browser.js for browser.php
*/
var offsetIndex = 0; //for LIMIT n OFFSET o in mysql query
const resultsNumber = 50; //default number of results to display (sent to sql statement as LIMIT )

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
});
document.addEventListener('click', async e => {
  if( e.target.id == 'next' ) {
    removeChildren( document.querySelector('#items-container') );
    fetchResults( "advance" );
  }
  if( e.target.id == 'previous' ) {
    removeChildren( document.querySelector('#items-container') );
    fetchResults( "retard" );
  }

});
async function initApp() {

  //set the tab title
  document.title = "Email attachments";
  
  if(debugging) console.debug("fetching attachments db");
  await fetchResults( "advance" );

}

async function fetchResults( mode ) {

  if(debugging) console.debug("fetching next group of results");

  var obj = new Object();
  obj.command = "browse-attachments";
  obj.offset = offsetIndex; //global
  obj.limit = resultsNumber; // global, 50
  const json = await sendFormData( epUrl, obj );
  if( json.errors == 'none' ) {
    if( debugging ) console.debug(json.data);
    //write the results to html
    json.data.forEach( createFSItem );
    if(mode=="advance") {
      offsetIndex += resultsNumber; //amend the global var
    }
    if(mode=="retard") {
      offsetIndex -= resultsNumber;
      if( offsetIndex < 0 ) offsetIndex = 0;
    }
  
    if(debugging) console.log("new offset is ", offsetIndex );

  }  else {
     showSnackBar("some kind of error", 3);
     console.debug(json.errors);
  }  
}
//write item html
function createFSItem( data ) {

  var container = document.querySelector('#items-container');

  let linkToUse = ( data.filePath ) ? data.filePath : data.url;
  
  var eric = document.createElement('span');
  eric.textContent = `${data.bookTitle} (${data.bookAuthor})`;
  eric.dataset.bookid = data.bookID;
  eric.dataset.link = linkToUse;
  eric.style.cursor = "pointer";
  //add a class to help click handler
  eric.classList.add('bookFS');
  container.appendChild(eric);
  //button
  var pencil = document.createElement('button');
  pencil.classList.add('openModalBtn');
  pencil.textContent = "...";
  container.appendChild(pencil);
}