<?php
/*
	used when?
		1 to change an admin set password (either on first creation or after lock out)
		2 user wants to change their password
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<section class="titleHeader ">
		<i class="fa fa-list"></i> Change server password
	</section>

	<section class="subTitleHeader">
		<a href="/users/index.php" >Go back</a>
	</section>

	<main id="main" class="inputForm" >
		<!-- signed out warning -->
		<div id="warning-container"></div>
		<h2>WARNING - make sure no-one is looking over your shoulder </h2>

		<legend>Old password</legend>
		<input class="bb-input" type="text" id="old-password" placeholder="your current password here" />

		<legend>New password</legend>
		<input class="bb-input" type="text" id="new-password" placeholder="new password here" />

		<button id="submit-new-password-btn" type="submit" class="bb-btn block colour2 textcolour5" >Change</button>

		<!-- sign in modal -->
		<div id="signin-container"></div>

	</main>

    <div id="snackbar"></div>

</section>

<script>
document.querySelector('#submit-new-password-btn').addEventListener('click', async function() {
	//validate
	if( !document.querySelector('#new-password').value ) {
		showSnackBar("Please provide a new password", 3);
		document.querySelector('#new-password').style.border = "3px solid red";
		return;
	}
	if( !document.querySelector('#old-password').value ) {
		showSnackBar("Please enter your current password", 3);
		document.querySelector('#old-password').style.border = "3px solid red";
		return;
	}
	//get data
	var obj = new Object();
	obj.command = "user-reset-password";
	obj.newPassword = document.querySelector('#new-password').value;
	obj.oldPassword = document.querySelector('#old-password').value;
	//send it
	const ep = "ep.php"
	console.log("sending this data", obj, ep );
	const json = await sendFormData( ep, obj );
	//handle reply
	if( json.errors == 'none' ) {
		showFinish();
		console.log(json)
	} else {
		showSnackBar("Incorrect password", 3)
		console.error(json.errors)
	}
})
function showFinish() {
	document.querySelector('#main').innerHTML = `<h2>Password changed</h2>`
}
</script>

<?php
include $_SERVER['DOCUMENT_ROOT'] ."/footer.php";
?>
