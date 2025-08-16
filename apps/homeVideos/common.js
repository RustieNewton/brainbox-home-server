const ep = "ep.php";

const userInterface = document.getElementById('user-interface');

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
// if instructions/ help / more button, use this
function toggleInstructions() {
  const instructions = document.getElementById('instructions');
  const button = document.querySelector('.toggle-btn');
  const isHidden = instructions.style.display === 'none';

  instructions.style.display = isHidden ? 'block' : 'none';
  button.textContent = isHidden ? 'Hide' : 'Show';
}
