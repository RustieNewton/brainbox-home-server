/*
    settings.js to support settings.php
*/
var debugging = true;
document.addEventListener( 'click', async e =>{
    //click to delete
	if( e.target.classList.contains('openModalBtn') ) {
        //get id from previous elem
        var blockID = e.target.previousElementSibling.dataset.id;
        console.log("got this block id ", blockID );
        var del = await deleteBlockedEmail( blockID );
        if( del ) {
            //rm the elements
            deleteBlockedEmailElem( blockID );
        }
    }
    //toggle out of office
	// if( e.target.classList.contains("outer") ) {
    //     //toggle the slideX div class, it is first and only child
    //     if( e.target.firstElementChild.classList.contains('selected') && e.target.firstElementChild.id=="out-of-office") {
    //         e.target.firstElementChild.classList.remove('selected');
    //         //turn off out of office
    //         await toggleOutOfOffice(0);
    //     } else {
    //         e.target.firstElementChild.classList.add('selected');
    //         await toggleOutOfOffice(1);
    //     }
    // }
    //clicking the on/off slider button itself
	if( e.target.classList.contains("sliderX") && e.target.id == "out-of-office" ) {

        if( e.target.classList.contains('selected') ) {
            //e.target.classList.remove('selected');
            await toggleOutOfOffice(0);
        } else {
            //e.target.classList.add('selected');
            await toggleOutOfOffice(1);
        }
    }
    //custom footer - clicking the on/off slider button itself
	if( e.target.classList.contains("sliderX") && e.target.id == "custom-footer" ) {

        if( e.target.classList.contains('selected') ) {
            //e.target.classList.remove('selected');
            await toggleCustomFooter(0);
        } else {
            //e.target.classList.add('selected');
            await toggleCustomFooter(1);
        }
    } 

    if( e.target.id=='change-sharing-btn') {
        //validate 
        if( document.querySelector('#share-select').value == 0 ) {
            showSnackBar("Choose a sharing group", 3);
            return;
        }
        var groupID = document.querySelector('#share-select').value;
        await setSharePref( groupID );
    }
    //change OOO details
    if( e.target.id=='change-out-of-office-message-btn') {
        //validate 
        if( isInvalidInput( document.querySelector('#ooo_expiry_date') ) ) return;
        if( isInvalidInput( document.querySelector('#ooo_expiry_time') ) ) return;
        if( nicEditors.findEditor('area52').getContent() == '' ) return;

        await updateOutOfOffice();
        
    }
    
});
document.addEventListener('change', async e => {
    if( e.target.id == 'share-select') {
        var groupID = e.target.value;
        console.log( groupID );
    }
   
} );

async function initApp() {
    //custom footer
    var footer = await getCustomFooter();
    console.log( footer)
    if( footer.errors == 'none') {
        if(footer.data.length == 0 ) {
            //no custom footer has been set
            //show add button, hide update button
            document.querySelector('#create-footer-btn').classList.remove('hidden');
            document.querySelector('#create-footer-btn').addEventListener('click', createCustomFooter );
        } else {
            //we have a created custom footer
            document.querySelector('#update-footer-btn').classList.remove('hidden');
            document.querySelector('#update-footer-btn').addEventListener('click', updateCustomFooter );
        }
    } else {
        console.log("failed to get footer, ", footer );
    }
    //blocked emails
    var blocked = await getBlockedEmails();
    blocked.forEach(writeBlockedEmails);

    //get sharing groups
    groupsHtml = await getGroups(); //hs.js
    document.querySelector('#share-select').innerHTML = groupsHtml;
    //get curr pref
    var sharePref = await getSharePref();
    if(debugging) console.log("got this id ",sharePref)
    //set pref
    document.querySelector('#share-select').value = sharePref;

    //set up OOO 
    var OOOsettings = await getOutOfOffice(); //json obj out_of_office,expires_date,expires_time message
    //update UI
    //set the slider
    if( OOOsettings[0]['out_of_office'] == 0 ) {
        document.querySelector('#out-of-office').classList.remove('selected');

    } else {
        document.querySelector('#out-of-office').classList.add('selected');
    }
    //set date
    document.querySelector('#ooo_expiry_date').value = OOOsettings[0]['expires_date'];
    //set time
    document.querySelector('#ooo_expiry_time').value = OOOsettings[0]['expires_time'];
    //set message
    document.querySelector('.nicEdit-main').innerHTML = OOOsettings[0]['message'];
    //add listeners
    
}

