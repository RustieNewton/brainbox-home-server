/*
    lists.js
    for listsApp.php
    this has event listeners and init()
    global var and const are in common.js
    functions are in common.js
*/


//search
document.querySelector('#search-lists').addEventListener('input', async e => {

  //nb keyCode is deprecated @ Feb 2021, see snippets in Brainbox notes
  // omitted || e.code == 'Space' for now
	if( e.code == 'Backspace' || e.code == 'Delete'  ) return;
	
	//or search str less than 3 or more than 10, every other letter
	if( e.target.value.length > 3 && e.target.value.length < 10 && e.target.value.length % 2 == 0) {
    if( connectionObj.isOnline ) {
      var obj = new Object();
      obj.command ="search";
      obj.q = e.target.value;
      var json = await sendFormData(epUrl, obj);
      if( json.data.length > 0 ) {
          //write spans to container
          document.querySelector('#items-container').innerHTML = json.data.map( createListItem ).join('\n')   
      } else {
          document.querySelector('#items-container').innerHTML = "Nothing to show"
      }  
    }
	}
});
//select list change
document.querySelector('#lists-select').addEventListener('change', async e => {
  var listID = e.target.value;
  //fetch and print results
  await getListItems( listID );
});
//clicks
document.addEventListener('click', async e => {

  //add button
  if(e.target.id == 'open-add-modal' ) {
		//open the new page
    document.querySelector('#modal-container').innerHTML = createAddModal();
    document.querySelector('#modal-lists-select').innerHTML = await getLists();
    //set selected list in the modal to the one selected already in the background
    document.querySelector('#modal-lists-select').value =document.querySelector('#lists-select').selectedOptions[0].value;
    //set up the editor
    new nicEditor().panelInstance('description');
    //add event listener to close modal, closeModal() is in hs.js
    document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
    //event listener for adding
    document.querySelector('#add-list-item').addEventListener('click', addListItem );    
  }

  //show item modal button
	if(e.target.classList.contains('openModalBtn')) {

    //reset obj
    itemData = {} 
    //get list item id
    itemData.listItemID = e.target.previousElementSibling.dataset.listitemid

    //any research notes?
    var obj = new Object();
    obj.command ="get-research-notes";
    obj.listItemID = itemData.listItemID;
    json = await sendFormData( epUrl, obj );
    if( json.errors == 'none') {
        if(json.data.length > 0 ) {
    			console.log('got this data', json.data )
          itemData.hasNotes = true
          console.debug('found some research notes');
        } else {
          itemData.hasNotes = false
        }
    }

    //fetch list data from the server
    var obj = new Object();
    obj.command = "fetch-item-by-id";
    obj.listItemID = itemData.listItemID;
    console.info("sending data ",obj);
    json = await sendFormData( epUrl, obj );
    if( json.errors == 'none') {
      console.info("got data ", json.data[0] );
      var modalHtml = createListModal( json.data[0] );
      document.querySelector('#modal-container').innerHTML = modalHtml;
      //listen for close modal click
      document.querySelector('.closeModalBtn').addEventListener('click', closeModal );

      //capture listID, we need it to check permission if user is editing or deleting
      itemData.listID = json.data[0].listID;
      console.log( "itemdata is now ", itemData );
    } 
    else {
      showSnackBar("Error fetching list data", 3);
      console.error(json.errors )
    }

    //search web
    document.querySelector('#search-web').addEventListener('click', searchWeb );
    //update
    document.querySelector('#update').addEventListener('click', updateListItem );
    //delete
    document.querySelector('#delete').addEventListener('click', deleteListItem );
    //bin
    document.querySelector('#bin').addEventListener('click', binListItem );
    //done
    document.querySelector('#done').addEventListener('click', flagAsDone );
    //add research note
    document.querySelector('#add-research').addEventListener('click', addResearchNote );
    
    //set up the editor
    new nicEditor().panelInstance('description');

	}
});

async function initApp() {
  console.info("running initApp()");
  
  //add css
  createCSSlinks( cssUrl )

  //set the tab title
  document.title = "Lists";

  //clear search
  clearSearchInput(document.querySelector('#search-input'));

  //get data from url, params is global
  params = getUrlData(); //hs.js

  //pop lists dropdown select list
  let listsSelectElem = document.querySelector('#lists-select');
  //write a choose option to a select list
  writeChooseOption( listsSelectElem ); //hs.js
  //write html for other selections
  var htmlStr = await getLists();
  //add to options html
  listsSelectElem.innerHTML += htmlStr;
  await sleep(500);

  //fetch groups
  console.log('fetching sharing groups' );
  groupsHtml = await getGroups();
  await sleep(500);

  if( params.listID ) {
    console.info("you have requested a particular list in the url, fetching it now");
    await getListItems( params.listID );
  }
}
