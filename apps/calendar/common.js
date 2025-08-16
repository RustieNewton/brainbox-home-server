/*
	common const, var, and functions for calendar
*/

const epUrl = "ep.php"
const cssUrl = "calendar.css"

var eventObj = {};
var groupsObj = [];
var calendarsObj = [];
var permissionsObj = []; //[{permission:"r-"}, {permission:"rw"} ]; 

//init on load
window.addEventListener('DOMContentLoaded', async e => {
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
async function fetchCalendars() {

  console.log('fetching calendars ' );
  const serverData = new Object();
  serverData.command = "get-calendars";
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    //write data to html
    console.log( json );
    return json;
  } 
  else {
    console.error(json);
  }
}