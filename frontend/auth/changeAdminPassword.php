<?php
/*
	*change brainbox password given by admin 
*/
#do not incl header.php , it redirects the user to warning page if they are using admin password! 
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] ."/navBar.php";

?>


<section class="main-content" >

	<div class="titleHeader" >
		<i class="fa fa-key"></i> Change the password given by Administrator
	</div>

	<div class="subTitleHeader" >
		<span><a href="/users/index.php">Users</a></span>
	</div>

	<div id="main" class="inputForm">

		<legend>User name</legend>
		<input id="server-user"  type="text" class="bb-input" placeholder="type user name" />

		<legend>Current password (provided to you)</legend>
		<input id="old-password"  type="password" class="bb-input" placeholder="type default password" />

		<legend>New password</legend>
		<input id="new-password"  type="password" class="bb-input" placeholder="type new password" />
		<p>[a note on secure passwords here]</p>

		<button id="change-admin-password" class="bb-btn colour2 textcolour5" >Change</button>
	</div>

	<!-- snackbar div-->
	<div id="snackbar" ></div>

</section>
<script src="auth.js"></script>
