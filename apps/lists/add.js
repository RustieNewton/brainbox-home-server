/*
    add.js
   for add.php
*/

//clicks
document.addEventListener('click', async e => {
  //more detail
  if( e.target.id =="more-detail" ) {
    toggleVizWithId("further-options");
      //document.querySelector('#further-options').classList.remove('hidden')
      //console.log("showing more options?")
  }
  
  //submit new item button
  if( e.target.id=="insert-item" ) {

    if( debugging ) console.log('adding to list');

    //validate required input
    if( isInvalidInput( document.querySelector('#summary') ) ) return;
    if( isInvalidInput( document.querySelector('#lists-select') ) ) return;

    const serverData = new Object();
    serverData.command = "insert-item";
    serverData.summary = document.querySelector('#summary').value;
    serverData.listID = document.querySelector('#lists-select').value;
    serverData.description = document.querySelector('#description').value;
    serverData.url = document.querySelector('#url').value;
    serverData.geoLocation = document.querySelector('#geoLocation').value;
    serverData.tags = document.querySelector('#tags').value;
    serverData.d = document.querySelector('#d').value;
    serverData.t1 = document.querySelector('#t1').value;
    serverData.t2 = document.querySelector('#t2').value;
    if(debugging) console.info( "sending this data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
        showSnackBar( "item added", 3 );
        if(debugging) console.info("insert id is ", json.insertID );
        showAddFinish("Done. I like your style. Where to next?");
    } else {
        console.debug('did not get errors=none')
        console.debug(json)
    }

  }

  //search web PROB NOT NEC
  if( e.target.id == "search-web") {
    let searchUrl = `https://duckduckgo.com?q=${itemData.summary}`;
    console.log( "searching, using this url ", searchUrl )
    window.open( searchUrl )
  }
});

async function initApp() {
  //link css
  createCSSlinks( cssUrl );
  console.log('init- added css link');
  //set the tab title
  document.title = "Add to list";

  //pop lists dropdown select list
  let listsSelectElem = document.querySelector('#lists-select');
  //write a choose option to a select list
  writeChooseOption( listsSelectElem ); //hs.js
  //write html for other selections
  var htmlStr = await getLists();
  //add to options html
  document.querySelector('#lists-select').innerHTML += htmlStr;

  //get data from url
  params = getUrlData(); // common.js  global
}

