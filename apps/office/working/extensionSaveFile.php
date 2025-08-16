<?php
/*
	receives POST from browser extension
	a script to handle upload of 
	
		document resources	=> to /user/documents.... TODO refine this??
			$documentsDir 		= "documents/";
			$booksDir    		= "books/" ;

		images			=> to inventory / people / calendar / todo / pictures ....
			$graphicsDir 		= "graphics/"; 
			$inventoryDir  		= "inventory/";

		audio files  TODO very rare ??
			$audioDir    		= "audio/";

		video TODO surely this woud never be used??
			$videosDir    		= "videos/";
 
	for document there are 4 args
		url
		subject
		tag3
		parentDir [document, book]
		subDir  [optional, for audio ]

	nb further processing of the upload will follow when inotify kicks in
	it will index and create a thumbnail

*/

//make sure user is signed in
session_start();

if(!isset($_SESSION['serveruserID'])):
	echo "You do not belong here. Go away.";
	exit;
endif;
//make sure we have a url to process
if(!isset($_POST['url'])):
	echo "{\"error\":\"I'm sorry Dave, you didn't provide me with a url, please stop it.\"}";	
	exit;
endif;

$PATH = '/etc/brainbox/brainbox.ini';
$ini = parse_ini_file($PATH);

//set output type
header('Content-Type: application/json');
//default response
$error = "none";

//set some high level paths
$parentDir = $_POST['parentDir']; //ie videos or music
$subDir = $_POST['subDir'];

//set some paths
$baseName = pathinfo( $_POST['url'], PATHINFO_BASENAME);
$path = $_SESSION['serverUserHomeDir'].DIRECTORY_SEPARATOR.$parentDir.DIRECTORY_SEPARATOR.$subDir.DIRECTORY_SEPARATOR.$baseName;
$dest = $ini['uploadPath'].$path;
$dbFilePath = $ini['aliasPath'].$path;

//connect to db
$connection = new mysqli( $ini['s'], $ini['u'], $ini['p'] );
if( $connection->connect_errno ) {
    $error = "Failed to connect to MySQL: " . $connection->connect_error;
}

//set our ok flag
$allGood = true;
	
//turn off commit
$connection->autocommit(false);

//prepare insert according to the POST
switch($parentDir):

/*
		case "books":
			# TODO epub pdf mobi formats OTHERS?  THIS IS NOT IN THE EXTENSION HTML YET
			//example ... https://d28rh4a8wq0iu5.cloudfront.net/bitcointech/readings/princeton_bitcoin_book.pdf
			$src = file_get_contents($_POST['url']);
			$db = "media";
			$tb = "books";
			$cols = "`serveruserID`,`groupID`,`bookTitle`,`bookAuthor`,`filePath`";
			$stmt = $connection->prepare("INSERT INTO `$db`.`$tb` ($cols) VALUES (?,?,?,?,?)");
			$stmt->bind_param('iisss', $_SESSION['serveruserID'], $_SESSION['userDefaults']['mediaGroupID'], 
				$_POST['bookTitle'],	$_POST['bookAuthor'], $dbFilePath);
		break;
*/
		case "photos":
			//tested and working
			if( $src = file_get_contents($_POST['url']) ):
				$db = "media";
				$tb = "photos";
				$cols = "`serveruserID`,`groupID`,`subject`,`album`,`tag3`,`filePath`";
				$stmt = $connection->prepare("INSERT INTO `$db`.`$tb` ($cols) VALUES (?,?,?,?,?,?)");
				$stmt->bind_param('iissss', $_SESSION['serveruserID'], $_SESSION['userDefaults']['mediaGroupID'], $_POST['subject'], 
					$_POST['subDir'], $_POST['tag3'], $dbFilePath);
			else:
				$allGood = false;
				$error = "could not fetch the image";
			endif;
		break;

		case "audio":
			//tag3,genre,artist,album TODO not  matched with extension HTML yet
			//TODO this ought to be curl, readfile() is not approp I think, and file get contents reads whole file into a string
			$src = readfile($_POST['url']);
			$db = "media";
			$tb = "music";
			$cols = "`serveruserID`,`groupID`,`artist`,`album`,`filePath`";
			$stmt = $connection->prepare("INSERT INTO `$db`.`$tb` ($cols) VALUES (?,?,?,?,?)");
			$stmt->bind_param('iisss', $_SESSION['serveruserID'], $_SESSION['userDefaults']['mediagroupID'], 
			$_POST['artist'], $_POST['album'], $dbFilePath);
		break;

		case "videos":
			# https://www.youtube.com/watch?v=tgGELfqigsc
			$src = readfile($_POST['url']);
			$db = "media";
			$tb = "videos";
			$cols = "`serveruserID`,`groupID`,`subject`,`filePath`";
			$stmt = $connection->prepare("INSERT INTO `$db`.`$tb` ($cols) VALUES (?,?,?,?)");
			$stmt->bind_param('iiss',$_SESSION['serveruserID'], $_SESSION['userDefaults']['mediagroupID'], 
			$_POST['subject'], $dbFilePath);
		break;

endswitch;


#try to insert to db
if( $allGood && $stmt->execute() ):

	#db insert worked check if the dest dir is good
	if( is_dir( pathinfo( $dest, PATHINFO_DIRNAME ) ) ):
		#we have a real path
		#try uploading file
		if( !file_put_contents($dest, $src) ):
			# fs write failed
			$allGood = false;
			$error = "Could not write file to the server.";
		endif;
	else:
		#TODO i could create the file path if it doesn;t exit, does it matter?
		$allGood = false;
		$error = "The file path is not real.";
	endif;

else:
	#db insert failed
	$allGood = false;
	$error = " could not add to database. Didn't even try to upload file. " . mysqli_error($connection);
endif;


//test the outcome of db and fs operations
if( $allGood ):
	#success
	$connection->commit();

else:
	#failure
	$connection->rollback();

endif;

$connection->close();


echo "{
	\"error\":\"$error\"
}";
