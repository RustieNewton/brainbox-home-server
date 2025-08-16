<?php 
/*
	* 2nd UI page for first time setup
	* no nav bar and no header
	ADMIN_PASSWORD is a constant, is it in brainbox.ini
*/

include $_SERVER["DOCUMENT_ROOT"] . '/htmlHeader.php';
include $_SERVER["DOCUMENT_ROOT"] . '/config.php';

?>

<div class="w3-center colour1 textcolour5" style=height:100%>

	<div id="brain-icon" >
		<i class="fas fa-brain"></i>
	</div>
	<div class="w3-center w3-xlarge"  >
		<p>The BrainBox server has an administrator.  As the owner <strong>you</strong> are the administrator.</p>
		<p>You can create new user accounts, reset their passwords and delete them.</p> 
		<p>Write down the administrator password.  </p>
		<p><strong><?= ADMIN_PASSWORD ?></strong></p>
	 	<p><button onclick="window.print();return false;">Print the password</button></p>
		<p>Save it somewhere safe, but not next to your server.  </p>

		<p><a class="w3-btn colour2 textcolour3" href="/setUp-3.php">Next</a></p>
	</div>

</div>



