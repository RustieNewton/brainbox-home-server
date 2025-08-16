//add.js

//init on load
window.addEventListener( 'DOMContentLoaded', async () => {

  console.info("running initDevice()");
  await initDevice(); // hs.js
  //serverObj created above
  if( serverObj.timeRemaining > 0 ) {
    //do some basic setup for UI
    console.info("you are signed in, running initApp()");
    await initApp();
  } 
  else {
    showSnackBar("You have timed out",3);
    console.info("you have timed out");
    displaySignedOut(); // in hs.js
  }
	
});
//click events
document.addEventListener('click', async e => {

});
async function initApp() {

  createCSSlinks( cssUrl );
  
  //set the tab title
  document.title = "Add password";

  //add listener for adding
  document.getElementById('add-password').addEventListener('click', addPassword );
}
async function addPassword(){
  const serverData = new Object();
  serverData.command = "add-password";
  serverData.url = document.querySelector('#password-url').value;
  serverData.siteName = document.querySelector('#site-name').value;
  serverData.searchableName = document.querySelector('#searchable-name').value;
  serverData.userName = document.querySelector('#username-input').value;
  serverData.cryptoPass1 = document.querySelector('#password1-input').value;
  serverData.hint1 = document.querySelector('#hint1-input').value;
  serverData.cryptoPass2 = document.querySelector('#password2-input').value;
  serverData.hint2 = document.querySelector('#hint2-input').value;
  console.info( "sending data", serverData );
  const json = await sendFormData( epUrl, serverData );
  if (json.errors == "none") {
      showSnackBar("password added", 3 )
      showFinish("You are awesome");
  } else {
    showSnackBar(`${json.errors}`,3);
    console.error(json.errors);
  }
}
//a copy of squeezebox
function showFinish( message ) {
    document.getElementById('main').innerHTML = `
    <div class="finished-container">
        <h2>Password added</h2>
        <h3>${message}</h3>
        <div><button onclick="window.location.reload()">Go again</button>
        <div><a href="index.php"><button>Website passwords</button></a></div>
    </div>`;
}