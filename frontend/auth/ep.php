<?php

//set the header
header("Content-Type: application/json");

#need brainbox.ini
$PATH = '/etc/brainbox/brainbox.ini';
$ini = parse_ini_file($PATH);

include $ini['webUIRoot'] . $ini['libPath'] . "epFunctions.php";
include $ini['webUIRoot'] . $ini['libPath'] . "dbFunctions.php";
include $ini['webUIRoot'] . $ini['libPath'] . "logFunctions.php";
require_once  $ini['webUIRoot'] .  "vendor/autoload.php"; 

#FIXME these are def in epFunctions already
use Defuse\Crypto\Key; //these classes are used in passwords-ep and other places
use Defuse\Crypto\Crypto;
//use Defuse\Crypto\KeyProtectedByPassword; not using anymore Nov 2021
use Defuse\Crypto\Exception;
use Defuse\Crypto\Exception\WrongKeyOrModifiedCiphertextException;
use Defuse\Crypto\File; //to encrypt and decrypt a text file
use Defuse\Crypto\Exception\IOException;

session_start();

//make sure there is a command
checkForCommand();

//make sure there is a db conn
$db = "pwd";
$stmt=null;
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

//set debug
$debug = false;
$LOG = "./auth.log";

//no reports please
error_reporting(0);

//set default reply
$json ="{ \"errors\":\"none\" }";

//too put this in ep functions or db functions
function updateRecoveryQuestion($question, $id) {
	global $connection;
	$sql = "UPDATE `users` SET `recoveryQuestion`=? WHERE `serveruserID`=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, "si", $question, $id );
	$execute = mysqli_stmt_execute( $stmt );
	if( !$execute ):
		return false;
	endif;
	return true;
}
function updateRecoveryTimestamp( $id ) {
	global $connection;
	$sql ="UPDATE `pwd`.`users` SET `lastRecovered` = NOW() WHERE `serveruserID` = ?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, "i", $id );
	$execute = mysqli_stmt_execute( $stmt );
	if( !$execute ):
		return false;
	endif;
	return true;	
}
#some const
$recoveryQuestionPause = 300; //num of sec between requests for password recovery 
#name the ciphertext file to write to, repeated in set function
$cipherFilename = "recoverycipher";

