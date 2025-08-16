/*
    auth.js
*/

const authEP = "ep.php";
document.addEventListener('click', async e => {
    //btn is inside a form elem, no I moved it outside 27 feb 2025
    //this is not nec any more, it caused a lot of heartache
    e.preventDefault; 

    if( e.target.id == 'toggle-password-btn') { 
        togglePasswordViz(e);
    }
	if( e.target.id == 'change-admin-password') {

        //validate data
        if( isInvalidInput( document.querySelector('#server-user') ) ) return;
        if( isInvalidInput( document.querySelector('#old-password') ) ) return;
        if( isInvalidInput( document.querySelector('#new-password') ) ) return;

		var serverData = new Object();
		serverData.command = "change-admin-password";
		serverData.serverUser = document.querySelector('#server-user').value;
		serverData.oldPassword = document.querySelector('#old-password').value;
        serverData.newPassword = document.querySelector('#new-password').value;
        console.log("sending this data ", serverData );
		const json = await sendFormData( authEP, serverData );
		if( json.errors == 'none') {
			showUserFinish("Adminstrator password has been replace with your password")
        } 
        else {
			console.log(json)
			showSnackBar( `Something went wrong, ${json.errors}`, 3 )
		}
    }
    if( e.target.id == 'reset-password-btn') { 
        if( document.querySelector('#serveruser-id').value  ==0) { //nb string 0 in select list
            document.querySelector('#serveruser-id').style.border = "3px solid red";
            showSnackBar("Please select a user", 3 );
            return;
        }
        if( !document.querySelector('#user-password').value ) {
            document.querySelector('#user-password').style.border = "3px solid red";
            document.querySelector('#user-password').placeholder = "PLEASE ENTER A PASSWORD";
            return;
        }
        var obj = new Object();
        obj.command = "admin-reset-user-password";
        obj.password = document.querySelector('#user-password').value;
        obj.serveruserID = document.querySelector('#serveruser-id').value;
        const json = await sendFormData( authEP, obj );
        if( json.errors == 'none' ) {
            document.querySelector('#main').innerHTML = showAdminFinish();
        }
    }
    if( e.target.id == "sign-in-btn" ) {
 
        //validate
        if( isInvalidInput( document.querySelector('#username') ) ) return; //hs.js
        if( isInvalidInput( document.querySelector('#password-input') ) ) return;
    
        //show a spinner while we wait patiently for Brainbox to verify our lovely selves
        startSpinner( document.querySelector('#spinner-container'), "Checking..."); //hs.js

        var serverData = new Object();
        serverData.command = "sign-in";
        serverData.username = document.querySelector('#username').value;
        serverData.password = document.querySelector('#password-input').value;
        console.log("sending this data ", serverData );
        const json = await sendFormData( authEP, serverData); 
        console.log("recd this data from server ", json.errors );
        if(json.errors == "using admin password") {
            window.location.href ="/auth/password-warning.php";
        } 
        else if (json.errors=="cannot fetch user data") {
            stopSpinner( document.querySelector('#spinner-container') );
            document.querySelector('#main').innerHTML = cannotGetUserData();
        }
        else if (json.errors=="max attempts") {
            //you are locked out
            stopSpinner( document.querySelector('#spinner-container') );
            document.querySelector('#main').innerHTML = maxAttempts();
        } 
        else if ( json.errors == "cannot sign in") {
            //error, offer nav to try again
            stopSpinner( document.querySelector('#spinner-container') );
            document.querySelector('#main').innerHTML = cannotSignIn(json.attempts);
        } 
        else if (json.errors == "none" ) {
            //success, redirect to index
            window.location.href = "/index.php";
        }
        else {
            console.log("weird result");
            console.error(json.errors);
        }
    }
});

//flag for first starting to type
document.addEventListener("keydown", e => {
    
    checkCapsLock(e); //hs.js

});
//admin has reset user password
function showAdminFinish() {
	return `
	<div class="centre" >
		<h2>User password was reset</h2>
		
        <button class="bb-btn colour1 textcolour5 centre" onclick="window.location.pathname='index.php'" >Finish?</button>
        <button class="bb-btn colour2 textcolour5 centre" onclick="window.location.pathname='/users'">Users</button>
        <button class="bb-btn colour4 textcolour5 centre" onclick="window.location.reload()" >Again?</button>
        
	</div>`;
}
//failed on max attempts
function maxAttempts() {
return `
<div class="signInMessages centre" >
    <p>You have had 5 tries, you have no more chances left.</p>
    <p>YOU ARE LOCKED OUT</p>.
    <p>Contact your Brainbox administator. </p>
    <p>If you <em>are</em> the administrator contact Datakey.io <a href="https://datakey.io">here</a></p>
</div>`;
}
function cannotSignIn(attempts) {
return `
<div class="signInMessages centre" >
    <h3 class="textcolour4" >Your username or password are incorrect.</h3> 
    <p>You have had ${attempts} attempts.</p>
    <p>You have a maximum of 5 attempts before you are locked out.</p>
    <p>Please try again.</p>		
    <p><a href="/auth/signIn.php" class="bb-btn colour2 textcolour5">Sign in</a></p>
</div>`;
}
function cannotGetUserData() {
return `
<div  class="signInMessages centre" >
    <p>I'm sorry, I couldn't fetch your details from the server.</p>
    <p>Please contact the owner of this BrainBox (the administrator).</p> 
    <p>If you <strong>are</strong> the administrator, you have a problem .....</p>
</div>`;
}
//using admin set password
function showPasswordChange() {
return `
<div class="signInMessages centre" >
    <p>You are using an administrator-set password.</p>
    <p>You need to set your own password.</p>
    <p><a href="/users/userEditPassword.php" >
    <button class="bb-btn colour2 textcolour5" >Go</button></a></p>
</div>`;
}
//success changed admin password
function showUserFinish(message) {
	document.querySelector('#main').innerHTML = 
	`<div class="finish">
        <h2 style="text-align:center" >Success</h2>
        <div style="text-align:center" >
            <p>${message}</p>
            <p>Keep your password safe</p>
            <p>The Administrator can reset your password if you lose it</p>
            <p>Here ar some useful instructions on password security <a href="help/security.php">Link</a></p>
            <p>Life is good, and you are a beautiful person</p>
            <a href="/index.php" ><button class="bb-btn colour4 textcolour5 centre" >Finish</button></a>
        </div>
	</div>`;
}