/*
    email.js
    for emailApp.php
*/

var labelsData = {};
var emailData = {};

//select list change
document.addEventListener('change', async e => {
  
  //we are filtering emails for labels
  if( e.target.id == 'labels-select') {
    var labelName = e.target.options[e.target.selectedIndex].innerHTML;
    var labelID = e.target.value;
    showSnackBar( `Fetching emails for ${labelName}`, 3 );
    emails = await getEmailsByLabel( labelID );
    updateUI(emails);
    updateSelect( labelID );
  }
  //starred, read, binned other filters
  if( e.target.id == 'filter-select') {
    if( e.target.value == 'starred' ) {
      if( debugging ) console.log( "fetching starred emails ");
      const data = await getEmailsByFilter( "fetch-starred" );
      updateUI( data );
    }
    if( e.target.value == 'unstarred' ) {
      if( debugging ) console.log( "fetching unstarred emails ");
      const data = await getEmailsByFilter( "fetch-unstarred" );
      updateUI( data );
    }
    if( e.target.value == 'read' ) {
      if( debugging ) console.log( "fetching read emails ");
      const data = await getEmailsByFilter( "fetch-read" );
      updateUI( data );
    }
    if( e.target.value == 'unread' ) {
      if( debugging ) console.log( "fetching unread emails ");
      const data = await getEmailsByFilter( "fetch-unread" );
      updateUI( data );
    }
    if( e.target.value == 'binned' ) {
      if( debugging ) console.log( "fetching binned emails ");
      const data = await getEmailsByFilter( "fetch-binned" );
      updateUI( data );
    }
    if( e.target.value == 'sent' ) {
      if( debugging ) console.log( "fetching sent emails ");
      const data = await getEmailsByFilter( "fetch-sent" );
      updateUI( data );
    }
  }
  if( e.target.id == 'modal-labels-select' ) {

    var labelName = e.target.options[e.target.selectedIndex].innerHTML;
    var labelID = e.target.value;
    var serverData = new Object();
    serverData.command = "update-email-for-label"
    serverData.labelID = labelID;
    serverData.emailID = emailData.emailID;
    console.info( "sending this data ", serverData );
    const json = await sendFormData( ep, serverData );
    if( json.errors == "none") {
      showSnackBar( `Changing label to ${labelName}`, 3 );
    } else {
      showSnackBar( json.errors, 3 )
    }
  }
});
//search email content
document.addEventListener('keyup', async e => {

  //don't search short strings
  if( e.target.value.length < 3 ) return;
  //don't do anything with delete actions
	//nb keyCode is deprecated @ Feb 2021, see snippets in Brainbox notes
	if( e.code == 'Backspace' || e.code == 'Delete' || e.code == 'Space' ) return;
	if( typeof e.target.value == 'undefined' ) return;

  //looking for existing email
  if( e.target.id == 'search-input') {
    console.debug("searching for an email from existing emails and addressbook");
    const q = e.target.value;
    const data = await getEmailsBySearchTerm( q );
    updateUI( data );
  }
});
//clicks
document.addEventListener('click', async e => {

  //open modal for email
  if( e.target.classList.contains('openModalBtn') ) {
    
    var obj = new Object();
    obj.command = "fetch-email-by-id";
    obj.emailID = e.target.previousElementSibling.dataset.emailid;
    const json = await sendFormData( ep, obj );

    if ( json.errors == 'none' ) {

      emailData = json.data[0]; //s/be global
      console.info("got some email data ", json.data[0] );
      //write the modal html
      let modal = createModal( json.data[0] );
      //append to modal container
      document.querySelector('#modal-container').innerHTML = modal;
      //handle any attachments (provide a link)
      writeAttachmentLinks( json.data[0] );

      //create listeners for email button actions
      document.querySelector('.closeModalBtn').addEventListener('click', cleanUpModal );
      //mark as read
      document.querySelector('#read').addEventListener('click', markusRead );
      //star
      document.querySelector('#star').addEventListener('click', markusStar );
      //forward
      document.querySelector('#forward').addEventListener('click', forwardEmail );
      //reply
      document.querySelector('#reply').addEventListener('click', replyEmail );
      //block
      document.querySelector('#block').addEventListener('click', blockEmail );
      //bin
      document.querySelector('#bin').addEventListener('click', binEmail );
      //delete
      document.querySelector('#delete').addEventListener('click', deleteEmail );

      var display = document.querySelector('#message');
      //if email is text not HTML
      if( json.data[0].html == '') {
        //no html, display text
        var elem = document.createElement('pre');
        elem.textContent = json.data[0].emailText;
        display.appendChild( elem );
        
      } 
      else {
        //we have html so use that
        display.innerHTML = json.data[0].html;
      }
    
      //write the labels in dropdown
      writeNoneOption( document.querySelector('#modal-labels-select') ); //text=None value=-1
      labelsData.forEach( writeModalLabels );
      //set the relevant label
      //TODO check default value of labelID 
      console.log("email has this label id => ", json.data[0].labelID );
      if( json.data[0].labelID == null ) {
        console.log("labelID is null, setting label to None");
        document.querySelector('#modal-labels-select').value = -1;
      } else {
        console.log(" labelID is not null, setting it");
        document.querySelector('#modal-labels-select').value = json.data[0].labelID;
      }

      //set the star/unstar button correctly
      if( json.data[0].isStarred == 1 ) {
        //change the button
        document.querySelector('#star').textContent = "Unstarr";
        document.querySelector('#star').style.background = "yellow"
      } else {
        document.querySelector('#star').textContent = "Star";
        document.querySelector('#star').style.background = "green"
      
      }
    } 
    else {
      console.log('some kind of error ', json.errors )
      showSnackBar("error fetching", 3 )
    }
  }

});

