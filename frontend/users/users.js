
window.addEventListener('load', async e => {
    console.debug('the document has loaded, running some stuff');
    document.title = "Users";
    //get data for signed in user
    const res = await fetch( `${epUrl}?command=get-user-by-id` );
    if( res.ok ) {
        const json = await res.json()
        if( json.errors == 'none' ) {
            console.debug('got an ok from server');
            console.debug( json.data[0] );
            //save the data to global var
            serveruserID = json.data[0].serveruserID;
            //inject name to the form
            document.querySelector('#serverUser').value = json.data[0].serverUser;
            document.querySelector('#familiarName').value = json.data[0].familiarName;
        } 
        else {
           console.debug("some kind of error", json );
        }
    } 
    else {
        console.debug(json);
    }
});

document.addEventListener('click', async e => {
    // if( e.target.id == 'delete-user') {
    //     //validate
    //     if( isInvalidInput( document.querySelector('#serveruser-id') ) ) return;

    //     var obj = new Object();
    //     obj.command = "delete-user";
    //     obj.serveruserID = document.querySelector('#serveruser-id').value;
    //     const json = await sendFormData( epUrl, obj );
    //     if( json.errors == 'none') {
    //         console.log("user deleted");
    //         showFinish("User deleted, you are at peace. Well done.");
    //     } else {
    //         console.log(json.errors)
    //         showSnackBar("Error", 3 )
    //     }
    // }
    //update username and fam name
    if( e.target.id == 'send' ) {

        var serverUser = document.querySelector('#serverUser').value
        var familiarName = document.querySelector('#familiarName').value
        //TODO test for special char, reject if found
        var url = `${epUrl}?command=update-user&serveruserID=${serveruserID}&serverUser=${serverUser}&familiarName=${familiarName}`;
        console.debug('pinging this endpoint', url );
        const res = await fetch( url );
        if( res.ok ) {
            const json = await res.json();
            if( json.errors == 'none') {
                //showSnackBar("Names updated, have a nice day", 3 );
                showFinish("You are truly amazing");
            }
        }
    }
});
