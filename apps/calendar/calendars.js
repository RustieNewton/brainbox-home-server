/*
    calendars.js
*/
var calendarIndex;
//other global var are def in common.js

document.addEventListener('click', async e => {

  //open calendar modal
  if(e.target.classList.contains('openModalBtn')) {

    console.log("opening modal");
    let id = e.target.previousElementSibling.dataset.id;
    if(debugging) console.info("got this dataset id ", id );
    calendarIndex = getItemIndex( calendarsObj, id ); //can't put this in hs.js, each one is different
    if( debugging ) console.info("got a calendar arr index ", calendarIndex );
    //write modal html with list data
    let modal = createListModal( calendarsObj[calendarIndex] );
    console.debug('using this data to write the modal', calendarsObj[calendarIndex] )
    document.querySelector('#modal-container').innerHTML = modal;

    //write option list for sharing groups
    var groupsSelect = document.querySelector('#modal-group-select');
    //nb we could use writeChooseOption( selectListElem ) or writeNoneOption( selectListElem ) but we don't need that here
    appendGroupOptions( groupsSelect, groupsObj ) //hs.js
    groupsSelect.value = calendarsObj[calendarIndex].groupID;

    //write option list for permissions
    var permissionsSelect = document.querySelector('#modal-permissions-select');
    appendPermissionsOption( permissionsSelect ); //hs.js
    permissionsSelect.value = calendarsObj[calendarIndex].groupPermissions;

    //set bin flag
    let inBin = document.querySelector('#in-bin');
    if( calendarsObj[calendarIndex].isDeleted == 0 ) {
      inBin.textContent = "No";
    } else {
      inBin.textContent = "Yes";
    }    
    //set synced yet
    let syncYet = document.querySelector('#sync-yet');
    if( calendarsObj[calendarIndex].syncID == null ) {
      syncYet.textContent = "No";
    } else {
      syncYet.textContent = "Yes";
    }

    //set sync selected flag
    let syncSelected = document.querySelector('#sync-selected');
    if( calendarsObj[calendarIndex].syncSelected == 0 ) {
      syncSelected.textContent = "No";
    } else {
      syncSelected.textContent = "Yes";
    }

  }
  //close modal
  if( e.target.classList.contains( 'closeModalBtn' )) {
    //rm modal element
    closeModal();
  }
  //open add new modal
  if(e.target.id == 'add-modal-btn' ) {
    //write a modal to add a calendar
    document.querySelector('#modal-container').innerHTML = createAddModal();
    //populate the group and permissions
    let groupsSelect = document.querySelector('#modal-group-select');
    writeChooseOption( groupsSelect );
    appendGroupOptions( groupsSelect, groupsObj ) //hs.js
    //permissions
    //write option list for permissions
    let permissionsSelect = document.querySelector('#modal-permissions-select');
    writeChooseOption( permissionsSelect );
    appendPermissionsOption( permissionsSelect ); //hs.js
  }
  //add new calendar
  if( e.target.id == 'add-calendar' ) {
    
    //validate input
    if( isInvalidInput( document.querySelector('#new-calendar-name') ) ) return;
    if( isInvalidInput( document.querySelector('#modal-group-select') ) ) return;
    if( isInvalidInput( document.querySelector('#modal-permissions-select') ) ) return;


    //is it too long? oo err missus
    if( document.querySelector('#new-calendar-name').value.length > 25 ) {
      showSnackBar("The calendar name is a bit long", 3 );
      return;
    }
    //prepare data
    const serverData = new Object();
    serverData.command= "add-calendar";
    serverData.calendarName = document.querySelector('#new-calendar-name').value;
    serverData.groupID = document.querySelector('#modal-group-select').value;
    serverData.groupPermissions = document.querySelector('#modal-permissions-select').value;
    if( debugging ) console.info("sending data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      //get the elem to display calendars
      let calendarList = document.querySelector('#items-container');
      //collect insert id
      const insertID = json.insertID;
      //create new cal obj
      const newCalendar = new Object();
      newCalendar.calendarID = insertID;
      newCalendar.calendarName = serverData.calendarName;
      newCalendar.groupID = serverData.groupID;
      newCalendar.groupPermissions = serverData.groupPermissions;
      //add new cal to calendars obj
      calendarsObj.push( newCalendar );
      //prove it
      if( debugging ) console.info( "added calendar to calendarsObj ", calendarsObj );
      //clear the display
      //removeChildren( calendarList );
      //write the clean list
      //calendarsObj.forEach( addItem );
      addItem( newCalendar );
      showSnackBar("Calendar added", 2 );
      //close modal
      closeModal();
    } 
    else {
      showSnackBar("could not add the new calendar", 2);
      console.log("got this message", json.errors);
    }
  }
  //update calendar name
  if( e.target.id == 'update' ) {

    console.debug('updating calendar')
    const serverData = new Object();
    serverData.command = "update-calendar";
    serverData.calendarID = calendarsObj[calendarIndex].calendarID;
    serverData.calendarName = document.querySelector('#calendarName').value;
    serverData.groupID = document.querySelector("#modal-group-select").value;
    serverData.groupPermissions = document.querySelector("#modal-permissions-select").value;
    console.debug( 'sending this data ',serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      //get the elem to display calendars
      let calendarList = document.querySelector('#items-container');
      //update the array
      calendarsObj[calendarIndex].calendarName = serverData.calendarName;
      calendarsObj[calendarIndex].groupID = serverData.groupID;
      calendarsObj[calendarIndex].groupPermissions = serverData.groupPermissions;
      //update the UI
      updateItem( calendarList, calendarsObj, calendarIndex );
      //tell the user
      showSnackBar("Calendar updated", 2 );
      //close the modal
      closeModal();
    } 
    else {
      showSnackBar("could not update the calendar", 2);
      console.log("got this message", json.errors);
    }

  }
  //delete calendar
  if( e.target.id == 'delete' ) {
    const serverData = new Object();
    serverData.command= "delete-calendar";
    serverData.calendarID=calendarsObj[calendarIndex].calendarID;
    if( debugging ) console.info("sending data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      //get the elem to display calendars
      let calendarList = document.querySelector('#items-container');
      deleteFromArray( calendarsObj, calendarIndex );
      deleteItem( calendarList, calendarIndex );
      showSnackBar("Calendar deleted", 2 );
      //close the modal
      closeModal();
    } 
    else {
      showSnackBar("could not delete the calendar", 2);
      console.log("got this message", json.errors);
    }

  }
  //bin calendar
  if( e.target.id == 'bin' ) {

    if( debugging ) console.info('binning a calendar');
    const serverData = new Object();
    serverData.command = "bin-calendar";
    serverData.calendarID = calendarsObj[calendarIndex].calendarID;
    if( debugging ) console.info( 'sending this data ',serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      //update the array
      calendarsObj[calendarIndex].isDeleted = 1;
      //tell the user
      showSnackBar("Calendar put in the bin", 2 );
      //close the modal
      closeModal();
    } 
    else {
      showSnackBar("could not unbin the calendar", 2);
      console.log("got this message", json.errors);
    }     

  } 
  //unbin 
  if( e.target.id == 'unbin-calendar' ) {

    if( debugging ) console.info('unbinning a calendar');
    const serverData = new Object();
    serverData.command = "unbin-calendar";
    serverData.calendarID = calendarsObj[calendarIndex].calendarID;
    if( debugging ) console.info( 'sending this data ',serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      //get the elem to display calendars
      let calendarList = document.querySelector('#items-container');
      //update the array
      calendarsObj[calendarIndex].isDeleted = 0;
      //tell the user
      showSnackBar("Calendar restored from the bin", 2 );
      //close the modal
      closeModal();
    } 
    else {
      showSnackBar("could not unbin the calendar", 2);
      console.log("got this message", json.errors);
    }     
  }

});

