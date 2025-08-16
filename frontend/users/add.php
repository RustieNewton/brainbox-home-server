<?php
/*
	* add new user to homeserver
	* TODO tmp  todo add lines to /etc/smb.conf
	https://download.samba.org/pub/rsync/rsyncd.conf.html eg chroot /./path/to/dir ..

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

//if not administrator, bail out. The url can be typed in, so this page can be reached
if( strtolower( $_SESSION['serverUser'] ) != 'administrator'):
	include $webUIRoot . $includePath . "report.php";
	$report = "
	<h3>You must be signed in as Administrator to create a new account.</h3>
	<a href=\"/signOut.php\" class=\"bb-btn colour2 textcolour5\">Sign in as administrator</a>";
	exit;
endif;

?>
<section>
	<div class="titleHeader" >
		<i class="fa user-circle-o"></i> Add a new Brainbox user
	</div>

	<div class="subTitleHeader" >
		<a href="index.php" >Return to users</a>
	</div>

	<div id="main" class="inputForm" >

		<!-- TODO put style in css  -->
		<!-- nb autocomplete=new-password is handling is set out here 
			https://developer.mozilla.org/en-US/docs/Web/Security/Securing_your_site/Turning_off_form_autocompletion -->

		<legend>Sign-in name:</legend>
		<input id="server-user"  class="bb-input block" type="text" placeholder="for example Rupert Bear" autocomplete="off" /> 
		<p style="font-size:small">It can be a first name, 2 names or a nickname</p>
		<p style="font-size:small">Note: no symbols please, they will be BANISHED</p>
		<hr>
		<legend>New password:</legend>
		<input id="server-password" class="bb-input block" type="text"  placeholder="eg password" autocomplete="off" />
		<p style="font-size:small">Note: Use a simple password ie 'password'</p>
		<p style="font-size:small">The new user will be prompted to created a secure password or phrase when they first log in.</p>
			

		<button id="add-user" class="bb-btn block colour2 textcolour5" >Add</button>
		
	</div>

	<div id="snackbar" ></div></section>
</section>

<script src="common.js" ></script>
<script src="add.js" ></script>

<?php
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
