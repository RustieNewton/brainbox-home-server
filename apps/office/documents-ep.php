<?php
/*
    ep for documents
*/
//set the header
header("Content-Type: application/json");

//include header
include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; //no header else cant access if admin passwd in use
#need brainbox.ini
#$PATH = '/etc/brainbox/brainbox.ini';
#$ini = parse_ini_file($PATH);
include $ini['webUIRoot'] . $ini['libPath'] . "epFunctions.php";
include $ini['webUIRoot'] . $ini['libPath'] . "dbFunctions.php";
require_once $ini['webUIRoot'] . $ini['libPath'] . "logFunctions.php";
require_once $ini['webUIRoot'] . $ini['libPath'] . "defuse/defuse-crypto.phar";
use Defuse\Crypto\Key; //these classes are used in passwords-ep and other places
use Defuse\Crypto\Crypto;
use Defuse\Crypto\Exception;
use Defuse\Crypto\Exception\WrongKeyOrModifiedCiphertextException;

session_start();

checkSignIn(); // exits/bails if no session set, no output

//confirm not timed out
checkTimeout($ini); // exits/bails if timed out, no output

//make sure there is a command
checkForCommand();

//make sure there is a db conn
$db = "documents";
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

//set debug
$debug = false;

//no reports please
error_reporting(0);

//set default reply
$json ="{ \"errors\":\"none\" }";

$cmsTb = "cms";
$documentsTb = "documents";

switch($_REQUEST['command']):
//encryption
	case "encrypt-file";
		#validate
		if( empty( $_REQUEST['filePath']) || !isset($_REQUEST['filePath']) ):
			$json ="{ \"errors\":\"no data\" }";
			break;
		endif;

		//turn off commit
		mysqli_autocommit( $connection, false );
		//find row id 
		$sql = "SELECT fsID FROM fs.fs WHERE filePath = '{$_REQUEST['filePath']}'";
		$query = mysqli_query( $connection, $sql );
		if( $query ):
			$res = mysqli_fetch_assoc( $query );
			$fsID = $res['fsID'];
		else:
			$json ="{ \"errors\":\"can't get file from fs table\" }";
			mysqli_rollback( $connection );
			break;
		endif;

		//update fs.fs 
		$sql = "UPDATE `fs`.`fs` SET `isScrambled`=1 WHERE `fsID`=$fsID";
		$query = mysqli_query( $connection, $sql );
		$affected = mysqli_affected_rows( $connection);
		// bail on failure
		if( $affected < 1 ):
			$dbErr = mysqli_error( $connection );
			$json ="{ \"errors\":\"can't update fs table\", \"dbError\":\"$dbErr\" }";
			mysqli_rollback( $connection );
			break;
		endif;
		//change path from hyperlink to absulute
		$plainPath = str_replace( $ini['aliasPath'], $ini['uploadPath'],$_REQUEST['filePath'] );
		$plaintext = file_get_contents( $plainPath );
		//bail on failure and rollback db
		if( $plaintext === false ):
			$json ="{ \"errors\":\"can't get file contents\" }";
			mysqli_rollback( $connection );
			break;
		endif;

		$raw_binary = false;
		$key = Key::loadFromAsciiSafeString( $_SESSION['serverUserKey'] );
		$cipher = Crypto::encrypt( $plaintext, $key, $raw_binary ); //tmp var 
		//bail on failure and rollback
		if( !$cipher ):
			$json ="{ \"errors\":\"can't encrypt file contents\" }";
			mysqli_rollback( $connection );
			break;
		endif;
		//write to same dest
		$cipherPath = $plainPath;
		//overwrite plaintext file with cipher text
		$put = file_put_contents( $cipherPath, $cipher ); 
		//bail on failure and rollback else commit
		if( $put ):
			//commit db
			mysqli_autocommit( $connection, true );
		else:
			$json ="{ \"errors\":\"could not save cipher to file\" }";
			//rollback db
			mysqli_rollback( $connection );
		endif;
		break;

	case "get-plaintext-from-cipherfile":
		#validate
		if( empty( $_REQUEST['filePath']) || !isset($_REQUEST['filePath']) ):
			$json ="{ \"errors\":\"no data\" }";
			break;
		endif;
		$cipherPath = str_replace( $ini['aliasPath'], $ini['uploadPath'],$_REQUEST['filePath'] );
		$cipher = file_get_contents( $cipherPath );
		//bail on failure and rollback db
		if( $cipher === false ):
			$json ="{ \"errors\":\"can't get file contents\" }";
			break;
		endif;

		$raw_binary = false;
		$key = Key::loadFromAsciiSafeString( $_SESSION['serverUserKey'] );
		$plaintext = Crypto::decrypt( $cipher, $key, $raw_binary ); //tmp var 
		//bail on failure and rollback
		if( !$plaintext ):
			$json ="{ \"errors\":\"can't decrypt file contents\" }";
			break;
		endif;

		exit;
		break;

	case "replace-cipherfile-with-plain":
		#unencrypt the file, then replace file contents with the plaintext
		break;

