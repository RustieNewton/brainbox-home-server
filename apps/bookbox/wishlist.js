/*
    wishlist.js
    functions and event listeners for wishlist.php app
    
*/
var wishObj = {};
const epUrl = "ep.php";
var sharingGroupsHTML; // select list 
var debugging = false;
var wishlist = [];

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

document.addEventListener('click', async e => {
  //EXISTING WISHES
  //edit existing wish in a modal 
  if( e.target.classList.contains('openModalBtn') ) {
    wishObj.id = e.target.previousElementSibling.dataset.id;
    wishObj.title =e.target.previousElementSibling.dataset.title;
    wishObj.author =e.target.previousElementSibling.dataset.author;
    wishObj.comment = e.target.previousElementSibling.dataset.comment;
    wishObj.groupID = e.target.previousElementSibling.dataset.groupid;
    console.log("using this data ", wishObj)
    document.querySelector('#modal-container').innerHTML = createWishModal(wishObj);
    //text editor
    new nicEditor({fullPanel : true}).panelInstance('wish-comment', {hasPanel : true}); 
    //sharing select
    document.querySelector('#wish-sharing').innerHTML = sharingGroupsHTML;
    document.querySelector('#wish-sharing').value = wishObj.groupID;
    //add event listener to close modal, closeModal() is in hs.js
    document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
  }
  //del a wish in edit modal (nb no binning here)
  if( e.target.id == 'delete-wish' ) {

    var serverData = new Object();
    serverData.command = "delete-wish";
    serverData.wishID  = wishObj.id;
    console.info("sending this data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
        //close the modal
        closeModal(); // hs.js
        // update the list
        deleteItem( wishObj.id );
        //write something if no wishes left
        if( wishlist.length == 1 ) document.querySelector('#items-container').innerHTML = `<div>No items. You are wonderful</div>`
        //say thanks
        showSnackBar("Wish deleted", 3 );
    } else {
       console.log('some kind of error ', json.errors );
       showSnackBar("error, could not delete the wish", 3 );
    }
  }
  //update a wish in edit modal
  if( e.target.id == 'update-wish' ) {
    var obj = new Object();
    obj.command = "update-wish";
    obj.wishID = wishObj.id; //collected on modal open
    obj.title = document.querySelector('#wish-title').value;
    obj.author = document.querySelector('#wish-author').value;
    obj.comment = nicEditors.findEditor('wish-comment').getContent(); //for div, not textarea
    obj.groupID = document.querySelector('#wish-sharing').value;
    if(debugging) console.debug("sending this data ", obj );
    const json = await sendFormData( epUrl, obj );
    if( json.errors == 'none' ) {
      //close the modal
      closeModal(); // hs.js
      //create new id property, the client HTML uses id instead of wishID, bookmarkID etc
      obj.id = obj.wishID;
      // update the list
      updateWishItem(obj);
      //say thanks
      showSnackBar("Wish updated", 3 );
    } else {
      console.log('some kind of error ', json.errors );
      showSnackBar("error, could not update the wish", 3 );
    }
  }
  if( e.target.id == 'search-web' ) {
      //get title and author
      var searchStr = `${wishObj.title} ${wishObj.author}`;
      var url = `https://duckduckgo.com?q=${searchStr}`;
      window.open( url, "blank" );

  }
  // NEW WISHES
  //add new wish in a modal modal
  if( e.target.id == 'open-add-wish-modal' ) {
    //open a modal
	let modalHTML = createAddWishModal();
	//write HTML modal
    document.querySelector('#add-container').innerHTML = modalHTML;
    //get sharing groups
    var groupsHTML = await getGroups();
    document.querySelector('#wish-sharing').innerHTML = groupsHTML;
    //add editor
    new nicEditor({fullPanel : true}).panelInstance('wish-comment', {hasPanel : true}); 
    //add event listener to close modal, closeModal() is in hs.js
    document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
  }
  //add to wishlist in "add modal"
  if( e.target.id == 'add-new-wish' ) {
    //validate title
    if( document.querySelector('#wish-title').value == '' ) {
        document.querySelector('#wish-title').classList.add('highlight-element');
        return;
    } else {
        //passes if not set
        document.querySelector('#wish-title').classList.remove('highlight-element');
    }
    //validate author
    if( document.querySelector('#wish-author').value == '' ) {
        document.querySelector('#wish-author').classList.add('highlight-element');
        return;
    } else {
        //passes if not set
        document.querySelector('#wish-author').classList.remove('highlight-element');
    }
    //validate sharing choice ("Choose"==0)
    if( document.querySelector('#wish-sharing').value == 0 ) {
        document.querySelector('#wish-sharing').classList.add('highlight-element');
        return;
    } else {
        //passes if not set
        document.querySelector('#wish-sharing').classList.remove('highlight-element');
    }

    var serverData = new Object();
    serverData.command = "add-new-wish";
    serverData.title = document.querySelector('#wish-title').value;
    serverData.author = document.querySelector('#wish-author').value;
    serverData.groupID = document.querySelector('#wish-sharing').value;
    serverData.comment = nicEditors.findEditor('wish-comment').getContent(); //for div, not textarea
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      console.info("got wish id back from server ", json.wishID );
      //get the insert id
      serverData.wishID = json.wishID;
      //close the modal
      closeModal(); // hs.js
      // clear the "no items" message if present
      if( wishlist.length == 0 ) {
        document.querySelector('#items-container').innerHTML = '';
      }
      //add the item
      appendWishItem(serverData);
      //say thanks
      showSnackBar("I have added your book wish, you have 2 more wishes", 3 );
    } else {
      console.log('some kind of error ', json.errors );
      showSnackBar("error, could not add the wish", 3 );
    }
  }
});

