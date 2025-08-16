//common.js
const epUrl = "ep.php"
const cssUrl = "passwords.css"

//click events
document.addEventListener('click', async e => {
  //password generator
  if( e.target.classList.contains("generate") ) {
    console.debug( "generating a password");
    generateAmazingPassword( e );
  }
  if( e.target.classList.contains("copy") ) {
    console.debug( "trying to copy the password to system clipboard" );
    await copyPasswordToClipboard( e );
  }
});
function generateAmazingPassword(e) {
    //FIXME pass further args to this function, to set the charset and len of the password
    // for example Az 0-9 and special char
    // the UI should allow the user to choose the charset and len
    let inputDiv = e.target.parentNode.querySelector('input'); //parent is a <fieldset>
    let newPassword = makeid(20);  //hs.js, 20 char long
    inputDiv.value = newPassword;
}
function copyPasswordToClipboard(e) {
    //get the password input
    let elemToCopy = e.target.parentNode.querySelector('input');
    //pass the passwordElem to copy function (bottom of this script, but should be global)
    copyInputText( elemToCopy ); //hs.js
    showSnackBar(`Password copied, use Ctrl and v to paste it.`, 3 );
    //set a timer and write crap to clipboard
    
}
