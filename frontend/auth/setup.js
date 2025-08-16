//set flag to try and ensure the punter has printed their phrase first


// on load
window.addEventListener( 'load', async () => {
	//are we signed in?
	console.info("running initDevice()");
	await initDevice(); // hs.js
	//serverObj created above
	if( serverObj.signedIn ) {
	  //do some basic setup for UI
	  console.info("you are signed in, running initApp()");
	  await initApp();
	} 
	else {
	  showSnackBar("You are signed out",3);
	  console.info("you are signed out");
	  displaySignedOut(); // in hs.js
	}
});

//print listener - mostly for learning
// window.addEventListener('afterprint', (event) => {
//   console.log('After print');
// });
async function initApp() {
	console.info("running init app function");
	document.title = "Recovery question";
	//show UI
	document.querySelector("#input-container").classList.remove("hidden");
	//add listener
	document.querySelector('#submit-btn').addEventListener('click', submitPhrase );
}
async function submitPhrase () {

	console.info("running submitPhrase");
	//validate
	var ok = validateInputs();
	if (!ok ) return;

	//get data
	var obj = new Object();
	obj.command = "set-recovery-phrase";
	obj.serverUser = document.querySelector('#username').value;
	obj.password = document.querySelector('#bbx-password').value;
	obj.recoveryQuestion = document.querySelector('#recovery-question').value;
	obj.recoveryAnswer = document.querySelector('#recovery-answer').value;

	//send it
	const ep = "ep.php"
	console.log("sending this data", obj, ep );
	const json = await sendFormData( ep, obj );
	//handle reply
	if( json.errors == 'none' ) {
		showFinish("Please keep your answer very secret, do NOT write it down");
	}
	else if ( json.errors == "" ) {
		console.log( json.errors );
	}
	else {
		showSnackBar("Error setting up", 3);
		console.error(json.errors);
	}
}
//this is duplicated in recoverr.js
function showFinish(plaintext){
  document.querySelector('#main').innerHTML =`
  <div class="finished-container">
  <h2>Your password is</h2>
  <h4>${plaintext}</h4>
  <p>Please do NOT write it down. Use the recovery question.</p>
  <p>You cannot do this again in less than 5 minutes. This prevents hacking.</p>
  <a href="/"><button>Finished</button></a>
  <a href="/users/index.php"><button>Users</button></a>
  </div>`
}
function validateInputs() {
		//validate
	if( !document.querySelector('#username').value ) {
		showSnackBar("Please provide your Brainbox username", 3);
		document.querySelector('#username').style.border = "3px solid red";
		return false;
	}
	if( !document.querySelector('#bbx-password').value ) {
		showSnackBar("Please enter a Brainbox password", 3);
		document.querySelector('#bbx-password').style.border = "3px solid red";
		return false;
	}
	if( !document.querySelector('#recovery-answer').value ) {
		showSnackBar("Please provide your recovery answer", 3);
		document.querySelector('#recovery-answer').style.border = "3px solid red";
		return false;
	}
	return true;
}

// function printRecoveryPhrase( ) {
// 	//save the inputs, we are about to destroy the html in order to print!
// 	var username = document.getElementById("username").value;
// 	var phrase = document.getElementById("recovery-phrase").value;

// 	//copy page UI
// 	const originalContents = document.body.innerHTML;

// 	//clear the UI
// 	document.body.innerHTML = '';
// 	//write some simple new html for printing
// 	header = document.createElement('h1')
// 	header.textContent = "Recovery Phrase for your Brainbox password"
// 	document.body.appendChild(header)
// 	nextline = document.createElement('h1')
// 	nextline.textContent = phrase;
// 	document.body.appendChild(nextline)
// 	const a = window.print(); // DOES NOT RETURN ANYTHING USEFUL, it is undefined if printed or cnx

// 	//restore page ui
// 	document.body.innerHTML = originalContents;
// 	document.getElementById("username").value = username;
// 	document.getElementById("recovery-phrase").value = phrase;

// 	phrasePrinted = true;
// }
