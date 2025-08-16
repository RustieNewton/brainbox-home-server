const ep = "ep.php";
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