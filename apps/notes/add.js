/*
    add.js

*/
//clicks
document.addEventListener('click', async e => {
  //new note
  if( e.target.id == 'add-note' ) {
    await addNote();
  }
});

async function initApp() {

      //set the tab title
      document.title = "Add note";

      //write groups select list
      let groupsArr = await fetchAllGroups(); //hs.js
      let groupsSelect = document.querySelector('#groups-select')
      appendGroupOptions( groupsSelect, groupsArr )
      //set the sharing default
      setGroupsDefault("Nobody"); //hs.js, set to nobody
      
      //set up the editor
      new nicEditor().panelInstance('area49');
}

async function addNote() {
    const obj = new Object();
    //collect data
        /*
      collect
      title
      content
      url
      tags
      groupID
      groupPermissions
      */
    obj.title = document.querySelector('#title').value;
    obj.content= nicEditors.findEditor('area49').getContent(); //for, use saveContent() for textarea
    obj.tags=document.querySelector('#tags').value;
    obj.url = document.querySelector('#url').value;
    obj.groupID= document.querySelector('#groups-select').value;
    obj.groupPermissions=document.querySelector('#permissions-select').value;
    obj.command= "add-note";
    console.debug('sending this data ', obj );
    //send it
    const json = await sendFormData( epUrl, obj );
    console.debug("got this reply ", json );
    if( json.errors == 'none' ) {
      document.querySelector('#main').innerHTML = sayThankyou(); //2 args, note id and message, 2nd arg is option, has default message
  
    } else {
      document.querySelector('#main').innerHTML = `error ${json.dbError}`; 
      console.debug(json);
    }
}
//finish after adding a note
function sayThankyou( message="Thank you" ) {
    return `
    <div class="finished-container" >
      <div>Message is:${message}</div>
      <div><a href="add.php"><button>Add another</button></a>
      <div><a href="index.php"><button>Notes</button></a>
      <div><a href="/"><button>Finish</button></a>
    </div>
    `
  }