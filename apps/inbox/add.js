/* 
    add.js to support add.php
*/
var toEmailInput =document.getElementById('to-email');
var toNameInput = document.getElementById('to-name');
var fromEmailSelect = document.getElementById('from-email');
var fromNameInput =document.getElementById('from-name');

var groupsSelect = document.getElementById('groups-select');
var labelsSelect = document.getElementById('labels-select');


 var   datalistElem; // created by hs.js on load if signed in

//load text editor on load - FIXME make this nicer
bkLib.onDomLoaded(
    function() {
    new nicEditor().panelInstance('area51');
    document.getElementById('area51').textContent = '';
  }
);

//send button listener
document.getElementById('send').addEventListener('click', async e => {
 
  //validate
  if( isInvalidInput( document.querySelector('#groups-select' ) ) ) return;
  if( isInvalidInput( document.querySelector('#to-email' ) ) ) return;
  if( isInvalidInput( document.querySelector('#from-email' ) ) ) return;
  if( isInvalidInput( document.querySelector('#subject' ) ) ) return;
  if( nicEditors.findEditor('area51').getContent() == '' ) return;

  var serverObj = new Object(); 
  serverObj.command = "send-email";
  //FIXME collect a readable name from server with the email, and add it to elem data, then get it here
  //to
  serverObj.toEmail = document.querySelector('#to-email').value;
  //FIXME should I collect the virtual user id or whatever ??
  serverObj.toName = document.querySelector('#to-name').value;
  //from
  serverObj.fromEmail = document.querySelector('#from-email').value;
  serverObj.fromName = document.querySelector('#from-name').value;
  //FIXME collect the personID if we got it, 
  //FIXME make sure everyone with an email is in contacts ...... join it all up
  //FIXME the same for asterisk and telephone 

  //cc
  serverObj.cc = document.querySelector('#cc').value;
  //bcc
  serverObj.bcc = document.querySelector('#bcc').value;
  //subject
  serverObj.subject = document.querySelector('#subject').value;

  //messageHTML
  serverObj.messageHTML = nicEditors.findEditor('area51').getContent();
  //FIXME message text  can we extract plain text from the area with nicedit ?

  //groupID
  serverObj.groupID = document.querySelector('#groups-select').value;

  //labelID
  serverObj.labelID = document.querySelector('#labels-select').value;

  //tags
  serverObj.tags = document.querySelector('#tags').value;

  //FIXME need to gather attachments
  //serverObj.email_attach = document.querySelector('#email_attach').files; // should be multiple

  //FIXME bbx documents selected
  serverObj.server_email_attach = null; //document.querySelector('#server-email-attach').value;
  console.log("sending this data ", serverObj )
  //send
  const json = await sendFormData( ep, serverObj );
  if( json.errors == 'none' ) {
    //should get an insert id
    console.log("insert id is ", json.insertID );
    console.debug("email sent ok");
    //show a finish 
    showSuccess("Email sent");

  } else {
    console.debug("did not send email ", json.errors );
  }

});

// select from email listener
toEmailInput.addEventListener('change', (e) => {
  console.debug("updating to name elem with change listener");
  const selectedEmail = e.target.value;
  console.debug("got a val from to email elem", selectedEmail)
  const options = datalistElem.options; // datalistElem is global
  console.debug("searching for the email in the datalist")
  for (let option of options) {
    if (option.value === selectedEmail) {
      const name = option.dataset.emailname;
      toNameInput.value = name || ''; //toNameInput is global
      console.debug("found one")
      break;
    }
  }
});
fromEmailSelect.addEventListener('change', e => {
  let inputToUpdate = fromNameInput;//toNameInput is global
  console.debug("updating from name elem with change listener");
  const selectedEmail = e.target.value;
  console.debug("got a val from to email elem", selectedEmail)
  const options = fromEmailSelect.options; // fromEmailSelect is global
  console.debug("searching for the email in select list"); // we can actually do this by just reading the selected
  for (let option of options) {
    if (option.value === selectedEmail) {
      const name = option.dataset.fromname;
      inputToUpdate.value = name || ''; 
      console.debug("found one")
      break;
    }
  }
})
// //typing in input boxes
// document.addEventListener('keyup', async e => {

//   // //don't search short strings
//   // if( e.target.value.length < 3 ) return;
  
//   // //don't do anything with delete actions
// 	// //nb keyCode is deprecated @ Feb 2021, see snippets in Brainbox notes
// 	// if( e.code == 'Backspace' || e.code == 'Delete' || e.code == 'Space' ) return;
// 	// if( typeof e.target.value == 'undefined' ) return;

