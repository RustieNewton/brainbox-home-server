<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

$usersOnly = "";
$adminOnly = "";
if($_SESSION['serverUser'] == "Administrator") {
	$adminOnly = "
	<div class=\"nav-box\"> <a href=\"add.php\" ><h3>Add user</h3><i class=\"fa fa-user-plus\"></i> <p>Add new user</p></a></div>
	<div class=\"nav-box\"> <a href=\"delete.php\" ><h3>Delete user</h3><i class=\"fa fa-user-times\"></i> <p>Delete user</p></a></div>
	<div class=\"nav-box\"> <a href=\"/auth/adminResetPassword.php\" ><h3>Reset user password</h3><i class=\"fa fa-key\"></i> <p>Reset user password</p></a></div>
	<div class=\"nav-box\"> <a href=\"logs.php\" ><h3>Logs</h3><i class=\"fa fa-file-o\"></i></a></div>";

} else {
	$usersOnly = "
	<div class=\"nav-box\"> <a href=\"changeUsernames.php\" ><h3>Change username</h3><i class=\"fa fa-comment-o fa-fw\"></i></a></div>
	<div class=\"nav-box\"> <a href=\"userInfo.php\" ><h3>My details</h3><i class=\"fa fa-info-circle\"></i></a></div>";
}
# some boxes are for admin and regular users
$allUsers = "
	<div class=\"nav-box\"> <a href=\"/auth/userResetPassword.php\" ><h3>Change password</h3><i class=\"fa fa-key fa-fw\"></i></a></div>
	<div class=\"nav-box\"> <a href=\"/auth/recoveryPhraseChange.php\" ><h3>Change recovery phrase</h3><i class=\"fa fa-key fa-fw\"></i></a></div>
	<div class=\"nav-box\"> <a href=\"/auth/recoverySetup.php\" ><h3>Set up password recovery</h3><i class=\"fa fa-key fa-fw\"></i></a></div>
";
$recoverPasswordBox = "";
if( !$_SESSION ) {
	$recoverPasswordBox = "	
	<div class=\"nav-box\"> <a href=\"/auth/recoverPassword.php\" ><h3>Recover password</h3><i class=\"fa fa-key fa-fw\"></i></a></div>";
}
?>
<section class="landing">

	<div class="titleHeader">
		<i class="fa fa-users" ></i> Manage users
	</div>

	<div class="nav-boxes" >
		<?= $recoverPasswordBox ?>
		<!-- section for actions only admin can use -->
	   	<?= $adminOnly ?>
		<!-- nb some of these redirect to auth dir -->
		<!-- action which admin and regular users need -->
	   	<?= $allUsers ?>
	   	<!-- admin cannot change usernme or get user info -->
	   	<?= $usersOnly ?>
	</div>

</section>

<?php 
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