//folders and files
	case "fetch-folders":
		$dirPath = $ini['uploadPath'] . $_SESSION['serverUserHomeDir'] . $ini['documentsDir'];
		$paths = array_slice( scandir( $dirPath ), 2);
		$data = [];
		//isolate dirs only
		foreach( $paths as $path ):
			if( is_dir( $dirPath . DIRECTORY_SEPARATOR . $path ) ) $data[] = $path;
		endforeach; 
		//stringify arr for json
		$data = json_encode( $data );
		$json ="{ \"data\":$data, \"errors\":\"none\" }";		
		break;

	case "fetch-filepaths":
		//may rec a sub dir
		if( isset( $_REQUEST['directory'] ) ):
			$dirPath = $ini['uploadPath'] . $_SESSION['serverUserHomeDir'] . $ini['documentsDir'] . DIRECTORY_SEPARATOR . $_REQUEST['directory'];
		else:
			$dirPath = $ini['uploadPath'] . $_SESSION['serverUserHomeDir'] . $ini['documentsDir'];
		endif;
		$data = getFilePaths( $dirPath ); //this gets all paths, incl files in sub dir
		//convert to hyperlink
		foreach( $data as &$item ):
			$item = str_replace( $ini['uploadPath'], $ini['aliasPath'], $item );
		endforeach;
		//stringify arr for json
		$data = json_encode( $data );
		$json ="{ \"data\":$data, \"errors\":\"none\" }";
		break;

	case "create-directory":
		//sub dir
		if( isset( $_REQUEST['directory'] ) ):
			$dirPath = $ini['uploadPath'] . $_SESSION['serverUserHomeDir'] . $ini['documentsDir'] . DIRECTORY_SEPARATOR . $_REQUEST['directory'];
		else:
			$json ="{ \"errors\":\"no new directory name provided\" }";
			break;		
		endif;

		//create a new directory on the fs
		$dir = mkdir( $dirPath );	
		if( !$dir ):
			$json ="{ \"errors\":\"could not create new dir\" }";
			break;			
		endif;
		/*
			FUCK ME THIS WORKS! 
			the curr script doc-ep.php  is owner rshn:www-data ie not root:  
			I have added 2 lines to /etc/sudoers  /bin/chown  and /bin/chmod  
			I added superuser 'rshn' to ini file
		*/
		exec("sudo chmod 777 $dirPath");
		exec("sudo chown {$ini['superuser']} $dirPath");
		break;

	case "delete-directory":
		//there is a recursive delete function in homeserver functions
		//perhaps should put all fs functions into one place and include it when required
		//exec("sudo rm -rf $dirPath" );
		break;

