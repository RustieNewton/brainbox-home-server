/*
    shopping.js to support shopping.php

*/
//var shoppingItemObj = {};
const epUrl = "ep.php";
var sharingGroupsHTML; // select list 
var debugging = 2; //0,1,2
var shoppinglist = [];
var shoppingIndex ;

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
document.addEventListener('change', async e => {
  if( e.target.id == 'shopping-list-select' ) {
    var container = document.querySelector('#items-container');
    var id = e.target.value;
    var items = await getItems(id);
    if( items ) {
      items.forEach( appendItem );
    } else {
      container.innerText = "No items in this list";
    }
  }
});
document.addEventListener('click', async e => {

  //EXISTING shopping items
  if( e.target.classList.contains('openModalBtn') ) {
    //get id from the elem data
    shoppingIndex = e.target.previousElementSibling.dataset.shoppingIndex; //get arr shoppingIndex instead
    /*
    //read shopping list arr to get the shoppingIndex for the data
    for( var i=0;i<shoppinglist.length; i++ ) {
        if( shoppinglist[i].itemID == id) {
            //save the shopping list array shoppingIndex for the item, we can use it to access data at any time
            shoppingIndex = i;
            break;
        }
    }
    */
    console.log("using this data ", shoppinglist[shoppingIndex] );
    var container = document.querySelector('#modal-container');
    createExistingItemModal( container, shoppinglist[shoppingIndex]);
  }
  //del a wish in edit modal (nb no binning here)
  if( e.target.id == 'delete' ) {

    var serverData = new Object();
    serverData.command = "delete-item";
    serverData.itemID  = shoppinglist[shoppingIndex].itemID;
    console.info("sending this data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
        //close the modal
        closeModal(); // hs.js
        // update the list
        deleteItem( shoppinglist[shoppingIndex].itemID );
        //rm from shopping list arr
        shoppinglist.splice( shoppingIndex, 1 ); //rm 1 elem starting at shoppingIndex, the splice() method returns the removed element, and alters the arr
        //write something if no wishes left
        if( shoppinglist.length == 0 ) document.querySelector('#items-container').innerHTML = `<div>No items. You are wonderful</div>`
        //say thanks
        showSnackBar("Shopping list item deleted", 3 );
    } 
    else {
       console.log('some kind of error ', json.errors );
       showSnackBar("error, could not delete the item", 3 );
    }
  }
  //update a wish in edit modal
  if( e.target.id == 'update' ) {
    var serverData = new Object();
    serverData.command = "update-item";
    //shoppinglist[shoppingIndex].itemID = shoppinglist[shoppingIndex].itemID; //arr cr on modal open
    shoppinglist[shoppingIndex].itemName = document.querySelector('#item-name').value;
    shoppinglist[shoppingIndex].description = nicEditors.findEditor('description').getContent(); //for div, not textarea
    shoppinglist[shoppingIndex].groupID = document.querySelector('#modal-group-select').value;
    shoppinglist[shoppingIndex].groupPermissions = document.querySelector('#modal-permissions-select').value;
    //add updated list data to serverData obj
    appendToObj( shoppinglist[shoppingIndex], serverData );
    if(debugging==2) console.debug("sending this data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      //close the modal
      closeModal(); // hs.js
      // update the list from the changed arr
      updateItem( shoppinglist[shoppingIndex] );
      //nb we have already updated the arr

      //say thanks
      showSnackBar("Item updated", 3 );

    } 
    else {
      console.log('some kind of error ', json.errors );
      showSnackBar("error, could not update the wish", 3 );
    }
  }
  if( e.target.id == 'search-web' ) {
      //get title and author
      var searchStr = shoppinglist[shoppingIndex].itemName;
      var url = `https://duckduckgo.com?q=${searchStr}`;
      window.open( url, "blank" );

  }

  // NEW shopping items
  if( e.target.id == 'open-add-item-modal' ) {
    //open a modal
    var container = document.querySelector('#modal-container');
	createAddModal( container );
  }
  //add to shoppinglist in "add modal"
  if( e.target.id == 'add-new-item' ) {
    //validate
    //validate input
    if( isInvalidInput( document.querySelector('#item-name') ) ) return;
    if( isInvalidInput( document.querySelector('#modal-group-select') ) ) return;
    if( isInvalidInput( document.querySelector('#modal-permissions-select') ) ) return;

    var serverData = new Object();
    serverData.command = "add-shopping-item";
    serverData.itemName = document.querySelector('#item-name').value;
    serverData.description = nicEditors.findEditor('description').getContent(); //for div, not textarea
    serverData.groupID = document.querySelector('#modal-group-select').value;
    serverData.groupPermissions = document.querySelector('#modal-group-select').value;

    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      console.info("got item id back from server ", json.itemID );
      //get the insert id
      serverData.itemID = json.itemID;
      //close the modal
      closeModal(); // hs.js
      // clear the "no items" message if present
      if( shoppinglist.length == 0 ) {
        removeChildren( document.querySelector('#items-container') );
      }
      //add the item to UI
      appendItem(serverData);
      //rm command property, we don't need it
      delete serverData.command;
      //add shopping list item data to array
      shoppinglist.push( serverData );
      //say thanks
      showSnackBar("I have added your item", 3 );
    } 
    else {
      console.log('some kind of error ', json.errors );
      showSnackBar("error, could not add the item", 3 );
    }
  }

});

