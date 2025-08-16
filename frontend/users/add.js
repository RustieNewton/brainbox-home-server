document.addEventListener('click', async e => {
    if( e.target.id == 'add-user') {
        //validate
        if( isInvalidInput( document.querySelector('#server-user') ) ) return;
        if( isInvalidInput( document.querySelector('#server-password') ) ) return;
        
        console.log("you want to add a user");
        var obj = new Object();
        obj.command = "add-user";
        obj.serverUser = document.querySelector('#server-user').value;
        obj.password = document.querySelector('#server-password').value;
        console.log("sending some data ", obj )
        const json = await sendFormData( epUrl, obj );
        if( json.errors == 'none') {
            console.log("user added");
            showFinish("User added - you are truly magnificent");
        } else {
            console.log(json.errors)
            showSnackBar( json.errors, 3 )
        }
    }

});
