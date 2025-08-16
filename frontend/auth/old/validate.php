<?php
/*
	* processes UI from login form on signIn.php,
	* script uses hashed passwords in sql db, recovered with password_verify, a php native function
	* creates an encrypted key with users password, sent to db, using Defuse
	* can take input from browser extension
*/

session_start(); //normally in header
//FIXME why not destroy the whole session data arr? why just these 3?
unset($_SESSION['serverUser'], $_SESSION['serverUserTimeout'], $_SESSION['serverUserKey']);

require_once $_SERVER['DOCUMENT_ROOT'] . "/header.php"; //extracted from hsFunctions
require_once $webUIRoot. $libPath . "dbFunctions.php"; //extracted from hsFunctions
require_once $webUIRoot. $libPath . "epFunctions.php";
require_once $webUIRoot . $libPath . "logFunctions.php"; //extracted from hsFunctions
require_once $webUIRoot . $libPath . "defuse/defuse-crypto.phar"; //dependancy of epFunctions

#both fields completed, check for validity
$username = $_POST['username'];
$password = $_POST['password'];

$connection = connectToDb();
if (!$connection) {
	die("Connect failed:\n" . mysqli_error($connection));
	writeToErrorLog("Failed to connect to Brainbox database when attempting to sign in.");
}

#use prepared statement to address db
$data = getUserDataForSignIn($username); //rtns user data or false
if( !$data ):

	//return error to addon, and bail
	if( isset($_POST['usingExtension']) && $_POST['usingExtension'] ==1 ):
		sendReplyToExtension(0); //arg=1 or 0, succ or fail
	endif;

	echo "
	<div  class=\"signInMessages w3-center\" >
	    <p>I'm sorry $username, I couldn't fetch your details from the server.</p>
	    <p>Please contact the owner of this BrainBox (the administrator).</p> 
	    <p>If you <strong>are</strong> the administrator, you have a problem .....</p>
	</div>";

	writeToErrorLog("Failed to fetch credentials for $username when attempting to sign in.");
	mysqli_close($connection);
	exit;
endif;

//no user match
if( $data == "no match" ) {

	//return error to addon, and bail
	if( isset($_POST['usingExtension']) && $_POST['usingExtension'] ==1 ):
		sendReplyToExtension(0);
	endif;

	writeToErrorLog("{$_SERVER['REQUEST_TIME']}: $username could not be found in database when attempting to sign in to {$_SERVER['SERVER_NAME']} @ {$_SERVER['SERVER_ADDR']} from {$_SERVER['REMOTE_HOST']} at {$_SERVER['REMOTE_ADDR']} with {$_SERVER['HTTP_USER_AGENT']}");

	//include styling
	include $webUIRoot. "htmlHeader.php";
	echo "
	<div class=\"signInMessages w3-center\" >
	    <p class=\"w3-xxlarge textcolour4\" >Your username or password are incorrect.<br/> Please try again.</p>
	    <p><a href=\"/signIn.php\" class=\"w3-btn w3-round-large colour2 textcolour5\">Sign in</a></p>
	</div>";

	mysqli_close($connection); //close conx before quitting
	exit;
}

$verify = checkPasswordForSignIn( $password, $data['hash'] );

if( !$verify ):
		//return error to addon, and bail
		if( isset($_POST['usingExtension']) && $_POST['usingExtension'] ==1 ):
			sendReplyToExtension(0);
			exit;
		endif;

		//increment loginFlag by 1
		$maxLogins = 5;
		$data['loginFlag']++;
		$chancesLeft = $maxLogins - $data['loginFlag'];
		($chancesLeft==1) ? $chances = 'chance': $chances ='chances';

		incrementLoginFlag( $data['serveruserID'] );
		//incl css
		include $webUIRoot. "htmlHeader.php";

		// if locked out do this
		if($loginFlag == 5):
			echo "
			<div  class=\"signInMessages\" >
			<p>You have had $loginFlag tries, you have no more chances left.</p>
			<p>YOU ARE LOCKED OUT</p>.
			<p>Contact your Brainbox administator. </p>
			<p>If you <em>are</em> the administrator contact Datakey.io <a href=\"https://datakey.io\">here</a></p></div>";

			//write failure to zsystemLog.txt
			writeToErrorLog("Sign-in fail: LOCK OUT. Username tried was $username  from [domain and ip] with [user agent]");
			exit;

		else:
			//if sign in error but not locked out do this
			echo "
			<div  class=\"signInMessages w3-center\" >
			    <p class=\"w3-xxlarge textcolour4\" >Your username or password are incorrect.</p>
			    <p>You have used $loginFlag of 5 consecutive chances</p>
			    <p>You have $chancesLeft $chances left.</p>
			    <p><a href=\"/signIn.php\" class=\"w3-btn w3-round colour2 textcolour5\">Try again</a></p>
			</div>";
			//write failure to zsystemLog.txt
			writeToErrorLog("Sign-in fail: RETRY SUGGESTED. Chances left: $chancesLeft. Username: $username  from [domain and ip] with [user agent]");
			exit;
		endif;
endif;

//set up user, functions in /lib/php/epFunctions
getUserCryptoKey($password, $data['protectedKey'] ); // void function
resetLoginFlag($data['serveruserID']) ; //void function
establishSessionData($data); //void functions updates SESSION var
setTimeout($ini);

//write success to systemLog.txt
( isset($_SERVER['HTTP_REFERER']) ) ? 
	$referer = $_SERVER['HTTP_REFERER'] : 
	$referer = 'none'; //no server var if called by browser extn
$str = "Sign-in success. 
		User:$username @ {$_SERVER['SERVER_NAME']}, 
		from remote IP: {$_SERVER['REMOTE_ADDR']}, 
		referrer url: $referer with {$_SERVER['HTTP_USER_AGENT']}";
writeToSystemLog($str);

//check if user is using password set by administrator, ie reset password or new user
if($data['adminPassword'] == 1): //'1' is an integer not a string
	echo "
		<div  class=\"signInMessages\" >
			    <p>You are using an administrator-set password.</p>
			    <p>You need to set your own password.</p>
			    <p><a href=\"/userEditPassword.php\" ><button class=\"w3-btn w3-round-large colour2 textcolour5\" >Go</button></a></p>
		</div>";
		exit;
endif;

//the user can sign in from browser add-on / extension, usingExtension = 1
if( isset($_POST['usingExtension']) && $_POST['usingExtension'] == 1 ):
			//send json reply and exit
			sendReplyToExtension(1);

elseif(isset($_COOKIE['passwordShare'])):
			//passwordShare cookie carries the filename where the data is held
			header("Location: /passwordShare.php?f={$_COOKIE['passwordShare']}&doWhat=process");
else:
			// Redirect to starting page
			header("Location: /index.php");
endif;

