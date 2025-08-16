/*
    bookmarks.js
    for bookmarksApp.php
*/
const ep = "ep.php";
const cssUrl = "bookmarks.css";
var bookmarkObj = {}; //container for selected bookmark data, for modal
var typesArr = []; // an object FIXME should be consistent with groups handling and permissions
// var groupsOptionList;
var params = {};

//init on load
window.addEventListener('DOMContentLoaded', async e => {
  console.info("running initDevice()");
  await initDevice(); // hs.js
  //serverObj created above
  if( serverObj.timeRemaining > 0 ) {
    //do some basic setup for UI
    console.info("you are signed in, running initApp()");
    sleep(1000);
    await initApp();
  } 
  else {
    showSnackBar("You are signed out",3);
    console.info("you are signed out");
    displaySignedOut(); // in hs.js
  }

});

async function getTypes() {

  //fetch website types
  console.info('fetching website types' );
  var obj = new Object();
  obj.command = "fetch-types";
  var types = await sendFormData( ep, obj );
  console.info("created this types obj ", types );
  if( types.errors == "none") {
    return types.data;
  }
  //write types for add page, type-select only appears on load in the add.php page, else it is found in the modal onclick
  return false;

}
function writeTypeOptions( data, container ) {
  data.forEach( item => {
    let option = document.createElement('option');
    option.value = item.wwwType;
    option.textContent = item.wwwType;
    container.appendChild(option);    
  })
}
// //write the span and the button
// function createItem( data ) {
//   //takes obj with properties bookmarkID, url, title, type 
//   return `<span data-bookmark-id=${data.bookmarkID} ><a href="${data.url}" target="_blank" >${data.title} (${data.type})</a></span>
//     <button class="open-modal-btn" >...</button>`
// }
// function updateItem( data ) {
// 	//takes obj with properties bookmarkID, url, title, type 
// 	let spans = document.querySelectorAll('span') //TODO make sure you use 'All' you moron
// 	for( i=0; i<spans.length; i++ ) {
// 		if( spans[i].getAttribute('data-bookmark-id') == data.bookmarkID ) {
// 		    spans[i].innerHTML = createSpan( data )
// 		    break;
// 		}
// 	}
// }
// //write the span but not the button
// function createSpan( data ) {
//   //takes obj with properties bookmarkID, url, title, type 
//   return `<span data-bookmark-id=${data.bookmarkID} ><a href="${data.url}" target="_blank" >${data.title} (${data.type})</a></span>`
// }
// function deleteItem( id ) {
// 	//find the relevant span
// 	let spans = document.querySelectorAll('span')
// 	for( i=0; i<spans.length; i++ ){
// 		if( spans[i].getAttribute('data-bookmark-id') == id ) {
// 			//delete the button which follows first, otherwise we lose our place in the tree
// 			spans[i].nextElementSibling.remove()
// 			spans[i].remove()
// 			break;
// 		}
// 	}
// }