function cleanUpModal() {
  //rm listeners
  document.querySelector('#read').removeEventListener('click', markusRead );
  //star
  document.querySelector('#star').removeEventListener('click', markusStar );
  //forward
  document.querySelector('#forward').removeEventListener('click', forwardEmail );
  //reply
  document.querySelector('#reply').removeEventListener('click', replyEmail );
  //block
  document.querySelector('#block').removeEventListener('click', blockEmail );
  //bin
  document.querySelector('#bin').removeEventListener('click', binEmail );
  //delete
  document.querySelector('#delete').removeEventListener('click', deleteEmail );
  //close modal
  closeModal();
}
async function markusStar(e) {

    //get its current state from data attribute in the button itself
    let current = e.target.dataset.state; // 1=starred or 0=unstarred
    
    let command = undefined;
    ( current == 1 ) ? command = "mark-as-unstarred" : command = "mark-as-starred";
    
    let url = `${ep}?command=${command}&emailID=${emailData.emailID}`
    const res = await fetch( url )
    if(res.ok) {  
      const json = await res.json();
      if( json.errors == 'none' ) { 
          //toggle curr state flag
          if( current == 1 ) {
            current = 0
            //update the words and colour
            e.target.style.background = 'green'
            e.target.textContent = "Unstarr"
          } 
          else {
            current =1;
            //update the words and colour
            e.target.style.background = 'yellow'
            e.target.textContent = "Star"
          }
          //update the button state, in case user toggles again!
          e.target.dataset.state = current
          showSnackBar("you have toggled the star", 3 )

      } 
      else {
          console.log('some kind of error ', json.errors )
          showSnackBar("error, star not toggled", 3 )
      }
    } 
    else {
      const text = await res.text();
      console.log( 'search ping failed, server said ',text )
    }  
}
async function markusRead() {
  //nb emailData is global and populated when email modal is opened
  console.log("marking email as read with this id ", emailData.emailID )
  let url = `${ep}?command=mark-as-read&emailID=${emailData.emailID}`
  const res = await fetch( url )
  if(res.ok) {
    const json = await res.json();
    if( json.errors == 'none' ) { 
      //need to delete from the ui
      showSnackBar("Marked as read", 3 );
      deleteItem( emailData.emailID );
      //leave the modal open
    } else {
      console.log('some kind of error ', json.errors )
      showSnackBar("error deleting", 3 )
    }
  } else {
    const text = await res.text();
    console.log( 'search ping failed, server said ',text )
  }
}
function forwardEmail(e) {
  console.log("get ready to fwd this email");
  console.log("need user input to search and or type an email address");
  console.log("got this target event", e.target );
}
function replyEmail(e) {
  console.log("reply email not wired in yet");
  console.info( "got this event", e.target );
}
async function blockEmail() {
  //emailData is global and populated when modal is opened
  console.log("blocking email with this address  ", emailData.fromEmail );
  var serverData = new Object();
  serverData.command = "set-blocked";
  serverData.email = emailData.fromEmail;
  const json = await sendFormData( ep, serverData );
  if( json.errors == 'none') {
    showSnackBar("you have blocked this sender ", 3 );
  } else {
    showSnackBar(`could not block this sender - ${json.errors} `, 3 );
  }
}
async function binEmail() {
  //emailData is a global var, populated when modal is opened
  console.log("binning but not deleting")
  let url = `${ep}?command=bin-email&emailID=${emailData.emailID}`
  const res = await fetch( url )
  if(res.ok) {  
    const json = await res.json();
    if( json.errors == 'none' ) { 
      showSnackBar("you have binned it, not deleted", 3 );
      deleteItem( emailData.emailID );
      //clear the modal
      removeChildren( document.querySelector('#modal-container') );
    } 
    else {
      console.log('some kind of error ', json.errors )
      showSnackBar("error, not put in the bin", 3 )
    }
  } 
  else {
    const text = await res.text();
    console.log( 'search ping failed, server said ',text )
  }  
}
async function deleteEmail(){
    console.log("deleting email with this id ", emailData.emailID )
    let url = `${ep}?command=delete-email&emailID=${emailData.emailID}`
    console.log('trying to delete email using this url ', url )
    const res = await fetch( url )
    if(res.ok) {
      const json = await res.json();
      if( json.errors == 'none' ) { 
        //need to delete from the ui
        showSnackBar("you have deleted it forever", 3 )
        deleteItem( emailData.emailID );
        //clear modal
        removeChildren( document.querySelector('#modal-container') );
      } 
      else {
        console.log('some kind of error ', json.errors )
        showSnackBar("error deleting", 3 )
      }
    } else {
      const text = await res.text();
      console.log( 'search ping failed, server said ',text )
    }
}
async function initApp() {

  createCSSlinks( cssUrl );

  //init when in the main app

    //set the tab title
    document.title = "Inbox";

    //get any paramaters from url
    params = getUrlData(); //hs.js
    if( debugging ) console.log("params = ", params );

    //pause so we don't upset Apache2
    await sleep( 900 );

    labelsData = await getLabels();
    writeChooseOption( document.querySelector('#labels-select') );
    writeNoneOption( document.querySelector('#labels-select') );
    //write the labels
    labelsData.forEach( writeLabels );

    //we have been passed a label 
    var emails;
    if( params.labelID ) {
      showSnackBar("Fetching labelled emails...", 3 );
      //get inbox, unread emails
      emails = await getEmailsByLabel( params.labelID );
      //set the select list value
      updateSelect( params.labelID );
    } 
    else {
      //get unread emails as default
      showSnackBar("Fetching unread emails...", 4 );
      //get inbox, unread emails
      var obj = new Object();
      obj.command = "fetch-unread";
      var json = await sendFormData( ep, obj );
      if( json.errors == "none" ) {

        emails = json.data;
      }  else {
        console.log(json.errors)
      }
    }
    updateUI(emails);
    //add event listeners for front UI
    document.querySelector("#add-email").addEventListener("click", redirectToAddEmail );

}
async function getEmailsByFilter( command ) {
  var obj = new Object();
  obj.command = command;
  var json = await sendFormData( ep, obj );
  if( json.errors == "none" ) {
    return json.data;
  } else {
    console.log(json.errors);
    return false;
  } 
}
async function getEmailsByLabel( labelID ) {

  var obj = new Object();
  obj.command = "fetch-emails-by-label";
  obj.labelID = labelID;
  if( debugging ) console.log("sending this data ", obj );
  var json = await sendFormData( ep, obj );
  if( json.errors == "none" ) {
    if( debugging ) console.log("got labelled emails ", json.data );
    return json.data;
  } else {
    console.log(json.errors);
    return false;
  }
}
async function getEmailsBySearchTerm( q ) {

  var obj = new Object();
  obj.command = "search-email-content";
  obj.q= q;
  var json = await sendFormData( ep, obj );
  if( json.errors == "none" ) {
    if( debugging ) console.log("matched email content to these emails ", json.data );
    return json.data;
  } else {
    console.log(json);
    return false;
  }
}
function redirectToAddEmail() {
    window.location.href= 'add.php';  
}
function updateUI(data) {
  var container = document.querySelector('#items-container');
  if( data.length == 0 ) {
    container.innerHTML = reportNoEmails();
  } else {
    //write the data
    container.innerHTML = data.map( writeSpans ).join('\n');
  }
  
}
function updateSelect( labelID ) {
  //set the select list value
  document.querySelector('#labels-select').value = labelID;
}
function reportNoEmails() {
  return  `<span>No emails found</span>`;
}
function writeSpans( data ) {
    return `
    <span data-emailid="${data.emailID}" >${data.subject} (${data.fromEmail})</span> 
	  <button class="openModalBtn" >...</button>`
}
function createModal( data ) {

  return `
    <div class="bb-modal-container test" >
      <div class="bb-modal-content">
        <!-- buttons -->
        <button id="read" class="bb-btn  colour2 textcolour5" >Mark as read</button>
        <button id="star" data-state=${data.isStarred} class="bb-btn  colour1 textcolour5" >Star</button>
        <!-- <button id="update" class="bb-btn  colour3 textcolour5" >Change</button> -->
        <button id="forward" class="bb-btn  colour1 textcolour5" >Forward</button>
        <button id="reply" class="bb-btn  colour4 textcolour5" >Reply</button>
        <!-- button id="switch" class="bb-btn  colour7 textcolour5" >Switch to text</button> -->
        <button id="block" class="bb-btn  colour4 textcolour5" >Block</button>
        <button id="bin" class="bb-btn  colour3 textcolour5"  >Bin</button>
        <button id="delete" class="bb-btn  colour7 textcolour5" >Delete</button>
        <button class="closeModalBtn" >&times;</button>

        <legend>Subject</legend>
        <div>${data.subject}</div>

        <legend>Label</legend>
        <select id="modal-labels-select" class="bb-select" ></select>

        <legend>From</legend>
        <div>${data.fromName} ${data.fromEmail}</div>

        <legend>To</legend>
        <div>${data.toEmail}</div>
        
        <!-- I'm putting attachments here for now, it may work -->
        <legend>Attachments</legend>
        <div id="attachments-container"></div>

        <legend>Message</legend>
        <div id="message"></div>

        <legend>Time received</legend>
        <div>${data.timeReceived}</div>

      </div>    
    </div>`

}
function updateItem( emailData ) {
  //find the relevant span
  let spans = document.querySelector('span')
  for( var i=0; i<spans.length; i++ ) {
    if( spans[i].getAttribute('data-emailid') == emailData.emailID ) {
      //update span 
      spans[i].innerHTML = createItem( emailData )
      break;
    }
  }
}
//write list item html
function createItem( data ) {
  return `<span data-emailid=${data.emailID} >${data.subject} ${data.toEmail} (${data.fromEmail})</span>
    <button class="open-modal-btn" >...</button>`

}
function deleteItem( id ) {
	//find the relevant span
	let spans = document.querySelectorAll('span')
	for( var i=0; i<spans.length; i++ ){
		if( spans[i].getAttribute('data-emailid') == id ) {
			//delete the button which follows first, otherwise we lose our place in the tree
			spans[i].nextElementSibling.remove()
			spans[i].remove()
			break;
		}
	}
}
//fixme this is rubbish, we write the same options to the main UI then repeat it here,
function writeModalLabels(data) {
  var elem = document.createElement('option');
  elem.value = data.labelID;
  elem.textContent = data.labelName;
  document.querySelector('#modal-labels-select').appendChild(elem);

}
function writeAttachmentLinks( data ) {
  //check there is an attachment
  if( data.attachmentID == null ) {
    console.info("no attachment to handle");
    let container = document.querySelector("#attachments-container");
    container.textContent = "No attachment found";    
  } 
  else {
    console.info("adding an attachment link");
    // this is what we are adding <a href="${data.filePath}" target="blank" >Open document in a new window</a>
    let container = document.querySelector("#attachments-container");
    let link = document.createElement('a');
    link.href = data.filePath;
    link.target = "blank";
    link.textContent = "Open attachment in a new window";
    container.appendChild( link );    
  }
}