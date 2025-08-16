<?php 
/*
	* to delete an existing user
	* nb only administrator has auth
	* nb have to manually delete groupName where groupName = deleted serverUser

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER['DOCUMENT_ROOT'] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
include $webUIRoot. $libPath . "dbFunctions.php";

######################################################
# print an input form
######################################################
//if user is administrator print all users into an option list except admin itself
//if not administrator, bail out

if( strtolower( $_SESSION['serverUser'] ) != 'administrator' ):
	include $webUIRoot . $includePath . "report.php";
	$report = "
	<h3>You must be signed in as Administrator to create a new account.</h3>
	<a href=\"/auth/signOut.php\" class=\"w3-btn colour2 textcolour5\">Sign in as administrator</a>";
	exit;
endif;

$userList = "<option value=0 selected>Choose</option>";
$sql = "SELECT serveruserID,serverUser FROM pwd.users WHERE serverUser !='administrator'";
$users = getArrayFromDb($sql);
# user is administrator, show all users save self
foreach ( $users as $user ) {
	$userList .= "<option value=\"{$user['serveruserID']}\">{$user['serverUser']}</option>";
}

//print the results
?>
<section>
	<div class="titleHeader">
		<i class="fa fa-user"></i> Delete a user
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Return to users</a>
	</div>

	<div id="main" class="bb-container" >

		<h3>Select a user to delete</h3>
			<select id="serveruser-id" class="bb-select" autocomplete="off" >
				<?= $userList ?>
			</select>			
		<button id="delete-user" class="bb-btn block colour4 textcolour5" >Delete</button>

	</div>
	
	<div id="snackbar" ></div>

</section>

<script src="common.js"></script>
<script src="delete.js"></script>
<?php 
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
