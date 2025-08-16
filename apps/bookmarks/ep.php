<?php
/*
	ep for website bookmarks and history  
	location 
		/apps/bookmarks/bookmarks-ep.php
*/

//set the output format, nb must be here, as functions below may return json and exit
header( 'Content-Type: application/json' );

include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; // starts a session, generates $ini arr from /etc/brainbox/brainbox.ini
include $webUIRoot. $libPath . "epFunctions.php";
include $webUIRoot. $libPath . "dbFunctions.php";
include $webUIRoot. $libPath . "logFunctions.php";

//set debug
$debug = false;

//log file
#done like this because I may change its name and/or location, and we may
# pass the full path to the cde.sh script for logging
$logFilename = "bookmarks.log";
$logDir = "/logs/";
$LOG = __DIR__ . $logDir . $logFilename;

//err reports please
error_reporting(E_ALL);         // Report all types of errors
ini_set('display_errors', 0);  // Do not show errors in output
ini_set('log_errors', 1);       // Log errors
ini_set('error_log', $LOG);     // Send errors to your defined log file

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command

//try to connect to db
$db = "bookmarks";
$historyTb = "history";
$bookmarksTb = "bookmarks";
$connection = checkForDbConnection( $ini, $db ); //returns conn, or bails with json

$signedIn = checkSignIn(); // bool user can have all results

//has  device has been registered while signed in?
$confirmedDevice = checkForConfirmedDevice(); //epFunctions bool
$isHome = proveAtHome(); //bool

//parental controls
//set isAdult to no if user is not signed in, we can't tell, so assume they're not
$isAdult = 0;
if( $signedIn ):
	$isAdult = checkIsAdult(); //rtns 1 or 0
endif;

//get usefult group IDs
$worldSharingID = getWorldGroupID(); //takes defaults of sharing.groupNames
$householdSharingID = getHouseholdGroupID();
$adultSharingID =getAdultsGroupID();

//default output
$json = "{ \"errors\": \"none\"}";

