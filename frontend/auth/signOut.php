<?php

session_start();

//NB don't use header, else infinite loop!
$PATH = '/etc/brainbox/brainbox.ini';
$ini = parse_ini_file($PATH);

require_once $ini['webUIRoot'] . $ini['libPath'] . "logFunctions.php";

$LOG = "./auth.log";

// $sayGoodbye = 0; //TODO set as user level, do you want brainbox to talk to you ?
// $message = "";
// $words = "";
// $familiarName = $_SESSION['serverUser'];
#(isset($_SESSION['familiarName'])) ? $familiarName = $_SESSION['familiarName'] : $familiarName = "brain box user"; 

function wreckSession() {
	session_unset();
	session_destroy();
}

if( isset($_SESSION['serverUserTimeout']) ) {

	/*
	TODO if the user is inside the LAN don't sign out ... but be careful if the device is taken out of the house, 
	amend proveClientsLocation() to this...	 
	the $_SERVER['REMOTE_ADDR'] is the test of inside the home, it will only be a private IP or user fixed public IP if they are
	 calling from inside the home, 2 part test of IP 
		1) the public IP in SESSION or ini, or db 
		2) a private IP range  192  10.0  172  etc see asterisk, rsync, 

	*/
	if($_SESSION['serverUserTimeout'] == 'expired') {

		//expired is set in the header on brainbox pages, and redirects here
		$message = "You have been signed out. <br/>Inactive for {$ini['timeoutMinutes']} minutes.";
		// $sayGoodbye = 1;		
		logIt($LOG, "{$_SESSION['serverUser']} timed out.");
	} 
	//the user can sign in from browser add-on / extension
	elseif(isset($_REQUEST['usingExtension']) && $_REQUEST['usingExtension'] == "yes") {

			header('Content-Type: application/json');
			echo "{
				\"signedIn\": 0
			}";
			wreckSession();
			exit;
	} 
	else {

		//if user logs out, username isset and timeout is not expired
		//$message = "You have signed out. <br/>Goodbye.";
		// $sayGoodbye = 1;
		logIt($LOG, "{$_SESSION['serverUser']} signed out.");
	}

	wreckSession();

} 

// if(isset($_GET['action']) && $_GET['action'] == 'user deleted'):
// 	$message = "<p>{$_POST['serverUser']} was deleted.  There is no way back. The message is from Douglas Adams.</p>";
// 	$sayGoodbye = 1;
// 	writeToSystemLog("{$_POST['serverUser']} user DELETED.");
// 	wreckSession();
// endif;

include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";

?> 


<!--Since you're already using height: auto and min-height: 100% on <html> and <body> to support modal behavior and infinite scroll—especially on Samsung devices—we'll adapt your layout without breaking that - chatgpt  -->
<section class="top-section bb-center" style="display: grid; min-height: 100vh; grid-template-rows: auto auto 1fr;">
	<section class="textcolour2" style="font-size:10vw; padding-top:100px" >
		Brainbox
	</section> 
	<div>
	<!-- styling in js below -->
	<button id="sign-in-btn" class="bb-btn colour2 textcolour5" >Sign in</button>
	</div>
	<div>
	<button id="use-without-btn" class="bb-btn colour4 textcolour5" >Use without sign in</button>
	</div>
</section>

<script src="signOut.js" ></script>

</body>
</html>


