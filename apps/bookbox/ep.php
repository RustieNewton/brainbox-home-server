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

//set the output format, nb must be here, as functions below may return json and exit
header( 'Content-Type: application/json' );

include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; // starts a session, generates $ini arr from /etc/brainbox/brainbox.ini
include $webUIRoot. $libPath . "epFunctions.php";
include $webUIRoot. $libPath . "dbFunctions.php";

checkSignIn(); // exits/bails if no session set, no output

//confirm not timed out
checkTimeout($ini); // exits/bails if timed out, no output

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command

//no reports please
error_reporting(0);

//default output
$json = "{ \"errors\": \"none\"}";

//try to connect to db
$db = "books";
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

switch( $_REQUEST['command'] ):

	case "search-books":
		//check for q
		if( empty( $_REQUEST['q'] ) || !isset( $_REQUEST['q'] ) ):
			echo "{\"errors\":\"no query string specified\"}";
			exit;
		endif;
		//nb we only need limited cols at this point
		$q = "%{$_REQUEST['q']}%";
		$sql = "SELECT `bookID`, `bookTitle`, `bookAuthor`, `url`, `filePath`
		FROM `books` JOIN `fs`.`fs` USING (`fsID`)
		WHERE `bookTitle` LIKE ? 
		OR `bookAuthor` LIKE ? 
		OR `comment` LIKE ?
		AND {$_SESSION['groupsQuery']} 
		AND `isDeleted`=0 
		AND `isArchived`=0
		AND `isScrambled`=0 ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "sss", $q, $q, $q );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();			
		else:
			$res = mysqli_stmt_get_result( $stmt );
			$json = parseData( $res ); 	
		endif;
		break;

	case "get-book-by-id":
		$sql = "SELECT *  FROM `books` JOIN `fs`.`fs` USING (`fsID`) WHERE `bookID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['bookID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();			
		else:
			$res = mysqli_stmt_get_result( $stmt );
			$json = parseData( $res ); 	
		endif;
		break;
	case "browse-books":
		#validate data
		if( empty( $_REQUEST['limit'] ) ):
			//set default
			$n = 50; //FIXME this could be put in brainbox.ini and apply to all fetches of this kind
		else:
			$n = $_REQUEST['limit'];
		endif;
		if( empty( $_REQUEST['offset'] ) ):
			$o = 0;
		else:
			$o = $_REQUEST['offset'];
		endif;
		$sql = "SELECT *  FROM `books` JOIN `fs`.`fs` USING (`fsID`)
		ORDER BY `bookID`
		LIMIT ? OFFSET ?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ii", $n, $o );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();			
		else:
			$res = mysqli_stmt_get_result( $stmt );
			$json = parseData( $res ); 	
		endif;
		break;
	case "add-book-from-file":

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
				$json = jsonDbError();
				//rm the uploaded file
				unlink( $uploadPath );
			endif;

		}
		else {
			$json ="{\"errors\":\"There was an error with upload, PHP cannot upload the book\"}";
	  	}
		//add to db  

		break;
	case "add-remote-book":

		//download a book from a url resource or add the url
		if( $_REQUEST['download'] == 'true' ): //nb a str not bool

			mysqli_autocommit($connection, false );

			//fetch the book hither
			//nb POSS file_get_contents() won't work with https, which is basically everyone now
			$fileData = file_get_contents( $_REQUEST['url']);
			if( !$fileData ):
				$json = "{ \"errors\": \"could not copy from from internet: err = $fileData \"}";
				break;
			endif;
			
			$basename = str_replace(" ", "_", $_REQUEST['title']);
			$extension = pathinfo( $_REQUEST['url'], PATHINFO_EXTENSION );
			//construct a destination 
			$dest = $uploadPath . $booksDir . "$basename.$extension";
			$copy = file_put_contents( $dest, $fileData );
			if( !$copy ):
				$json = "{ \"errors\": \"copied book ok, but could not write to fs\"}";
				break;
			endif;
			$aliasPath = str_replace( $uploadPath, $aliasPath, $dest );
			//get some file data for fs table
			if( is_file( $dest ) ):
				$filesize = filesize( $dest );
				$atime = fileatime($dest);
				$mtime = filemtime($dest);
				$ctime = filectime( $dest);
			endif;
			//add to fs table and get new id
			//FIXME could get filesize and atime ctime mtime etc
			$sql = "INSERT INTO `fs`.`fs` ( `serveruserID`,`groupID`,`filePath`,`filesize`,`atime`,`mtime`,`ctime` )
			VALUES ( ?,?,?,?,?,?,? )";
			$stmt = mysqli_prepare( $connection ,$sql );
			mysqli_stmt_bind_param( $stmt, "iisiiii", $_SESSION['serveruserID'], $_REQUEST['groupID'], $aliasPath, 
			$filesize, $atime, $mtime, $ctime );
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):				
				$json = jsonDbError();
				//rm the uploaded file
				unlink( $dest );
				break;
			endif;
			$fsID = mysqli_insert_id($connection);

			$sql = "INSERT INTO `books`
			( `fsID`,`genre`,`bookAuthor`, `bookTitle`, `comment`, `tags` ) 
			VALUES ( ?,?,?,?,?,? )";
			$stmt = mysqli_prepare( $connection ,$sql );
			mysqli_stmt_bind_param( $stmt, "isssss", $fsID,$_REQUEST['genre'], $_REQUEST['author'], $_REQUEST['title'],  
			$_REQUEST['comment'], $_REQUEST['tags'] );
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):				
				$json = jsonDbError();
				//rm the uploaded file
				unlink( $dest );
				mysqli_rollback( $connection );
			endif;
		else:
			//we have a remote url, and no file fetch
			$sql = "INSERT INTO `books`
			( `serveruserID`,`groupID`,`genre`,`bookAuthor`, `bookTitle`, `url`, `comment`, `tags` ) 
			VALUES ( ?,?,?,?,?,?,?,? )";
			$stmt = mysqli_prepare( $connection ,$sql );
			mysqli_stmt_bind_param( $stmt, "iissssss", $_SESSION['serveruserID'], $_REQUEST['groupID'],
			$_REQUEST['genre'], $_REQUEST['author'], $_REQUEST['title'], $_REQUEST['url'], 
			$_REQUEST['comment'], $_REQUEST['tags'] );
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):				
				$json = jsonDbError();
			endif;

		endif;
		break;
	case "update-book":
		//nb this works for local files and urls
		$sql = "UPDATE `books` 
		SET `bookTitle`=?,`bookAuthor`=?, `tags`=?, `comment`=?, `genre`=? 
		WHERE `bookID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "sssssi", $_REQUEST['bookTitle'], $_REQUEST['bookAuthor'], $_REQUEST['tags'], $_REQUEST['comment'], 
		$_REQUEST['genre'], $_REQUEST['bookID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();				
		endif;
		break;
	case "get-book-genres":
		include $webUIRoot. $libPath . "/data/bookGenresArray.php";
		$data = json_encode( $genres );
		$json = "{ \"errors\": \"none\", \"data\": $data }";
		break;
	case "bin-book-file":
		$sql = "UPDATE fs.fs 
		SET `isDeleted`=1 
		WHERE fsID=
		(SELECT fsID FROM books WHERE bookID=? ) ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['bookID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();			
		endif;
		break;
	case "bin-book-url";
		//how do we handle this ??
		//we have a url but the isDeleted flag only exists in the fs table
		break;
	case "delete-book-file":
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
			$json =jsonDbError();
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
	case "delete-book-url":
		//we have a url res
		break;
	case "archive-book-file":
		//TODO move to archive dir, flag as archived in tb
		//set fs.fs to isArchived
		//mv file to archive somewhere
		$json ="{\"errors\":\"this is not ready yet\"}";
		break;
	case "export-book-file":
		//we need a usb attachment
		//we need to find it on the system lsblk
		//mount it
		//mv 
		//unmount
		//update db
		//say thank you
		break;
	case "get-wishes":
		$sql = "SELECT * FROM `wishlist` WHERE {$_SESSION['groupsQuery']} ";
		$stmt = mysqli_prepare( $connection, $sql );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		else:
			$res = mysqli_stmt_get_result( $stmt );
			$json = parseData( $res ); 	
		endif;
		
		break;
	case "get-wish-by-id":
		$sql = "SELECT *  FROM `wishlist` WHERE wishID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['wishID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json = jsonDbError();
		else:
			$json = parseData( $res ); 	
		endif;
		break;
	case "add-new-wish":
		// generate db query
		$sql = "INSERT INTO `wishlist`
		( `serveruserID`,`groupID`,`title`,`author`, `comment` ) 
		VALUES ( ?,?,?,?,? )";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iisss", $_SESSION['serveruserID'], $_REQUEST['groupID'], 
		$_REQUEST['title'], $_REQUEST['author'], $_REQUEST['comment'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$sqlError = jsonDbError();
		else:
			$wishID = mysqli_insert_id($connection);
			$json ="{\"errors\":\"none\", \"wishID\":\"$wishID\"}";
		endif;
		break;
	case "update-wish":
		$sql = "UPDATE `wishlist` SET title=?,author=?,comment=?,groupID=? WHERE wishID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "sssii", $_REQUEST['title'], $_REQUEST['author'], $_REQUEST['comment'],
		$_REQUEST['groupID'], $_REQUEST['wishID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;
	case "delete-wish":
		//nb don't bother with dustbin
		$sql = "DELETE FROM `wishlist` WHERE wishID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['wishID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;

	default:
		//serialse whatever was sent
		$data = json_encode( $_REQUEST );
		$json = "{ \"echo\": $data }";				
endswitch;

if( $stmt ) mysqli_stmt_close( $stmt );

//commit anything in case we forgot
mysqli_autocommit($connection, true );

//close the connection
mysqli_close( $connection );

//return the result
echo $json;