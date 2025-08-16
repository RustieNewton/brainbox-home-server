/*
    books.js
    for booksApp.php
*/
//init on load
window.addEventListener('DOMContentLoaded', async () => {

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
//search
document.querySelector('#search-input').addEventListener('keyup', async e => {

	    //follow typing in the search bar, use groceries example
	    console.debug('key is  ', e.key )

	    //don't do owt if backspace = keyCode 8 , delete keyCode 46, space keyCode 32
	    if( e.key == 'Backspace' || e.key == 'Delete' ) return

	    //search str 3 or more letters and less than 10
	    //search after every 2 letters entered
	    if( e.target.value.length > 2 &&  e.target.value.length < 10 ) {

		    if( e.target.value.length % 2 == 0 ) {
          //search
          await displaySearchedItems( e.target.value );
		    } 
      }
});
//clicks
document.addEventListener('click', async e => {

  //open book modal to edit
  if( e.target.classList.contains('openModalBtn') ) {

    bookObj = {};
    //get and save bookID from sibling span
    bookObj.bookID = e.target.previousElementSibling.dataset.bookid;
    const json = await getBookById( bookObj.bookID );
    if( json.errors == 'none' ) { 
        console.log('got this data', json.data[0] );
        let modal = createBookModal( json.data[0] );
        //write HTML modal
        document.querySelector('#modal-container').innerHTML = modal;
        //add event listener to close modal, closeModal() is in hs.js
        document.querySelector('#groupID').innerHTML = sharingGroupsHTML;
        //debugging some books have groupID = null
        if( json.data[0].groupID == null ) {
          document.querySelector('#groupID').value = 0; //the "Choose" option
        } else {
          document.querySelector('#groupID').value = json.data[0].groupID;
        }
        //text editor
        new nicEditor({fullPanel : true}).panelInstance('comment', {hasPanel : true}); 
        renderGenres();
        document.querySelector('#genre-select').value = json.data[0].genre;
        document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
        //FIXME add click handlers for buttons in the modal
        document.querySelector('#update').addEventListener('click', updateBook );
        document.querySelector('#delete').addEventListener('click', deleteBook );

    } 
    else {
        console.log('some kind of error ', json.errors )
        showSnackBar( json.errors, 3 )
    }
  } 

  //for opening modals etc see common.js
  if( e.target.classList.contains('bookFS') ) {
    //get link from dataset
    var link = e.target.dataset.link;
    window.open( link, "_blank" );
  }
});

//#############################################
async function initApp() {

  document.title = "Manage books";

  //clear search input
  clearSearchInput( document.querySelector('#search-input') );

  
}
//display items matching search string
async function displaySearchedItems( q ) {
  var obj = new Object();
  obj.command = "search-books";
  obj.q = q;
  const json = await sendFormData( epUrl, obj );
  if( json.errors == 'none' ) {
    if(debugging) console.log( json.data[0] );
    //write the results to html
    removeChildren( document.querySelector('#items-container') );
    json.data.forEach( createFSItem );
  } else {
    console.log('some kind of error ', json.errors );
    showSnackBar(json.errors, 3 );
  }
}