async function initApp() {
  createCSSlinks( cssUrl );
  console.log('init- added css link');
  //set the tab title
  document.title = "Calendar";
  //get the data
  let json = await fetchCalendars(); //rtn data in arr
  calendarsObj = json.data;
  if(debugging) console.info("got some calendars", calendarsObj);
  //display data
  if( document.querySelector('#items-container') ) {
    calendarsObj.forEach( addItem );
  } 
  else {
    console.debug('i cant do anything with calendars')
  }

  //clear the add new list input, just in case
  clearSearchInput(document.querySelector('#newCalendarName')); //hs.js
 
  //fetch groups
  console.log('fetching sharing groups ' );
  groupsObj = await fetchGroups(); //hs.js, var in common.js
}
function createListModal( calendarsObj ) {
    return `
    <div class="bb-modal-container" >
      <div class="bb-modal-content" >

        <!-- buttons -->
        <button id="update"  class="bb-btn colour2 textcolour5">Change</button>
        <button id="delete"  class="bb-btn colour7 textcolour5">Delete forever</button>
        <button id="bin"     class="bb-btn colour3 textcolour5">Dustbin</button>
        <button id="see-list" class="bb-btn colour1 textcolour5">See calendar</button>
        <button class="closeModalBtn">&times;</button>
      
        <legend>Calendar name</legend>
        <input id="calendarName" value="${calendarsObj.calendarName}" class="bb-input" type="text" />

        <legend>Is it in the bin?</legend>
        <div id="in-bin" ></div>
        <button id="unbin-calendar" >Unbin it</button>

        <legend>Has it been synced yet?</legend>
        <div id="sync-yet" ></div>

        <legend>Have you selected it for syncing on a device?</legend>
        <div id="sync-selected" ></div>
        <p>You can only change this on your device - go to it</p>

        <!-- share select list -->
        <legend>Share with?</legend>
        <select id="modal-group-select" class="bb-select"  ></select>

        <!-- permissions select list -->
        <legend>What can sharers do?</legend>
        <select id="modal-permissions-select" class="bb-select"  ></select>

      </div>
    </div>`
}
function createAddModal() {
    return `
    <div class="bb-modal-container" >
      <div class="bb-modal-content" >

        <button id="add-calendar"  class="bb-btn colour2 textcolour5">Add</button>
        <button class="closeModalBtn">&times;</button>
      
        <legend>Calendar name</legend>
        <input id="new-calendar-name" value="" class="bb-input" type="text" />

        <!-- share select list -->
        <legend>Share with?</legend>
        <select id="modal-group-select" class="bb-select"  ></select>

        <!-- permissions select list -->
        <legend>What can sharers do?</legend>
        <select id="modal-permissions-select" class="bb-select"  ></select>

      </div>
    </div>`
}

