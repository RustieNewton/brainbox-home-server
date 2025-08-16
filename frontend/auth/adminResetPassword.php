<?php
/*
	* at present a simple password is set by admin, and 
	the user db is flagged with admin set password, 
	validate script will prompt for new password
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";
include $webUIRoot . $libPath . "dbFunctions.php";

#bail if not admin
if( strtolower( $_SESSION['serverUser'] ) != 'administrator' ):
	include $webUIRoot . $includePath . "report.php";
	$report = "
	<h3>You must be signed in as Administrator to create a new account.</h3>
	<a href=\"/auth/signIn.php\" class=\"w3-btn colour2 textcolour5\">Sign in as administrator</a>";
	exit;
endif;

$connection = connectToDb();
//generate html option list of users excluding administrator, we don't want the admin setting a simple password! they can change from elsewhere 
$userList = "<option value=0 selected >Choose</option>";
$sql = "SELECT `serveruserID`,`serverUser` FROM `pwd`.`users` WHERE `serverUser` != 'administrator' ";
$users = getArrayFromDb($sql);
foreach( $users as $user ) {	
	$userList .= "<option value=\"{$user['serveruserID']}\">{$user['serverUser']}</option>";
}

?>

<div id="main" class="inputForm">

	<legend>Select a user</legend>
	<select id="serveruser-id" class="bb-select">
	    <?= $userList ?>
    </select>

	<legend>New brainbox password</legend>
	<span class="w3-small">Note: reset the password to something simple ie 'password' or 'brainbox'</span>
	<input  id="user-password" class="bb-input" type="text" placeholder="type new password here"  />

	<button id="reset-password-btn" class="bb-btn block colour2 textcolour5" >Change</button>

	<!-- caps lock warning -->
	<div id="caps-lock-warning"></div>
	
	<!-- snackbar -->
    <div id="snackbar"></div>

</div>

<script src="auth.js"></script>

<?php
    include $_SERVER['DOCUMENT_ROOT'] ."/footer.php";
?>