async function getBlockedEmails() {
    var serverData = new Object();
    serverData.command = "get-blocked";
    const json = await sendFormData( ep, serverData );
    if( json.errors == 'none') {
        //blockID, blockedEmail
        return json.data;
    } else {
        console.log( json );
    }
}
async function deleteBlockedEmail(blockID) {
    var serverData = new Object();
    serverData.command = "delete-blocked";
    serverData.blockID = blockID;
    const json = await sendFormData( ep, serverData );
    if( json.errors == 'none') {
        //blockID, blockedEmail
        return true;
    } else {
        console.log( json );
        return false;
    }
}
function writeBlockedEmails(data) {
    //blockID, blockedEmail
    var elem = document.createElement('span');
    elem.textContent = data.blockedEmail;
    elem.classList.add("blocked")
    elem.dataset.id = data.blockID;
    var button = document.createElement('button');
    button.classList.add('openModalBtn')
    button.textContent = "X";
    document.querySelector('#items-container').appendChild(elem);
    document.querySelector('#items-container').appendChild(button);
}
function deleteBlockedEmailElem( blockID ) {
    var spans = document.querySelectorAll('.blocked');
    for( var i=0; i<spans.length; i++ ) {
        if( spans[i].dataset.id == blockID ) {
            //del the button first
            var button = spans[i].nextElementSibling;
            button.remove();
            spans[i].remove();
        }
    }
}

async function toggleOutOfOffice( flag ) {
    console.log("trying to toggle out of office");
    var serverData = new Object();
    serverData.command = ( flag ) ? "set-out-of-office": "unset-out-of-office";
    const json = await sendFormData( ep, serverData );
    if( json.errors == 'none') {
        console.log( json )
        if( flag ) {
            document.querySelector('.sliderX #out-of-office').classList.add('selected');
        } 
        else {
            document.querySelector('.sliderX #out-of-office').classList.remove('selected');
        }
        
    } 
    else {
        showSnackBar("could not toggle out of office, see console", 4 );
        console.log( json );
    } 
}
async function getOutOfOffice() {
    var serverData = new Object();
    serverData.command = "get-out-of-office";
    const json = await sendFormData( ep, serverData );
    if( json.errors == 'none') {
        //groupID
        return json.data;
    } else {
        console.log( json );
    }
}
async function updateOutOfOffice() {
    var serverData = new Object();
    serverData.command = "update-out-of-office";
    serverData.expires = `${document.querySelector('#ooo_expiry_date').value} ${document.querySelector('#ooo_expiry_time').value}`
    serverData.message = nicEditors.findEditor('area52').getContent(); 

    const json = await sendFormData( ep, serverData );
    if( json.errors == 'none') {
        showSnackBar("Updated", 3);
    } else {
        console.log( json );
    }
}

async function toggleCustomFooter( flag ) {
    console.log("trying to toggle custom footer");

    var serverData = new Object();
    serverData.command = ( flag ) ? "set-custom-footer": "unset-custom-footer";
    const json = await sendFormData( ep, serverData );
    if( json.errors == 'none') {
        console.log( json )
        if( flag ) {
            document.querySelector('.sliderX #custom-footer').classList.add('selected');
        } 
        else {
            document.querySelector('.sliderX #custom-footer').classList.remove('selected');
        }
        
    } 
    else {
        showSnackBar("could not toggle custom footer, see console", 4 );
        console.log( json );
    } 
}
async function createCustomFooter() {
    var serverData = new Object();
    serverData.command = "create-custom-footer";
    serverData.footerContent = nicEditors.findEditor('area51').getContent(); 
    const json = await sendFormData( ep, serverData );
    if( json.errors == 'none') {
        if( debugging ) console.log("footer created");
        showSnackBar("Footer created", 3 );
    } else {
        console.log( json );
    }    
}
async function getCustomFooter() {
    var serverData = new Object();
    serverData.command = "get-custom-footer";
    const json = await sendFormData( ep, serverData );
    if( json.errors == 'none') {
        return json.data;
    } else {
        console.log( json );
    }
}
async function updateCustomFooter() {
    var serverData = new Object();
    serverData.command = "update-custom-footer";
    serverData.footer = nicEditors.findEditor('area51').getContent(); 

    const json = await sendFormData( ep, serverData );
    if( json.errors == 'none') {
        showSnackBar("Updated", 3);
    } else {
        console.log( json );
    }
}

async function getSharePref() {
    var serverData = new Object();
    serverData.command = "get-share";
    const json = await sendFormData( ep, serverData );
    if( json.errors == 'none') {
        //groupID
        return json.data[0]['groupID'];
    } else {
        console.log( json );
    }
}
async function setSharePref(groupID) {
    var serverData = new Object();
    serverData.command = "set-share";
    serverData.groupID = groupID;
    console.log( "sending data ", serverData );
    const json = await sendFormData( ep, serverData );
    if( json.errors == 'none') {
       showSnackBar("Updated", 3);
    } else {
        console.log( json );
        showSnackBar(json.errors, 3);
    }
}