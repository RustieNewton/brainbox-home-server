<?php
/*
	program location
		/apps/passwords/passwords-ep.php

	REQUEST client 
		various UI making  AJAX calls to this process
		call is sent by both POST AND GET, hence the use of REQUEST
	returns
		errors  	default = 'none' else ... what went wrong
		insertID  for an insert
		array of data
*/

//set the output format, nb must be here, as functions below may return json and exit
header( 'Content-Type: application/json' );

include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; // starts a session, generates $ini arr from /etc/brainbox/brainbox.ini
include $webUIRoot. $libPath . "epFunctions.php";
include $webUIRoot. $libPath . "dbFunctions.php";
include $webUIRoot. $libPath . "logFunctions.php";
require_once  $ini['webUIRoot'] .  "vendor/autoload.php"; 
#require_once $webUIRoot . $libPath . "defuse/defuse-crypto.phar"; //dependancy of epFunctions
# FIXME these are def in epFunctions
use Defuse\Crypto\Key; //these classes are used in passwords-ep and other places
use Defuse\Crypto\Crypto;

$signIn = checkSignIn(); // returns bool
//we shouldn't do anything with login creds unless signed into the server
if( ! $signIn ) {
	echo "{ \"errors\": \"not signed in\"}";
	exit;
}

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command

//no reports please
error_reporting(0);

//default output
$json = "{ \"errors\": \"none\"}";

//logs
$LOG = "protectedWebsites.log";

//set the db
$db  = "password_manager"; 
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