#MAIN HANDLING HERE
switch( $_REQUEST['command'] ):	

	case "set-recovery-phrase":
		# I did this 9 November 2021, it is fundamentally flawed, so I must have been in a bad place
		# oh wait, yes I was, it was a horrific time
		#revising completely Jan 2025
		# we will encrypt the user password (supplied) and encrypt with a secret answer, and save the question for the secret answer
		# we are taking the users brainbox password which they supply because it is not saved on the server

		# bail if user is not signed in
		if( !$_SESSION['serverUser'] ):
			$json = "{ \"errors\":\"not signed in\"}";
			break;
		endif;
		#validate - we get "serverUser" and "recoveryAnswer" and "password"
		if( !isset($_REQUEST['serverUser']) || empty($_REQUEST['serverUser'])):
			$json = "{ \"errors\":\"no username\"}";
			break;
		endif;
		if( !isset($_REQUEST['password']) || empty($_REQUEST['password'])):
			$json = "{ \"errors\":\"no password supplied\"}";
			break;
		endif;
		if( !isset($_REQUEST['recoveryQuestion']) || empty($_REQUEST['recoveryQuestion'])):
			$json = "{ \"errors\":\"no recovery question supplied\"}";
			break;
		endif;
		if( !isset($_REQUEST['recoveryAnswer']) || empty($_REQUEST['recoveryAnswer'])):
			$json = "{ \"errors\":\"no recovery answer supplied\"}";
			break;
		endif;
		# to set a recovery question and answer the user must be signed in
		if( strtolower($_REQUEST['serverUser']) != strtolower($_SESSION['serverUser']) ):
			$json = "{ \"errors\":\"user supplied does not match signed in user\"}";
			break;
		endif;

		//get user data
		$userdata = getUserDataForSignIn( $_SESSION['serverUser'] ); //epFunctions.php
		if( !$userdata ):
			$json ="{ \"errors\":\"cannot fetch user data\" }";
			break;
		endif;
		//validate again the supplied password now we have the password hash
		$verify = checkPasswordForSignIn( $_REQUEST['password'], $userdata['hash'] );
		if( !$verify ):
			$json = "{ \"errors\":\"incorrect password\"}";
			break;
		endif;

		###############################################
		# add question to db
		###############################################
		# TODO should we validate the text str before running the query?
		$done = updateRecoveryQuestion( $_REQUEST['recoveryQuestion'], $userdata['serveruserID'] );
		if( $done == false ):
			$json ="{ \"errors\":\"cannot save recovery question, bailing out\" }";
			break;
		endif;

		#set up a file path to write to
		# filename is a constant def above
		$cipherFilepath = $ini['uploadPath'] . $userdata['homeDirectory'] . DIRECTORY_SEPARATOR . $cipherFilename;

		# check for existing cipher
		if( is_file($cipherFilepath) ):
			$json = "{ \"errors\":\"recovery already set. Reset it if you want to change it.\"}";
			break;
		endif;
		######################################################
		# set recovery token
		######################################################
		$encryptingToken = strtolower( $_REQUEST['recoveryAnswer'] ); //disregard capitilisation
		#####################################################
		# set plaintext to encryt
		#####################################################
		$plaintext = $_REQUEST['password']; //c/sens

		####################################################################
		# encrypt the user password with the secret token into a cioher text
		####################################################################
		#Crypto::encrypt($plaintext, Key $key, $raw_binary = false) - not using this one
		#Crypto::encryptWithPassword($plaintext, $password, $raw_binary = false) => more computatinallly expensive
		# false = hex encoded, the default
		$cipherText = Crypto::encryptWithPassword( $plaintext, $encryptingToken, false );

		#write it to file
		$write = file_put_contents( $cipherFilepath, $cipherText );
		if($write == false ):
			$json = "{ \"errors\":\"could not write the password encrypted with your secret answer, oh dear\"}";
		endif;
		# log something somewhere
		logIt($LOG, "finished creating user password with a secret answer");
		break;
	case "change-recovery-phrase":

		//data = serverUser, password, phrase
		if( !isset($_REQUEST['serverUser']) || empty($_REQUEST['serverUser'])):
			$json = "{ \"errors\":\"no username\"}";
			break;
		endif;
		if( !isset($_REQUEST['password']) || empty($_REQUEST['password'])):
			$json = "{ \"errors\":\"no password to work with\"}";
			break;
		endif;
		// # username provided is not the one signed in
		// if( strtolower($_REQUEST['serverUser']) != strtolower($_SESSION['serverUser']) ):
		// 	$json = "{ \"errors\":\"this user is not signed in\"}";
		// 	break;
		// endif;
		if( !isset($_REQUEST['question']) || empty($_REQUEST['question'])):
			$json = "{ \"errors\":\"no recovery Q\"}";
			break;
		endif;
		if( !isset($_REQUEST['answer']) || empty($_REQUEST['answer'])):
			$json = "{ \"errors\":\"no recovery answer\"}";
			break;
		endif;

		// get user home dir
		$userdata = getUserDataForSignIn( $_REQUEST['serverUser'] ); //epFunctions.php
		if( !$userdata ):
			$json ="{ \"errors\":\"cannot fetch user data\" }";
			break;
		endif;
		//try the supplied password now we have the password hash
		$verify = checkPasswordForSignIn( $_REQUEST['password'], $userdata['hash'] );
		if( !$verify ):
			$json = "{ \"errors\":\"incorrect password\"}";
			break;
		endif;

		// we are going to overwrite the old ciphertext
		#set up a file path to write to
		$cipherFilepath = $ini['uploadPath'] . $userdata['homeDirectory'] . DIRECTORY_SEPARATOR . $cipherFilename;

		######################################################
		# set recovery token
		######################################################
		$encryptingToken = strtolower( $_REQUEST['answer'] );  // ignore capitals

		#####################################################
		# set plaintext to encryt
		#####################################################
		$plaintext = $_REQUEST['password'];

		#######################################################
		# update db with new question but dont commit yet
		#######################################################
		//add recvery question to the user db
		mysqli_autocommit( $connection, false );
		$Q = $_REQUEST['question'];
		$id = $userdata['serveruserID'];
		$update = updateRecoveryQuestion( $Q, $id );
		if( $update == false ):
			mysqli_autocommit($connection, true );
			$json = "{ \"errors\":\"could not write the recovery question to the db, bailing on all\"}";
			break;
		endif;

		####################################################################
		# encrypt the user password with the secret token into a cioher text
		####################################################################
		#Crypto::encrypt($plaintext, Key $key, $raw_binary = false) - not using this one
		#Crypto::encryptWithPassword($plaintext, $password, $raw_binary = false) => more computatinallly expensive
		# false = hex encoded, the default
		try {
			$cipherText = Crypto::encryptWithPassword( $plaintext, $encryptingToken, false );
			#write it to file
			$write = file_put_contents( $cipherFilepath, $cipherText );
			if($write == false ):
				$json = "{ \"errors\":\"could not write the password encrypted with your secret answer, oh dear\"}";
				mysqli_rollback( $connection );
				break;
			endif;
		} catch( Exception $e) {
			logIt( $LOG, $e );
			$json = "{ \"errors\":\"could not encrypt, bailing out\"}";
			break;
		}
		//commit db change
		mysqli_autocommit( $connection, true );

		# log something somewhere
		logIt($LOG, "finished overwiting user password with a secret answer");

		break;
	case "get-question":
		# validate
		if( !isset($_REQUEST['serverUser']) || empty($_REQUEST['serverUser'])):
			$json = "{ \"errors\":\"no username\"}";
			break;
		endif;
		##############################################
		# fetch user id
		##############################################
		$userdata = getUserDataForSignIn( $_REQUEST['serverUser'] ); //epFunctions.php
		if( !$userdata ):
			$json ="{ \"errors\":\"cannot fetch user data\" }";
			break;
		endif;
		##############################################
		# fetch the question
		##############################################
		$sql = "SELECT recoveryQuestion FROM users WHERE serveruserID = {$userdata['serveruserID']}";
		$result = mysqli_query( $connection, $sql );
		$arr = mysqli_fetch_array( $result ); //returns empty arr if result is NULL in the db
		if( empty($arr['recoveryQuestion']) ):
			//NULL result
			$json ="{ \"errors\":\"none\", \"data\":\"none\" }";
		else: 
			$json ="{ \"errors\":\"none\", \"data\":\"{$arr['recoveryQuestion']}\" }";
		endif;
		break;
	case "recover-password":
		//data phrase, username we need both to make it just a bit harder and to find
		// the user home dir
		# validate
		if( !isset($_REQUEST['serverUser']) || empty($_REQUEST['serverUser'])):
			$json = "{ \"errors\":\"no username\"}";
			break;
		endif;
		if( !isset($_REQUEST['phrase']) || empty($_REQUEST['phrase'])):
			$json = "{ \"errors\":\"no recovery phrase\"}";
			break;
		endif;

		##############################################
		# fetch user home dir
		##############################################
		$userdata = getUserDataForSignIn( $_REQUEST['serverUser'] ); //epFunctions.php
		if( !$userdata ):
			$json ="{ \"errors\":\"cannot fetch user data\" }";
			break;
		endif;

		##############################################
		# time limit requests 
		##############################################
		$sql = "SELECT lastRecovered FROM users WHERE serveruserID = {$userdata['serveruserID']}";
		$result = mysqli_query( $connection, $sql );
		$arr = mysqli_fetch_array( $result );
		$recoveredTime = strtotime( $arr['lastRecovered']);
		$now = time();
		$timeElapsed = $now - $recoveredTime;
		if( $timeElapsed < $recoveryQuestionPause ):
			//do nothing, say nothing, if anyone is trying to brute force, it will get no reply
			//I think there is a protection in Apache anyway against repeated calls
			exit;
		endif;
		##############################################
		# update last recovery request timestamp
		##############################################
		$goodToGo = updateRecoveryTimestamp( $userdata['serveruserID'] );
		if( $goodToGo == false ):
			#rtn an error
			$err = "cannot update the last recovered timestamp, so we must stop here";
			$json ="{ \"errors\":\"$err\" }";
			logIt($LOG, $err );
			break;
		endif;
		##############################################
		# get the unscrambled password from the fs
		##############################################
		#get file path
		$path = $ini['uploadPath'] . $userdata['homeDirectory'] . DIRECTORY_SEPARATOR . $cipherFilename;
		#get the cipher text
		$cipherText = file_get_contents( $path );
		if( $cipherText == false ):
			$json = "{ \"errors\":\"read failed\"}";
			break;
		endif;
		#unscramble
		$token = strtolower( $_REQUEST['phrase'] ); // ignore capitals
		try{
			#Crypto::decryptWithPassword($cipher, $password, $raw_binary = false) => more computatinallly expensive
			$plainText = Crypto::decryptWithPassword( $cipherText, $token, false );
			$json = "{ \"errors\":\"none\",\"plaintext\":\"$plainText\" }";
			logIt($LOG, "recovered password for user - {$_REQUEST['serverUser']}");
		}
		catch( Defuse\Crypto\Exception\WrongKeyOrModifiedCiphertextException $e) {
			#nb don't return $e to client in production - ok in dev
			$json = "{ \"errors\":\"decrypt failed\"}";
			logIt( $LOG, $e);
		} 
		break;
	case "sign-in":
		logIt( $LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
		logIt( $LOG, "user signing in");		
		
		//validate data
		if( !isset($_REQUEST['username']) || empty($_REQUEST['username'])):
			$json = "{ \"errors\":\"no username\"}";
			logIt( $LOG, "no username - bailing");
			break;
		endif;
		//handle no password case
		if( !isset($_REQUEST['password']) || empty($_REQUEST['password'])):
			$json = "{ \"errors\":\"no password\"}";
			logIt( $LOG, "no password - bailing");
			break;
		endif;

		//data is username, password
		$userdata = getUserDataForSignIn( $_REQUEST['username'] ); //epFunctions.php
		if( !$userdata ):
			$json ="{ \"errors\":\"cannot fetch user data\" }";
			logIt( $LOG, "cannot fetch user data, db err, bailing");
			break;
		endif;
		//exit if the user has reached max attempts
		//increm sign in attempts (loginFlag)
		$maxAttempts = $ini['maxSignInAttempts']; //brainbox.ini
		if( $userdata['loginFlag'] >= $maxAttempts ):
			//max attempts now reached
			$json = "{ \"errors\":\"max attempts\"}";
			//write failure to /logs/brainbox
			logIt($LOG, "Sign-in fail: LOCK OUT");
			logIt( $LOG, "Username: {$_REQUEST['username']}}, from remote IP: {$_SERVER['REMOTE_ADDR']}, referrer url: [] with {$_SERVER['HTTP_USER_AGENT']}");
			break;
		else:

			//try the supplied password
			$verify = checkPasswordForSignIn( $_REQUEST['password'], $userdata['hash'] );
			if( $verify ):
				//check if user is using password set by administrator, ie reset password or new user
				if($userdata['adminPassword'] == 1): //'1' is an integer not a string
					$_SESSION['adminPassword'] = 1;
					$_SESSION['serveruserID'] = $userdata['serveruserID'];
					//this error message will redirect user to reset password warning page
					$json = "{ \"errors\":\"using admin password\"}";
					logIt( $LOG, "still using admin password, redirecting  to reset password warning page");
					break;
				endif;
				resetLoginFlag($userdata['serveruserID']);
				getUserCryptoKey( $_REQUEST['password'], $userdata['protectedKey'] );
				establishSessionData($userdata);
				//set timeout
				$timeout  = time() + ( $ini['timeoutMinutes'] * 60 );
				$_SESSION['serverUserTimeout'] = $timeout;
				$json ="{ \"errors\":\"none\", \"timeout\": $timeout }";
				
				//write success to /logs/brainbox
				$str = "Sign-in success. 
					User:{$_REQUEST['username']} @ {$_SERVER['SERVER_NAME']}, 
					from remote IP: {$_SERVER['REMOTE_ADDR']}, 
					referrer url: {$_SERVER['HTTP_REFERER']} with {$_SERVER['HTTP_USER_AGENT']}";
				logIt( $LOG, $str);

			else:
				//increment the db count
				$incremented = incrementLoginFlag( $userdata['serveruserID'] );
				if( !$incremented ):
					$json = "{ \"errors\":\"error incrementing login flag\" }";
					logIt( $LOG, "error incrementing login flag" );
					break;
				endif;
				//incr attempts locally
				$userdata['loginFlag']++;
				$json = "{ \"errors\":\"cannot sign in\", \"attempts\": {$userdata['loginFlag']} }";
				//write failure to /logs/errors
				$message= "Sign-in fail:  Attempts: {$userdata['loginFlag']}; RETRY SUGGESTED. 
				Username: {$_REQUEST['username']}, 
				from remote IP: {$_SERVER['REMOTE_ADDR']}, 
				referrer url: {$_SERVER['HTTP_REFERER']}
				with {$_SERVER['HTTP_USER_AGENT']}";
				logIt( $LOG, $message );
			endif;
		endif;
		break;
	case "change-admin-password":
		#user creating new password to replace admin default password from changeAdminPassword.php
		#data = password also need serveruserID from SESSION
		logIt( $LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
		logIt( $LOG, "Request received to change administrator-set password for {$_REQUEST['serverUser']} ");
		logIt( $LOG, "old password is {$_REQUEST['oldPassword']} PLEASE DON'T LEAVE THIS IN ON PRODUCTION, WE CAN'T RPORT PASSWORDS HERE \n");
		logIt( $LOG, "new password is {$_REQUEST['newPassword']} PLEASE DON'T LEAVE THIS IN ON PRODUCTION, WE CAN'T RPORT PASSWORDS HERE \n");

		//get user data for this server user name
		logIt( $LOG, "Getting user data for {$_REQUEST['serverUser']} from users table");
		$userdata = getUserDataForSignIn( $_REQUEST['serverUser'] ); //epFunctions.php
		if( !$userdata ):
			$json ="{ \"errors\":\"cannot fetch user data\" }";
			logIt( $LOG, "Cannot fetch user data, bailing ...");
			break;
		endif;

		#verify the user data collected is the same as the signed in user
		logIt( $LOG, "verify the user data collected is the same as the signed in user");
		if( $userdata['serveruserID'] != $_SESSION['serveruserID'] ):
			logIt( $LOG, "User entered is not the signed in user ( requested={$userdata['serveruserID']}, signed in= {$_SESSION['serveruserID']})");
			$json ="{ \"errors\":\"You are not this user {$userdata['serveruserID']}, you are {$_SESSION['serveruserID']}\" }";
			break;
		endif;

		//verify  the supplied password
		logIt( $LOG, "verify  the supplied password");
		$verify = checkPasswordForSignIn( $_REQUEST['oldPassword'], $userdata['hash'] );
		if( !$verify ):
			logIt( $LOG, "Incorrect password, bailing");
			$json = "{ \"errors\":\"incorrect password\"}";
			break;
		endif;

		#create new encrypted key 
		logIt( $LOG, "create new encrypted key ");
		$safeKey = Key::createNewRandomKey()->saveToAsciiSafeString();
		$smashedKey = Crypto::encryptWithPassword( $safeKey, $_REQUEST['newPassword'], false); // string
		$newUserKey = base64_encode( $smashedKey ); //588 char

		//hash the new password
		logIt( $LOG, "hash the new password");
		$options = ['cost' => 12];
		$hash = password_hash( $_REQUEST['newPassword'], PASSWORD_DEFAULT, $options );
		#add to db
		logIt( $LOG, "try to update users table with new password hash and Defuse protected key");
		$sql = "UPDATE `users` 
		SET `hash`=?, `protectedKey`=?, adminPassword=0
		WHERE `serveruserID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ssi", $hash, $newUserKey, $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			logIt( $LOG, "failed, bailing");
			$json ="{ \"errors\":\"cannot change the administrator-set password\" }";
		else:
			logIt( $LOG, "success, admin-set password flag changed, new Defuse protected key saved to SESSION");
			$_SESSION['adminPassword'] = 0;
			$_SESSION['serverUserKey'] = $safeKey;
		endif;
		break;
	case "user-reset-password":
		//TESTED AND WORKING
		//disallow administrator
		if( strtolower( $_SESSION['serverUser']) =="administrator" ):
			$json ="{ \"errors\":\"administrator\" }";
			break;
		endif;

		//validate
		if( empty($_REQUEST['oldPassword']) || empty($_REQUEST['newPassword']) ):
			$json ="{ \"errors\":\"no data\" }";
			break;
		endif;

		//data is username, password
		$userdata = getUserDataForSignIn( $_SESSION['serverUser'] ); //epFunctions.php
		if( !$userdata ):
			$json ="{ \"errors\":\"cannot fetch user data\" }";
			break;
		endif;
		
		//try the supplied password
		$verify = checkPasswordForSignIn( $_REQUEST['oldPassword'], $userdata['hash'] );
		if( !$verify ):
			$json = "{ \"errors\":\"incorrect password\" }";
			break;
		endif;

		//hash the new password
		$options = ['cost' => 12];
		$hash = password_hash( $_REQUEST['newPassword'], PASSWORD_DEFAULT, $options ); // PHP function

		//change the password protected key for the db
		# the uncrypted key is in the 	SESSION var, while the user is signed in
		$smashedKeyB = Crypto::encryptWithPassword( $_SESSION['serverUserKey'], $_REQUEST['newPassword'], false); // string
		$newDbKey = base64_encode( $smashedKeyB );

		#overwrite new encrypted key
		$sql = "UPDATE `users` 
		SET `hash`=?, `protectedKey`=?
		WHERE `serveruserID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ssi", $hash, $newDbKey, $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot change the user password to {$_REQUEST['newPassword']}\" }";
		endif;
		###################################################
		# TODO encrypt the new password with the users secret answer to their recovery question
		# and write it to the ciphertext file in their home dir
		######################################################
		// see above for the steps, prob good to create some functions then reuse them

		//nb no need to update SESSION serverUserKey, as it is already unscrambled, it is only the db that is scrambled
		break;
	case "admin-reset-user-password":

		//administrator is resetting the user's password, after they lost it
		#############################################################
		#  THERE IS A HUGE PROBLEM WITH THIS, EVERYTHING ENCRYPTED ON THE SERVER IS LOST 
		#  we also need to handle the ciphertext recovery file, delete it and 
		# you could brute force it if you have access to the file directly
		#############################################################

		#disallow all except administrator
		if( strtolower( $_SESSION['serverUser']) !="administrator" ):
			$json ="{ \"errors\":\"no permission\" }";
			break;
		endif;

		# data passed = password and serveruserID
		#nb we clear the defuse protectedKey because the user won't be needing it until they create a proper passwd
		//hash the new password
		# set adminPassword to 1 and loginFlag to 0
		$options = ['cost' => 12];
		$hash = password_hash( $_REQUEST['password'], PASSWORD_DEFAULT, $options );
		#add to db
		$sql = "UPDATE `users` 
		SET `hash`=?, `protectedKey`='', adminPassword=1, loginFlag=0
		WHERE `serveruserID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "si", $hash, $_REQUEST['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot reset the user password to {$_REQUEST['password']}\" }";
		endif;
		break;
	default:
		//serialse whatever was sent
		$data = json_encode( $_REQUEST );
		$json = "{ \"errors\",\"There is no such command, get a grip\", \"echo\": $data }";	

endswitch;

if($stmt) mysqli_stmt_close( $stmt );
//close the connection
if( $connection ) mysqli_close( $connection );

//return the result
echo $json;
