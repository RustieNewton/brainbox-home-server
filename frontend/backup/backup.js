

//backup.js
window.addEventListener('DOMContentLoaded', async function() {
    //enable or disable file backups UI
    if( document.location.href.match(/toggleFileBackup/)) {
        //fetch any existing data from sync.sync for this user
        var obj = new Object();
        obj.command = "get-sync-data";
        const json = await sendFormData( ep, obj );
        console.log(json)
        if( json.errors == 'none' ) {
            //populate firstrun and interval-seconds divs
            document.querySelector('#date').value = json.data[0].firstrun.substr(0,10);
            document.querySelector('#time').value = json.data[0].firstrun.substr(11,5); // nb only hr:mm
            var hrs = json.data[0].intervalSeconds / 3600;
            document.querySelector('#interval-seconds').value = hrs;
            //show disable button (in case we have just changed our minds)
            document.querySelector('#disable-sync').classList.remove('hidden')
            //show change button
            document.querySelector('#update-sync').classList.remove('hidden')
        }
        else if ( json.errors == 'not enabled' ) {
            // hide disable button
            //document.querySelector('#disable-sync').classList.add('hidden')
            //show enable button
            //document.querySelector('#enable-sync').classList.remove('hidden')
            //show some useful help info
            //document.querySelector('#welcome-message').textContent = "You have not enabled file sync yet"
        } 
        else {
            //unspec err 
            console.log( json.errors );
            showSnackBar( "Some kind of error", 3 );
        }
    }
    console.log('page has loaded')
});

document.addEventListener( 'click', async e =>{
    //enable sync
    if( e.target.id == 'enable-sync') {
        //validate
        if( !document.querySelector('#date').value ) {
            document.querySelector('#date').style.border="2px solid red"
            showSnackBar("you must enter a day for first sync run", 3);
            return;
        }
        if( !document.querySelector('#time').value ) {
            document.querySelector('#time').style.border="2px solid red"
            showSnackBar("you must enter a time for first sync run", 3);
            return;
        }
        // toggle buttons
        document.querySelector('#disable-sync').classList.add('hidden')
        document.querySelector('#enable-sync').classList.remove('hidden')
        //send some data
        var obj = new Object();
        obj.command = "enable-sync";
        var date = document.querySelector('#date').value;
        var time = document.querySelector('#time').value;
        obj.firstrun = `${date} ${time}:00`;
        obj.intervalSeconds = document.querySelector('#interval-seconds').value * 3600;
        console.debug( "sending this data", obj );

        const json = await sendFormData( ep, obj );
        if( json.errors == 'none' ) {
            document.querySelector('#welcome-message').textContent = "You have enabled file sync";
            //hide enable button
            document.querySelector('#enable-sync').classList.add('hidden')
            document.querySelector('#disable-sync').classList.remove('hidden')

        } else {
            //unspec err 
            console.log( json.errors );
            showSnackBar( "Some kind of error", 3 );
        }
    }
    //disable sync
    if( e.target.id == 'disable-sync') {
        //send some data
        var obj = new Object();
        obj.command = "disable-sync";
        const json = await sendFormData( ep, obj );
        if( json.errors == 'none' ) {
            document.querySelector('#welcome-message').textContent = "You have disabled file sync";
            //toggle buttons
            document.querySelector('#disable-sync').classList.add('hidden')
            document.querySelector('#enable-sync').classList.remove('hidden')
        } else {
            //unspec err 
            console.log( json.errors );
            showSnackBar( "Some kind of error", 3 );
        }
    }
    //update sync
    if( e.target.id == 'update-sync') {
        //send some data
        var obj = new Object();
        obj.command = "update-sync";
        var date = document.querySelector('#date').value;
        var time = document.querySelector('#time').value;
        obj.firstrun = `${date} ${time}:00`;
        obj.intervalSeconds = document.querySelector('#interval-seconds').value * 3600;
        console.debug( "sending this data", obj );
        const json = await sendFormData( ep, obj );
        if( json.errors == 'none' ) {
            showSnackBar("sync details updated", 3);
        } else {
            //unspec err 
            console.log( json.errors );
            showSnackBar( "Some kind of error", 3 );
        }
    }
    //clicking on/off slider container
	if( e.target.classList.contains("outer") ) {
        //toggle the slideX div class, it is first and only child
        if( e.target.firstElementChild.classList.contains('selected') ) {
            e.target.firstElementChild.classList.remove('selected')
        } else {
            e.target.firstElementChild.classList.add('selected')
        }
    }
    //clicking the on/off slider button itself
	if( e.target.classList.contains("sliderX") ) {

        if( e.target.classList.contains('selected') ) {
            e.target.classList.remove('selected')
        } else {
            e.target.classList.add('selected')
        }
    }  

});