async function initApp() {
    
    document.title = "Books wishlist";
    //get wishes
    wishlist = await getWishes();
    if( debugging ) console.log( wishlist);
    if( wishlist.length > 0 ) {
        wishlist.forEach( appendWishItem );
    } else {
        var container = document.querySelector('#items-container');
        container.innerHTML = `<div>Nothing in your wishlist. Click the blue + button to add one.</div>`
    }
    //sharing groups - we will need it 
    sharingGroupsHTML = await getGroups();

}
async function getWishes() {
    var serverData = new Object();
    serverData.command = "get-wishes";
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      return json.data;
    }
}
//span with text and data, plus a button, inside a grid
function appendWishItem( data ) {
    //get the container
    var container = document.querySelector('#items-container');

    var span = document.createElement('span');
    span.dataset.id = data.wishID;
    span.dataset.title = data.title;
    span.dataset.author = data.author;
    span.dataset.comment = data.comment;
    span.dataset.groupid = data.groupID;
    span.textContent = `${data.title} (${data.author})`;
    container.appendChild(span);
    var button = document.createElement('button');
    //nb the class is styled in hs.css
    button.classList.add("openModalBtn");
    button.textContent = "...";
    container.appendChild(button);
  
    /* 
        generates - we hope- this html
        return `
      <span 
        data-id="${data.id}" 
        data-title="${data.title}" 
        data-author="${data.author}" 
        data-comment="${data.comment}" 
        data-groupid="${data.groupid}" 
        >
            ${data.title} (${data.author})
      </span>
      <button class="openModalBtn" >...</button>`
    */
  
}
function updateWishItem( data ) {
	//takes obj with properties bookID, url 
	let spans = document.querySelectorAll('span')
	for( var i=0; i<spans.length; i++ ) {
		if( spans[i].getAttribute('data-id') == data.id ) {

            spans[i].dataset.title = data.title;
            spans[i].dataset.author = data.author;
            spans[i].dataset.comment = data.comment;
            spans[i].dataset.groupid = data.groupID;
            spans[i].textContent = `${data.title} (${data.author})`;
		    break;
		}
    }
}
//generalised function based on a table id, without naming it
function deleteItem( id ) {
	//find the relevant span
    let spans = document.querySelectorAll('span');
    //iterate the spans
	for( var i=0; i<spans.length; i++ ){
        //find the matching id
		if( spans[i].getAttribute('data-id') == id ) {
			//FIRST delete the button which follows the span, otherwise we lose our place in the tree
			spans[i].nextElementSibling.remove();
			spans[i].remove();
			break;
		}
	}
}
function createWishModal(data) {
  
    //modal HTML
    return `
      <div class="bb-modal-container test" >
        <div class="bb-modal-content">
        <button id="search-web" class="bb-btn colour2 textcolour5" >Search web</button>
        <button id="delete-wish" class="bb-btn colour7 textcolour5" >Delete</button>
        <button id="update-wish" class="bb-btn colour4 textcolour5" >Update</button>
        <button class="closeModalBtn">&times;</button>
  
        <legend>Title</legend>
        <input id="wish-title" type="text" class="bb-input" value="${data.title}" />
  
        <legend>Author</legend>
        <input id="wish-author" type="text" class="bb-input" value="${data.author}" />
  
        <legend>Comment</legend>
        <div id="wish-comment" contentEditable="true" style="border: 2px solid gray" >${data.comment}</div>
  
        <legend>Share with whom?</legend>
        <select id="wish-sharing" class="bb-select" >
        </select>
  
        </div>
      </div>`
  
}
function createAddWishModal( ) {
  
    //modal HTML
    return `
      <div class="bb-modal-container test" >
        <div class="bb-modal-content">
   
        <button id="add-new-wish" class="bb-btn colour1 textcolour5" >Add</button>
        <button class="closeModalBtn">&times;</button>
  
        <legend>Title</legend>
        <input id="wish-title" type="text"  class="bb-input" />
  
        <legend>Author</legend>
        <input id="wish-author" type="text" class="bb-input" />
  
        <legend>Comment</legend>
        <div id="wish-comment" contentEditable="true" style="border: 2px solid gray" ></div>
  
        <legend>Share with whom?</legend>
        <select id="wish-sharing" class="bb-select" >
        </select>
  
        </div>
      </div>`
  
}