async function initApp() {
    
    document.title = "Shopping list";
    //get wishes
    shoppinglist = await getLists();
    if( debugging ==2 ) console.log( shoppinglist);
    if( shoppinglist ) {
        if( shoppinglist.length > 0 ) {
            //write to select list, then add listener to fetch list items on change
            var selectListElem = document.querySelector('#shopping-list-select');
            writeChooseOption( selectListElem );
            shoppinglist.forEach( writeOption );
        } 
        else {
            var container = document.querySelector('#items-container');
            //clear list
            removeChildren( container );
            container.innerHTML = `<div>No shopping lists. Click the blue + button to add one.</div>`
        }    
    } else {
        showSnackBar("Can't fetch a shopping list", 3 );
        if(debugging ==2 ) console.log( shoppinglist );
    }

    await sleep(1000); //don't harass apache!
    //sharing groups - we will need it 
    sharingGroupsHTML = await getGroups();

}
function writeOption( data ) {
	//get the container
	var container = document.querySelector('#shopping-list-select');
	var optionElem = document.createElement('option');
	optionElem.value = data.shoppingListID;
	optionElem.textContent = `${data.listName}`;
	container.appendChild(optionElem);
}

async function getLists() {
    var serverData = new Object();
    serverData.command = "get-shopping-lists";
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      return json.data;
    } else {
      console.log( json );
      return false;
    }
}
async function getItems( id ) {
  var serverData = new Object();
  serverData.command = "get-shopping-list-items";
  serverData.shoppingListID = id;
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    return json.data;
  } else {
    console.log( json );
    return false;
  }
}
//span with text and data, plus a button, inside a grid
function appendItem( data ) {
    //get the container
    var container = document.querySelector('#items-container');

    var span = document.createElement('span');
    span.dataset.shoppingIndex = shoppingIndex; //global
    //span.dataset.itemId = data.itemID;
    //span.dataset.itemName = data.itemName;
    //span.dataset.description = data.description;
    //span.dataset.groupId = data.groupID;
    //span.dataset.groupPermissions = data.groupPermissions;
    span.textContent = `${data.itemName}`;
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
        data-id="${data.itemid}" 
        data-title="${data.item}" 
        >
            ${data.itemName}
      </span>
      <button class="openModalBtn" >...</button>`
    */
  
}
function updateItem( data ) {
	//takes obj with properties bookID, url 
	let spans = document.querySelectorAll('#items-container span')
	for( var i=0; i<spans.length; i++ ) {
		if( spans[i].dataset.itemId == data.itemID ) {
            spans[i].dataset.itemName = data.itemName;
            spans[i].textContent = `${data.itemName}`;
		    break;
		}
    }
}
//generalised function based on a table id, without naming it
function deleteItem( id ) {
	//find the relevant span
    let spans = document.querySelectorAll('#items-container span');
    //iterate the spans
	for( var i=0; i<spans.length; i++ ){
        //find the matching id
		if( spans[i].dataset.itemId == id ) {
			//FIRST delete the button which follows the span, otherwise we lose our place in the tree
			spans[i].nextElementSibling.remove();
			spans[i].remove();
			break;
		}
	}
}
function createExistingItemModal( container, data ) {
  
    //modal HTML
    container.innerHTML =  `
      <div class="bb-modal-container test" >
        <div class="bb-modal-content">
        <button id="search-web" class="bb-btn colour2 textcolour5" >Search web</button>
        <button id="delete" class="bb-btn colour7 textcolour5" >Delete</button>
        <button id="update" class="bb-btn colour4 textcolour5" >Update</button>
        <button id="bought" class="bb-btn colour4 textcolour5" >Bought it</button>
        <button class="closeModalBtn">&times;</button>
  
        <legend>Item name</legend>
        <input id="item-name" type="text" class="bb-input" value="${data.itemName}" />

        <!-- not sure if I need a comment       -->
        <legend>Description</legend>
        <div id="description" contentEditable="true" style="border: 2px solid gray" >${data.description}</div>
    

        <legend>Share with whom?</legend>
        <select id="modal-group-select" class="bb-select" ></select>

        <legend>What can they do?</legend>
        <select id="modal-permissions-select" class="bb-select" ></select>

        </div>
      </div>`;
    //text editor
    new nicEditor({fullPanel : true}).panelInstance('description', {hasPanel : true}); 
    //sharing select
    document.querySelector('#modal-group-select').innerHTML = sharingGroupsHTML;
    document.querySelector('#modal-group-select').value = data.groupID;
    //write option list for permissions
    var permissionsSelect = document.querySelector('#modal-permissions-select');
    var permissionsOptions = writePermissionsOptions(); //hs.js
    permissionsSelect.innerHTML = permissionsOptions;
    permissionsSelect.value = data.groupPermissions;
    //add event listener to close modal, closeModal() is in hs.js
    document.querySelector('.closeModalBtn').addEventListener('click', closeModal );

  
}
function createAddModal(container) {
  
    //modal HTML
    container.innerHTML = `
      <div class="bb-modal-container test" >
        <div class="bb-modal-content">
   
        <button id="add-new-item" class="bb-btn colour1 textcolour5" >Add</button>
        <button class="closeModalBtn">&times;</button>
  
        <legend>Item name</legend>
        <input id="item-name" type="text"  class="bb-input" />
    
        <legend>Description (optional)</legend>
        <div id="description" contentEditable="true" style="border: 2px solid gray" ></div>
  
        <legend>Share with whom?</legend>
        <select id="modal-group-select" class="bb-select" >
        </select>

        <legend>What can they do?</legend>
        <select id="modal-permissions-select" class="bb-select" >
        </select>
  
        </div>
      </div>`;
      //write option list for permissions
    	var permissionsSelect = document.querySelector('#modal-permissions-select');
    	var permissionsOptions = writePermissionsOptions(); //hs.js
    	permissionsSelect.innerHTML = permissionsOptions;
        document.querySelector('#modal-group-select').innerHTML = sharingGroupsHTML;
        //add editor
        new nicEditor({fullPanel : true}).panelInstance('description', {hasPanel : true}); 
        //add event listener to close modal, closeModal() is in hs.js
        document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
    
}
function createBuyModal(itemObj) {
  
    //modal HTML
    return `
      <div class="bb-modal-container test" >
        <div class="bb-modal-content">
   
        <button id="add-new-purchase" class="bb-btn colour1 textcolour5" >Add</button>
        <button class="closeModalBtn">&times;</button>
  
        <legend>Item</legend>
        <input id="purchase-item-name" type="text" value="${itemObj.itemName}" class="bb-input" />
  
        <legend>Price</legend>
        <input id="purchase-price" type="number" step=0.01 min=0  />

        <legend>Purchase date</legend>
        <input id="purchase-date" type="date" class="bb-input" />

        <legend>Bank account</legend>
        <select id="bank-account-select" class="bb-select" ></select>

        <legend>Expense line</legend>
        <select id="expense-line-select" class="bb-select" ></select>

        <legend>Asset line</legend>
        <select id="asset-line-select" class="bb-select" ></select>

        <legend>Supplier name</legend>
        <select id="modal-group-select" class="bb-select" ></select>

  
        </div>
      </div>`
  
}
