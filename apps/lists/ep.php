<?php
/*
    ep for lists
*/

//set the output format, nb must be here, as functions below may return json and exit
header( 'Content-Type: application/json' );

include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; // starts a session, generates $ini arr from /etc/brainbox/brainbox.ini
include $webUIRoot. $libPath . "epFunctions.php";
include $webUIRoot. $libPath . "dbFunctions.php";
include $webUIRoot. $libPath . "logFunctions.php";

//set debug
$debug = false;

//no reports please
error_reporting(0);

//set filters
$signedIn = checkSignIn(); // bool user can have all results
//has  device has been registered while signed in?
$confirmedDevice = checkForConfirmedDevice(); //epFunctions bool

//try to connect to db
$db = "lists";
//def some tables
$itemsTb = "items";
$listsTb = "lists"; 

$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command

//set grou default
$groupID = ( empty( $_REQUEST['groupID'] ) ) ? $_SESSION['userDefaults']['dataGroupID']: $_REQUEST['groupID'];
$everybodyQuery = "`groupID` = (SELECT `groupID` FROM `sharing`.`groupNames` WHERE `groupName`='Everybody' )";

//default output
$json = "{ \"errors\": \"none\"}";

#logging 
$LOG = $webUIRoot. $logPath . "lists.log";

switch($_REQUEST['command']):

//lists
	case "fetch-list-by-id":
		//data for whole list
		if( $signedIn ):		
			$sql = "SELECT * 
			FROM `lists` 
			WHERE `listID`=? 
			AND {$_SESSION['groupsQuery']}";
		elseif ( !$signedIn && $confirmedDevice  ):
			$sql = "SELECT * 
			FROM `lists` 
			WHERE `listID`=? 
			AND $everybodyQuery";
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['listID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( $result ):
			$json = parseData( $result );
		else:
			$json = jsonDbError();
		endif;			
		break;

	case "fetch-lists":
		//all lists please, no need for prepared stat, no user input
		//for select list
		if( $signedIn ):
			//can rtn all owner and sharing results
			//$_SESSION['groupsQuery']=(`serveruserID` = 14 OR `groupID` IN (4,5,6))
			$sql = "SELECT `listID`,`timeCreated`,`timeUpdated`,`listName`, `groupID`,`groupPermissions` 
			FROM `lists` 
			WHERE {$_SESSION['groupsQuery']} 
			AND `isDeleted`= 0" ;
		elseif ( !$signedIn && $confirmedDevice  ):
			//not signed in but
			//known device, we can return all with sharing= everyone
			$sql = "SELECT `listID`,`timeCreated`,`timeUpdated`,`listName`, `groupID`,`groupPermissions` 
			FROM `lists` 
			WHERE $everybodyQuery
			AND `isDeleted`= 0 " ;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		$stmt = mysqli_prepare($connection, $sql);
		$execute = mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		if( $result ):
			$json = parseData( $result );
		else:
			$json = jsonDbError();
		endif;
		break;

	case "insert-list":
		//add a new list
		$listName = $_REQUEST['listName'];
		$sql = "INSERT INTO `$listsTb` (`listName`,`serveruserID`,`groupID`) 
		VALUES (?,?,?)";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'sii', $listName, $_SESSION['serveruserID'], $groupID );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
            $json = jsonDbError();
		else:
			$insertID = mysqli_insert_id( $connection );
			$json = "{ \"errors\": \"none\", \"insertID\": $insertID }";
		endif;
		break;

	case "update-list":
		//only allow list owner to change this
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, $listsTb, "listID", $_REQUEST['listID'] );
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;

			$sql = 	"UPDATE `$listsTb` SET `listName`=?,`groupID`=?, groupPermissions=? WHERE `listID`=?";
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;

		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'sisi', $_REQUEST['listName'], $_REQUEST['groupID'], 
		  $_REQUEST['groupPermissions'], $_REQUEST['listID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;

	case "bin-list":
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, $listsTb, "listID", $_REQUEST['listID'] );
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;

			$sql = "UPDATE `$listsTb` SET `isDeleted`= 1 WHERE `listID`=?";
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_REQUEST['listID'] );
		$execute = mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		if(!$result):
			$json = jsonDbError();
		endif;
		break;

	case "delete-list":
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, $listsTb, "listID", $_REQUEST['listID'] );
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		//nb foreign key constraint will delete all related items
		$sql = "DELETE FROM `$listsTb` WHERE `listID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_REQUEST['listID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;

