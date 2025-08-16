/*
  browse.js for browse.php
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
  document.title = "Browse books";
  
  if(debugging) console.debug("fetching books from fs db");
  await fetchResults( "advance" );

}