switch( $_REQUEST['command'] ):

	case "search-passwords":

		$q = "%{$_REQUEST['q']}%";
		$sql = "SELECT `passwordID`,`siteName`,`url` 
		FROM `websites`
		WHERE ( `searchableName` LIKE ? OR `siteName` LIKE ? )
		AND `serveruserID`=? 
		AND `isDeleted`=0 ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ssi", $q, $q, $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot search passwords\" }";				
		else:
			$json = parseData( $res ); 	
		endif;
		break;
	case "search-password-by-id":
		$sql = "SELECT `passwordID`,`siteName`,`url` 
		FROM `websites`
		WHERE `passwordID`=?
		AND `serveruserID`=? 
		AND `isDeleted`='false' ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ii", $_REQUEST['passwordID'], $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot fetch password by id\" }";				
		else:
			$rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
			$data = json_encode( $rows );
			$json = "{ \"errors\":\"none\", \"data\": $data }";
		endif;
		break;
	case "get-password":
		//check server password supplied
		if( !isset($_REQUEST['brainboxPass']) || empty( $_REQUEST['brainboxPass'] ) ):
			echo "{\"errors\":\"no Brainbox password provided\"}";
			exit;
		endif;
		//this function is in hsFunctions.php
		$passOK = checkServerPassword( $_REQUEST['brainboxPass'], "" ); // now 2 args
		if( ! $passOK ):
			$json = "{\"errors\":\"The server password does not match\"}";
			logIt( $LOG, "server pass did not match, bailing" );
			break;
		endif;
		if( !$_REQUEST['passwordID'] ):
			$json = "{\"errors\":\"Incomplete data\"}";
			logIt( $LOG, "no protectedWebsites db row, bailing" );
			break;
		endif;

		$sql = "SELECT `siteName`,`searchableName`,`userName`,`cryptoPass1`,`hint1`,`cryptoPass2`,`hint2`,`cryptoPass3`,`hint3`,`cryptoPass4`, 
		`hint4`,`cryptoPass5`, `hint5`, `url`, `timeCreated`, `timeUpdated`
		FROM `websites`
		WHERE `passwordID`=?
		AND `serveruserID`=?
		AND `isDeleted`=0 ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ii", $_REQUEST['passwordID'], $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$dbError = mysqli_error($connection);
			$json ="{ \"errors\":\"cannot fetch website login password, $dbError\" }";	
		else:
			$res = mysqli_stmt_get_result( $stmt );
			if( !$res ):
				$json ="{ \"errors\":\"cannot fetch website login password\" }";
				break;
			endif;
			//get mysqli obj into an array NB need to do this manually
			$data =[];
			while( $row = mysqli_fetch_assoc( $res ) ):
				$data[] = $row;
			endwhile;
			//there is only 1 result, flatten the array
			$data = $data[0];
			//unencrypt passwords 1-5
			#get key
			$clearKey = Key::loadFromAsciiSafeString($_SESSION['serverUserKey']);

			try {
				if(!empty( $data['cryptoPass1'])) {
					$data['cryptoPass1'] = Crypto::decrypt($data['cryptoPass1'], $clearKey);
				}
				if(!empty($data['cryptoPass2'])) {
					$data['cryptoPass2'] = Crypto::decrypt($data['cryptoPass2'], $clearKey);
				} 
				if(!empty($data['cryptoPass3'])) {
					$data['cryptoPass3'] = Crypto::decrypt($data['cryptoPass3'], $clearKey);
				} 
				if(!empty($data['cryptoPass4'])) {
					$data['cryptoPass4'] = Crypto::decrypt($data['cryptoPass4'], $clearKey);
				} 
				if(!empty($data['cryptoPass5'])) {
					$data['cryptoPass5'] = Crypto::decrypt($data['cryptoPass5'], $clearKey);
				} 
			} 
			catch (Defuse\Crypto\Exception\WrongKeyOrModifiedCiphertextException $ex) {
				$json ="{ \"errors\":\"Cannot unencrypt the passwords for this site ($ex)\" }";
			}
			//stringify arr for json
			//nb parseData adds the errors:none
			$encodedData = json_encode( $data );
			$json ="{\"data\":$encodedData,\"errors\":\"none\"}";

		endif;
		break;
	case "add-password":

		//encrypt the passwords
		$userKey = Key::loadFromAsciiSafeString($_SESSION['serverUserKey']);
		$cryptoPass1 = ( !empty( $_REQUEST['cryptoPass1'] ) ) ?  Crypto::encrypt( $_REQUEST['cryptoPass1'], $userKey): "";
		$cryptoPass2 = ( !empty( $_REQUEST['cryptoPass2'] ) ) ?  Crypto::encrypt( $_REQUEST['cryptoPass2'], $userKey): "";
		$cryptoPass3 = ( !empty( $_REQUEST['cryptoPass3'] ) ) ?  Crypto::encrypt( $_REQUEST['cryptoPass3'], $userKey): "";
		$cryptoPass4 = ( !empty( $_REQUEST['cryptoPass4'] ) ) ?  Crypto::encrypt( $_REQUEST['cryptoPass4'], $userKey): "";
		$cryptoPass5 = ( !empty( $_REQUEST['cryptoPass5'] ) ) ?  Crypto::encrypt( $_REQUEST['cryptoPass5'], $userKey): "";
		$searchableName = ( $_REQUEST['searchableName']) ? $_REQUEST['searchableName'] : "";

		//TODO tidy the url? this could be done well client side NEEDS TO BE THE LOGIN URL NOT THE CREATE PASSWORD URL
		$sql = "INSERT INTO `websites` 
		( `siteName`,`searchableName`,`userName`,`cryptoPass1`,`hint1`,`cryptoPass2`,`hint2`,`cryptoPass3`,`hint3`,`cryptoPass4`, 
		`hint4`,`cryptoPass5`,`hint5`,`serveruserID`,`url`)
		VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "sssssssssssssss", $_REQUEST['siteName'], $searchableName, 
		$_REQUEST['userName'],$cryptoPass1, $_REQUEST['hint1'],
		$cryptoPass2, $_REQUEST['hint2'],$cryptoPass3, $_REQUEST['hint3'],$cryptoPass4,
		$_REQUEST['hint4'], $cryptoPass5, $_REQUEST['hint5'], $_SESSION['serveruserID'],
		$_REQUEST['url'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$dbErr = mysqli_error( $connection );
			$json ="{\"errors\":\"cannot add password\", \"dbErr\":\"$dbErr\", }";		
		else:
			$passwordID = mysqli_insert_id( $connection );
		 	$json = "{\"errors\":\"none\",\"passwordID\":\"$passwordID\" }";
		endif;
		break;
	case "update-password":
		#validate
		
		//encrypt the password
		$userKey = Key::loadFromAsciiSafeString($_SESSION['serverUserKey']);
		$cryptoPass1 = ( !empty( $_REQUEST['cryptoPass1'] ) ) ?  Crypto::encrypt( $_REQUEST['cryptoPass1'], $userKey): "";
		$cryptoPass2 = ( !empty( $_REQUEST['cryptoPass2'] ) ) ?  Crypto::encrypt( $_REQUEST['cryptoPass2'], $userKey): "";
		$cryptoPass3 = ( !empty( $_REQUEST['cryptoPass3'] ) ) ?  Crypto::encrypt( $_REQUEST['cryptoPass3'], $userKey): "";
		$cryptoPass4 = ( !empty( $_REQUEST['cryptoPass4'] ) ) ?  Crypto::encrypt( $_REQUEST['cryptoPass4'], $userKey): "";
		$cryptoPass5 = ( !empty( $_REQUEST['cryptoPass5'] ) ) ?  Crypto::encrypt( $_REQUEST['cryptoPass5'], $userKey): "";

		$sql = "UPDATE `websites` 
		SET `siteName`=?,`searchableName`=?,`url`=?,`userName`=?,`cryptoPass1`=?,`hint1`=?,
		`cryptoPass2`=?,`hint2`=?,
		`cryptoPass3`=?,`hint3`=?,`cryptoPass4`=?,`hint4`=?, `cryptoPass5`=?, `hint5`=? 
		WHERE `passwordID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ssssssssssssssi", 
		$_REQUEST['siteName'], 
		$_REQUEST['searchableName'], 
		$_REQUEST['url'],
		$_REQUEST['userName'], 
		$cryptoPass1,
		$_REQUEST['hint1'],
		$cryptoPass2,
		$_REQUEST['hint2'],
		$cryptoPass3,
		$_REQUEST['hint3'],
		$cryptoPass4,
		$_REQUEST['hint4'],
		$cryptoPass5,
		$_REQUEST['hint5'],
		$_REQUEST['passwordID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot update the password\"}";				
		endif;
		break;
	case "bin-password":
		$sql = "UPDATE `websites` SET `isDeleted`='true' WHERE passwordID=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['passwordID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot put the password in the dustbin\"}";				
		endif;
		break;
	case "delete-password":
		$sql = "DELETE FROM `websites` WHERE passwordID = ?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['passwordID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot delete password\"}";
		endif;
		break;
	default:
		//serialse whatever was sent
		$data = json_encode( $_REQUEST );
		$json = "{ \"echo\": $data }";				
endswitch;

if( $stmt ) mysqli_stmt_close( $stmt );

//close the connection
mysqli_close( $connection );

//return the result
echo $json;
