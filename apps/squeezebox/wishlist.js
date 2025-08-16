/*
    wishlist.js
    functions and event listeners for wishlist.php app
    
*/
var wishObj = {}; //on opening wish modal
//data structure is wishID, album, comment, serveruserID, groupID
var wishlist = [];

//globals set during initApp()
let wishlistContainer;
let moreOptionsBtn;
let modalContainer;
let addBtn;

//  ! sharingGroupsHTML prev declared in hs.js

//init on load
//main UI clicks def after loading
window.addEventListener('DOMContentLoaded', async () => {
    console.info("running initDevice()");
    await initDevice(); // hs.js
    await initApp();
    //clicks
    // POLICY DECISION - don't ask for sign in for music wishlist
    // //serverObj created above
    // if( serverObj.timeRemaining > 0 ) {
    //   //do some basic setup for UI
    //   console.info("you are signed in, running initApp()");
    //   await initApp();
    // } 
    // else {
    //   showSnackBar("You are signed out",3);
    //   console.info("you are signed out");
    //   displaySignedOut(); // in hs.js
    // }
});
//modal clicks
document.addEventListener('click', async e => {
  if(e.target.id =="add-new-wish") {
    await addWish();
  }
  //del a wish in edit modal (nb no binning here)
  if( e.target.id == 'delete-wish' ) {
    await deleteWish();
  }
  //update a wish in edit modal
  if( e.target.id == 'update-wish' ) {
    await updateWish();
  }
  if( e.target.id == 'search-web' ) {
    var searchStr = `${wishObj.album} ${wishObj.artist}`;    
    searchWeb(searchStr);
  }
});

async function initApp() {
    
    document.title = "Music wishlist";

    //sharing groups - we will need it 
    sharingGroupsHTML = await getGroups(); //def in hs.js

    //def our elements with listeners
    wishlistContainer = document.getElementById('items-container');
    modalContainer = document.getElementById('modal-container');

    moreOptionsBtn = document.getElementById('more-options-btn');
    moreOptionsBtn.addEventListener('click', openOptionsModal );

    addBtn = document.getElementById('open-add-wish-modal');
    addBtn.addEventListener('click', openAddWishModal );

    //get wishes
    wishlist = await getWishes(); //an arr
    if( debugging ) console.log( wishlist);
    if( wishlist.length > 0 ) {
        wishlist.forEach( appendWishItem );
    } else {
      reportEmptyList();
    }

}
function openOptionsModal() {
  modalContainer.innerHTML = 
  `   
  <div class="bb-modal-container test" >
    <div class="bb-modal-content">
      <button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>
      <!-- leave a gap for close modal btn -->
      <div style="margin-top: 50px" >
        <button id="email-wishlist" onclick="openEmailModal()" class="bb-btn colour2 textcolour5" >Email wishlist</button>
      </div>
    </div>
  </div>`;
}