//add calendar row
function addItem( data ) {
	let spans = document.querySelector('#items-container');
	let newSpan = document.createElement('span');
  newSpan.classList.add("items");
  newSpan.dataset.id = data.calendarID;
  newSpan.textContent = data.calendarName;
	spans.appendChild(newSpan);
  let newBtn = document.createElement('button');
  newBtn.classList.add("openModalBtn");
  newBtn.textContent = "...";
  spans.appendChild(newBtn);
}
//update item
function updateItem( elem, data, index ) {
  //we can only update the name, all other data is retained in the calendarsObj arr
	let spans = elem.querySelectorAll('span');
  spans[index].textContent = data[index].calendarName;
}
//delete a span row with given id
function deleteItem( container, index ) {
  //find the relevant span
  let spans = container.querySelectorAll('span');
  //we know the index of the span because it mirrors the calendars array
  spans[index].nextElementSibling.remove();
  spans[index].remove();
  // for( var i=0; i<spans.length; i++ ){
  //   if( spans[i].getAttribute('data-id') == id ) {
  //     //delete the button which follows first, otherwise we lose our place in the tree
  //     spans[i].nextElementSibling.remove()
  //     spans[i].remove()
  //     break;
  //   }
  // }
}

function getItemIndex( calendarsObj, id ) {
  //find the cal index in the calendarsObj
  for( var i=0; i<calendarsObj.length; i++ ) {
    if( calendarsObj[i].calendarID == id ) return i;
  }
}
function deleteFromArray( array, index ) {
  //rm obj at position index
  array.splice( index, 1 );
  return array;
}