//items
	case "search":
		$param = "%{$_REQUEST['q']}%";

		if( $signedIn ):
			//can rtn all owner and sharing results
			$sql = "SELECT * FROM `items`
			LEFT JOIN `lists` USING (`listID`)
			WHERE ( `summary` LIKE ? OR `description` LIKE ? )
			AND `items`.`isDeleted`= 0
			AND {$_SESSION['groupsQuery']}
			AND `isDone`= 0";
		elseif ( !$signedIn && $confirmedDevice  ):
			//not signed in but
			//known device, we can return all with sharing= everyone
			$sql = "SELECT * FROM `items`
			LEFT JOIN `lists` USING (`listID`)
			WHERE ( `summary` LIKE ? OR `description` LIKE ? )
			AND `items`.`isDeleted`= 0
			AND $everybodyQuery
			AND `isDone`= 0";
		else:
			$json = "{ \"errors\": \"not signed in, and not\"}";
			break;
		endif;
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'ss', $param, $param );
		$execute = mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		if( $result ):
			$json = parseData( $result );
		else:
			$errors ="could not search";
			$json = "{ \"errors\": \"$errors\"}";
		endif;
		break;
	
	case "fetch-items":
		//items for 1 list please, thanx
		//nb JOIN with lists is to get item owner and group for groupsQuery clause
		if( $signedIn ):
			$sql = "
			SELECT `listItemID`,`items`.`listID`,`summary`,`description`,`url`,DATE(`dtstart`) AS `d`,
			TIME(`dtstart`) AS `t1`, TIME(`dtend`) AS `t2`,
			`geoLocation`, `items`.`timeCreated`, `items`.`timeUpdated`, `tags` 
			FROM `items` 
			INNER JOIN `lists` USING (`listID`)
			WHERE `listID`=?
			AND {$_SESSION['groupsQuery']}
			AND `isDone`= 0
			AND `items`.`isDeleted`= 0";
		elseif ( !$signedIn && $confirmedDevice  ):
			$sql = "
			SELECT `listItemID`,`items`.`listID`,`summary`,`description`,`url`,DATE(`dtstart`) AS `d`,
			TIME(`dtstart`) AS `t1`, TIME(`dtend`) AS `t2`,
			`geoLocation`, `items`.`timeCreated`, `items`.`timeUpdated`, `tags` 
			FROM `items` 
			INNER JOIN `lists` USING (`listID`)			
			WHERE `listID`=? 
			AND $everybodyQuery
			AND `isDone`= 0
			AND `items`.`isDeleted`= 0";
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_REQUEST['listID'] );
		$execute = mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		if( $result ):
			$json = parseData( $result );
		else:
			$json = jsonDbError();
		endif;
		break;

	case "fetch-item-by-id":
		if( $signedIn ):
			$sql = "SELECT `description`, `geoLocation`, `items`.`listID`,`listItemID`, `summary`, `tags`, `items`.`timeCreated`,
			`items`.`timeUpdated`,`url`, TIME(`dtstart`) AS `t1`, TIME(`dtend`) AS `t2`, DATE(`dtstart`) AS `d` 
			FROM `items` 
			JOIN `lists` USING(`listID`)
			WHERE `listItemID`=? 
			AND {$_SESSION['groupsQuery']}";
		elseif ( !$signedIn && $confirmedDevice  ):
			$sql = "SELECT `description`, `geoLocation`, `items`.`listID`,`listItemID`, `summary`,`tags`, `items`.`timeCreated`,
			`items`.`timeUpdated`,`url`, TIME(`dtstart`) AS `t1`, TIME(`dtend`) AS `t2`, DATE(`dtstart`) AS `d` 
			FROM `items` 
			INNER JOIN `lists` USING(`listID`)
			WHERE `listItemID`=? 
			AND $everybodyQuery";
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;

		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['listItemID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( $result ):
			$json = parseData( $result );
		else:
			$json = jsonDbError();
		endif;			
		break;

	case "get-research-notes":
		if( $signedIn ):
			//data for list item
			$sql = "SELECT * 
			FROM `research`.`research` 
			WHERE `listItemID`=? 
			AND {$_SESSION['groupsQuery']}";
		elseif ( !$signedIn && $confirmedDevice  ):
			//data for list item
			$sql = "SELECT * 
			FROM `research`.`research` 
			WHERE `listItemID`=? 
			AND $everybodyQuery";
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['listItemID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( $result ):
			$json = parseData( $result );
		else:
			$json = jsonDbError();
		endif;			
		break;

	case "insert-item":
		//sharing = the user will only see lists shared with everyone if they are not signed in but confirmed device
		//so they cant add to a list that isnt everyone
		//add a new item to a list
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, $listsTb, "listID", $_REQUEST['listID'] );
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		//parse d and t1, t2 to create dtstart and dtend
		$listID = $_REQUEST['listID'];
		$summary = $_REQUEST['summary'];
		$description =$_REQUEST['description'];
		$url =$_REQUEST['url'];
		$geoLocation =$_REQUEST['geoLocation'];
		$tags = $_REQUEST['tags'];
		$dtstart = date("Y-m-d H:i:s", strtotime("{$_REQUEST['t1']} {$_REQUEST['d']}"));
		$dtend   = date("Y-m-d H:i:s", strtotime("{$_REQUEST['t2']} {$_REQUEST['d']}"));
		$sql = "INSERT INTO `$itemsTb` 
		(`listID`,`dtstart`,`dtend`,`tags`,`summary`,`description`,`url`,`geoLocation`) 
		VALUES (?,?,?,?,?,?,?,?)";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'isssssss', $listID, $dtstart, $dtend, $tags,$summary,$description,$url,$geoLocation );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
            $json = jsonDbError();
		else:
			$insertID = mysqli_insert_id( $connection );
			$json = "{ \"errors\": \"none\", \"insertID\": $insertID }";	
		endif;
		break;

	case "update-item":
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, $listsTb, "listID", $_REQUEST['listID'] );
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"permission denied\" }";
				break;
			endif;
		
			$listItemID = $_REQUEST['listItemID'];
			$listID = $_REQUEST['listID'];  
			$summary = $_REQUEST['summary']; 	
			$description = $_REQUEST['description']; 
			$url = $_REQUEST['url']; 
			$geoLocation = $_REQUEST['geoLocation']; 
			$tags = $_REQUEST['tags']; 
			//parse d and t1, t2 to create dtstart and dtend
			if( $_REQUEST['d'] == "" ) {
				$dtstart = null;
				$dtend = null;
			} else {
				$dtstart = date("Y-m-d H:i:s", strtotime("{$_REQUEST['t1']} {$_REQUEST['d']}"));
				$dtend   = date("Y-m-d H:i:s", strtotime("{$_REQUEST['t2']} {$_REQUEST['d']}"));				
			}


			$sql = "UPDATE `items`
			SET `summary`=?,`description`=?,`url`=?,`geoLocation`=?,`tags`=?,`dtstart`=?,`dtend`=? 
			WHERE `listItemID`=? ";

		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'sssssssi', $summary,$description,$url,$geoLocation,$tags,
		$dtstart,$dtend,$listItemID );
		$execute = mysqli_stmt_execute($stmt);
		//need to get the number of rows=1, because this will execute ok even if no row was changed
		if( !$execute ):
			$json = jsonDbError();
		elseif( mysqli_stmt_affected_rows( $stmt ) == 0 ):
			$json ="{ \"errors\":\"nothing updated\" }";
		endif;
		break;

	case "item-done":
		//needs perm
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, $listsTb, "listID", $_REQUEST['listID'] );
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		
		$sql = "UPDATE `$itemsTb` SET `isDone`= 1 WHERE `listItemID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_REQUEST['listItemID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;

	case "bin-item":
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, $listsTb, "listID", $_REQUEST['listID'] );
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		$sql = "UPDATE `$itemsTb` SET `isDeleted`=0 WHERE `listItemID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_REQUEST['listItemID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;

	case "delete-item":
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, $listsTb, "listID", $_REQUEST['listID'] );
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		$sql = "DELETE FROM `$itemsTb` WHERE `listItemID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_REQUEST['listItemID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;

	default:
            $errors = "please stop Dave, I'm frightened";
            $json = "{ \"errors\": \"$errors\"}";

endswitch;

if( isset($stmt) ) mysqli_stmt_close( $stmt );
mysqli_close( $connection );

//flush results to client
echo $json;
