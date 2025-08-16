<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<section class="titleHeader">
		<i class="fa fa-key"></i> Change your password recovery phrase
	</section>

	<section class="subTitleHeader">
		<a href="/users/index.php" >Go back</a>
	</section>

	<main id="main" class="inputForm" >

    <h3>Use this if you want to change your recovery question and your secret answer</h3>
    <p>You don't have to be signed in to do this</p>
        
		<legend>Brainbox username</legend>
		<input id="server-user" class="bb-input" type="text" autocomplete="off" />

		<legend>New recovery question</legend>
		<input id="recovery-question"  class="bb-input" type="text" autocomplete="off" />

		<legend>Your secret answer</legend>
		<input id="recovery-answer"  class="bb-input" type="text" autocomplete="off" />

		<legend>Brainbox password</legend>
		<input id="password" class="bb-input" type="password" />

		<button id="submit-btn" type="submit" class="bb-btn block colour2 textcolour5" >Save</button>

		<!-- snackbar -->
    <div id="snackbar"></div>

	</main>
</section>

<script>
document.querySelector('#submit-btn').addEventListener('click', async function() {

	//validate
	if( !document.querySelector('#server-user').value ) {
		showSnackBar("Please provide your Brainbox server-user", 3);
		document.querySelector('#server-user').style.border = "3px solid red";
		return;
	}
	if( !document.querySelector('#password').value ) {
		showSnackBar("Please enter Brainbox password", 3);
		document.querySelector('#password').style.border = "3px solid red";
		return;
	}
	if( !document.querySelector('#recovery-question').value ) {
		showSnackBar("Please enter a recovery question", 3);
		document.querySelector('#recovery-question').style.border = "3px solid red";
		return;
	}
	if( !document.querySelector('#recovery-answer').value ) {
		showSnackBar("Please enter a recovery answer", 3);
		document.querySelector('#recovery-answer').style.border = "3px solid red";
		return;
	}

	//send data
	var obj = new Object();
	obj.command = "change-recovery-phrase";
	obj.serverUser = document.querySelector('#server-user').value;
	obj.password = document.querySelector('#password').value;
	obj.question = document.querySelector('#recovery-question').value;
	obj.answer = document.querySelector('#recovery-answer').value;
	const ep = "ep.php";
	console.log("sending this data", obj, ep );
	const json = await sendFormData( ep, obj );
	//handle reply
	if( json.errors == 'none' ) {
		showFinish();
	} 
	else {
		showSnackBar("Error changing phrase", 3)
		console.error(json.errors);
	}
});

function showFinish() {
	document.querySelector('#main').innerHTML = `<h2>Recovery phrase changed</h2>`
}
</script>

<?php
include $_SERVER['DOCUMENT_ROOT'] ."/footer.php";
?>
