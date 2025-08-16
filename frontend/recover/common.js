const ep = "ep.php";
// some elem used in exportData and exportFiles
const userInterface = document.getElementById('user-interface');
const mountBtn = document.getElementById('mount-usb');
const unmountBtn = document.getElementById('unmount-usb');

// check for signed in user
window.addEventListener('DOMContentLoaded', async () => {

    console.info("running initDevice()");
    await initDevice(); // hs.js
    //serverObj created above
    if( serverObj.timeRemaining > 0 ) {
      //do some basic setup for UI
      console.info("you are signed in, running initApp()");
      initApp();
    } 
    else {
      showSnackBar("You are signed out",3);
      console.info("you are signed out");
      displaySignedOut(); // in hs.js
    }
});

//Use visibilitychange to detect when the user leaves or closes the tab, 
// no await, and it works reliably when the page is unloading.
document.addEventListener("visibilitychange", function () {
    if (document.visibilityState === "hidden") {
        navigator.sendBeacon( ep, new URLSearchParams({ command: "unmount-usb" }) );
    }
});
// common because => used in files and data export 
async function mountUSB() {
  //get data
  var serverData = new Object();
  serverData.command = "mount-usb";
  if(debugging) console.log("sending this data", serverData );
  const json = await sendFormData( ep, serverData );
  //handle reply
  if( json.errors == 'none' ) {
    showSnackBar("Plugged-in device now connected",3);
  } else {
    showSnackBar( json.report, 3);
    console.error(json);
  } 
}
async function unmountUSB() {

    //get data
    var serverData = new Object();
    serverData.command = "unmount-usb";
    if(debugging) console.log("sending this data", serverData );
    const json = await sendFormData( ep, serverData );
    //handle reply
    if( json.errors == 'none' ) {
        showSnackBar("Plugged-in device now disconnected",3);
    } else {
        showSnackBar( json.report, 3);
        console.error(json);
    }
}
function toggleInstructions() {
  const instructions = document.getElementById('instructions');
  const button = document.querySelector('.toggle-btn');
  const isHidden = instructions.style.display === 'none';

  instructions.style.display = isHidden ? 'block' : 'none';
  button.textContent = isHidden ? 'Hide' : 'Show';
}
//used in recover AND export
async function writeDbSelectList() {
    if(debugging) console.info("running writeDbSelectList function");
    const databases = await fetchDatabases();
    //write choose option
    writeChooseOption( dbSelect ); //hs.js
    //write databases to select list
    container = dbSelect;
    databases.forEach((db) => {
        const option = document.createElement("option");
        option.value = db;
        option.textContent = db;
        container.appendChild(option);
    });
}
async function fetchDatabases() {
    //get data
    var serverData = new Object();
    serverData.command = "fetch-databases";
    if (debugging) console.log("sending this data", serverData );
    const json = await sendFormData( ep, serverData );
    //handle reply
    if( json.errors == 'none' ) {
        return json.data;
    } else {
        showSnackBar( "something went wrong, check the logs", 3);
        console.error(json);        
    }
}
async function updateTables(e) {
    if(debugging) console.info("running updateTables function");
    let db = e.target.value;
    if(debugging) console.info("captured a db name", db);
    //if selection is "choose" ie db == 0 do nothing
    if( db == 0 ){
        return;
    }
    container = tbSelect;   
    //clear previous results
    removeChildren( container );
    // add choose and "all" options to tables select
    writeChooseOption( container ); //hs.js
    writeAllOption( container ); // hs.js

    // get data
    let tables = await fetchDbTables(db);
    if( tables.length > 0 ) {
        //write options
        tables.forEach((tb) => {
            const option = document.createElement("option");
            option.value = tb;
            option.textContent = tb;
            container.appendChild(option);
        });
    }
}
async function fetchDbTables(db) {
    if(debugging) console.info("running fetchDbTables function using",db);
    //get data
    var serverData = new Object();
    serverData.command = "fetch-tables-for-db";
    serverData.db = db;
    if (debugging) console.log("sending this data", serverData );
    const json = await sendFormData( ep, serverData );
    //handle reply
    if( json.errors == 'none' ) {
        return json.data;
    } else {
        showSnackBar( "something went wrong, check the logs", 3);
        console.error(json);        
    }
}