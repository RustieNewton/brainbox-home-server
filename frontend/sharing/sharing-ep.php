<?php
/*
	ep for sharing database
	db = sharing
	tables =
		groupNames;
		userGroups
*/

//set the output format, nb must be here, as functions below may return json and exit
header( 'Content-Type: application/json' );

include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; // starts a session, generates $ini arr from /etc/brainbox/brainbox.ini
include $webUIRoot. $libPath . "epFunctions.php";
include $webUIRoot. $libPath . "dbFunctions.php";

//confirm not timed out
$signedIn = checkSignIn(); // exits/bails if timed out, no output
$confirmedDevice = checkForConfirmedDevice(); //epFunctions bool

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command

//no reports please
error_reporting(0);

//default output
$json = "{ \"errors\": \"none\"}";

//try to connect to db
$db = "sharing";
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

switch( $_REQUEST['command'] ):

	case "fetch-groups-and-permissions":
		// 	//leave this 
	    // 	$sql = "SELECT groupID, groupName FROM `groupNames` WHERE `serveruserID`=? AND isCustom=1";
		// 	$stmt = mysqli_prepare($connection, $sql);
		// 	mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		// 	$execute = mysqli_stmt_execute($stmt);
		// 	$result = mysqli_stmt_get_result($stmt);
		// 	//$arr = mysqli_fetch_all( $result );
		// 	$arr =[];
		// 	while($row = mysqli_fetch_assoc($result)):
		// 		$arr[] = $row;
		// 	endwhile;
		// 	$groups = json_encode( $arr );
	    // 	$permissionsArray = [ ["Permissions"=>"r-"], ["Permissions"=>"rw"] ];
	    //     $permissions = json_encode( $permissionsArray );
	    //     $json = "{\"errors\":\"none\",\"groups\":$groups,\"permissions\":$permissions}";
         break;

	case "fetch-groups":

		//rtn only groups owned by the user plus system group names such as everybody, nobody
		$sql = "SELECT `groupID`,`groupName`,`isCustom` FROM `groupNames` WHERE `isCustom`=0 
		UNION 
		SELECT `groupID`,`groupName`,`isCustom` FROM `groupNames` WHERE `serveruserID`=? ";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		if( $result ):
			$json = parseData( $result );
	    else:
			$errors = "could not fetch groups";
		endif;
		break;
		
	case "add-group":
		//make sure the owner of the new group is the signed in user
		//don't need isCustom, default=1
		$sql = "INSERT INTO `groupNames` (`groupName`,`serveruserID`) VALUES (?,?)";
		$stmt = mysqli_prepare($connection, $sql);
		$isCustom = 1;
		mysqli_stmt_bind_param($stmt,'si', $_REQUEST['groupName'], $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = "{ \"errors\": \"could not add sharing group\"}";
	    else:
			$lastID = mysqli_insert_id( $connection );
			$json = "{\"errors\":\"none\",\"id\":$lastID}";
		endif;
		break;
		
	case "update-group":
		$sql = "UPDATE `groupNames` 
		SET `groupName`=? 
		WHERE `groupID`=?  
		AND serveruserID=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'sii', $_REQUEST['groupName'], $_REQUEST['groupID'], $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = "{ \"errors\": \"could not update group\"}";
		elseif( mysqli_affected_rows( $stmt )  == 0 ):
			$json = "{ \"errors\": \"no update\" }";
		endif;
		break;
		
	case "delete-group":
		//make sure the user owns the group name
		$sql = "DELETE FROM `groupNames` WHERE `groupID`=?  AND serveruserID=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'ii', $_REQUEST['groupID'], $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = "{ \"errors\": \"could not delete sharing group\" }";
		elseif( mysqli_affected_rows( $stmt )  == 0 ):
			$json = "{ \"errors\": \"no delete\" }";
		endif;	
		break;
		
	case "fetch-usergroups":
		$sql = "SELECT `userGroups`.*,`groupName`,`serverUser` 
		FROM `userGroups` 
		JOIN `pwd`.`users` USING (`serveruserID`)
		JOIN `groupNames` USING (`groupID`)";
		$stmt = mysqli_prepare($connection, $sql);
		$execute = mysqli_stmt_execute($stmt);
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
		$sql = "INSERT INTO `userGroups` (`serveruserID`,`groupID`,`permissions`) VALUES (?,?,?)";
		$stmt = mysqli_prepare($connection, $sql);
		$isCustom = 1;
		mysqli_stmt_bind_param($stmt,'iis', $_REQUEST['serveruserID'], $_REQUEST['groupID'], $_REQUEST['permissions'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = "{ \"errors\": \"could not add user to the group\"}";
			echo mysqli_error( $connection );
	    	else:
			$lastID = mysqli_insert_id( $connection );
			$json = "{\"errors\":\"none\",\"id\":$lastID}";
		endif;	
		break;
			
	case "update-usergroup":
		//make sure the user owns the group
		//cheat for now
		$_REQUEST['permissions'] = "r-";
		$sql = "UPDATE `userGroups` 
		SET `permissions`=?,groupName=? 
		WHERE `usergroupID`=? 
		AND `serveruserID`={$_SESSION['serveruserID']}";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param( $stmt,'ssi', $_REQUEST['permissions'], $_REQUEST['groupName'], $_REQUEST['usergroupID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = "{ \"errors\": \"could not change user in the group\"}";
	    else:
			$lastID = mysqli_insert_id( $connection );
			$json = "{\"errors\":\"none\",\"id\":$lastID}";
		endif;
		break;

	case "delete-user-from-usergroup":
		//make sure the user owns the group name
		//the app should only offer groups the user controls
		$sql = "DELETE FROM `userGroups` WHERE `usergroupID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_REQUEST['usergroupID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = "{ \"errors\": \"could not delete user group\"}";
		endif;	
		break;

	default:
		$errors = "please stop Dave, I'm frightened";
		$json = "{ \"errors\": \"$errors\"}";

endswitch;

if( isset($stmt) ) mysqli_stmt_close( $stmt );
mysqli_close( $connection );

echo $json;