//office documents
	case "search":
		$param = "%{$_REQUEST['q']}%";
		$sql = "
		SELECT `documentID`, `subject` AS `description`
		FROM `documents`
		JOIN `fs`.`fs` USING (`fsID`)
		WHERE `subject` LIKE ?
		AND `fs`.`isDeleted`= 0
		AND {$_SESSION['groupsQuery']}
		UNION
		SELECT `cmsID` AS `documentID`, `subject` AS `description` 
		FROM `cms`
		WHERE `subject` LIKE ?  
		AND `isDeleted`= 0
		AND {$_SESSION['groupsQuery']} ";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'ss', $param, $param );
		$execute = mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		if( $result ):
			$json = parseData( $result );
		else:
			$errors = mysqli_error( $connection );
			$json = "{ \"errors\": \"$errors\"}";
		endif;
		break;
	
	case "fetch-document-by-id":
		//data for document item TODO this is crap
		$sql = "SELECT * FROM `documents` WHERE `documentID`=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['documentID'] ); 
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( $result ):
			$json = parseData( $result );
		else:
			$json = "{ \"errors\": \"could not fetch document data\"}";
		endif;			
		break;

	case "return-document":
		// if doc is odt or docx  convert to pdf 
		//display txt, return pdf directly, and img

		break;

	case "new-document";
		//data recd is ext (file extension),subject,groupID,groupPermissions,tags

		# metadata? FIXME

		//set autocommit off
		mysqli_autocommit( $connection, false );

		#create the document hyperlink
		$destinationParent = $ini['uploadPath'] . $_SESSION['serverUserHomeDir'] . $ini['documentsDir'] ;
		#allow only alphanumeric TODO I don't understand how thisworks!
		$filename = preg_replace('/[^a-zA-Z0-9_-]/s','_', $_REQUEST['subject'] ); # rm nasty special char
		$filename = trim($filename);
		$filename = str_replace(" ", "_", $filename );
		$ext = $_REQUEST['ext'];
		$basename = "$filename.$ext";
		$destination = $destinationParent . $basename;
		#create browser hyperlink
		$hyperlink = str_replace( $uploadPath, $aliasPath, $destination );
		
		//write data to fs.fs
		$sql = "INSERT INTO fs.fs (serveruserID,groupID,groupPermissions,filePath) VALUES (?,?,?,?) ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iiss", $_SESSION['serveruserID'], $_REQUEST['groupID'], $_REQUEST['groupPermissions'], $hyperlink ); 
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			//handle err, no need to rollback - 1st insert failed
			$errors = "did not create a new document, could not add to fs table";
			$dbError = mysqli_error( $connection );
			$json ="{ \"errors\":\"$errors\", \"dbError\":\"$dbError\" }";
			#don't go on
			break;
		else:
			//get id
			$fsID = mysqli_insert_id( $connection );
		endif;

		#write data to documents, using fsID
		$sql = "INSERT INTO documents.documents ( `fsID`,`subject`,`tags` ) VALUES (?,?,?) ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iss", $fsID, $_REQUEST['subject'], $_REQUEST['tags'] ); 
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			//handle err, need to rollback and quit
			$errors = "did not add the document, could not add data to documents table";
			$dbError = mysqli_error( $connection );
			$json ="{ \"errors\":\"$errors\", \"dbError\":\"$dbError\" }";
			mysqli_rollback( $connection );
			#don't go on
			break;
		endif;

		#copy document from templates to fs
		#read the empty template file
		$srcParent = $ini['webUIRoot'] . $ini['appsPath'] . $ini['documentsDir'] . "templates";
		$contents = file_get_contents( "$srcParent/empty.$ext" );
		#write contents to dest
		$cp = file_put_contents( $destination, $contents );
		if( !$cp ):
			//handle err, rollback, report
			mysqli_rollback( $connection );
			$json ="{ \"errors\":\"Could not create the new document, aborting on all\" }";
		else:
			#cp success, commit db trans, send back hyperlink
			mysqli_commit( $connection );
			$json = "{ \"errors\": \"none\", \"hyperlink\":\"$hyperlink\"}";
		endif;
		break;

	case "upload-document":
		//nb this is in upload-2 i think
		//select from client and send
		//move uploaded file
		//add to db
		//send report
		break;

	case "add-document-from-url":
		//nb this replaces extensionSaveFile.php in /usr/local/bin/cgi/extension/...
		//receives resource url, subDir, subject, tags from browser

		//turn off auto commit
		mysqli_autocommit($connection, false);

		//set some high level paths
		$parentDir = "documents"; 
		$subDir = ( empty( $_REQUEST['subDir'] ) ) ? '' : $_REQUEST['subDir'] . DIRECTORY_SEPARATOR; //from user
		$baseName = pathinfo( $_REQUEST['url'], PATHINFO_BASENAME);
		$path = $_SESSION['serverUserHomeDir'].DIRECTORY_SEPARATOR.$parentDir.DIRECTORY_SEPARATOR.$subDir.$baseName;
		$dest = $ini['uploadPath'].$path;
		$aliasPath = $ini['aliasPath'].$path;
		//get the document from remote web server
		$srcData = file_get_contents($_REQUEST['url']);
		if( !$srcData ):
			$json = "{ \"errors\": \"could not fetch document from url given\"}";
			break;
		endif;
		//insert data to tb
		$sql = "INSERT INTO `$documentsTb` (`serveruserID`,`groupID`,`subject`,`tags`,`filePath`) VALUES (?,?,?,?,?)";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param( $stmt, 'iisss', $_SESSION['serveruserID'], $_SESSION['userDefaults']['docGroupID'], $_REQUEST['subject'], 
			$_REQUEST['tags'], $aliasPath );
		$execute = mysqli_stmt_execute( $stmt );
		if( $execute ):
			//save file to fs
			$save = file_put_contents( $dest, $srcData ); //correct way around
			if( !$save ):
				$json = "{ \"errors\": \"fetched the document from the url, but could not save it.\"}";
			else:
				//commit db transaction, triggers a commit
				mysqli_autocommit( $connection, true);
			endif;
		else:
			$json = "{\"errors\": \"could not add the document to the database. Fetched document ok, did not save it to server.\"}";
		endif;
		break;

	case "update-db":
		$sql = 	"UPDATE `$documentsTb` SET [ ] WHERE `documentID`=? ";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'[]', $_REQUEST[''], $_REQUEST['documentID'], $_REQUEST['groupPermissions'], $_REQUEST['documentID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$errors = "did not update the document";
			$dbError = urlencode( mysqli_error( $connection ) );
			$dataRecd = json_encode( $_REQUEST );
			$json ="{
				\"errors\":\"$errors\",
				\"dberror\":\"$dbError\",
				\"dataRecd\": $dataRecd
			}";
		endif;
		break;

	case "bin-document":
		$sql = "UPDATE `$documentsTb` SET `isDeleted`='true' WHERE `documentID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_REQUEST['documentID'] );
		$execute = mysqli_stmt_execute($stmt);
		if(!$execute):
			$errors .= "I could not put item in the dustbin";
			$json = "{\"errors\": \"$errors\"}";
		endif;
		break;

	case "delete-document":
		//auto committ off

		//nb foreign key constraint will delete all related items
		$sql = "DELETE FROM `$documentsTb` WHERE `documentID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_REQUEST['documentID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( $execute ):

			//delete the document
			$delete = unlink( filepath );
			if( $delete ):
				//commit db trans, say nothing else

			else:
				//report it, don't commit
				
			endif;
		else:
			$errors = "could not delete document";
			$json = "{\"errors\": \"$errors\"}";
		endif;
		break;

