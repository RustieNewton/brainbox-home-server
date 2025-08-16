/*
    common.js
    common variables and event listeners for emails
    
*/
const ep = "ep.php";
const docEP = "/apps/office/documents-ep.php";
const peopleEp = "/apps/people/ep.php";
const cssUrl = "email.css"
var debugging = true;
var groups;

//init on load
window.addEventListener('DOMContentLoaded', async () => {

    console.info("running initDevice()");
    await initDevice(); // hs.js
    //serverObj created above
    if( serverObj.timeRemaining > 0 ) {
      //do some basic setup for UI
      if( debugging ) console.info("you are signed in, running initApp()");
      await initApp();
    } 
    else {
      showSnackBar("You are signed out",3);
      console.info("you are signed out");
      displaySignedOut(); // in hs.js
    }
});

async function getLabels() {

  //fetch current data
  let fetchUrl = `${ep}?command=get-labels`
  const res = await fetch( fetchUrl );
  if( res.ok ) {
    const json = await res.json();
    //return obj
    return json.data;
  }

}
function writeLabels(data) {
  var elem = document.createElement('option');
  elem.value = data.labelID;
  elem.textContent = data.labelName;
  document.querySelector('#labels-select').appendChild(elem);

}