async function getWishes() {
    var serverData = new Object();
    serverData.command = "get-wishes";
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      return json.data;
    }
}
function openEmailModal() {
  //close the open modal
  closeModal();
  modalContainer.innerHTML = 
  `   
  <div class="bb-modal-container test" >
    <div class="bb-modal-content">
      <button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>
      <!-- leave a gap for close modal btn -->
      <div style="margin-top: 50px" >
        <p><strong>Add email and short message, your list will be emailed to them</strong></p>
        <input id="email-recipient" type="email" placeholder="type to find email" class="bb-input" autocomplete=off />
        <input id="email-body" placeholder="add a short message" class="bb-input" autocomplete=off />
        <button id="send-email" onclick="sendEmail()" class="bb-btn colour2 textcolour5 block" >Email wishlist</button>
      </div>
    </div>
  </div>`;
  console.info("I need a keyup listener for email-recipient, and search emails, did this for movies and emails")
}
async function sendEmail() {
  let emailRecipient = document.getElementById('email-recipient').value;
  let emailMessage = document.getElementById('email-body').value;
  //get wishes into a text string
  str = "";
  let wishesAsText = wishlist.forEach( (wish) => {
    str += `Artist: ${wish['artist']}, Album: ${wish['album']}\n`;
  });
  console.info("this is the wishlist for email body ", str );
  //send this to email ep when ready
  showSnackBar("not ready yet", 3);
}
//span with text and data, plus a button, inside a grid
function appendWishItem( data ) {

    var span = document.createElement('span');
    span.dataset.id = data.wishID;
    span.dataset.album = data.album;
    span.dataset.artist = data.artist;
    span.dataset.comment = data.comment;
    span.dataset.groupid = data.groupID;
    span.textContent = `${data.artist} - ${data.album}`;
    wishlistContainer.appendChild(span);
    var button = document.createElement('button');
    //nb the class is styled in hs.css
    button.classList.add("openModalBtn");
    button.textContent = "...";
    wishlistContainer.appendChild(button);
    //click handler
    button.addEventListener('click', openWishInModal );
    /* 
        generates - we hope- this html
        return `
      <span 
        data-id="${data.id}" 
        data-album="${data.album}" 
        data-artist="${data.artist}" 
        data-comment="${data.comment}" 
        data-groupid="${data.groupid}" 
        >
            ${data.artist} ${data.album} 
      </span>
      <button class="openModalBtn" >...</button>` //with click handler
    */
}
function updateWishItem( data ) {

	//get all items
  //cld get all children of wishlistContainer as well 
	let spans = document.querySelectorAll('span');
	for( var i=0; i<spans.length; i++ ) {
		if( spans[i].getAttribute('data-id') == data.wishID ) {

            spans[i].dataset.album = data.album;
            spans[i].dataset.artist = data.artist;
            spans[i].dataset.comment = data.comment;
            spans[i].dataset.groupid = data.groupID;
            spans[i].textContent = `${data.artist} - ${data.album}`;
		    break;
		}
  }
}
//generalised function based on a table id, without naming it
function deleteItem( wishID ) {
	//find the relevant span
  let spans = document.querySelectorAll('span');
  //iterate the spans
	for( var i=0; i<spans.length; i++ ){
        //find the matching id
		if( spans[i].getAttribute('data-id') == wishID ) {
			//FIRST delete the button which follows the span, otherwise we lose our place in the tree
			spans[i].nextElementSibling.remove();
			spans[i].remove();
			break;
		}
	}
}
function writeWishModal(data) {
  
    //modal HTML
    return `
      <div class="bb-modal-container test" >
        <div class="bb-modal-content">
          <button id="search-web" class="bb-btn colour2 textcolour5" >Search web</button>
          <button id="delete-wish" class="bb-btn colour7 textcolour5" >Delete</button>
          <button id="update-wish" class="bb-btn colour4 textcolour5" >Update</button>
          <button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>
          <!-- main modal content -->
          <div class="avoidCloseModalBtn" >
            <legend>album</legend>
            <input id="wish-album" class="bb-input" value="${data.album}" autocomplete="off" />
      
            <legend>artist</legend>
            <input id="wish-artist" class="bb-input" value="${data.artist}" autocomplete="off" />
      
            <legend>Comment</legend>
            <div id="wish-comment" contentEditable="true" style="border: 2px solid gray" >${data.comment}</div>
      
            <legend>Share with whom?</legend>
            <select id="wish-sharing" class="bb-select" ></select>
          </div>
        </div>
      </div>`
}
function createAddWishModal( ) {
  
    //modal HTML
    return `
      <div class="bb-modal-container test" >
        <div class="bb-modal-content">
   
          <button id="add-new-wish" class="bb-btn colour1 textcolour5" >Add</button>
          <button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>
          <div class="avoidCloseModalBtn" >
            <legend>album</legend>
            <input id="wish-album" class="bb-input" autocomplete="off" />
      
            <legend>artist</legend>
            <input id="wish-artist" class="bb-input" autocomplete="off" />
      
            <legend>Add a comment? (optional)</legend>
            <div id="wish-comment" contentEditable="true" style="border: 2px solid gray" ></div>
      
            <legend>Share with whom?</legend>
            <select id="wish-sharing" class="bb-select" ></select>
          </div>
        </div>
      </div>`
}
function reportEmptyList() {
  var container = document.querySelector('#items-container');
  container.innerHTML = `
  <div><p>Nothing in your wishlist</p>
  <p>You are very special</p> 
  <p>Click the blue &oplus; button to add one.</div>`
}
function openWishInModal(e) {

  //write data to global wishObj
  wishObj.wishID    = e.target.previousElementSibling.dataset.id;
  wishObj.album     = e.target.previousElementSibling.dataset.album;
  wishObj.artist    = e.target.previousElementSibling.dataset.artist;
  wishObj.comment   = e.target.previousElementSibling.dataset.comment;
  wishObj.groupID   = e.target.previousElementSibling.dataset.groupid;
  console.log("using this global obj, wishObj ", wishObj);

  //write the modal
  document.querySelector('#modal-container').innerHTML = writeWishModal(wishObj);

  //text editor
  new nicEditor({fullPanel : true}).panelInstance('wish-comment', {hasPanel : true}); 

  //sharing select
  document.querySelector('#wish-sharing').innerHTML = sharingGroupsHTML;
  document.querySelector('#wish-sharing').value = wishObj.groupID;
}
async function deleteWish(){
    var serverData = new Object();
    serverData.command = "delete-wish";
    serverData.wishID  = wishObj.wishID; //global 
    console.info("sending this data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
        //close the modal
        closeModal(); // hs.js
        // update the list
        deleteItem( wishObj.wishID );
        //write something if no wishes left
        if( wishlist.length == 0 ) { // why 1??  s/be 0 ??
          reportEmptyList();
        }
        //say thanks
        showSnackBar("Wish deleted", 3 );
    } else {
       console.log('some kind of error ', json.errors );
       showSnackBar("error, could not delete the wish", 3 );
    }
}
async function updateWish() {
    //validate album (hs.js)
    if( isInvalidInput(document.querySelector('#wish-album')) ) return;
    //validate artist
    if( isInvalidInput(document.querySelector('#wish-artist')) ) return;
    //validate sharing choice ("Choose"==0)
    if( isInvalidInput(document.querySelector('#wish-sharing')) ) return;

    var serverData = new Object();
    serverData.command = "update-wish";
    serverData.wishID = wishObj.wishID; //collected on modal open, global
    serverData.album = document.querySelector('#wish-album').value;
    serverData.artist = document.querySelector('#wish-artist').value;
    serverData.comment = nicEditors.findEditor('wish-comment').getContent(); //for div, not textarea
    serverData.groupID = document.querySelector('#wish-sharing').value;
    console.debug("sending this data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      //close the modal NO KEEP IT OPEN
      //closeModal(); // hs.js
      
      // update the list
      updateWishItem(serverData);
      //say thanks
      showSnackBar("Wish updated", 3 );
    } else {
      console.log('some kind of error ', json.errors );
      showSnackBar("error, could not update the wish", 3 );
    }
}
function searchWeb(searchStr){
      var url = `https://duckduckgo.com?q=${searchStr}`;
      window.open( url, "blank" );
}
function openAddWishModal() {
    //open a modal
  let modalHTML = createAddWishModal();
  //write HTML modal
    document.querySelector('#add-container').innerHTML = modalHTML;

    document.querySelector('#wish-sharing').innerHTML = sharingGroupsHTML; //collected initApp()
    //add editor
    new nicEditor({fullPanel : true}).panelInstance('wish-comment', {hasPanel : true}); 
}
async function addWish() {
    //validate album (hs.js)
    if( isInvalidInput(document.querySelector('#wish-album')) ) return;
    //validate artist
    if( isInvalidInput(document.querySelector('#wish-artist')) ) return;
    //validate sharing choice ("Choose"==0)
    if( isInvalidInput(document.querySelector('#wish-sharing')) ) return;

    //nb DO NOT demand a comment

    var serverData = new Object();
    serverData.command = "add-new-wish";
    //get data from html
    serverData.album = document.querySelector('#wish-album').value;
    serverData.artist = document.querySelector('#wish-artist').value;
    serverData.groupID = document.querySelector('#wish-sharing').value;
    serverData.comment = nicEditors.findEditor('wish-comment').getContent(); //for div, not textarea
    const json = await sendFormData( epUrl, serverData );
    console.info("sending data ", serverData );
    if( json.errors == 'none' ) {

      //get the insert id      
      console.info("got wishID back from server ", json.insertID );
      serverData.wishID = json.insertID;

      //close the modal
      closeModal(); // hs.js

      // clear the "no items" message if present
      if( wishlist.length == 0 ) {
        //clear the "no wishes" message
        removeChildren(wishlistContainer);
      }
      //add the item
      appendWishItem(serverData);
      //say thanks
      showSnackBar("I have added your wish", 3 );
    } 
    else {
      console.log('some kind of error ', json.errors );
      showSnackBar("error, could not add the wish", 3 );
    }
}
