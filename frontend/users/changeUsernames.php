<?php
/*
	* display and update user name 
	and familiar name for a user
*/
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";


?>
<div class="main-content" >

	<section class="titleHeader">
		<i class="fa fa-user" ></i> Your names
	</section>

	<section class="subTitleHeader">
		<a href="index.php" >Return to users</a>
	</section>

	<section class="inputForm" id="main" >

		<fieldset>
			<legend>Your current user name</legend>
			<input id="serverUser" type="text" class="bb-input"  />
			<p>To change it, enter a new user name here</p>
		</fieldset>

		<fieldset>
			<legend>When Brainbox talks to you it calls you... </legend>
			<input id="familiarName" type="text" class="bb-input"  />
			<p>To change it, enter a new familiar name here</p>
		</fieldset>

		<button id="send" class="bb-btn colour4 textcolour5" >Update</button>

	</section>

	<!-- snackbar container -->
	<div id="snackbar"></div>

</div>
<script src="common.js"></script>
<script src="users.js"></script>