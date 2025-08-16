<?php
/* ep for notes */


//set the output format
header( 'Content-Type: application/json' );

include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; // starts a session, generates $ini arr from /etc/brainbox/brainbox.ini
include $webUIRoot. $libPath . "epFunctions.php";
include $webUIRoot. $libPath . "dbFunctions.php";

$signedIn = checkSignIn(); // bool user can have all results

//try to connect to db
$db = "notes";
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

//has  device has been registered while signed in?
$confirmedDevice = checkForConfirmedDevice(); //epFunctions bool

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command

//debug
$debug = false;

//no reports please
error_reporting(0);

//default output
$json = "{\"errors\":\"none\"}";


switch( $_REQUEST['command'] ):

	// case "fetch-notes-in-batches":
		// 	//fetch the first 30 starting with 'lowestID' TODO in pages?
		// 	$limit = 30;
		// 	$sql = "SELECT * FROM `notes` WHERE `noteID` > ? LIMIT ? ";
		// 	$stmt = mysqli_prepare( $connection, $sql );
		// 	mysqli_stmt_bind_param( $stmt, "ii", $_REQUEST['lowestID'], $limit );
		// 	$execute = mysqli_stmt_execute( $stmt );
		// 	$result = mysqli_stmt_get_result( $stmt );
		// 	if( $result ):
		// 		$json = parseData( $result );
		// 	else:
		// 		$errors = "could not fetch notes in batches";
		// 		$json = "{ \"errors\": \"$errors\"}";
		// 	endif;
		// 	break;

	case "fetch-by-id":
		
		if( $signedIn ):
			//can rtn all owner and sharing results
			$sql = "SELECT * 
			FROM `notes` 
			WHERE `noteID` = ?
			AND `isDeleted`='false'
			AND {$_SESSION['groupsQuery']} ";

		elseif ( $signedIn == false && $confirmedDevice ==true ):
			//known device, we can return all witg sharing= everyone
			$sql = "SELECT * 
			FROM `notes` 
			WHERE `noteID` = ?
			AND `isDeleted`='false'
			AND `groupID` = (SELECT `groupID` FROM `sharing`.`groupNames` WHERE `groupName`='Everybody' ) ";
		else:
			$json = "{ \"errors\": \"not signed in\"}";
			break;
		endif;
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['noteID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( $result ):
			$json = parseData( $result );
		else:
			$errors = "could not fetch note data";
			$json = "{ \"errors\": \"$errors\"}";
		endif;			
		break;
	
	case "search-notes":
		$q = "%{$_REQUEST['q']}%";
		
		if( $signedIn ):
			//can rtn all owner and sharing results
			$sql = "SELECT * FROM `notes` 
			WHERE ( `title` LIKE ? OR `content` LIKE ? OR `tags` LIKE ? )
			AND `isDeleted`='false'
			AND {$_SESSION['groupsQuery']}";
		elseif ( !$signedIn && $confirmedDevice ):
			//known device, we can return all witg sharing= everyone
			$sql = "SELECT * FROM `notes` 
				WHERE ( `title` LIKE ? OR `content` LIKE ? OR `tags` LIKE ? )
				AND `isDeleted`='false'
				AND `groupID` = (SELECT `groupID` FROM `sharing`.`groupNames` WHERE `groupName`='Everybody' )";
		else:
			$json = "{ \"errors\": \"search notes - confirmed =$confirmedDevice\"}";
			break;
		endif;
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "sss", $q, $q, $q );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( $result ):
			$json = parseData( $result );
		else:
			$errors = "could not search notes";
			$json = "{ \"errors\": \"$errors\"}";
		endif;
		break;

	case "add-note":
		//write the query
		//nb we dont nee to worry about checking signin
		//because the browser doesnt display add UI unless user is in
		$sql = "INSERT INTO `notes` (`title`,`content`,`tags`,`serveruserID`,`groupID`,`groupPermissions` ) 
		VALUES ( ?,?,?,?,?,? )";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "sssiis", $_REQUEST['title'], $_REQUEST['content'], $_REQUEST['tags'], 
		$_SESSION['serveruserID'], $_REQUEST['groupID'], $_REQUEST['groupPermissions'] ); 
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$dbError = mysqli_error( $connection );
			$json = "{\"errors\":\"could not add note\", \"dbError\":\"$dbError\"}";
		else:
			$insertID = mysqli_insert_id( $connection );
			$json = "{\"errors\":\"none\", \"noteID\":\"$insertID\"}";
		endif;
		break;

	case "update-note":
		$sql = "UPDATE `notes` 
		SET title=?,content=?,tags=?,`url`=?, groupPermissions=?,groupID=? 
		WHERE `noteID`=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param($stmt, "sssssii", $_REQUEST['title'], $_REQUEST['content'], $_REQUEST['tags'],
		$_REQUEST['url'], $_REQUEST['groupPermissions'], $_REQUEST['groupID'], $_REQUEST['noteID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$errors = "I could not update note";
			$json = "{ \"errors\": \"$errors\"}";
		endif;
		break;

	case "delete-note":
		$id = $_REQUEST['noteID'];
		$sql = "DELETE FROM `notes` WHERE `noteID`=?";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['noteID'] ); 
		$execute = mysqli_stmt_execute( $stmt ); 
		if( !$execute ):
			$errors .= "I could not delete the note";
			$json = "{ \"errors\": \"$errors\"}";
		endif;
		break;

	case "bin-note":
		$sql = "UPDATE `notes` SET `isDeleted`='true' WHERE `noteID`=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param($stmt, "i", $_REQUEST['noteID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$errors .= "I could not put the note in the dustbin";
			$json = "{ \"errors\": \"$errors\"}";
		endif;
	    break;

	//export
	case "export-notes-csv":
	    
	    break;

	case "export-notes-sql":

	    break;

	case "email-note":
	    //args 1 url 2 dest email 3 message 

	    break;

	default:
	    $errors = "please stop Dave, I'm frightened";
	    $json = "{ \"errors\": \"$errors\"}";

endswitch;

if( isset($stmt) ) mysqli_stmt_close( $stmt );
mysqli_close( $connection );

//flush results to client
echo $json;
