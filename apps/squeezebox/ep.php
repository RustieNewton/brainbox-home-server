<?php
/*
	music ep.php
	an endpoint for all things musical and file like

	which should update metadata, get album data, get lyrics, play streams from the web, record them, and much much more
	all this exciting stuff from Kirstead in lonley lonley norfolk 
	oh God I was in a bad place - Feb 2025
*/
//set the response header
header("Content-Type: application/json");

// Allow script to run for 10 minutes (600 seconds)
//must be before session_start() which will lock the session file while the script is running.
set_time_limit(600);

// Turn off output buffering to allow immediate response, follows session_start()
ob_implicit_flush(true);

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $ini['webUIRoot'] . $ini['libPath'] . "epFunctions.php";
include $ini['webUIRoot'] . $ini['libPath'] . "dbFunctions.php";
include $ini['webUIRoot'] . $ini['libPath'] . "logFunctions.php";
include $ini['webUIRoot'] . $ini['libPath'] . "data/musicGenresArray.php"; //$genres arr
include  __DIR__ . "/lib/musicbrainzFunctions.php";


//set debug
$debug = false;

//log file
#done like this because I may change its name and/or location, and we may
# pass the full path to the cde.sh script for logging
$logFilename = "squeezebox.log";
$logDir = "/logs/";
$LOG = __DIR__ . $logDir . $logFilename;

//no reports please
error_reporting(E_ALL);         // Report all types of errors
ini_set('display_errors', 1);  //  errors in output
ini_set('log_errors', 1);       // Log errors
ini_set('error_log', $LOG);     // Send errors to your defined log file

//email lib NOT IN USE YET
// use PHPMailer\PHPMailer\PHPMailer;
// use PHPMailer\PHPMailer\Exception;
// require $ini['webUIRoot'] . $ini['libPath'] . 'PHPMailer/src/Exception.php';
// require $ini['webUIRoot'] . $ini['libPath'] . 'PHPMailer/src/PHPMailer.php';

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command

//try to connect to db
$stmt = null;
$db = "music";
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

//unused features
$isSignedIn = null; //checkSignIn();
$confirmedDevice = null; //checkForConfirmedDevice(); //bool
$isHome = null;  //proveAtHome(); //bool

// default images (moved from brainbox.ini, not needed there)
$backAliasPath 	= "/images/cdDefault-2.png" ;
$frontAliasPath = "/images/cdDefault-2.png" ;
$thumbAliasPath = "/images/cdThumb.png";

#default filenames
$frontCoverFilename = "front-cover.jpg";
$backCoverFilename = "back-cover.jpg";
$thumbFilename = "thumb.jpg";

//formats
$allowedAudioFormats = ["m4a", "mp3", "opus", "ogg"];

//default reply
$json ="{ \"errors\":\"none\" }";

//parental controls
//set isAdult to no if user is not signed in, we can't tell, so assume they're not
$isAdult = 0;
if( $isSignedIn ):
	$isAdult = checkIsAdult(); //rtns 1 or 0
endif;

