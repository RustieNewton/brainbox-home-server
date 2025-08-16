document.addEventListener('click', async e => {
    if( e.target.id == 'delete-user') {
        //validate
        if( isInvalidInput( document.querySelector('#serveruser-id') ) ) return;

        var obj = new Object();
        obj.command = "delete-user";
        obj.serveruserID = document.querySelector('#serveruser-id').value;
        const json = await sendFormData( epUrl, obj );
        if( json.errors == 'none') {
            console.log("user deleted");
            showFinish("User deleted, you are at peace. Well done.");
        } else {
            console.log(json.errors)
            showSnackBar("Error", 3 )
        }
    }
});