<?php
	//nb do not include "header.php"

	include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
?>

<!-- nb need the following body HTML tag here because it is in navBar.php, not incl here  -->
<body>
<!-- nb min-height: 100vh; is nec to get fill vertically, and not conflict with html and body CSS
	which were created using height: auto and min-height: 100% on <html> and <body> to support modal behavior and infinite scroll—especially on Samsung devices-->
<div id="main" style="display: grid; min-height: 100vh; grid-template-rows: auto auto 1fr">

	<div class="colour1 textcolour5 arrowNavElement" style="padding: 15px; font-size:4vw; max-height: 100px;width: 100%;text-align: center" >Brainbox
	</div> 

	<div class="centre colour4 textcolour5" style="padding: 15px; font-size:3vw; max-height: 100px;width: 100%;text-align: center"  >
		Collect. Connect. Control.
	</div>

	<div class="bb-large colour6">
		<form>
			<!-- nb 
			<form> causes the page to reload on clicking sign-in-btn or 'enter' key => can't see why at present 
			-->
			<input id="username" type="text" class="BBpassword centre arrowNavElement navInitElem"  placeholder="BrainBox user name" autocomplete="off" /> 

			<input id="password-input" type="password" class="BBpassword centre arrowNavElement"  placeholder="password" autocomplete="off" />

		</form>

		<button id="sign-in-btn" style="width:90%; max-width:600px;font-size:x-large;" class="centre bb-btn colour2 textcolour5 arrowNavElement" >Sign in</button>

		<button id="toggle-password-btn" class="centre arrowNavElement" >Show password</button>

		<!-- toggle caps lock warning -->
		<div id="caps-lock-warning" style="width:90%; max-width:600px;font-size:x-large;" class="centre" ></div>
		
		<div id="snackbar"></div>

	</div>

	<!-- spinner -->
	<div id="spinner-container" ></div>

<!-- end of grid wrapper for whole ui -->
</div> 

<script src="auth.js"></script>

</body>
</html>

