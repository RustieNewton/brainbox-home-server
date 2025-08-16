//init on load - check for signed in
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