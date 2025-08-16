<?php
/*
	program location
		/apps/books/books-ep.php

	REQUEST client 
		various UI making  AJAX calls to this process
		call is sent by both POST AND GET, hence the use of REQUEST
	returns
		errors  	default = 'none' else ... what went wrong
		insertID  for an insert
		array of data
*/

//make sure user is signed in
session_start();
$PATH = '/etc/brainbox/brainbox.ini';
$ini = parse_ini_file($PATH);
include $ini['webUIRoot'] . $ini['libPath'] . "homeserverFunctions.php";

//set the header
header("Content-Type: application/json");

//set debug
$debug = false;
//no reports please
error_reporting(0);

//set default reply
$json ="{ \"errors\":\"none\" }";
//set the db
$db  = "books";

//create JSON data packet
function parseData( $result ) {
	$data = [];
	while( $row = mysqli_fetch_assoc( $result ) ): 
		$data[] = $row;
	endwhile;
	//stringify arr for json
	$data = json_encode( $data );
	$json ="{\"data\":$data,\"errors\":\"none\"}";
	return $json;						
} 

//check for a command
if( empty($_REQUEST['command']) ):
	echo "{ \"errors\":\"no command given\" }";
	exit;
endif;

//conn to db
if( !$connection = mysqli_connect( $ini['s'], $ini['u'], $ini['p'], $db ) ):
	echo "{ \"errors\":\"could not connect to db\" }";
	exit;
endif;

switch( $_REQUEST['command'] ):

	case "search-books":
		//check for q
		if( empty( $_REQUEST['q'] ) || !isset( $_REQUEST['q'] ) ):
			echo "{\"errors\":\"no query string specified\"}";
			exit;
		endif;
		//TODO a full text key is available
		$q = "%{$_REQUEST['q']}%";
		$sql = "SELECT `bookID`, `bookTitle`, `bookAuthor`, `url`, `filePath`
		FROM `books`
		WHERE `bookTitle` LIKE ? OR `bookAuthor` LIKE ? OR `comment` LIKE ?
		AND `serveruserID`=? 
		AND `isDeleted`='false' ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "sssi", $q, $q, $q, $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot search your books\" }";				
		else:
			$json = parseData( $res ); 	
		endif;
		break;

	case "get-book-by-id":
		$sql = "SELECT * 
		FROM `books`
		WHERE bookID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['bookID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot fetch book data\" }";				
		else:
			$json = parseData( $res ); 	
		endif;
		break;

	case "add-book":

		if ( $_FILES["my_file"]["error"] == UPLOAD_ERR_OK ) {

			$serverParentDir = $ini['uploadPath'] . $_SESSION['serverUserHomeDir'] . $ini['booksDir']; // ie /srv/usb/user_name/books/  
			$dbParentDir     = $ini['aliasPath'] . $_SESSION['serverUserHomeDir'] . $ini['booksDir']; //ie /hdd/user_name/books/
			$baseName = basename($_FILES["my_file"]["name"]);
			//fill whitespace with underscores for fs and alias filepath
			$baseName = str_replace(" ", "_", $baseName );
			$uploadPath = $serverParentDir . $baseName;
			$dbPath = $dbParentDir . $baseName;

			//if book name already exists in the dir, skip
			if(is_file($uploadPath)) {
				$json ="{\"errors\":\"$baseName is already uploaded.\"}";
				break;
			}

			//upload current book
			if( !move_uploaded_file( $_FILES["my_file"]["tmp_name"], $uploadPath ) ):
				$json ="{\"errors\":\"I could not move $baseName to the server, the upload path is $uploadPath\"}";
				break;
			endif;

			// generate db query
			$sql = "INSERT INTO `books`
			( `serveruserID`,`groupID`,`genre`,`bookAuthor`, `bookTitle`, `filePath`, `comment`, `tags` ) 
			VALUES ( ?,?,?,?,?,?,?,? )";
			$stmt = mysqli_prepare( $connection ,$sql );
			mysqli_stmt_bind_param( $stmt, "iissssss", $_SESSION['serveruserID'], $_SESSION['userDefaults']['mediaGroupID'], $_REQUEST['genre'], 
			$_REQUEST['bookAuthor'], $_REQUEST['bookTitle'], $dbPath, $_REQUEST['comment'], $_REQUEST['tags'] );
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				$sqlError = mysqli_error($connection);				
				$json ="{\"errors\":\"$sqlError\"}";
				//rm the uploaded file
				unlink( $uploadPath );
			endif;

		}
		else {
			$json ="{\"errors\":\"There was an error with upload, PHP cannot upload the book\"}";
	  	}

		//TODO text indexer function

		break;

	case "index-book":
		//TODO run a class to create an inverted index of the book contents
		//this should be run by inotify ... 

		break;

	case "update-book":
		$sql = "UPDATE `books` 
		SET `bookTitle`=?,`bookAuthor`=?, `tags`=?, `comment`=?, `genre`=? WHERE `bookID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "sssssi", $_REQUEST['bookTitle'], $_REQUEST['bookAuthor'], $_REQUEST['tags'], $_REQUEST['comment'], 
		$_REQUEST['genre'], $_REQUEST['bookID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot update the book data\"}";				
		endif;
		break;

	case "bin-book":
		$sql = "UPDATE `books` SET `isDeleted`='true' WHERE bookID=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['bookID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot put the book in the dustbin\"}";				
		endif;
		break;
	
	case "delete-book":
		//turn of autocommit
		mysqli_autocommit( $connection, false );

		//select the filePath first
		$sql = "SELECT `filePath` FROM `books` WHERE `bookID` = ?";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['bookID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		$row = mysqli_fetch_assoc( $result );
		$realPath = str_replace( $ini['aliasPath'], $ini['uploadPath'], $row['filePath']);

		//try to del from the tb
		$sql2 = "DELETE FROM `books` WHERE bookID = ?";
		$stmt = mysqli_prepare( $connection, $sql2 );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['bookID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot delete the book from the database, the book has not been deleted\"}";
			echo mysqli_error($connection);
			exit;
		else:
			//del the file
			if( !unlink( $realPath ) ):
				$json ="{\"errors\":\"cannot delete the book from the file system, database is unchanged\"}";
				mysqli_rollback( $connection );
			else:
				mysqli_commit( $connection );
			endif;
		endif;
		break;

	case "archive-book":
		//TODO move to archive dir, flag as archived in tb
		$json ="{\"errors\":\"this is not ready yet\"}";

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