//   // //looking for existing email
//   // if( e.target.id == 'to-email') {
//   //   var q = e.target.value;
//   //   await writeDataList(q);
//   //   console.debug("searching emails");
//   //   // await getDatalist( e.target.value, "match-email", document.querySelector('#email-datalist'), peopleEp ); //hs.js
//   // }
//   // //looking to copy to existing email address
//   // if( e.target.id == 'cc') {
//   //   console.debug("searching for an email from existing emails and addressbook");
//   //   await getDatalist( e.target.value, "match-email", document.querySelector('#cc-datalist'), peopleEp ); //hs.js
//   // }
//   // //looking to blind copy to existing email address
//   // if( e.target.id == 'bcc') {
//   //   console.debug("searching for an email from existing emails and addressbook");
//   //   await getDatalist( e.target.value, "match-email", document.querySelector('#bcc-datalist'), peopleEp ); //hs.js
//   // }
//   // //searching for a Brainbox document to attach
//   // if( e.target.id == 'server-email-attach') {
//   //   console.debug("searching for a document");
//   //   await getDatalist( e.target.value, "search", document.querySelector('#document-datalist'), docEP ); //hs.js
//   // }
  
// });
toEmailInput.addEventListener('keyup', e => handleTypingSearch );
async function handleTypingSearch(e) {
  //don't search short strings
  if( e.target.value.length < 3 ) return;
  
  //don't do anything with delete actions
  //nb keyCode is deprecated @ Feb 2021, see snippets in Brainbox notes
  if( e.code == 'Backspace' || e.code == 'Delete' || e.code == 'Space' ) return;
  if( typeof e.target.value == 'undefined' ) return;

  //looking for existing email
  var q = e.target.value;
  await writeDataList(q);
  console.debug("searching emails");

}

async function initApp() {
    //page title
    document.title = "Send email";

    //get any paramaters from url
    params = getUrlData(); //hs.js

    //get user email addresses
    var userEmails = await getUserEmailAddresses();
    writeChooseOption( fromEmailSelect ); //hs.js
    userEmails.forEach( writeUserEmails );

    await sleep(500);

    //get email labels
    var labels = await getLabels("fetch-labels");
    writeChooseOption( labelsSelect ); //hs.js
    labels.forEach(writeLabels);

    await sleep(500);

    //get sharing groups
    groups= await fetchAllGroups(); //hs.js and common.js
    writeChooseOption( groupsSelect );
    appendGroupOptions( groupsSelect, groups );

    //clear the message body text
    document.querySelector('#area51').textContent = ''; //try to empty it, niceditor adds a <br> char
    datalistElem = document.getElementById('datalist-container');
}
async function writeDataList(q) {
  let emails = await getMatchingEmail(q);
  if( emails ) {
    //clear datalist
    datalistElem.innerHTML = '';
    //write to datalist
    emails.forEach(writeEmailData);
  }
}
function writeEmailData(data) {
  console.debug("writing email data", data);
    //create the options and append
    var opt = document.createElement('option');
    opt.value = data.toEmail;
    opt.textContent = data.toEmail;
    opt.dataset.id = data.personID;
    opt.dataset.emailname = data.toName;
    datalistElem.appendChild(opt);  //datalistElem is global
}
async function getMatchingEmail(q) {
  //SELECT `addressValue` AS `toEmail`,`personName` AS `toName`, `personID`
  var serverData = new Object();
  serverData.command = "match-email";
  serverData.q = q;
  const json = await sendFormData( peopleEp, serverData );
  if( json.errors == 'none' ) {
    return json.data;
  } else {
    return false;
  } 
}
//fetch user email addresses (rtns data arr)
async function getUserEmailAddresses() {
  var serverData = new Object();
  serverData.command = "fetch-user-email-addresses";
  const json = await sendFormData( ep, serverData );
  if( json.errors == 'none' ) {
    if( debugging ) console.debug("user email addresses data", json.data );
    return json.data
  } else {
        //json.errors to handle
        console.log('some kind of error ', json );
        showSnackBar("error fetching user email addresses", 3 );
  }
}
function writeUserEmails( data ) {
    var elem = document.createElement('option');
    elem.value = data.fromEmail;
    elem.dataset.fromname = data.fromName;
    elem.textContent = `${data.fromName} (${data.fromEmail})`;
    fromEmailSelect.appendChild(elem); // global
}
function showSuccess(message) {
  var html = `
  <div class="finished-container">
    <h3>${message}</h3>
    <a href="index.php" ><button class="finishBtn" >Manage Emails</button></a>
    <div><button class="finishBtn" >send another email</button></div>
    <a href="/index.php" ><button class="finishBtn" >Finished</button></a>
  </div>`;
  document.querySelector('#main').innerHTML = html;
}