switch( $_REQUEST['command'] ):
	case "eject":
		$pathToWrapper = "/usr/local/bin/brainbox/ejectROM-wrapper.sh";
		#no sudo inside the wrapper
		# sudoers file to allow this wrapper
		exec( "sudo $pathToWrapper", $output, $return_var);
		print_r($output);

	    die();
		break;
	//album search
	case "search":

		$q = "%{$_REQUEST['q']}%";
		#we are searching album name, artist and track titles

		# filter parental advisory out if use not adult
		if( $isAdult ):
			$sql = "SELECT 	`albumID`, `artist`,`album`
			FROM `albums` 
			JOIN `tracks` USING (`albumID`)
			WHERE `album` LIKE ?  OR `title` LIKE ?  OR `artist` LIKE ?
			AND `isDeleted` = 0
			GROUP BY `albumID`"; 
		else:
			$sql = "SELECT 	`albumID`, `artist`,`album`
			FROM `albums` 
			JOIN `tracks` USING (`albumID`)
			WHERE 
			( `album` LIKE ?  OR `title` LIKE ? OR `artist` LIKE ? )
			AND `parentalAdvisory` = 0
			AND `isDeleted`=0
			GROUP BY `albumID`"; 
		endif;
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "sss", $q, $q, $q );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$json = jsonDbError();
		else:
			$json = parseData( $result );
		endif;
		break;
	case "search-by-artist":
		$_REQUEST['artist'] = urldecode( $_REQUEST['artist'] );
		$artist = "%{$_REQUEST['artist']}%";
		$sql = "SELECT artist,album
		FROM albums 
		WHERE artist LIKE ?
		GROUP BY album";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "s", $artist );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$json ="{ \"errors\":\"cannot fetch albums for this artist\" }";		
		else:
			$json = parseData( $result );
		endif;	
		break;
	case "search-by-album":
		$_REQUEST['album'] = urldecode($_REQUEST['album']);
		$album = "%{$_REQUEST['album']}%";
		$sql = "SELECT artist,album
		FROM albums 
		WHERE album LIKE ?
		GROUP BY album";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "s", $album );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$json ="{ \"errors\":\"cannot fetch albums like this name\" }";		
		else:
			$json = parseData( $result );
		endif;	
		break;
	case "search-by-title":
		$_REQUEST['title'] = urldecode($_REQUEST['title']);
		$title = "%{$_REQUEST['title']}%";
		$sql = "SELECT artist,album,title
		FROM albums 
		JOIN tracks USING (albumID)
		WHERE title LIKE ?
		GROUP BY album";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "s", $title );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$json ="{ \"errors\":\"cannot fetch albums with songs like this one\" }";		
		else:
			$json = parseData( $result );
		endif;	
		break;
	case "save-data-on-exit":
		//data recd is albumID (int), currentTrack (int)
		//we want to update 1) currentTrack, lastListened, hits
		// hits we want to add 1
		// lastListened should update to curr timestamp when we update the hits and currentTrack
		$albumID = $_REQUEST['albumID'];
		$currentTrack = $_REQUEST['currentTrack'];
		//update db
		$sql = "UPDATE albums SET currentTrack=?,hits=hits+1 WHERE albumID=?";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "ii", $currentTrack, $albumID ); 
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			logIt( $LOG, "could not update album hits and currentTrack on exiting squeezebox");
		endif;
		break;
	//mb data
	//fetch randoms for player.php
	case "select-random-tracks":
		// removed these cols ... trackID,fs.filePath,artist,album 
		$sql = "
		SELECT *
		FROM `tracks`
		JOIN `albums` USING (`albumID`)
		ORDER BY RAND()
		LIMIT 12";
		$stmt = mysqli_prepare( $connection ,$sql );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot read the database\" }";				
		else:
			$res = mysqli_stmt_get_result( $stmt );
			$json = parseData( $res ); 	
		endif;
		break;
	case "select-random-album":
		//get rand album
		$sql = "SELECT `albumID` FROM `albums` ORDER BY RAND() LIMIT 1";
		$res = mysqli_query($connection, $sql);
		//courtesy of chatgpt
		$albumID = $res ? mysqli_fetch_assoc($res)['albumID'] ?? null : null;
		mysqli_free_result($res);
		if( $albumID ):
			$sql = "
			SELECT *
			FROM `tracks`
			JOIN `albums` USING (`albumID`)
			LEFT JOIN `lyrics` USING (`trackID`)
			WHERE `albumID`=$albumID";
			$res = mysqli_query($connection, $sql);
			if( !$res ):
				$json ="{ \"errors\":\"cannot read the database\" }";				
			else:
				$json = parseData( $res ); 	
			endif;
		else:
			$json ="{ \"errors\":\"cannot read the database\" }";			
		endif;
		break;
	case "select-random-tracks-by-genre":
		if( !isset($_REQUEST['primaryGenre']) || !$_REQUEST['primaryGenre'] ):
			$json ="{ \"errors\":\"no genre provided\" }";
			break;
		endif; 	
		$sql = "
		SELECT * FROM `tracks`
		JOIN `albums` USING (`albumID`)
		WHERE `albums`.`primaryGenre` = ?
		ORDER BY RAND()
		LIMIT 12";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "s", $_REQUEST['primaryGenre'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot read the database\" }";				
		else:
			$res = mysqli_stmt_get_result( $stmt );
			$json = parseData( $res ); 	
		endif;
		break;
	case "select-random-album-by-genre":

		if( !isset($_REQUEST['primaryGenre']) || !$_REQUEST['primaryGenre'] ):
			$json ="{ \"errors\":\"no genre provided\" }";
			break;
		endif; 	

		//get rand album
		$sql = "SELECT `albumID` FROM `albums` WHERE `primaryGenre`=? ORDER BY RAND() LIMIT 1";
		$stmt = mysqli_prepare( $connection ,$sql );
		if ($stmt) {
		    mysqli_stmt_bind_param($stmt, "s", $_REQUEST['primaryGenre']);
		    mysqli_stmt_execute($stmt);
		    $res = mysqli_stmt_get_result($stmt);
		    $albumID = $res ? mysqli_fetch_assoc($res)['albumID'] ?? null : null;
		    mysqli_stmt_close($stmt);
		} else {
		    $albumID = null;
		}
		if( $albumID ):
			$sql = "
			SELECT *
			FROM `tracks`
			JOIN `albums` USING (`albumID`)
			LEFT JOIN `lyrics` USING (`trackID`)
			WHERE `albumID`=$albumID";
			$res = mysqli_query($connection, $sql);
			if( !$res ):
				$json ="{ \"errors\":\"cannot read the database\" }";				
			else:
				$json = parseData( $res ); 	
			endif;
		else:
			$json ="{ \"errors\":\"cannot read the database\" }";			
		endif;
		break;
	//other gets
	case "get-album-with-artist-and-album":
		$sql = "
		SELECT `albums`.*,`tracks`.*,`lyricsID`,`lyricsText`,`isHTML`
		FROM `albums` 
		JOIN `tracks` USING (`albumID`)
		LEFT JOIN `lyrics` USING (`trackID`
		WHERE `albums`.`album`= ? 
		AND `albums`.`artist`= ?
		ORDER BY `trackNum` ASC";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "ss", $_REQUEST['album'], $_REQUEST['artist'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$dbErr = mysqli_error( $connection );
			$json ="{ \"errors\":\"cannot fetch album data, $dbErr\" }";		
		else:
			$json = parseData( $result );
		endif;
		break;
	case "get-album-with-albumid":
		//validate lyrics ID as int
		if( ! ctype_digit( strval($_REQUEST['albumID']) ) ):
			$json ="{ \"errors\":\"id is not an integer\" }";
			break;			
		endif;
		$sql = "
		SELECT `albums`.*,`tracks`.*,`lyricsID`,`lyricsText`,`isHTML`
		FROM `albums` 
		JOIN `tracks` USING (`albumID`)
		LEFT JOIN `lyrics` USING (`trackID`)
		WHERE `albums`.`albumID`= ? 
		ORDER BY `trackNum` ASC";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['albumID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$dbErr = mysqli_error( $connection );
			$json ="{ \"errors\":\"cannot fetch album data, $dbErr\" }";		
		else:
			$json = parseData( $result );
		endif;
		break;
	case "get-album-without-artist":
		$sql = "
		SELECT * FROM `albums` 
		JOIN `tracks` USING (`albumID`)
		WHERE `album`=?
		ORDER BY `trackNum` ASC";

		//decode album title str
		$_REQUEST['album'] = urldecode($_REQUEST['album']);

		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "s", $_REQUEST['album'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$json ="{ \"errors\":\"cannot fetch album data\" }";		
		else:
			$json = parseData( $result );
		endif;
		break;
	case "fetch-for-browsing":
		$offset = $_REQUEST['offset'];
		$limit = $_REQUEST['limit'];
		$sql = "SELECT `albumID`,`artist`,`album`,`primaryGenre`,`releaseDate`,`thumbPath`
		FROM `albums` 
		LIMIT ? 
		OFFSET ?";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "ii", $limit, $offset );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$dbErr = mysqli_error( $connection );
			$json ="{ \"errors\":\"$dbErr\" }";
		else:
			$json = parseData( $result );
		endif;
		break;
	case "get-album-with-trackid":
 
		if( !isset($_REQUEST['trackID']) || !$_REQUEST['trackID'] ):
			$json ="{ \"errors\":\"no track id provided\" }";
			break;
		endif; 
		//validate lyrics ID as int
		if( ! ctype_digit( strval($_REQUEST['trackID']) ) ):
			$json ="{ \"errors\":\"id is not an integer\" }";
			break;			
		endif;
		$sql = "
		SELECT * FROM `tracks` 
		JOIN `albums` USING (`albumID`)
		WHERE `albumID` = ( SELECT `albumID` FROM `tracks` WHERE `trackID`=? )
		ORDER BY `trackNum` ASC";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['trackID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$json ="{ \"errors\":\"cannot find an album containing that trackID\" }";		
		else:
			$json = parseData( $result );
		endif;
		break;
	//parental advisory
	case "update-parental-advisory":
		//validate
		if( !isset( $_REQUEST['parentalAdvisory'] ) || !isset( $_REQUEST['parentalAdvisory']) ):
			$json ="{ \"errors\":\"incomplete data received\" }";
			break;	
		endif;
		$sql = "UPDATE albums SET parentalAdvisory = ? WHERE albumID =?";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "ii", $_REQUEST['parentalAdvisory'], $_REQUEST['albumID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"did not update parental advisory flag\" }";
			break;
		endif;
		break;
	//lyrics
	case "add-lyrics":
		//validate
		if( 
			!isset( $_REQUEST['trackID'] ) 
			|| !isset( $_REQUEST['song'])
			|| !isset( $_REQUEST['artist'])
			|| !isset( $_REQUEST['album'])
			|| !isset( $_REQUEST['lyricsText']) 
		):

			$json ="{ \"errors\":\"incomplete data received\" }";
			break;	
		endif;
		$trackID	=	$_REQUEST['trackID'];
		$song 		=	$_REQUEST['song'];
		$artist 	=	$_REQUEST['artist'];
		$album 		=	$_REQUEST['album'];
		$lyricsText = 	$_REQUEST['lyricsText'];

		$insertID = insertLyricsToDb( $trackID, $song, $artist, $album, $lyricsText );
		$json = "{ \"errors\":\"none\", \"insertID\": $insertID }";
		break;
	case "update-lyrics":
		$lyricsID = $_REQUEST['lyricsID'];
		$lyricsText = $_REQUEST['lyricsText'];
		$isHTML =1;

		//validate
		if( !isset( $lyricsID ) || !isset( $lyricsText ) ):
			$json ="{ \"errors\":\"incomplete data received\" }";
			break;	
		endif;
		//validate lyrics ID as int
		if( ! ctype_digit( strval($_REQUEST['lyricsID']) ) ):
			$json ="{ \"errors\":\"lyric id is not an integer\" }";
			break;			
		endif;
		//validate lyrics as text
		if( ! is_string($lyricsText) ):
			$json ="{ \"errors\":\"lyrics are not text\" }";
			break;			
		endif;
		//update and set isHTML flag to true
		$sql = "UPDATE `lyrics` SET `lyricsText`=?, `isHTML`=1 WHERE `lyricsID`=?";
		$stmt = mysqli_prepare( $connection, $sql );
		if( !$stmt ):
		 	$err = mysqli_stmt_error($stmt);
		 	$json ="{ \"errors\":\"update failed, $err\" }";
			break;
		endif;
		mysqli_stmt_bind_param( $stmt, "si", $lyricsText, $lyricsID );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$err = mysqli_stmt_error($stmt);
			$json = "{ \"errors\":\"update failed, $err\" }";
		endif;
		break;
	//binning
	case "update-binned-track":
		//validate
		if( !isset( $_REQUEST['trackID']) ||  !isset( $_REQUEST['isBinned']) ):
			$json ="{ \"errors\":\"data incomplete\" }";
			break;
		endif;
		$trackID = $_REQUEST['trackID'];
		$isBinned = $_REQUEST['isBinned'];
		$sql = "UPDATE `tracks` SET `isBinned`=? WHERE `trackID`=?";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "ii", $isBinned, $trackID );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$err = mysqli_error( $connection );
			$json ="{ \"errors\":\"cannot bin the track, $err\" }";
		endif;		
		break;	
	//email
	case "email-album-link":
		$json ="{ \"errors\":\"cannot do this yet, give me a bit more time\" }";
		// Now create a message
		try {
			$mail = new PHPMailer(true); // Passing `true` enables exceptions
			//OS need a default from email
			//OS - need from Name, have from email already
			$mail->setFrom($_REQUEST[''], $_REQUEST['fromName']);
			$mail->addAddress($_REQUEST['toEmail'], $_REQUEST['toName']);
			$mail->Subject = "I want you to have this album to listen to";
			$mail->isHTML(true);
			$mail->Body = $_REQUEST['message'] . "\n\n" . $_REQUEST['link'];
			//FIXME allow user to send plaintext, toggle button and extract plaintext, and send flag to server
			//if( flag from user ) { process raw text } else { set null }
			//collect for db
			$emailText = null; //$emailText = 
			//add it to the email
			//$mail->AltBody; 
			//if a file is submitted to attach to email
			if ($_FILES['email_attach']['error'][0] == 0) {

				//Attach multiple files one by one
				for ($ct = 0; $ct < count($_FILES['email_attach']['tmp_name']); $ct++) {

					// Don't trust provided filename - same goes for MIME types
					// See http://php.net/manual/en/features.file-upload.php#114004 for more thorough upload validation
					//nb THIS NEXT LINE DOES NOT LOOK RIGHT, TEMPNAM ??
					$uploadfile = tempnam(sys_get_temp_dir(), hash('sha256', $_FILES['email_attach']['name'][$ct]));
					$filename = $_FILES['email_attach']['name'][$ct];

					if (move_uploaded_file($_FILES['email_attach']['tmp_name'][$ct], $uploadfile)) {
						$mail->addAttachment($uploadfile, $filename);
					}
					else {
						$message .= 'Failed to move file to ' . $uploadfile;
					}
				}
			}
			//if a file has been selected from the Brainbox, handle it
			if($_REQUEST['server_email_attach']) {
				$realFilePath = str_replace($aliasPath,$uploadPath, $_REQUEST['server_email_attach']);
				$fileName = basename($_REQUEST['server_email_attach']);
				$_REQUEST['filePath'] = $_REQUEST['server_email_attach'];  //for db ie /hdd/documents
				unset($_REQUEST['server_email_attach']);

				if($fileToAttach = file_get_contents($realFilePath)) {
					$mail->addAttachment($realFilePath, $fileName);  //using real path to /srv/usb/documents

				}
				else {
					$message .= "<p>The Brainbox file could not be fetched.</p><p>It was not attached to the email.</p>";
				}
			}
			$SENT = $mail->send();
			logIt($LOG, "email sent to {$_REQUEST['toEmail']}");
		} catch (Exception $e) {
			$report = 'Message could not be sent. Mailer Error: '. $mail->ErrorInfo;
			logIt($LOG, $report );
			$json = "{\"errors\":\"failed to send\"}";
			break;
		}
		break;
	//fs 
	case "delete-album":
		logIt($LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
		logIt($LOG, "starting to delete an album");

		if( empty( $_REQUEST['albumID'] ) ):
			$json ="{ \"errors\":\"no album id provided\" }";
			logIt($LOG, "incomplete data, bailing out, I am an artist, I must have materials");
			break;
		endif;
		//validate  ID as int
		if( ! ctype_digit( strval($_REQUEST['albumID']) ) ):
			$json ="{ \"errors\":\"malformed data\" }";
			break;			
		endif;		
		$albumID = $_REQUEST['albumID'];

		#valiate the path
		if( empty( $_REQUEST['firstTrackPath'] ) || !isset($_REQUEST['firstTrackPath']) ):
			$json ="{ \"errors\":\"no path provided\" }";
			logIt($LOG, "firstTrackPath is empty or not set, bailing");
			break;
		endif;
		logIt( $LOG, "replacing {$ini['aliasPath']} with {$ini['uploadPath']} in {$_REQUEST['firstTrackPath']}");
		$filepath = str_replace( $ini['aliasPath'], $ini['uploadPath'], $_REQUEST['firstTrackPath'] );
		//check the song in the dir exists
		if( !is_file( $filepath ) ):
			$json ="{ \"errors\":\"no file\" }";
			logIt($LOG, "is_file() returned false, bailing");
			break;
		endif;
		$dir = dirname( $filepath );
		if( ! $dir ):
			$json ="{ \"errors\":\"no dir extracted\" }";
			logIt($LOG, "dirname() returned null or false, bailing");
			break;
		endif;
		logIt( $LOG, "dir for this album is $dir");

		logIt($LOG, "preparing to delete album from music and fs db with albumID=$albumID");

		#nb Apr 2024, this took me AGES to work out, but it works a treat, no fk needed in tracks table
		# irony, in Apr 2025 I took fs.fs out altogether after emptying the fs table, so now
		# it is not needed any longer
		mysqli_autocommit($connection, false);
		//set up
		$sql = "DELETE FROM `albums` WHERE `albumID`=?";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $albumID );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
			break;
		endif;		
		$affected = mysqli_affected_rows($connection);
		if( $affected == 0 || $affected > 1 ):
			$json = "{ \"errors\": \"delete failed\" }";
			mysqli_rollback($connection);
			break;
		endif;

		logIt($LOG, "db delete operation was a success, but we haven't commited the change yet");
		##########################################################
		#          OK WARNING !!!!! THIS DELETED THE ENTIRE SQUEEZEBOX DIR
		####################################################################
		# THEN I TRASHED THE ENTIRE squeezebox app using rm,
		# I have added a lot more fs validation, AND changed the fs permissions so apache
		# cannot delete what it did not create, copied screenshots to WIP

		$commandStr = "rm $dir/*"; //this is safer than rm -rf 
		exec( $commandStr );
		#test for success
		$numOfRemainingFiles = countFilesInDirectory( $dir ); //epFunctions
		if( $numOfRemainingFiles > 0 ):
			#some files left, bail out
			$report = "could not delete $numOfRemainingFiles tracks from $dir, bailing out";
			logIt($LOG, $report );
			$json ="{ \"errors\":\"$report\" }";
			mysqli_rollback( $connection );
			break;
		endif;
		logIt( $LOG, "deleted tracks and art, trying to delete dir...");

		#go on
		$nextCommandStr = "rmdir $dir";
		exec( $nextCommandStr );
		#test it
		if( is_dir( $dir ) ):
			mysqli_rollback( $connection );
			#failed, nb we can't leave it this way, because if the user tries to rip again, it will fail
			$report = "could not delete album dir $dir from fs, but we did delete the tracks inside";
			logIt($LOG, $report );
			$json ="{ \"errors\":\"$report\" }";
			break;
		endif;
	
		#all good
		if( $affected == 1 ):
			mysqli_commit($connection);
			logIt($LOG, "committed db change, have a cigar, you're worth it");
		endif;

		break;
	//ripping
	case "ripcd":

		//data from user groupID,audioFormat
		logIt($LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");	
		logIt($LOG, "starting to rip a cd");

		//the root dir for the album dir
		$audioFormat = $_REQUEST['audioFormat'];
		if( ! isset( $audioFormat ) ):
			logIt( $LOG, "no destination audio format supplied, bailing out... " );
			$json = "{\"errors\":\"no audio format\"}"; 
			break;
		endif;
		# validating format
		if( !in_array($audioFormat, $allowedAudioFormats, true) ):
			logIt( $LOG, "disallowed audio format, bailing out... " );
			$json = "{\"errors\":\"disallowed audio format\"}"; 
			break;
		endif;
		logIt( $LOG, "audio format requested is $audioFormat" );

		#validate parental advisory
		if( !isset( $_REQUEST['parentalAdvisory'] ) ) {
			logIt( $LOG, "no parental advisory flag provided" );
			$json = "{\"errors\":\"malformed data\"}"; 
			break;
		}

		//appears to be 0 or 1
		$parentalAdvisory = (int) $_REQUEST['parentalAdvisory'];//cast to int
		if ( $parentalAdvisory !== 0 && $parentalAdvisory !== 1) { //strict comp
		    $logReport = "parental advisory choice not 1 or 0, bailing out... ";
		    logIt($LOG, $logReport);
		    $json = "{\"errors\":\"incorrect parental advisory flag\"}";
		    break;
		}
		$report = "finished validating args, pressing on with alacrity ...";
		logIt( $LOG, $report );

		//def discid default, we don't know whether we can get one yet, if a stub we won't
		$discid = null;
		$mbData = [];
		$albumData = [];

		#####################################################################
		# get mb data using disc id
		#####################################################################
		if( !isset( $_REQUEST['mbReleaseID'] ) ):
			//get musicbrainz discid
			$discid = getCDDiscID();
			if( $discid == "Error: cannot read table of contents" || $discid == "" ):
				$logReport = "discid cannot read CD table of contents, bailing out... ";
				logIt( $LOG, $logReport );
				$json = "{\"errors\":\"cannot read CD\"}"; 
				break;
			endif;
			#all ok, soldiering on...
			logIt($LOG, "got a discid from CD, it is ... $discid");

			# check for DUPLICATE disc using MB ID
			$logReport = "checking for a duplicate album using MB discid";
			logIt( $LOG, $logReport );
			$isDuplicate = checkForDbDuplicates( "music", "albums", "mbDiscID", $discid ); //db functions ?
			if( $isDuplicate ):
				logIt( $LOG, "duplicate with mb discid - already ripped" );
				$json = "{\"errors\":\"duplicate\"}";
				break;
			endif;
			$logReport = "Disc is not a duplicate, moving on ...\nWe don't yet know the album name and artist, so we cannot test for a pre-ripped uploaded duplicate, or a ripped CD with a MusicBrainz stub...";
			logIt( $LOG, $logReport );

			#######################################
			# get data from mb with discid
			#######################################
			$url = "$discIdUrl/$discid?inc=artists+recordings+release-groups&fmt=json";
			$logReport = "getting data from MusicBrainz using discid program and curl call to $url";
			logIt( $LOG, $logReport );	
			$jsonData = fetchMBdata( $url ); //using curl

			//an arr of data from music brainz
			$mbData = json_decode( $jsonData, true ); //str to arr	

			##############################################################
			#validate then parse mb data
			##############################################################
			$replyOK = testMbResponse($mbData); //mb functions
			if( ! $replyOK ):
				$logReport = "mb reports error from curl call";
				logIt( $LOG, $logReport );
				$json = "{\"errors\":\"no data\"}";
				break;
			endif;

			#we may get a cd stub => bail out and ask user to provide a release id after searching in the browser
			if( !isset($mbData['releases']) ) {
				//if releases array is missing we have a stub
				$logReport = __LINE__." no data with the discovered discid, ask the user to search in the browser ...";
				logIt( $LOG, $logReport );
				$json = "{\"errors\":\"no data\"}";
				break;
			}
			#format album data 
			$logReport = "formatting album data...";
			logIt( $LOG, $logReport );
			//extract first release
			$mbData = $mbData['releases'][0];
			$albumData = getAlbumDataFromReleaseID( $mbData ); 
			//$albumData = getAlbumData( $mbData ); 
		endif;

		#####################################################################
		# ( if stub ... ) get mb data using mbReleaseID supplied
		#####################################################################
		if( isset( $_REQUEST['mbReleaseID'] ) ):
			logIt($LOG, "getting data with release id");
			$url = "$urlRoot/{$_REQUEST['mbReleaseID']}?inc=artists+recordings+release-groups&fmt=json"; //url root in mb functions
			// eg https://musicbrainz.org/ws/2/release/92a59c21-b51e-4d0b-bca7-e882f990ce97?inc=artists+recordings+release-groups&fmt=json
			$jsonData = fetchMBdata( $url );
			$mbData = json_decode( $jsonData, true ); //json str to arr
			$replyOK = testMbResponse($mbData); //mb functions
			if( ! $replyOK ):
				$logReport = "mb reports error from curl call";
				logIt( $LOG, $logReport );
				$json = "{\"errors\":\"no data\"}"; //to browser
				break;
			endif;

			#format album data 
			$logReport = "formatting album data...";
			logIt( $LOG, $logReport );
			//handle full mb data
			$albumData = getAlbumDataFromReleaseID( $mbData );
		endif;

		# IMPORTANT we did a fetch to MB, so wait a few seconds
		sleep(2); //sec

		#we should get an album title and artist name, but if not return to user and ask to search manually
		if( empty($albumData['album']) || empty($albumData['artist']) ):
			$logReport = "either the album name or artist are missing from the data, bailing";
			$json = "{\"errors\":\"no data\"}";
			logIt( $LOG, $logReport );
			break;
		endif;

		# capture album and artist
		$album = $albumData['album'];
		$artist = $albumData['artist'];

		#####################################
		//check for duplicate
		#####################################
		logIt($LOG, "checking for a duplicate");
		$isDuplicate = checkForAlbumDuplicate( $artist, $album ); 
		if( $isDuplicate ):
		    logIt($LOG, "duplicate, $artist and $album, bailing out...");
		    $json ="{ \"errors\":\"duplicate\" }";
		    break;
		endif;

		$logReport = "Disc not already uploaded, moving on ...";
		logIt( $LOG, $logReport );

		################################################
		# genres 
		###############################################
		$logReport = " formatting genre data...";
		logIt( $LOG, $logReport );

		#set defaults
		$genreStr 		= "Unknown";
		$primaryGenre 	= "Unknown";

		$url = "$releaseGroupRootUrl/{$albumData['mbReleaseGroupID']}?inc=genres&fmt=json";
		$report = "fetch genre data from mb with this url $url";
		logIt($LOG, $report );
		$jsonData = fetchMBdata( $url ); //rtn json str or 0
		if( $jsonData ):
			$genreArr = json_decode( $jsonData, true ); //str to arr
			if( is_array( $genreArr ) ):
				//format genre data
				$logReport = "got data in arr, formatting genre data from mb...";
				logIt( $LOG, $logReport );
				$genreStr = formatMbGenres( $genreArr );
				$report = " genre str is $genreStr";
				logIt( $LOG, $report );
				//rtn the highest scoring genre in the str
				$primaryGenre = getPrimaryGenre( $genreStr );
				$report = "primary genre found is $primaryGenre";
				logIt( $LOG, $report );
			endif;
		endif;

		#IMPORTANT wait a few seconds, in case we stress mb, 1 req every 1.5sec is ok, max req also applies but is high
		sleep(2);

		######################################################
		# create album dir name
		######################################################
		# TODO I could just create a rand 8 char alphabetic string as dir name

		# replace white spaces in album name
		$report = "cleaning album title, we start with this - $album";
		logIt( $LOG, $report );
		$cleanAlbumWithWhitespace =cleanTitleForFS( $album ); //nb revised function May 2024
		$report = "got a clean album name with whitespaces, it is $cleanAlbumWithWhitespace";
		logIt( $LOG, $report );

		#define album dir name (we may add to it to differentiate multiple discs etc)
		$albumDir = str_replace(" ","_", $cleanAlbumWithWhitespace );
		#we may need artist name in dir name too
		$artistDirName = str_replace( " ", "_", $artist );

		##################################################
		# MULTI VOL SET check ( 2 disc set, or more )
		##################################################
		// why? if we have already ripped the first vol, or more, we need to know HOW MANY
		// so that we can set the next vol number correctly

		$logReport = __LINE__ .": checking for multi volume set";
		logIt( $LOG, $logReport );

		//nb 1) we use LIKE in WHERE clause for album because a second or third album will be a string like "Nothin’ but the Blues (Vol 2)" and the first album will be "Nothin’ but the Blues"
		# nb 2) $album is the text str from MB
		# nb 3) add % char to the query str passed to the prepared stat
		$b = $album.'%'; 
		$sql ="SELECT albumID FROM `albums` WHERE `artist` = ? AND `album` LIKE ? ";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "ss", $artist, $b );
		$execute = mysqli_stmt_execute( $stmt );
		mysqli_stmt_store_result($stmt);
		$numOfRippedVols = mysqli_stmt_affected_rows($stmt);
		logIt( $LOG, __LINE__." found this many volumes => $numOfRippedVols" );
		mysqli_stmt_free_result( $stmt);
		if( $numOfRippedVols == -1 ):
			#db err
			logIt($LOG, "I think we a db err, let us see");
			$dbErr = mysqli_error($connection);
			logIt( $LOG, $dbErr );
			logIt( $LOG, "quitting...");
			$json = "{\"errors\":\"$dbErr\"}";
			break;
		elseif( $numOfRippedVols == 0 ):
			logIt( $LOG, __LINE__ . ": No existing album title and artist name, so no need for vol 2 or more" );
		else:
			# multi-disc collection or vol 1 and 2 in sep discs
			# album number is 1 more than we have already
			$albumNum = $numOfRippedVols + 1;
			$logReport = __LINE__.": found $numOfRippedVols duplicate title(s) with same artist, creating vol $albumNum";
			logIt( $LOG, $logReport );
			# amend album dir fs name with new vol num
			$albumDir = $albumDir . "_$albumNum";
			#alter db album name as well
			$album = $album . " (Vol $albumNum)";
		endif;

		# duplicate album name for a different artist 
		# ie Artist A Greatest Hits vs Artist B Greatest Hits, I know ...
		# feb 2025 I decided to use album + artist in dirname ie "album_artist", so this is no longer a problem
		#add artist str without whitespace to the albumDir
		$albumDir = $albumDir . "_$artistDirName";
		$logReport = "appending artist name to album name to create a unique dir name";
		logIt( $LOG, $logReport );

		###################################
		# define album dir link in the browser
		######################################
		$parentHyperlink = $ini['aliasPath'] . $ini['musicDir'] . $albumDir; // nb no trailing /
		logIt($LOG, "alias path is $parentHyperlink");

		###############################	
		# define album dir on fs
		###############################
		$destParent = $ini['uploadPath'] . $ini['musicDir'] . $albumDir ; // /srv/music/albumName
		logIt($LOG, "destination parent dir is $destParent");
		# test it
		if( is_dir( $destParent ) ):
			$report = "we are trying to create a duplicate dest parent album dir, do some more work";
			logIt( $LOG, $report );
			# this edge case came up: Abba => Gold: Greatest Hits, Carpenters => Gold Greatest Hits
			# the semi-colon meant the diff artist same album title search did not id the match
			# after cleaning the titles we have the same str for an album title
			# add artist str to the albumDir realpath
			$destParent = $destParent . "_$artistDirName";
			# add artist to hyperlink too
			$parentHyperlink = $parentHyperlink . "_$artistDirName";
		endif;

		###################################
		# add to album table
		###################################
		# $artist def above
		# $album def above, and may incl a vol num
		$mbDiscID			= $discid; //
		$mbReleaseGroupID	= $albumData['mbReleaseGroupID'];
		$mbReleaseID		= $albumData['mbReleaseID'];
		$mbArtistID			= $albumData['mbArtistID'];
		$barcode			= $albumData['barcode'];
		$amazonCode			= $albumData['amazonCode'];
		$albumDuration		= $albumData['albumDuration'];
		$numOfTracks		= $albumData['numOfTracks'];
		$releaseDate  		= formatReleaseDate( $albumData['releaseDate'] );
		$firstRelease 		= formatReleaseDate( $albumData['firstRelease'] );

		//album art, use defaults until we have tried to fetch img, 
		//def in constants

		# turn off auto commit
		mysqli_autocommit($connection, false );

		//add album, nb there are no fs or link paths at this point
		$sql = "INSERT INTO `albums` (artist,album,releaseDate,firstRelease,albumDuration,numOfTracks,
		barcode,amazonCode,
		mbDiscID,mbReleaseGroupID, mbReleaseID, mbArtistID,
		genre,primaryGenre,
		frontCoverPath,backCoverPath,thumbPath,parentalAdvisory ) 
		VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "sssssisssssssssssi", $artist,$album,$releaseDate, $firstRelease, 
			$albumDuration,$numOfTracks,$barcode,$amazonCode,$mbDiscID,$mbReleaseGroupID,$mbReleaseID,
			$mbArtistID,$genreStr,$primaryGenre, $frontAliasPath,$backAliasPath,$thumbAliasPath,$parentalAdvisory );
		$execute = mysqli_stmt_execute( $stmt );
		$affectedRows = mysqli_affected_rows($connection);
		mysqli_stmt_close($stmt); //close stmt

		if($affectedRows == 0 ):
			$logReport = "no album added";
			logIt( $LOG, $logReport );
			$json = "{\"errors\":\"$logReport\"}";
			break;
		endif;
		if( !$execute):
			$dbError = mysqli_error($connection);
			$logReport = "Could not add album data to db, aborting, $dbError ";
			logIt( $LOG, $logReport );
			$json ="{ \"errors\":\"could not add album data\", \"dbError\":\"$dbError\" }";
			break;
		else:
			//get insert id
			$albumID = mysqli_insert_id($connection);
			$logReport = "album data added to db";
			logIt( $LOG, $logReport );
		endif;

		##################################################
		# FS - create the album dir
		##################################################
		// BIG TODO write everything to /tmp first, then if all data is saved ok
		// mv it to /srv/music/dest, clean up /tmp, and commit
		// if it fails rollback, and clean up /tmp
		if( !is_dir($destParent) ):
			exec("mkdir $destParent");
			exec("chmod 777 $destParent"); //onwer;grp = www-data:www-data no need to change it TODO will 770 be ok?
			$logReport = " directory created for the album @ $destParent ";
			logIt( $LOG, $logReport );
		endif;
		#test it
		if( !is_dir($destParent) ):
			$logReport = "cannot create the new album dir $albumDir, aborting";
			logIt($LOG, $logReport );
			$json ="{ \"errors\":\"$logReport\" }";
			break;
		endif;

		##################################################
		# FS - album art
		##################################################
		//front cover
		$front = fetchArt($albumData['frontCoverPath'],$frontCoverFilename); //rtn bool
		if( $front ) {
			//overwrite default, filename is a const
			$frontAliasPath = $parentHyperlink.DIRECTORY_SEPARATOR.$frontCoverFilename;
		}
		//back cover art
		$back = fetchArt($albumData['backCoverPath'],$backCoverFilename); //bool
		if( $back ) {
			// overwrite default, filename is const
			$backAliasPath = $parentHyperlink.DIRECTORY_SEPARATOR.$backCoverFilename;
		}	
	   	#thumbs
	   	if ($front ){
	   		//recreate the front cover realpath
	   		$path = $destParent.DIRECTORY_SEPARATOR.$frontCoverFilename;
	   		//use default thumb filename def above
	   		$thmb = createThumb($path,$thumbFilename); //bool
	   		if($thmb) {
	   			//recreate alias path, if false we have a default
	   			$thumbAliasPath=$parentHyperlink.DIRECTORY_SEPARATOR.$thumbFilename;
	   		}
	   	}
		#update db 
		updateArtDb( $frontAliasPath, $backAliasPath, $thumbAliasPath, $albumID );

		################################################################
		# tracks
		################################################################
		$tracks =[];

		$logReport = "gettings tracks into an arr, using index $numOfRippedVols";
		logIt( $LOG, $logReport );

		//rtn an arr of data for each track plus a filepath for the db
		$tracksArr =[];
		//tracks are found at $mbData['releases'][0]['media'][0]['tracks']
		$tracksArr = $mbData['media'][$numOfRippedVols]['tracks']; // $numOfRippedVols = our index if more than 1 set of tracks provided

		$tracks = formatTrackData( $tracksArr, $parentHyperlink, $audioFormat );
		logIt( $LOG, "finished getting track data");
		/*
		  [0]=>
		  array(7) {
		    ["mbTrackID"]=>
		    string(36) "64a56e82-f46c-3885-adc6-20c2adc89cc4"
		    ["mbRecordingID"]=>
		    string(36) "9a8ea67d-ee7a-442e-a455-24ea2a9de743"
		    ["title"]=>
		    string(10) "Square One"
		    ["trackNum"]=>
		    string(1) "1"
		    ["trackLength"]=>
		    string(13) "4 min: 47 sec"
		    ["trackDate"]=>
		    string(10) "2005-06-01"
		    ["filePath"]=>
		    string(35) "/hdd/music/XY_Coldplay/track01.opus"
		  }
		*/

		$tracksInArray = count($tracks);
		#validate tracks arr
		if( $tracksInArray == 0 ):
			$logReport = __LINE__ . "failed to get tracks array";
			logIt( $LOG, $logReport );
			$json = "{\"errors\":\"failed to get tracks\"}";
			mysqli_rollback($connection);
			#clean up fs
			logIt( $LOG, "rolled back db and cleaning up fs" );
			exec("rm $destParent/*");
			exec("rmdir $destParent");
			break;
		endif;
		logIt( $LOG, "we have $tracksInArray of tracks in our arr" );

		#modify track nums if MB returns side numbering, A1-n, B1-n
		logIt($LOG, "checking mb track numbering to correct if sideA etc");
		$tracks = checkTrackNumbering($tracks);

		#insert track data
		$report = "preparing to insert track data to table";
		logIt( $LOG, $report );
		$sql = "INSERT INTO `music`.`tracks` ( `albumID`, `aliasPath`,
			`mbTrackID`, `trackLength`, `trackNum`, `trackDate`, `title`, `mbRecordingID` ) 
		VALUES ( ?,?, ?,?, ?,?, ?,? )";
		$stmt = mysqli_prepare( $connection, $sql );
		# pass by ref so we can add trackID after insert
		foreach( $tracks as &$track ):
			#bind tracks param
			mysqli_stmt_bind_param( $stmt, "isssssss", $albumID, $track['filePath'], $track['mbTrackID'], $track['trackLength'], $track['trackNum'], 
				$track['trackDate'], $track['title'], $track['mbRecordingID'] ); 
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				//rollback everything and quit
				$dbError = mysqli_error($connection);
				mysqli_rollback($connection);
				$logReport = "could not add track data to tracks tb, bailing on all";
				$json ="{ \"errors\":\"$logReport\", \"dbError\":\"$dbError\" }";
				logIt( $LOG, $logReport );
				#clean up fs
				logIt( $LOG, "rolled back and cleaning up fs" );
				//FIXME validate the dir path first - should contain the album and artist
				exec("rm $destParent/*");
				exec("rmdir $destParent");
				mysqli_stmt_close($stmt); //close stmt
				break 2;
			else:
				//push insert id into arr, we need it for lyrics
				// we use &$track as a pointer to change the arr
				$track['trackID'] = mysqli_insert_id( $connection );
				logIt( $LOG, "inserted track data with trackID = {$track['trackID']}");
			endif;
		endforeach;
		mysqli_stmt_close($stmt); //close stmt

		########################################################################
		# get lyrics for each track (copy of pre-ripped code)
		########################################################################
		logIt( $LOG, "attempting to fetch lyrics...");
		//FIXME sometimes i get 2 lyrics for 1 track eg the sky is broken moby
		//but the tracks arr has the correct tracks, no duplicates
		//foreach( $tracks as $track ):
		for($i=0; $i<count($tracks); $i++ ):
			// $artist and $album were obtained from mb earlier
			$title 	= $tracks[$i]['title'];
			$id 	= $tracks[$i]['trackID'];
			logIt( $LOG,  "track array index=$i, looking for lyrics for $title with trackID $id" );
			$res = addLyrics( $id, $artist, $album, $title );
			logIt($LOG, $res );
			//wait a bit
			sleep(2);
		endfor;
		//endforeach;
		logIt($LOG, "finished adding lyrics");

		#####################################################################
		# get meta data for each track (feb 2025)
		#######################################################################
		# I decided not to write all this meta data to the db
		# instead I'll use this as an API call from the browser
		# in the event that the user wants the info
		# most ofthe time it isn't needed

		logIt( $LOG, "finished with parent dir, album art and db tables");
		//if( $stmt ) mysqli_stmt_close($stmt); //close stmt

		#############################################################################
		# rm matching wishlist entry
		#############################################################################
		logIt( $LOG, "updating wishlist ...");
		$update = updateWishlistForRip( $artist, $album );
		if( $update ):
			logIt($LOG, "wishlist updated, wish removed");
		endif;
		
		#############################################
		# commit
		###############################################
		#we have to commit db, and delete the album fs and db if the rip actually fails
		logIt( $LOG, "committing changes");
		mysqli_commit( $connection );

		############################################################################
		# sort the fs
		############################################################################
		#we must go on as it takes 25 min or more! cdparanoia takes c80% of the time
		#nb the whole permissions thing needs looking at

		//rip cd (cdparanoia) + transcode (ffmpeg) + clean up (rm) + eject
		# nb do not use sudo, else err "sudo: no tty present and no askpass program specified"
		# in order for PHP to pass the following process into the background and carry on
		# it expects an output redirect
		logIt($LOG, "ripping audio...");
		# tmp dir to write to
		$tmp = "/tmp";
		# I don't think sudo bash cde.sh is req, it is auth by sudoers.d file
		exec( "bash cde.sh $audioFormat $destParent $LOG $tmp 1>/dev/null 2>&1 &" );

		# alt, passing musicDir = /srv/music/  $albumDir = parentname $tmpDir = /tmp
		# and $logFile = dirname(__FILE__) . DIRECTORY_SEPARATOR . log filename
		# exec( "bash cde.sh $audioFormat $musicDir $albumDir $tmpDir $logFile 1>/dev/null 2>&1 &")
		break;
	case "upload-pre-ripped":
		//nb PHP will upload the files to /tmp first, then pass details to $_FILES, then start processing here

		//log it
		logIt($LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~");
		logIt($LOG, "starting to upload pre-ripped music tracks, we have a mb release id to get meta data");

		//print info about the uploaded files first, see above for the order of play
		// $fileReport = "Music tracks upload Details:\n" . print_r($_FILES, true) . "\n";
		// logIt($LOG, $fileReport );

		#################################################
		# validate
		#################################################
		logIt($LOG, "validating data...");

		logIt($LOG, "checking if we have an target audio format to transcode to...");
		$targetFormat = $_REQUEST['targetFormat'];
		logIt($LOG, "supplied target format is $targetFormat");
		if( $targetFormat === "0" ) $targetFormat = 0; // cast to int
		if( $targetFormat !== 0 ):
			# we have an audio format to transcode to
			# validating audio format
			if( !in_array($targetFormat, $allowedAudioFormats, true) ):
				logIt( $LOG, "disallowed audio format, notify user but don't bail... " );
				$json = "{\"errors\":\"that audio format will not play in the browser\"}"; 
				break;
			endif;
		endif;
		logIt($LOG, "targetFormat is now $targetFormat");

		#validate parental advisory
		if( !isset( $_REQUEST['parentalAdvisory'] ) ) {
			logIt( $LOG, "no parental advisory flag provided" );
			$json = "{\"errors\":\"malformed data\"}"; 
			break;
		}

		//appears to be 0 or 1
		$parentalAdvisory = (int) $_REQUEST['parentalAdvisory'];//cast to int
		if ( $parentalAdvisory !== 0 && $parentalAdvisory !== 1) { //strict comp
		    $logReport = "parental advisory choice not 1 or 0, bailing out... ";
		    logIt($LOG, $logReport);
		    $json = "{\"errors\":\"incorrect parental advisory flag\"}";
		    break;
		}
		$report = "finished validating args, pressing on with alacrity ...";
		logIt( $LOG, $report );

		if( empty($_REQUEST['mbReleaseID']) ):
			logIt( $LOG, "no release id supplied, bailing out... " );
			$json = "{\"errors\":\"no release id\"}"; 
			break;
		endif;
		$mbReleaseID = $_REQUEST['mbReleaseID'];

		#num of volumes in a multi-volume set of CDs
		if( !isset( $_REQUEST['multiVolume']) ) {
			logIt( $LOG, "no multi-volume set data provided" );
			$json = "{\"errors\":\"no multi-volume set data provided\"}"; 
			break;
		}
		$numOfVolumes = $_REQUEST['multiVolume'];

		$report = "finished validating args, pressing on with alacrity ...";
		logIt( $LOG, $report );

		//count files (client enforced existence of files)
		$numOfFiles = count( $_FILES['tracks']['name'] );
		logIt($LOG, "$numOfFiles files uploaded");

		#######################################
		# get data
		##########################################
		$albumData = null;  //this is where the data will go
		if( $mbReleaseID ):
			logIt($LOG, "getting data with release id");
			$url = "$urlRoot/{$_REQUEST['mbReleaseID']}?inc=artists+recordings+release-groups&fmt=json"; //url root in mb functions
			// eg https://musicbrainz.org/ws/2/release/92a59c21-b51e-4d0b-bca7-e882f990ce97?inc=artists+recordings+release-groups&fmt=json
			$jsonData = fetchMBdata( $url );
			$mbData = json_decode( $jsonData, true ); //json str to arr
			$replyOK = testMbResponse($mbData); //mb functions
			if( ! $replyOK ):
				$logReport = "mb reports error from curl call";
				logIt( $LOG, $logReport );
				$json = "{\"errors\":\"no data\"}"; //to browser
				break;
			endif;

			#format album data 
			$logReport = "formatting album data...";
			logIt( $LOG, $logReport );
			//handle full mb data
			$albumData = getAlbumDataFromReleaseID( $mbData );
		endif;

		#validate data
		if( empty($albumData['album']) || empty($albumData['artist']) ):
			$logReport = "either the album name or artist are missing from the data, bailing";
			$json = "{\"errors\":\"no data\"}";
			logIt( $LOG, $logReport );
			break;
		endif;

		# capture album and artist
		$album = $albumData['album'];
		$artist = $albumData['artist'];

		#####################################
		//check for duplicate if not a multi-vol set
		#####################################
		if( $numOfVolumes == 0 ): //0 is flag for not multi-vol
			logIt($LOG, "not a multi-vol set, checking for a duplicate with artist and album");
			$isDuplicate = checkForAlbumDuplicate( $artist, $album ); 
			if( $isDuplicate ):
			    logIt($LOG, "duplicate, $artist and $album, bailing out...");
			    $json ="{ \"errors\":\"duplicate\" }";
			    break;
			endif;
		endif;
		# nb we will have to do more work before we can check if a multi-vol CD
		# has already been uploaded, we don't have enough info right now

		################################################
		# genres 
		###############################################
		$logReport = " formatting genre data...";
		logIt( $LOG, $logReport );

		#set defaults
		$genreStr ="Unknown";
		$primaryGenre = "Unknown";

		#IMPORTANT wait a few seconds, in case we stress mb, 1 req every 1.5sec is ok, max req also applies but is high
		sleep(2);

		$url = "$releaseGroupRootUrl/{$albumData['mbReleaseGroupID']}?inc=genres&fmt=json";
		$report = "fetch genre data from mb with this url $url";
		logIt($LOG, $report );
		$genreJSON = fetchMBdata( $url ); //rtn json str or 0
		if( $genreJSON ):
			$genreData = json_decode( $genreJSON, true ); //str to arr
			if( is_array( $genreData ) ):
				//format genre data
				$logReport = "got data in arr, formatting genre data from mb...";
				logIt( $LOG, $logReport );
				$genreStr = formatMbGenres( $genreData );
				$report = __LINE__ . " genre str is $genreStr";
				logIt( $LOG, $report );
				//rtn the highest scoring genre in the str
				$primaryGenre = getPrimaryGenre( $genreStr );
				$report = "primary genre found is $primaryGenre";
				logIt( $LOG, $report );
			endif;
		endif;

		######################################################
		# create album dir name
		######################################################
		# replace white spaces in album name
		$report = "cleaning album title, we start with this - $album";
		logIt( $LOG, $report );
		$cleanAlbumWithWhitespace =cleanTitleForFS( $album ); 
		$report = "clean album name with whitespaces, it is $cleanAlbumWithWhitespace";
		logIt( $LOG, $report );
		#define album dir name (we may add to it to differentiate multiple discs etc)
		$albumName = str_replace(" ","_", $cleanAlbumWithWhitespace );
		logIt($LOG, "album name for dir is $albumName");

		#clean artist name
		$cleanArtistWithWhitespace = cleanTitleForFS($artist);		
		logIt($LOG, "clean artist name is $cleanArtistWithWhitespace");
		# need artist name in dir name too
		$artistName = str_replace( " ", "_", $cleanArtistWithWhitespace );
		logIt($LOG, "clean artist name no whitespace is $artistName");

		# put it all together
		#add a vol number if nec
		if( $numOfVolumes > 0 ):
			$albumDir = $artistName ."_". $albumName ."_". $numOfVolumes; 
		else:
			$albumDir = $artistName ."_". $albumName;
		endif;
		logIt($LOG, "album dir name is $albumDir");

		#define album dir on fs
		logIt($LOG, "defining realpath to album dir and alias (link) path");
		$destParent = $ini['uploadPath'] . $ini['musicDir'] . $albumDir ; //  /srv/music/album_name_2
		//define album hyperlink
		$parentHyperlink = $ini['aliasPath'] . $ini['musicDir'] . $albumDir; //  /hdd/music/album_Name_2

		#amend db album name if nec
		if( $numOfVolumes > 0 ):
			$album = $album . " (Vol. $numOfVolumes)";
		endif;

		#now we have enough info to test whether our user has already uploaded this
		if( is_dir($destParent)):
			logIt( $LOG, "duplicate" );
			$json ="{ \"errors\":\"duplicate\" }";
			break;
		endif;

		//manually add in parentalAdvisory value from form to release arr
		//convert to 1 or 0
		$parentalAdvisory = ( $_REQUEST['parentalAdvisory']=="true") ? 1: 0;
		#add to album data
		$albumData['parentalAdvisory'] = $parentalAdvisory; 
		logIt($LOG, "is the album Parental Advisory? It is ... $parentalAdvisory");

		# turn off auto commit
		mysqli_autocommit($connection, false );

		###################################
		# add to album table
		###################################
		# $artist def above
		# $album def above, and may incl a vol num
		# frontAliasPath, backAliasPath, thumbPath are all default set in the header section, we will try and fetch actual images and reset paths later
		# genre, primaryGenre set in prior operations
		# parentalAdvisory set in prior operation supplied as arg
		$mbDiscID			= null; //we don't have one for upload
		$mbReleaseGroupID	= $albumData['mbReleaseGroupID'];
		$mbReleaseID		= $albumData['mbReleaseID'];
		$mbArtistID			= $albumData['mbArtistID'];
		$barcode			= $albumData['barcode'];
		$amazonCode			= $albumData['amazonCode'];
		$albumDuration		= $albumData['albumDuration'];
		$numOfTracks		= $albumData['numOfTracks'];
		$releaseDate  		= formatReleaseDate( $albumData['releaseDate'] );
		$firstRelease 		= formatReleaseDate( $albumData['firstRelease'] );

		//add album, nb there are no fs or link paths at this point
		$sql = "INSERT INTO `albums` (artist,album,releaseDate,firstRelease,albumDuration,numOfTracks,
		barcode,amazonCode,
		mbDiscID,mbReleaseGroupID, mbReleaseID, mbArtistID,
		genre,primaryGenre,
		frontCoverPath,backCoverPath,thumbPath,parentalAdvisory ) 
		VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "sssssisssssssssssi", $artist,$album,$releaseDate, $firstRelease, 
			$albumDuration,$numOfTracks,$barcode,$amazonCode,$mbDiscID,$mbReleaseGroupID,$mbReleaseID,
			$mbArtistID,$genreStr,$primaryGenre, $frontAliasPath,$backAliasPath,$thumbAliasPath,$parentalAdvisory );
		$execute = mysqli_stmt_execute( $stmt );
		$affectedRows = mysqli_affected_rows($connection);
		mysqli_stmt_close($stmt); //close stmt

		if($affectedRows == 0 ):
			$logReport = "no album added";
			logIt( $LOG, $logReport );
			$json = "{\"errors\":\"$logReport\"}";
			break;
		endif;
		if( !$execute):
			$dbError = mysqli_error($connection);
			$logReport = "Could not add album data to db, aborting, $dbError ";
			logIt( $LOG, $logReport );
			$json ="{ \"errors\":\"could not add album data\", \"dbError\":\"$dbError\" }";
			break;
		else:
			//get insert id
			$albumID = mysqli_insert_id($connection);
			$logReport = "album data added to db";
			logIt( $LOG, $logReport );
		endif;

		##################################################
		# FS - create the album dir
		##################################################
		# nb we already tested for existence when check multi -vol
		exec("mkdir $destParent");
		exec("chmod 777 $destParent"); //onwer;grp = www-data:www-data no need to change it TODO will 770 be ok?
		$logReport = " directory created for the album @ $destParent ";
		logIt( $LOG, $logReport );

		#test it
		if( !is_dir($destParent) ):
			$logReport = "cannot create the new album dir $albumDir, aborting";
			logIt($LOG, $logReport );
			$json ="{ \"errors\":\"$logReport\" }";
			break;
		endif;

		##################################################
		# FS - album art
		##################################################
		//front cover
		$front = fetchArt($albumData['frontCoverPath'],$frontCoverFilename); //rtn bool
		if( $front ) {
			//overwrite default, filename is a const
			$frontAliasPath = $parentHyperlink.DIRECTORY_SEPARATOR.$frontCoverFilename;
		}
		sleep(1);
		//back cover art
		$back = fetchArt($albumData['backCoverPath'],$backCoverFilename); //bool
		if( $back ) {
			// overwrite default, filename is const
			$backAliasPath = $parentHyperlink.DIRECTORY_SEPARATOR.$backCoverFilename;
		}
	   	#thumbs
	   	if ($front ){
	   		//recreate the front cover realpath
	   		$path = $destParent.DIRECTORY_SEPARATOR.$frontCoverFilename;
	   		//use default thumb filename def above
	   		$thmb = createThumb($path,$thumbFilename); //bool
	   		if($thmb) {
	   			//recreate alias path, if false we have a default
	   			$thumbAliasPath=$parentHyperlink.DIRECTORY_SEPARATOR.$thumbFilename;
	   		}
	   	}
		#update db 
		updateArtDb( $frontAliasPath, $backAliasPath, $thumbAliasPath, $albumID );

		###################################################
		# tracks
		#########################################################
		/*	
			add a new line to $_FILES arr to hold the realpath
			match files to data
			why? because the tracks arr and the uploads are in a tmp dir with a tmp name AND in any order, AND not connected yet
		*/
		$tracks =[];
		#find tracks index
		if( $numOfVolumes == 0 || $numOfVolumes == 1 ) $tracksIndex = 0;
		if( $numOfVolumes > 1 ) $tracksIndex = $numOfVolumes - 1;

		//FIXME this doesn't look right here...
		$uploadedFormat = pathinfo($_FILES["tracks"]["name"][0], PATHINFO_EXTENSION);

		$logReport = "gettings mb track data into an arr called tracksArr ";
		logIt( $LOG, $logReport );

		//tracks are found at $mbData['releases'][0]['media'][0]['tracks']
		$mbTracksArr = $mbData['media'][$tracksIndex]['tracks']; 

		#validate tracksArr
		if( count( $mbTracksArr ) == 0 ):
			$logReport = __LINE__ . "failed to get tracks array from mbData";
			logIt( $LOG, $logReport );
			$json = "{\"errors\":\"failed to get tracks\"}";
			mysqli_rollback($connection);
			#clean up fs
			logIt( $LOG, "rolled back db and cleaning up fs" );
			//FIXME PUT all files in temp and clean up there, mv on success
			exec("rm $destParent/*"); //some art files
			exec("rmdir $destParent");
			break;
		endif;

		//add filePath (alias), format dates
		$tracks = formatTrackData( $mbTracksArr, $parentHyperlink, $uploadedFormat );
		logIt( $LOG, "finished getting track data");
		/*  revised $tracks MB tracks arr looks like this
		  [0]=>
		  array(7) {
		    ["mbTrackID"]=>
		    string(36) "64a56e82-f46c-3885-adc6-20c2adc89cc4"
		    ["mbRecordingID"]=>
		    string(36) "9a8ea67d-ee7a-442e-a455-24ea2a9de743"
		    ["title"]=>
		    string(10) "Square One"
		    ["trackNum"]=>
		    string(1) "1"
		    ["trackLength"]=>
		    string(13) "4 min: 47 sec"
		    ["trackDate"]=>
		    string(10) "2005-06-01"
		    ["filePath"]=>
		    string(35) "/hdd/music/XY_Coldplay/track01.opus"
		  }
		*/

		logIt($LOG, "checking mb track numbering to correct if sideA etc");
		$tracks = checkTrackNumbering($tracks);

		#validate tracks arr
		$tracksInArray = count($tracks);

		if( $tracksInArray == 0 ):
			$logReport = __LINE__ . "failed to get tracks array";
			logIt( $LOG, $logReport );
			$json = "{\"errors\":\"failed to get tracks\"}";
			mysqli_rollback($connection);
			#clean up fs
			logIt( $LOG, "rolled back db and cleaning up fs" );
			//FIXME PUT all files in temp and clean up there, mv on success
			exec("rm $destParent/*"); // some art files maybe
			exec("rmdir $destParent");
			break;
		endif;
		$logReport = "we have $tracksInArray of tracks in our mb arr";
		logIt( $LOG, $logReport );

		# match upload files to track nums and create realpath in FILES array
		logIt($LOG, "now trying to match uploaded FILES mb song data");
		$realpaths = addRealpathsToFILES( $tracks, $destParent );
		if( $realpaths === false ):
			//couldnt match the tracks, bail out of the burning plane
			$errStr = "could not match uploaded track filenames with the tracks listed by MusicBrainz";
			mysqli_rollback($connection);
			#clean up fs
			logIt( $LOG, "rolled back db and cleaning up fs" );
			//FIXME PUT all files in temp and clean up there, mv on success
			exec("rm $destParent/*"); //there may be art images so far
			exec("rmdir $destParent");
			$json = "{\"errors\":\"failed to get tracks\"}";
			break;
		endif;

		#rm any MB tracks not matched to FILES (ie incomplete album upload)
		#nb  only req for uploads
		logIt($LOG, "checking for mb track data not needed");
		$tracks = checkForUnwantedMbTracks($tracks);

		logIt( $LOG, "preparing to insert track data to table" );
		$sql = "INSERT INTO `music`.`tracks` ( `albumID`, `aliasPath`, 
			`mbTrackID`, `trackLength`, `trackNum`, `trackDate`, `title`, `mbRecordingID` ) 
		VALUES ( ?,?, ?,?, ?,?, ?,? )";
		$stmt = mysqli_prepare( $connection, $sql );
		#pass by ref so we can add trackID after each insert
		foreach ($tracks as &$track ):
			mysqli_stmt_bind_param( $stmt, "isssssss", $albumID, $track['filePath'], $track['mbTrackID'], $track['trackLength'], $track['trackNum'], 
				$track['trackDate'], $track['title'], $track['mbRecordingID'] ); 
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				//rollback everything and quit
				$dbError = mysqli_error($connection);
				mysqli_rollback($connection);
				$logReport = "could not add track data to tracks tb, bailing on all";
				$json ="{ \"errors\":\"$logReport\", \"dbError\":\"$dbError\" }";
				logIt( $LOG, $logReport );
				#clean up fs
				logIt( $LOG, "rolled back and cleaning up fs" );
				# FIXME validate the album path first
				exec("rm $destParent/*");
				exec("rmdir $destParent");
				mysqli_stmt_close($stmt); //close stmt
				break 2;
			else:
				//push insert id into arr, we need it for lyrics
				// we use &$track as a pointer to change the arr
				$track['trackID'] = mysqli_insert_id( $connection );
				logIt( $LOG, "inserted track data with trackID = {$track['trackID']}");
			endif;
		endforeach;
		mysqli_stmt_close($stmt); //close stmt

		########################################################################
		# get lyrics for each track
		########################################################################
		logIt( $LOG, "attempting to fetch lyrics...");
		for($i=0; $i<count($tracks); $i++ ):
			// $artist and $album were obtained from mb earlier
			$title 	= $tracks[$i]['title'];
			$id 	= $tracks[$i]['trackID'];
			logIt( $LOG,  "track array index=$i, looking for lyrics for $title with trackID $id" );
			$res = addLyrics( $id, $artist, $album, $title );
			logIt($LOG, $res );
			//wait a bit
			sleep(2);
		endfor;
		logIt($LOG, "finished adding lyrics");

		#####################################################################
		# get meta data for each track (feb 2025)
		#######################################################################
		# I decided not to write all this meta data to the db
		# instead I'll use this as an API call from the browser

		##############################
		# fs stuff
		##############################
		//mv files to parent
		logIt($LOG, "starting to move uploaded tracks to their final resting place");
		$moved = moveUploadedTracks();
		if( ! $moved ):
			$json ="{ \"errors\":\"could not upload tracks\" }";
			mysqli_rollback( $connection );
			logIt($LOG, "upload tracks failed with move uploaded files(), rolling back, no changes to db or fs");
			//FIXME PUT all files in temp and clean up there, mv on success
			exec("rm $destParent/*"); //some art files
			exec("rmdir $destParent");
			break;
		endif;
		
		#############################################################################
		# rm matching wishlist entry
		#############################################################################
		logIt( $LOG, "updating wishlist ...");
		$update = updateWishlistForRip( $artist, $album );
		if( $update ):
			logIt($LOG, "wishlist updated, wish removed");
		endif;
		
		#commit db now before transcoding
		logIt($LOG, "committing db");
		mysqli_autocommit( $connection, true );

		//choose any uploaded file to extract the format
		logIt($LOG, "audio format of uploaded files was $uploadedFormat");
		if( $targetFormat === 0 ):
			logIt($LOG, "user does not want to transcode, we can finish...");
			logIt($LOG, "finished uploading $album by $artist");
			break;
		endif;

		################################
		# transcoding
		#################################
		logIt($LOG, "we have files to transcode, let's transcode in the background...");

		// Generate a unique job ID for status checking
		//we will create a file and pass the filename to the background script and client
		$jobId = md5(uniqid(rand(), true));

		// Prepare arguments as JSON and pass them to the background script
		$args = json_encode([
		    'tracks' => $tracks,
		    'uploadedFormat' => $uploadedFormat,
		    'targetFormat' => $targetFormat,
		    'destParent' => $destParent,
		    'jobId' => $jobId
		]);

		// Escape arguments to prevent command injection
		$argsEscaped = escapeshellarg($args);

		// Run transcode_tracks.php in the background
		$command = "nohup php ./lib/transcode_tracks.php $argsEscaped > /dev/null 2>&1 &";
		exec($command);

		// Return response immediately
		$json = json_encode([
			'errors' => 'none', 
			'report'=>'transcoding',
			'jobId'=> $jobId 
		]);

		break;
	case "get-transcode-status":

		// Check if jobId is provided
		if (!isset($_GET['jobId'])) {
		    $json =  json_encode(['errors' => 'error', 'status' => 'No job ID provided']);
		    break;
		}

		$jobId = $_GET['jobId'];
		//defined in upload-pre-ripped
		$statusFile = "./status_$jobId.json";

		// Check if status file exists
		if (!file_exists($statusFile)) {
		    $json = json_encode([
		    	'errors' => 'error', 
		    	'status' => 'Invalid or expired job ID'
		    ]);
		    break;
		}

		// Read status file and return contents
		// completed/failed/started track n of n tracks
		$status = trim( file_get_contents($statusFile) ); //rm newlines

		//if completed clean up
		if($status == "completed" || $status == "failed" ):
			logIt($LOG,"deleting status file, now we are done");
			unlink($statusFile);
		endif;
		//send to client
		$json = json_encode( [ 'errors'=>'none','status'=>$status ] );
		break;
	//wishes
	case "get-wishes":
		//$sql = "SELECT * FROM `wishlist` WHERE {$_SESSION['groupsQuery']} ";
		$sql = "SELECT * FROM `wishlist`";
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
		$sql = "SELECT *  FROM `wishlist` WHERE wishID=? AND {$_SESSION['groupsQuery']} ";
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
		( `serveruserID`,`groupID`,`artist`,`album`, `comment` ) 
		VALUES ( ?,?,?,?,? )";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iisss", $_SESSION['serveruserID'], $_REQUEST['groupID'], 
		$_REQUEST['artist'], $_REQUEST['album'], $_REQUEST['comment'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$sqlError = jsonDbError();
		else:
			$insertID = mysqli_insert_id($connection);
			$json ="{\"errors\":\"none\", \"insertID\":\"$insertID\"}";
		endif;
		break;
	case "update-wish":
		$sql = "UPDATE `wishlist` 
		SET artist=?,album=?,comment=?,groupID=? 
		WHERE wishID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "sssii", $_REQUEST['artist'], $_REQUEST['album'], 
		$_REQUEST['comment'], $_REQUEST['groupID'], $_REQUEST['wishID'] );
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
	//playlists
	case "get-playlists":
		$sql = "SELECT * FROM `playlists`  "; //WHERE {$_SESSION['groupsQuery']} not asking for sign in yet
		$stmt = mysqli_prepare( $connection, $sql );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		else:
			$res = mysqli_stmt_get_result( $stmt );
			$json = parseData( $res ); 	
		endif;
		break;
	case "add-playlist":
		// generate db query
		$sql = "INSERT INTO `playlists`
		( `serveruserID`,`groupID`,`title`, `comment` ) 
		VALUES ( ?,?,?,? )";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iiss", $_SESSION['serveruserID'], $_REQUEST['groupID'], 
		$_REQUEST['title'], $_REQUEST['comment'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$sqlError = jsonDbError();
		else:
			$insertID = mysqli_insert_id($connection);
			$json ="{\"errors\":\"none\", \"insertID\":\"$insertID\"}";
		endif;
		break;
	case "update-playlist":
		$sql = "UPDATE `playlists` SET title=?,comment=?,groupID=? WHERE playlistID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ssii", $_REQUEST['title'], $_REQUEST['comment'],
		$_REQUEST['groupID'], $_REQUEST['playlistID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;
	case "delete-playlist":
		//nb don't bother with dustbin
		$sql = "DELETE FROM `playlists` WHERE `playlistID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['playlistID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;
	case "get-tracks-of-playlist":
		$sql = "SELECT `playlistItemID`, `title`,`album`,`artist` 
		FROM `playlistItems` 
		JOIN `tracks` USING (`trackID`)
		JOIN `albums` USING (`albumID`)
		WHERE `playlistID`=?"; 
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['playlistID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json = jsonDbError();
		else:
			$json = parseData( $res ); 	
		endif;
		break;
	case "add-track-to-playlist":
		$sql = "INSERT INTO `playlistItems` ( `trackID`, `playlistID` ) VALUES ( ?,? )"; 
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ii", $_REQUEST['trackID'], $_REQUEST['playlistID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		else:
			$insertID = mysqli_insert_id($connection);
			$json ="{ \"errors\":\"none\", \"insertID\":\"$insertID\" }"; 	
		endif;
		break;
	case "delete-track-from-playlist":
		//nb don't bother with dustbin
		$sql = "DELETE FROM `playlistItems` WHERE `playlistItemID`=?";
		//validate  ID as int
		if( ! ctype_digit( strval($_REQUEST['playlistItemID']) ) ):
			$json ="{ \"errors\":\"malformed data\" }";
			break;			
		endif;		
		mysqli_autocommit($connection, false);
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['playlistItemID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
			break;
		endif;		
		$affected = mysqli_affected_rows($connection);
		if( $affected == 0 || $affected > 1 ):
			$json = "{ \"errors\": \"delete failed, no rows affected\" }";
			mysqli_rollback($connection);
			break;
		endif;
		if( $affected == 1 ):
			mysqli_commit($connection);
		endif;

		break;
	case "get-user-playlist":
		#validate
		if( !isset( $_REQUEST['playlistID'] ) || empty( $_REQUEST['playlistID'] ) ):
			$json = "{ \"errors\":\"no playlist specified\" }";
			break;
		endif;	
		$sql = "SELECT * 
		FROM `playlistItems` 
		JOIN `tracks` USING (`trackID`)
		JOIN `albums` USING (`albumID`)
		WHERE `playlistID`=? "; 
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['playlistID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		else:
			$res = mysqli_stmt_get_result( $stmt );
			$json = parseData( $res ); 	
		endif;
		break;
	//other
	case "search-tracks":
		$q = "%{$_REQUEST['q']}%";
		$sql = "SELECT `trackID`,`artist`,`album`,`title`
		FROM `tracks`
		JOIN `albums` USING (`albumID`) 
		WHERE `title` LIKE ? ";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "s", $q );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		else:
			$result = mysqli_stmt_get_result( $stmt );
			$json = parseData( $result );
		endif;
		break;
	//genres
	case "get-genres":
		//genres is in an arr in /lib/data/musicGenresArray.php
		//stored on the client in local storage
		$jsonGenres = json_encode( $genres );
		$json = "{ \"errors\":\"none\", \"data\": $jsonGenres }";
		break;
	case "update-genre":
		//validate

		$sql = "UPDATE `albums` SET `primaryGenre`=? WHERE `albumID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "si", $_REQUEST['primaryGenre'], $_REQUEST['albumID']);
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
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
		//dont offer anything
		die();
endswitch;

//reset autocommit if we turned it off
mysqli_autocommit( $connection, true );
//close the connection
mysqli_close( $connection );

//return the result
echo $json;