switch( $_REQUEST['command'] ):
	//history
	case "fetch-history-in-batches":
		//fetch the first 30 starting with 'lowestID' TODO use pages ?? how does this work?
		$limit = 30;
		$sql = "SELECT * FROM `$historyTb` WHERE `historyID` > ? LIMIT ? ";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "ii", $_REQUEST['lowestID'], $limit );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( $result ):
			$json = parseData( $result );
		else:
			$errors = "could not fetch $sql";
			$json = "{ \"errors\": \"$errors\"}";
		endif;
		break;
	case "fetch-history-popularity":
		$sql = "SELECT COUNT(`historyID`) AS `hits`, `domain` 
		FROM `$historyTb`
		GROUP BY `domain`
		ORDER BY `hits` DESC 		
		LIMIT 100";
		$stmt = mysqli_prepare( $connection, $sql );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( $result ):
			$json = parseData( $result );
		else:
			$errors = "could not fetch $sql";
			$json = "{\"errors\": \"$errors\"}";
		endif;
		break;
	case "fetch-history-by-days":
		$n = $_REQUEST['days'];
		$sql = "SELECT `url` 
		FROM `$historyTb`
		WHERE `timeCreated` BETWEEN DATE_SUB( NOW(), INTERVAL $n DAY ) AND NOW()";
		$stmt = mysqli_prepare( $connection, $sql );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( $result ):
			$json = parseData( $result );
		else:
			$errors = "could not fetch $sql";
			$json = "{\"errors\": \"$errors\"}";
		endif;
		break;
	case "search-history":
		if( empty( $_REQUEST['q'] ) ):
			die();
		endif;

		$q = "%{$_REQUEST['q']}%";
		if( $signedIn ):
			$sql = "SELECT COUNT(url) AS `hits`, `domain`, `url` 
			FROM `history` 
			WHERE `url` LIKE ?
			GROUP BY url
			ORDER BY `hits` DESC";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "s", $q );
			$execute = mysqli_stmt_execute( $stmt );
			if( $execute ):
				$result = mysqli_stmt_get_result( $stmt );
				$json = parseData( $result );
			else:
				$errors = "could not fetch";
				$json = "{ \"errors\": \"$errors\"}";
			endif;
		endif;
		break;
	case "add-to-history":
		//write the query
		$sql = "INSERT INTO `$historyTb` ( `domain`,`url`,`serveruserID`,`groupID` ) VALUES ( ?,?,?,? )";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "ssii", $_REQUEST['domain'], $_REQUEST['url'], $_SESSION['serveruserID'], $groupID ); 
		$execute = mysqli_stmt_execute( $stmt ); 
		if( !$execute ):
			$errors = "could not add to url to history database";
			$json = "{\"errors\":\"$errors\"}";
		endif;
		break;
	case "delete-history-item":
		$id = $_REQUEST['historyID'];
		$idCol = $$id;
		$tb = "history";
		$sql = "DELETE FROM `$historyTb` WHERE `historyID`=?";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['historyID'] ); 
		$execute = mysqli_stmt_execute( $stmt ); 
		if( !$execute ):
			$errors .= "I could not delete browser history url";
			$json = "{ \"errors\": \"$errors\"}";
		endif;
		break;
	case "delete-history-all":
		$query = "TRUNCATE TABLE `$historyTb`"; //"DELETE FROM `$historyTb`;
		$result = mysqli_query( $connection, $query );
		if(!$result):
			$errors .= "I could not delete all history<br> $query";
			$json = "{ \"errors\": \"$errors\"}";
		endif;
		break;

	//bookmarks
	case "get-bookmarks-by-batch":

		//TODO is there a purpose for this?? browsing thro all bookmarks?
		//fetch the first 30 starting with 'lowestID'
		$limit = 30;
		if( $signedIn ):
			//can rtn all owner and sharing results
			$sql = "SELECT * FROM `$bookmarksTb` 
			WHERE `isDeleted`='false'
			AND `bookmarkID` > ? 
			AND {$_SESSION['groupsQuery']}
			LIMIT $limit";
		elseif ( $signedIn == false && $confirmedDevice ==true ):
			//known device, we can return all witg sharing= everyone
			$sql = "SELECT * FROM `$bookmarksTb` 
			WHERE `isDeleted`='false'
			AND `bookmarkID` > ? 
			AND `groupID` = (SELECT `groupID` FROM `sharing`.`groupNames` WHERE `groupName`='Everybody' )
			LIMIT $limit";
		else:
			$json = "{ \"errors\": \"not signed in\"}";
			break;
		endif;
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param($stmt, "i", $_REQUEST['lowestID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( $result ):
			$json = parseData( $result );
		else:
			$json = jsonDbError();
		endif;
		break;
	case "search-bookmarks":
		if( empty($_REQUEST['q']) ) die();

		$q = "%{$_REQUEST['q']}%";
		if( $signedIn ):
			//can rtn all owner and sharing results
			$sql = "SELECT `timeUpdated`, `bookmarkID`, `title`, `url`, `type` 
			FROM `$bookmarksTb` 
			WHERE ( `title` LIKE ? OR `url` LIKE ? OR `tags` LIKE ? )
			AND `isDeleted`='false' ";
		endif;
		if ( ! $signedIn ):
			$sql = "SELECT `timeUpdated`, `bookmarkID`, `title`, `url`, `type` 
			FROM `$bookmarksTb` 
			WHERE ( `title` LIKE ? OR `url` LIKE ? OR `tags` LIKE ? )
			AND `isDeleted`='false' 
			AND `groupID` = $worldSharingID";
		endif;
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param($stmt, "sss", $q, $q, $q );
		$execute = mysqli_stmt_execute( $stmt );
		if( $execute ):
			$result = mysqli_stmt_get_result( $stmt );
			$json = parseData( $result );
		else:
			$json = jsonDbError();
		endif;			
		break;
	case "fetch-by-id":
		//tech the auth checks should not be nec, but this is belt and braces
		if( $signedIn ):
			//can rtn all owner and sharing results
			$sql = "SELECT * FROM `$bookmarksTb` 
			WHERE `bookmarkID` = ?
			AND {$_SESSION['groupsQuery']} ";
		elseif ( !$signedIn && $confirmedDevice  ):
			//not signed in but
			//known device, we can return all with sharing= everyone
			$sql = "SELECT * FROM `$bookmarksTb` 
			WHERE `bookmarkID` = ?
			AND `groupID` = (SELECT `groupID` FROM `sharing`.`groupNames` WHERE `groupName`='Everybody' ) ";
		else:
			$json = "{ \"errors\": \"not signed in ,$signedIn, $confirmedDevice, \"}";
			break;
		endif;

		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['bookmarkID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( $execute ):
			$result = mysqli_stmt_get_result( $stmt );
			$json = parseData( $result );
		else:
			$json = jsonDbError();
		endif;			
		break;
	case "add-bookmark":
		//add a new bookmark
		$sql = "INSERT INTO `$bookmarksTb` 
		(`title`,`url`,`tags`,`serveruserID`,`groupID`) 
		VALUES (?,?,?,?,?)";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "sssii", $_REQUEST['title'], $_REQUEST['url'], $_REQUEST['tags'],  $_SESSION['serveruserID'], $groupID );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;
	case "update-bookmark":
		//perm?
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, $bookmarksTb, "bookmarkID", $_REQUEST['bookmarkID'] );//db,tb,col, row #
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		$sql = "UPDATE `$bookmarksTb` 
		SET `title`=?,`url`=?,`tags`=?, `type`=?,`groupID`=?, groupPermissions=? 
		WHERE `bookmarkID`=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param($stmt, "ssssisi", $_REQUEST['title'], $_REQUEST['url'], $_REQUEST['tags'], 
		$_REQUEST['type'], $_REQUEST['groupID'], $_REQUEST['groupPermissions'], $_REQUEST['bookmarkID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;
	case "bin-bookmark":
		//perm?
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, $bookmarksTb, "bookmarkID", $_REQUEST['bookmarkID'] );//db,tb,col, row #
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		$sql = "UPDATE `$bookmarksTb` 
		SET `isDeleted`=1, timeDeleted=NOW() 
		WHERE `bookmarkID`=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param($stmt, "i", $_REQUEST['bookmarkID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		endif;
	    break;
	case "delete-bookmark":
		//perm?
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, $bookmarksTb, "bookmarkID", $_REQUEST['bookmarkID'] );//db,tb,col, row #
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		$sql = "DELETE FROM `$bookmarksTb` WHERE `bookmarkID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param($stmt, "i", $_REQUEST['bookmarkID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$errors = "I could not delete";
			echo mysqli_errors( $connection );
			$json = "{ \"errors\": \"$errors\" }";
		endif;
		break;
	//browser extension - is this nec??
	case "add-bookmark-from-extension":
		//add a new bookmark
		$sql = "INSERT INTO `$bookmarksTb` 
		(`title`,`url`,`tags`,`browserBookmarkID`,`serveruserID`,`groupID`)
		VALUES (?,?,?,?,?,?)";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "ssssii", $_REQUEST['title'], $_REQUEST['url'], $_REQUEST['tags'], 
			$_REQUEST['browserBookmarkID'], $_SESSION['serveruserID'], $groupID );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;

	case "update-bookmark-by-browserid":
		//used by background.js browser addon, following browser action to del
		$sql = "UPDATE `$bookmarksTb` SET title=? WHERE `browserBookmarkID`=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param($stmt, "si", $_REQUEST['title'], $_REQUEST['browserBookmarkID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;

	case "delete-bookmark-by-browserid":
		//used by background.js browser addon, following browser action to del
		$sql = "DELETE FROM `$bookmarksTb` WHERE `browserBookmarkID`=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param($stmt, "i", $_REQUEST['browserBookmarkID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;
	//import/export
	case "import-bookmarks":
	    //need an uploaded file, this is handled by upload-2
		$json = "{ \"errors\": \"not coded yet\"}";
	    break;

	case "export-bookmarks-csv":
	    $json = "{ \"errors\": \"not coded yet\"}";
	    break;

	case "export-bookmarks-sql":
		$json = "{ \"errors\": \"not coded yet\"}";
	    break;
	//external functions
	case "email-bookmark":
	    //args 1 url 2 dest email 3 message 
		$json = "{ \"errors\": \"not coded yet\"}";
		break;
	//sharing
	case "create-share":
		//validate
		//if( !$_REQUEST['groupID'] || !is_int( $_REQUEST['groupID'] ) ) echo "You bad boy";

		$sql = "INSERT INTO `sharing` (serveruserID, groupID) VALUES (?,?) ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ii", $_SESSION['serveruserID'], $_REQUEST['groupID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		endif;			
		break;
	case "get-share":
		$sql = "SELECT groupID FROM `sharing` WHERE serveruserID =? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( $execute ):
			$result = mysqli_stmt_get_result( $stmt );
			$json = parseData($result);
		else:
			$json = jsonDbError();
		endif;			
		break;
	case "set-share":
		$sql = "UPDATE `sharing` SET groupID=? WHERE `serveruserID`=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ii", $_REQUEST['groupID'], $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		endif;			
		break;
	//types
	case "fetch-types":
            //an array of website types
		$sql = "SELECT wwwType FROM `types`";
		$stmt = mysqli_prepare( $connection ,$sql );
		$execute = mysqli_stmt_execute( $stmt );
		if( $execute ):
			$result = mysqli_stmt_get_result( $stmt );
			$json = parseData( $result );
		else:
			$json = jsonDbError();
		endif;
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
		//data recd = log filename of the desired log in logs dir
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
	    $errors = "please stop Dave, I'm frightened";
	    $json = "{ \"errors\": \"$errors\"}";

endswitch;

if( isset($stmt) ):
	 mysqli_stmt_close( $stmt );
endif;
mysqli_close( $connection );

//flush results to client
echo $json;