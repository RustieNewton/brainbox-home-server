/*
    settings.js to support settings.php
*/

document.addEventListener( 'click', async e =>{

    if( e.target.id=='change-default-sharing-btn') {
        await setSharePref();
        if( debugging ) console.log("changed sharing prefs");
    }
    if( e.target.id=='create-default-sharing-btn') {
        await createSharePref();
        if( debugging ) console.log("changed sharing prefs");
    }
 
});

async function initApp() {
    //def our select list
    var groupsSelect = document.querySelector('#share-select');
    var permissionsSelect = document.querySelector('#permissions-select');

    //get curr pref if any
    var data = await getSharePref();
    if(debugging) console.log("got this sharing data ", data );
    if(debugging) console.log('fetching sharing groups ' );
    groupsObj = await fetchGroups(); //hs.js, var in common.js
    //set the UI
    if( data.length == 0 ) {
        //we have no curr pref
        document.querySelector('#create-default-sharing-btn').classList.remove('hidden');
        //write a choose option
        writeChooseOption( groupsSelect );//hs.js
        appendGroupOptions( groupsSelect, groupsObj ); //hs.js

        //handle perm
        //write a choose option
        writeChooseOption( groupsSelect );//hs.js
        appendPermissionsOption( permissionsSelect );
    }
    else {
        //display curr prefs
        document.querySelector('#change-default-sharing-btn').classList.remove('hidden');
        appendGroupOptions( groupsSelect, groupsObj ) //hs.js
        groupsSelect.value = data[0].groupID;
        appendPermissionsOption( permissionsSelect );
        permissionsSelect.value = data[0].groupPermissions;
    }

}

async function getSharePref() {
    var serverData = new Object();
    serverData.command = "get-default-share";
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none') {
        //groupID and group permissions
        return json.data;
    } else {
        console.log( json );
    }
}
async function createSharePref( ) {

    //validate
    if( isInvalidInput( document.querySelector('#share-select') ) ) return;

    var serverData = new Object();
    serverData.command = "add-default-share";
    serverData.groupID = document.querySelector('#share-select').value;
    serverData.groupPermissions = "r-"; // FIXME sort this
    if( debugging ) console.info( "sending data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none') {
       showSnackBar("Created", 3);
       //no need to change UI, the user has already changed it
    } 
    else {
        console.log( json );
        showSnackBar(json.errors, 3);
    }
}
async function setSharePref() {
    //validate
    if( isInvalidInput( document.querySelector('#share-select') ) ) return;
    if( isInvalidInput( document.querySelector('#permissions-select') ) ) return;

    var serverData = new Object();
    serverData.command = "set-default-share";
    serverData.groupID = document.querySelector('#share-select').value;
    serverData.groupPermissions = document.querySelector('#permissions-select').value; 
    if( debugging ) console.info( "sending data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none') {
       showSnackBar("Updated", 3);
       //no need to change UI, the user has already changed it
    } 
    else {
        console.log( json );
        showSnackBar(json.errors, 3);
    }}