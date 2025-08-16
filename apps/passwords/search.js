/*
    passwords.js
    for passwordsApp.php
*/

//used to pass data from modal to server to html
var passwordObj ={};
let searchInput; //def within initApp()
let clearBtn;
let itemsContainer;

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

//CLEAR CLIPBOARD => DOES NOT WORK
//clear up when user nav away
// document.addEventListener( 'visibilitychange', async e => {
//   await clearClipboard(); // hs.js, writes harmless text to clipboard
// }); 

//does not work either FIXME DOES NOTHING
// window.addEventListener('beforeunload', function (event) {
//   let yes = confirm("do you want to quit the page?");
//   if( yes ) {
//     // Check if the Clipboard API is available
//     if (navigator.clipboard) {
//         // Clear the clipboard by writing an empty string
//         navigator.clipboard.writeText('').then(function() {
//             console.log("Clipboard cleared.");
//         }).catch(function(err) {
//             console.error("Failed to clear clipboard: ", err);
//         });
//     }
//   }
// });
async function initApp() {

  createCSSlinks( cssUrl );
  
	//set the tab title
  document.title = "Login passwords"
  
	//get any data in the url
	params =  getUrlData(); //both in hs.js

  searchInput = document.getElementById("search-input");
  clearBtn = document.getElementById("clear-btn")
  itemsContainer = document.getElementById("items-container");

  //clear search input
  console.log('clearing search input');
  clearSearchInput(searchInput);

  //handle a password id
  if( params.passwordID ) {
    var obj = new Object();
    obj.command = "search-password-by-id";
    obj.passwordID = params.passwordID;
    const json = await sendFormData( epUrl, obj );
    if( json.errors == 'none' ) {
      json.data.forEach( createItem );
    }
  }
  //handle a search str
  if(params.q) {
    //search for the string passed to the app
    searchInput.value = params.q;
    await displaySearchedItems( params.q );
  }

  searchInput.addEventListener("input", function() {
      clearBtn.style.display = this.value ? "block" : "none";
  });

  clearBtn.addEventListener("click", function() {
      searchInput.value = "";
      searchInput.focus();
      clearBtn.style.display = "none";
  });
  searchInput.addEventListener('keyup', handleTyping );
}
async function handleTyping(e) {
  //don't do owt if backspace = keyCode 8 , delete keyCode 46, space keyCode 32
  if( e.key == 'Backspace' || e.key == 'Delete' ) return

  //search str 3 or more letters and less than 10
  //search after every 2 letters entered
  if( e.target.value.length > 2 &&  e.target.value.length < 10 ) {
    if( e.target.value.length % 3 == 0 ) { //every third char after 2
      await displaySearchedItems( e.target.value );
    } 
  }
}
//display items matching search string
async function displaySearchedItems( q ) {
  const serverData = new Object();
  serverData.command = "search-passwords";
  serverData.q = q;
  console.log('sending this to server ', serverData );
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == "none" ) {
      console.log( json.data );
      //clear prev search results
      removeChildren(itemsContainer);
      //write the results to html
      json.data.forEach( createItem );
      //run new nodelist of spatial elements if TV
      if( isTV ) initSpatialNavigation(); 
  } else {
      console.log('some kind of error ', json.errors )
      showSnackBar(json.errors, 3 );
  }
}
//write the span and the button
function createItem( data ) {
  //takes obj with properties passwordID, url 
  //there may not be a site name, just a url, if so do this...
  if( data.siteName === false ) data.siteName = data.url;

  let span = document.createElement('span');
  span.dataset.passwordid = data.passwordID;
  span.classList.add("arrowNavElement");
  let link = document.createElement('a');
  link.href = data.url;
  link.target = "blank";
  link.textContent = data.siteName;
  //add link inside span
  span.appendChild(link);
  itemsContainer.appendChild(span);
  //add span to container
  let button = document.createElement('button');
  button.classList.add("openAuthModalBtn");
  button.classList.add("arrowNavElement");
  button.textContent = "...";
  //add button to container
  itemsContainer.appendChild(button);
  //add listener to button
  button.addEventListener('click', openAuthModal );
}
function openAuthModal(e) {
    //capture the website password id from the prev elem (a span)
    passwordObj.passwordID = e.target.previousElementSibling.dataset.passwordid;
    console.log("using this password id ", passwordObj.passwordID);

    //open a modal to allow user to add their Brainbox auth 
    document.querySelector('#modal-container').innerHTML = writeAuthModal();
    //ease into view
    toggleClass( "auth-modal", "no-viz", "viz");

    document.querySelector('#go').addEventListener('click', getPasswordDetails );
}
function writeAuthModal() {
    //modal HTML
    return `
    <div id="auth-modal" class="bb-modal-container no-viz" >
      <div class="bb-modal-content">
        <span class="closeModalBtn" onclick="closeModal(this)" >&times;</span>
        <div style="margin-top: 50px" >
          <legend>Brainbox password</legend>
          <input id="bbx-password" type="password" class="bb-input" placeholder="enter your password"  autocapitalise="none" />
          <button id="go" class="bb-btn colour1 textcolour5" >Go</button>
        </div>
      </div>
    </div>`
}
function closeAuthModal() {
  //rm listeners
  // document.querySelector('.closeAuthModalBtn').removeEventListener('click', closeAuthModal );
  document.querySelector('#go').removeEventListener('click', getPasswordDetails );
  //ease out of view
  toggleClass( "auth-modal", "viz", "no-viz");
  //rm modal
  removeChildren( document.querySelector('#modal-container') );
}
async function getPasswordDetails() {

     var serverData = new Object();
     serverData.command = "get-password";
     serverData.brainboxPass = document.querySelector('#bbx-password').value;
     serverData.passwordID = passwordObj.passwordID; //global

     //close the auth modal
     closeAuthModal();

     const json = await sendFormData( epUrl, serverData );
     if( json.errors == 'none' ) {
        createPasswordModal(json.data);
     }
     else {
         console.log('some kind of error ', json.errors )
         showSnackBar( json.errors, 3 )
     }
}
function createPasswordModal(data) {

  //write HTML modal
  let modal = writePasswordHTML( data );
  document.querySelector('#modal-container').innerHTML = modal;

  //ease into view
  toggleClass("password-modal", "no-viz", "viz" ); //hs.js, arg1=id,arg2=from class arg3=to class

  //append data to passwordObj
  passwordObj = appendToObj( data, passwordObj ); //hs.js
  console.log("got some data", passwordObj );

  document.querySelector('#closePasswordModalBtn').addEventListener('click', closePasswordModal );
  document.querySelector('.generate').addEventListener('click', generateAmazingPassword );
  document.querySelector('.copy').addEventListener('click', copyPasswordToClipboard );
  document.querySelector('#update').addEventListener('click', updatePassword );
  document.querySelector('#delete').addEventListener('click', deletePassword );

}
function writePasswordHTML( data ) {

  //iterate the obj and change null to empty str ''
  //nb data.item  syntax does not work, use data[item]
  for ( var item in data ) {
     if( data[item] === null)  data[item] = ''
  } 
  //TODO format the dates for display
  
  //modal HTML
  return `
    <div id="password-modal" class="bb-modal-container no-viz" >
      <div class="bb-modal-content">

      <!-- buttons -->
      <button id="update" class="bb-btn colour1 textcolour5" >Change</button>
      <button id="delete" class="bb-btn colour7 textcolour5" >Delete</button>
      <span id="closePasswordModalBtn"  >&times;</span>

      <legend>Site name</legend>
      <input id="site-name" type="text" value="${data.siteName}" class="bb-input" autocomplete="off" />

      <legend>Seachable name (eg People per Hour, not peoplePerHour)</legend>
      <input id="searchable-name" type="text" value="${data.searchableName}" class="bb-input" autocomplete="off"  />

      <legend>Sign in link (include "https://")</legend>
      <input id="url" type="text" value="${data.url}" class="bb-input" autocomplete="off" />

      <legend>User name</legend>
      <input id="user-name" type="text" value="${data.userName}" class="bb-input" autocomplete="off" />

      <fieldset>
       <legend>Password 1</legend>
       <input id="crypto-pass-1" type="text" value="${data.cryptoPass1}" class="bb-input" autocomplete="off" />
       <button class="copy bb-btn colour3 textcolour5" >Copy</button>
       <button class="generate bb-btn colour4 textcolour5" >Generate</button>       

       <legend>Hint 1</legend>
       <input id="hint-1" type="text" value="${data.hint1}" class="bb-input" autocomplete="off" />
      </fieldset>

      <fieldset>
        <legend>Password 2</legend>
        <input id="crypto-pass-2" type="text" value="${data.cryptoPass2}" class="bb-input" autocomplete="off" />
        <button class="copy bb-btn colour3 textcolour5" >Copy</button>
        <button class="generate bb-btn colour4 textcolour5" >Generate</button>       
        <legend>Hint 2</legend>
        <input id="hint-2" type="text" value="${data.hint2}" class="bb-input" autocomplete="off" />
      </fieldset>

      <fieldset>
       <legend>Password 3</legend>
       <input id="crypto-pass-3" type="text" value="${data.cryptoPass3}" class="bb-input" autocomplete="off" />
       <button class="copy bb-btn colour3 textcolour5" >Copy</button>
       <button class="generate bb-btn colour4 textcolour5" >Generate</button>       
       <legend>Hint 3</legend>
       <input id="hint-3" type="text" value="${data.hint3}" class="bb-input" autocomplete="off"  />
      </fieldset>

      <fieldset>
       <legend>Password 4</legend>
       <input id="crypto-pass-4" type="text" value="${data.cryptoPass4}" class="bb-input" autocomplete="off" />
       <button class="copy bb-btn colour3 textcolour5" >Copy</button>
       <button class="generate bb-btn colour4 textcolour5" >Generate</button>       
       <legend>Hint 4</legend>
       <input id="hint-4" type="text" value="${data.hint4}" class="bb-input" autocomplete="off" />
      </fieldset>

      <fieldset>
       <legend>Password 5</legend>
       <input id="crypto-pass-5" type="text" value="${data.cryptoPass5}" class="bb-input" autocomplete="off" />
       <button class="copy bb-btn colour3 textcolour5" >Copy</button>
       <button class="generate bb-btn colour4 textcolour5" >Generate</button>       
       <legend>Hint 5</legend>
       <input id="hint-5" type="text" value="${data.hint5}" class="bb-input" autocomplete="off" />
      </fieldset>

      <div>Time created: ${data.timeCreated} </div>
      <div>Time updated: ${data.timeUpdated} </div>

      </div>
    </div>`
}
async function updatePassword() {
    const serverData = new Object();

    serverData.command = "update-password";
    //NB we already saved passwordID to passwordObj
    serverData.passwordID = passwordObj.passwordID;
    serverData.siteName = document.querySelector("#site-name").value;
    serverData.url = document.querySelector("#url").value ;
    serverData.searchableName = document.querySelector("#searchable-name").value;
    serverData.url = document.querySelector("#url").value ;
    serverData.userName = document.querySelector("#user-name").value;
    serverData.cryptoPass1 = document.querySelector("#crypto-pass-1").value ;
    serverData.hint1 = document.querySelector("#hint-1").value ;
    serverData.cryptoPass2 = document.querySelector("#crypto-pass-2").value ;
    serverData.hint2 = document.querySelector("#hint-2").value ;
    serverData.cryptoPass3 = document.querySelector("#crypto-pass-3").value ;
    serverData.hint3 = document.querySelector("#hint-3").value ;
    serverData.cryptoPass4 = document.querySelector("#crypto-pass-4").value ;
    serverData.hint4 = document.querySelector("#hint-4").value ;
    serverData.cryptoPass5 = document.querySelector("#crypto-pass-5").value ;
    serverData.hint5 = document.querySelector("#hint-5").value ;
    
    console.info("sending this data", serverData );
    var json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      showSnackBar("Password updated", 3 );
      //update passwordObj
      passwordObj = serverData;
      updateItem(serverData);
      //leave the modal open
    } else {
      showSnackBar("error, not updated", 3 );
    }
}
function updateItem( data ) {
  //takes obj with all properties of the password
  let spans = document.querySelectorAll('span')
  for( i=0; i<spans.length; i++ ) {
    if( spans[i].getAttribute('data-passwordid') == data.passwordID ) {
        spans[i].nextElementSibling.remove(); // rm button next door otherwise we lose our place in the tree
        spans[i].remove();
        createItem( data );
    }
  }
}

