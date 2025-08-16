/*
    functions for all UI
    except init() which is particular to each UI
*/
const epUrl = "ep.php";
const cssUrl = "notes.css"

var groupsHtml; //html str of options
var params = {}; //url data in key:val pairs
var hasChanged = false; // flag for editing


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

});


