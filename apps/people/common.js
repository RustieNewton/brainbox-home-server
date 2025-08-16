/*
    common.js for relationships.js and people.js
*/
const epUrl = "ep.php";
const addUrl = "add.php";
const appUrl = "peopleApp.php";
const uploadUrl = "upload.php";
const exportUrl = "export.php";
const relationshipUrl = "relationships.php";
const cssUrl = "people.css"; //FIXME curr empty file

var relationshipsData = [];
var personObj = {};
var hasChanged = false;
var groupsHTML;
var params = {};
var debugging = 2; //0,1, or 2

window.addEventListener('DOMContentLoaded', async function() {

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
async function fetchAllRelationships() {

  //returns data
  var serverData = new Object();
  serverData.command = "fetch-all-relationships";
  //send
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    if(debugging) console.log("data recd ", json.data );
    return json.data;

  } else {
    //report
    showSnackBar(json.errors, 3 );  
  }
}
async function fetchUserRelationships() {

  //returns data
  var serverData = new Object();
  serverData.command = "fetch-user-relationships";
  //send
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    if(debugging) console.log("data recd ", json.data );
    return json.data;

  } else {
    //report
    showSnackBar(json.errors, 3 );  
  }
}
function writeRelOptions(data, container ) {
  if( !container.innerHTML ) {
    //add Choose option
    var option = document.createElement('option');
    option.value = 0;
    option.textContent = "Choose";
    container.appendChild(option);  
  }
  var optionElem = document.createElement('option');
  optionElem.value = data.relationshipID;
  optionElem.textContent = data.relationshipName;
  container.appendChild(optionElem);
}
//address data elements
function addAddressDataElems() {

      //create a parent, it help to capture data from siblings when buttons are clicked
      let parent = document.createElement('div');
      parent.classList.add('address-data');
      document.querySelector('#deidre').appendChild(parent);
  
      let keyElem = document.createElement('select');
      keyElem.classList.add('bb-select');
      keyElem.classList.add('label-select');
  
      //get the labels options
      for( var i=0; i<labelsObj.length; i++ ) {
        writeLabelOptions( labelsObj[i], keyElem );
      }
      //add select list in
      parent.appendChild(keyElem);
  
      let val = document.createElement('input');
      val.type = 'text';
      val.placeholder = 'type value here';
      val.classList.add('bb-input');
      val.classList.add('addressInput');
      parent.appendChild(val);
  
      //add confirm and delete btns for new data
      let deleteBtn = document.createElement('button');
      deleteBtn.classList.add('bb-btn');
      deleteBtn.classList.add('colour7');
      deleteBtn.classList.add('textcolour5');
      deleteBtn.textContent = 'Remove';
      deleteBtn.id = "remove-data-item";
      parent.appendChild(deleteBtn);
      //scroll to the select list for the new data
    //get the last child of the div id=deidre
    document.querySelector('#deidre').scrollIntoView();
}
function removeAddressDataElems(e) {
  if(debugging == 2) console.debug('trying to delete new addr data')

  let parent = e.parentNode
  //delete the parentNode
  parent.remove()
}
//labels
async function fetchLabels() {
  //load items for selected list
  var serverData = new Object();
  serverData.command = "fetch-labels";
  var json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    return json.data;
  } 
  else {
        console.error(json.errors);
        showSnackBar("Error fetching data", 3);
        return false;
  }
}
//labels
async function fetchCustomLabels() {
  //load items for selected list
  var serverData = new Object();
  serverData.command = "fetch-custom-labels";
  var json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    return json.data;
  } 
  else {
        console.error(json.errors);
        showSnackBar("Error fetching data", 3);
        return false;
  }
}
function writeLabelOptions( data, container ) {
  if( !container.innerHTML ) {
    //add Choose option
    var option = document.createElement('option');
    option.value = 0;
    option.textContent = "Choose";
    container.appendChild(option);  
  }
  var option = document.createElement('option');
  option.value = data.label;
  option.textContent = data.label;
  container.appendChild(option);
}
//render
function showFinish(message) {
  removeChildren( document.querySelector('#main'));
  document.querySelector('#main').innerHTML = `
    <div class="finished-container" >${message}</div>`
}