async function deletePassword() {
    console.log("deleting");
    var obj = new Object();
    obj.command = "delete-password";
    obj.passwordID =passwordObj.passwordID;
    var json = await sendFormData( epUrl, obj );
    if( json.errors == 'none' ) {
        //need to delete from the ui
        deleteItem( passwordObj.passwordID );
        //empty passwordObj
        passwordObj = {};

        closeModal(); //hs.js, also rm click handler
        showSnackBar("you have deleted it forever", 3 );
    } else {
      console.log('some kind of error ', json.errors )
      showSnackBar("error deleting", 3 )
    }
}
function deleteItem( id ) {
  //find the relevant span
  let spans = document.querySelectorAll('span')
  for( i=0; i<spans.length; i++ ){
    if( spans[i].getAttribute('data-passwordid') == id ) {
      spans[i].nextElementSibling.remove(); // rm button next door otherwise we lose our place in the tree
      spans[i].remove();
      break;
    }
  }
}

function closePasswordModal() {
  //rm listeners
  document.querySelector('.copy').removeEventListener('click', copyPasswordToClipboard );
  document.querySelector('#update').removeEventListener('click', updatePassword );
  document.querySelector('#delete').removeEventListener('click', deletePassword );

  //toggle viz
  toggleClass("password-modal", "viz", "no-viz" ); //hs.js, arg1=id,arg2=from class arg3=to class

  //rm modal html
  removeChildren( document.querySelector('#modal-container') );
}