<?php
/*
	ep for sharing database
*/

header( 'Content-Type: application/json' );

include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; //start session, set headers
include $webUIRoot. $libPath . "epFunctions.php";
include $webUIRoot. $libPath . "logFunctions.php";

//confirm not timed out
$signedIn = checkSignIn(); // exits/bails if timed out, no output
if(!$signedIn ) die();

//$confirmedDevice = checkForConfirmedDevice(); //epFunctions bool

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command

//try to connect to db
$db = "sharing";
$stmt = null;
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

//set debug
$debug = false;
#logging 
$LOG = "./logs/sharing.log";

//err reporting
error_reporting(E_ALL);         // Report all types of errors
ini_set('display_errors', 1);   //  errors in output
ini_set('log_errors', 1);       // Log errors
ini_set('error_log', $LOG);     // Send errors to your defined log file

//set default reply
$json ="{ \"errors\":\"none\" }";

switch( $_REQUEST['command'] ):
	//group names
	case "fetch-all-groups":

		//rtn groups owned by user AND default groups
		$sql = "
		SELECT `groupID`,`groupName` 
		FROM `groupNames` 
		WHERE `isCustom`=0
		OR `serveruserID`=? ";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		if( $result ):
			$json = parseData( $result );
	    else:
	    	$json ="{ \"errors\":\"cannot fetch groups\" }";
	    	logIt($LOG, "user with id = {$_SESSION['serveruserID']} tried to fetch custom groups, but it failed.");
		endif;
		break;
	case "fetch-custom-groups":

		//rtn only groups owned by the user
		$sql = "
		SELECT `groupID`,`groupName` 
		FROM `groupNames` 
		WHERE `isCustom`=1 
		AND `serveruserID`=? ";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		if( $result ):
			$json = parseData( $result );
	    else:
	    	$json ="{ \"errors\":\"cannot fetch groups\" }";
	    	logIt($LOG, "user with id = {$_SESSION['serveruserID']} tried to fetch custom groups, but it failed.");
		endif;
		break;
	case "add-group":

		//dont let administrator add a group, the opp of what usually happens
		if( strtolower( $_SESSION['serverUser'] ) == 'administrator' ):
			echo "{ \"errors\":\"unauthorised\" }";
			exit;
		endif;
		//make sure the owner of the new group is the signed in user
		//don't need isCustom, default=1
		$sql = "INSERT INTO `groupNames` (`groupName`,`serveruserID`) VALUES (?,?)";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'si', $_REQUEST['groupName'], $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = "{ \"errors\": \"could not add sharing group\"}";
	    	logIt($LOG, "user with id = {$_SESSION['serveruserID']} tried to add a group to groups, but it failed.");
	    else:
			$lastID = mysqli_insert_id( $connection );
			$json = "{\"errors\":\"none\",\"insertID\":$lastID}";
		endif;
		break;
	case "update-group":
		#validate group id
		if (!ctype_digit(strval($_REQUEST['groupID']))) {
		    $json = json_encode(["errors" => "Group ID is not an integer"]);
		    exit;
		}
		# the string is escaped using prepared statments

		# don't commit yet
		mysqli_autocommit($connection, false);

		$sql = "
		UPDATE `groupNames` 
		SET `groupName`=?
		WHERE `groupID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'si', $_REQUEST['groupName'], $_REQUEST['groupID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			mysqli_rollback($connection);
			$err = mysqli_error($connection);
			$json = "{ \"errors\": \"could not update group\"}";
	    	logIt($LOG, "user with id = {$_SESSION['serveruserID']} tried to update a group name to {$_REQUEST['groupName']}, db err was $err");
			break;
		endif;
		#check results
		if( mysqli_stmt_affected_rows( $stmt )  == 1 ):
			mysqli_autocommit($connection, true);
		elseif( mysqli_stmt_affected_rows( $stmt )  == 0 ):
			$json = "{ \"errors\": \"no rows updated\" }";
			mysqli_rollback($connection);
	    	logIt($LOG, "user with id = {$_SESSION['serveruserID']} tried to update a group name to {$_REQUEST['groupName']}, but it failed.");
		elseif( mysqli_stmt_affected_rows( $stmt ) > 1 ):
			$json = "{ \"errors\": \"too many rows updated\" }";
	    	logIt($LOG, "user with id = {$_SESSION['serveruserID']} tried to update a group name to {$_REQUEST['groupName']}, but too many rows were updated.");
			mysqli_rollback($connection);
		endif;
		break;
	case "delete-group":
		//the user is only served groups they own, so cannot del one they don't
		mysqli_autocommit($connection, false);
		$sql = "DELETE FROM `groupNames` WHERE `groupID`=?  AND `serveruserID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'ii', $_REQUEST['groupID'], $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$err = mysqli_error($connection);
	    	logIt($LOG, "user with id = {$_SESSION['serveruserID']} tried to a group with id {$_REQUEST['groupID']}, db err was $err");
			$json = "{ \"errors\": \"delete failed\" }";
			break;
		endif;
		if( mysqli_stmt_affected_rows($stmt) == 1 ):
			mysqli_autocommit($connection, true); #commit
	    	logIt($LOG, "user with id = {$_SESSION['serveruserID']} tried to delete a group with id {$_REQUEST['groupID']}, but it failed.");
		else:
			$json = "{ \"errors\": \"could not delete sharing group\" }";
			mysqli_rollback($connection);
		endif;
		break;
	//usergroups
	case "fetch-users":
		//select users but exclude admin and the signed in user
		$sql = "
			SELECT `serveruserID`,`serverUser` 
			FROM `pwd`.`users` 
			WHERE `serverUser` != 'Administrator' -- serveruserID should be 1
			AND `serveruserID` != {$_SESSION['serveruserID']}";
			$stmt = mysqli_prepare($connection, $sql);
			$execute = mysqli_stmt_execute($stmt);
			if( $execute ):
				$result = mysqli_stmt_get_result($stmt);
				$json = parseData( $result );
		    else:
				$json ="{ \"errors\":\"could not fetch users\" }";
			endif;
		break;
	case "fetch-users-in-group":
		// data = $_REQUEST['groupID']
		# validate
		if (!ctype_digit(strval($_REQUEST['groupID']))) {
		    $json = json_encode(["errors" => "Group ID is not an integer"]);
		    exit;
		}
		//fetch rows matching the groupID but not the signed in user
		$sql = "SELECT `usergroupID`,`serveruserID` 
		FROM `userGroups` 
		WHERE `groupID`=? AND `serveruserID` !=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'ii', $_REQUEST['groupID'], $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json ="{ \"errors\":\"could not fetch groups\" }";
		endif;
		$result = mysqli_stmt_get_result($stmt);
		if( $result ):
			$json = parseData( $result );
	    else:
			$errors = "could not fetch groups";
		endif;	
		break;
	case "add-user-to-group":
		//make sure the user owns the groupName/groupID 
		//the application should only offer groupNames the user owns (fetch-usergroups)
		$sql = "INSERT INTO `userGroups` (`serveruserID`,`groupID`) VALUES (?,?)";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'ii', $_REQUEST['serveruserID'], $_REQUEST['groupID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = "{ \"errors\": \"could not add user to the group\"}";
		endif;	
		break;
	case "delete-user-from-group":
		//make sure the user owns the group name
		//the app should only offer groups the user controls
		#validate group id
		if (!ctype_digit(strval($_REQUEST['groupID']))) {
		    $json = json_encode(["errors" => "Group ID is not an integer"]);
		    exit;
		}
		#validate group id
		if (!ctype_digit(strval($_REQUEST['serveruserID']))) {
		    $json = json_encode(["errors" => "serveruser ID is not an integer"]);
		    exit;
		}		
		$sql = "DELETE FROM `userGroups` WHERE `groupID`=? AND `serveruserID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'ii', $_REQUEST['groupID'],$_REQUEST['serveruserID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = "{ \"errors\": \"could not delete user group\"}";
		endif;	
		break;
	//public
	case "get-public-list":
		//use scandir
		//rtn an JSON list of log paths
		# public path
		$publicPath = $uploadPath . "public";
		$files = array_slice( scandir($publicPath), 2 ); //list of file names only
		//numbered 1 dim arr of file names
		$data = json_encode($files);
		$json = "{ \"errors\": \"none\", \"data\": $data }";
		break;
	case "get-public-file-content":
		//FIXME determine MIME type, and read contents and send back to browser, 
		// or a link
		$url = null;
		$fileContents = "dummy contents";
		$json = "{ \"errors\": \"none\", \"url\": \"$url\", \"fileContents\": \"$fileContents\" }";
		break;
	//logs
	case "get-log-list":
		//use scandir
		//rtn an JSON list of log paths
		$logs = array_slice( scandir("./logs"), 2 ); //list of file names only
		//numbered 1 dim arr of file names
		$data = json_encode($logs);
		$json = "{ \"errors\": \"none\", \"data\": $data }";
		break;
	case "get-log-content":
		//data recd = log filename of the log

		# allow only admin user to view
		checkForAdminUser(); //exit if not administrator with json err "unauth"

		//validate logPath
		if( !$_REQUEST['filename'] ):
			$json = "{ \"errors\": \"no log filename supplied\"}";
			break;
		endif;
		
		//create relative real filepath
		$realpath = "./logs/{$_REQUEST['filename']}";
		//get log contents
		$contents = file_get_contents($realpath);
		//check for empty file
		if( strlen($contents) < 10 ):
			$json = "{ \"errors\":\"empty file\" }";
		else:
			//URL encode, nb must use rawurlencode() not urlencode, otherwise space char handling goes awry and does not work with javascript decodeURIComponent()
			$encodedContents = rawurlencode( $contents ); 
			//write file contents to JSON data str
			$json = "{ \"errors\":\"none\", \"data\":\"$encodedContents\" }";
		endif;
		break;
	default:
		die();
endswitch;

if( isset($stmt) ) mysqli_stmt_close( $stmt );
mysqli_close( $connection );

echo $json;