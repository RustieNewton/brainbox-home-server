/*
    settings.js to support settings.php
*/
var debugging = true;
document.addEventListener( 'click', async e =>{

    if( e.target.id=='change-default-sharing-btn') {
        await setSharePref( document.querySelector('#share-select') );
        if( debugging ) console.log("changed sharing prefs");
    }
    if( e.target.id=='create-default-sharing-btn') {
        await createSharePref( document.querySelector('#share-select') );
        if( debugging ) console.log("changed sharing prefs");
    }
    
});

async function initApp() {

    //get sharing groups
    var selectList = document.querySelector('#share-select')
    groupsHtml = await getGroups(); //hs.js
    selectList.innerHTML = groupsHtml;

    //get curr pref
    var data = await getSharePref();
    if(debugging) console.log("got this data ", data );
    setSharePreferenceUI( selectList, data );

}

async function getSharePref() {
    var serverData = new Object();
    serverData.command = "get-share";
    const json = await sendFormData( ep, serverData );
    if( json.errors == 'none') {
        //groupID
        return json.data;
    } else {
        console.log( json );
    }
}
async function createSharePref( elem ) {
    //validate
    var id = elem.id;
    if( isInvalidInput( document.getElementById(id) ) ) return;

    var serverData = new Object();
    serverData.command = "create-share";
    serverData.groupID = elem.value;
    console.log( "sending data ", serverData );
    const json = await sendFormData( ep, serverData );
    if( json.errors == 'none') {
       showSnackBar("Updated", 3);
       //no need to change UI, the user has already changed it
    } 
    else {
        console.log( json );
        showSnackBar(json.errors, 3);
    }
}
async function setSharePref( elem ) {
    //validate
    var id = elem.id;
    if( isInvalidInput( document.getElementById(id) ) ) return;

    var serverData = new Object();
    serverData.command = "set-share";
    serverData.groupID = elem.value;
    console.log( "sending data ", serverData );
    const json = await sendFormData( ep, serverData );
    if( json.errors == 'none') {
       showSnackBar("Updated", 3);
       //no need to change UI, the user has already changed it
    } 
    else {
        console.log( json );
        showSnackBar(json.errors, 3);
    }
}
function setSharePreferenceUI( elem, data ) {
    var selectValue;
    //if no data, select Choose option, and show Create button
    if( data.length == 0 ) {
        selectValue = 0; //choose is always val=0
        document.querySelector('#change-default-sharing-btn').classList.add('hidden');
        document.querySelector('#create-default-sharing-btn').classList.remove('hidden');
    } else {
        //show "Change" button, and set existin share group in select list
        document.querySelector('#change-default-sharing-btn').classList.remove('hidden');
        document.querySelector('#create-default-sharing-btn').classList.add('hidden');
        selectValue = data[0]['groupID'];
    }
    elem.value = selectValue;
}