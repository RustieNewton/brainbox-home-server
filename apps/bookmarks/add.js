/*
    add.js
    for add.php
*/
let groupsSelectElem = document.getElementById('group-select');
let permissionsSelectElem = document.getElementById('permissions-select');
let typesSelectElem = document.getElementById('type-select');

//clicks
document.getElementById('add-bookmark').addEventListener('click', addBookmark);

//called by listener in common.js
async function initApp() {

  createCSSlinks( cssUrl )

  //set the tab title
  document.title = "Add bookmark"

  //fetch sharing groups into html str, all pages
  sharingGroups = await fetchAllGroups(); // hs.js, there is also fetchGroups() - user defined only
  console.log("got sharing groups", sharingGroups);
  //write data to elem
  writeChooseOption(groupsSelectElem);
  appendGroupOptions( groupsSelectElem, sharingGroups );
  
  await sleep(700); // don't stress apache

  //write option list for permissions
  writeChooseOption(permissionsSelectElem);
  appendPermissionsOption( permissionsSelectElem ); //default to use permissionsArr in hs.js
  console.log("got permissions options into html");

  //write types
  typesArr = await getTypes(); //common.js
  writeChooseOption( typesSelectElem ); //hs.js
  writeTypeOptions( typesArr, typesSelectElem ); //common.js

}
async function addBookmark() {

  console.info("running addBookmark()");
  
  //validate
  if( isInvalidInput( document.querySelector('#title') ) ) return; //hs.js
  if( isInvalidInput( document.querySelector('#url') ) ) return;
  if( isInvalidInput( groupsSelectElem ) ) return;
  if( isInvalidInput( permissionsSelectElem ) ) return;
  if( isInvalidInput( typesSelectElem ) ) return;

  //validate url
  var pattern = "/https://||http://"; //no need to escape forward slash
  if( document.querySelector("#url").value.match(pattern) === null ) {
    document.querySelector("#url").style.border ="3px solid orange";
    showSnackBar("Web address is not right", 3);
    return;
  }

  var serverData = new Object();
  serverData.command = "add-bookmark";
  serverData.title = document.querySelector("#title").value;
  serverData.url = document.querySelector("#url").value;
  serverData.tags = document.querySelector("#tags").value; // optional
  serverData.type = typesSelectElem.value;
  serverData.groupID = groupsSelectElem.value;
  serverData.groupPermissions = permissionsSelectElem.value;

  console.info( "sending this data ", serverData );
  const json = await sendFormData( ep, serverData );
  if( json.errors == 'none' ) {
    let message = "Oh my God you are adorable";
    showFinish(message);
  }
  else {
    showSnackBar("Bookmark was not added", 3 );
    console.error( json.errors );
  }
}

function showFinish(message){
  document.querySelector('#main').innerHTML =`
  <div class="finished-container">
    <h2>${message}</h2>
    <a href="/"><button>Finish</button></a>
    <a href="index.php"><button>Bookmarks</button></a>
    <a href="add.php"><button>Add another</button></a>
  </div>`
}