//CMS
	case "fetch-cms-by-id":
		//data for document item TODO this is crap
		$sql = "SELECT `description`, `geoLocation`, `documentID`,`summary`,`tags`,`timeCreated`,`timeUpdated`,`url`,
		TIME(`dtstart`) AS `t1`, TIME(`dtend`) AS `t2`, DATE(`dtstart`) AS `d` FROM `documents` WHERE `documentItemID`=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['documentItemID'] ); //??
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( $result ):
			$json = parseData( $result );
		else:
			$json = "{ \"errors\": \"could not fetch document data\"}";
		endif;			
		break;

	case "add-cms":
		//insert data to tb
		$sql = "INSERT INTO `$db`.`$cmsTb` (`serveruserID`,`groupID`,`subject`,`tags`) VALUES (?,?,?,?)";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param( $stmt, 'iiss', $_SESSION['serveruserID'], $_SESSION['userDefaults']['docGroupID'], $fileName, $_REQUEST['tags'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$dbError = mysqli_error( $connection );
			$json ="{ \"errors\":\"$errors\",\"dbError\":\"$dbError\"}";
		endif;
		break;

	case "update-cms":
		$sql = 	"UPDATE `$cmsTb` SET [ ] WHERE `cmsID`=? ";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'[]', $_REQUEST[''], $_REQUEST['documentID'], $_REQUEST['groupPermissions'], $_REQUEST['documentID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$errors = "did not update the document";
			$dbError = urlencode( mysqli_error( $connection ) );
			$dataRecd = json_encode( $_REQUEST );
			$json ="{
				\"errors\":\"$errors\",
				\"dberror\":\"$dbError\",
				\"dataRecd\": $dataRecd
			}";
		endif;
		break;

	case "bin-cms":
		$sql = "UPDATE `$cmsTb` SET `isDeleted`='true' WHERE `cmsID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_REQUEST['cmsID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$errors .= "I could not put item in the dustbin";
			$json = "{\"errors\": \"$errors\"}";
		endif;
		break;

	case "delete-cms":
		$sql = "DELETE FROM `$cmsTb` WHERE `cmsID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_REQUEST['cmsID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$errors = "could not delete CMS document";
			$json = "{\"errors\": \"$errors\"}";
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
