const ep = "ep.php"

document.querySelector('#get-question-btn').addEventListener('click', async function() {
	//validate
	if( document.querySelector('#server-user').value == '') {
		showSnackBar("Please give your Brainbox username", 3);
		document.querySelector('#server-user').style.border = "3px solid red";
		return;
	}

	//get data
	var obj = new Object();
	obj.command = "get-question";
	obj.serverUser = document.querySelector('#server-user').value;
	console.log("sending this data", obj, ep );
	const json = await sendFormData( ep, obj );
	console.info( "got an answer ", json );
	//handle reply
	if( json.errors == 'none' ) {
		//if no question has been set the reply will be json.data = "none"
		if( json.data == "none") {
			//no question has been set, we should FORCE  a question to be set when setting a password
			document.querySelector('#question-element').textContent = "no question has been set, you are in deep trouble";
		} else {
			// write the question to elem
			document.querySelector('#question-element').textContent = json.data;
		}
		// hide question section
		document.querySelector('#question-section').classList.add("hidden");
		// show the answer section
		document.querySelector('#answer-section').classList.remove("hidden");
	} else {
		showSnackBar( json.errors, 3);
		console.error(json.errors);
	}
});

document.querySelector('#recover-password-btn').addEventListener('click', async function() {
	//validate
	if( !document.querySelector('#recovery-answer').value  ) {
		showSnackBar("Please enter your recovery answer", 3);
		document.querySelector('#recovery-answer').style.border = "3px solid red";
		return;
	}

	//get data
	var obj = new Object();
	obj.command = "recover-password";
	obj.serverUser = document.querySelector('#server-user').value; //this is hidden from view, but still there
	obj.phrase = document.querySelector('#recovery-answer').value;
	console.log("sending this data", obj, ep );
	const json = await sendFormData( ep, obj );
	//handle reply
	if( json.errors == 'none' ) {
		showFinish(json.plaintext);
		console.log(json);
	} else {
		showSnackBar( json.errors, 3);
		console.error(json.errors);
	}
});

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