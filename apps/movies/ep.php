<?php
/*
    ep for personal copies of user's DVD movies
*/
//set the output format, nb must be here, as functions below may return json and exit
header( 'Content-Type: application/json' );

include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; // starts a session
include $webUIRoot. $libPath . "epFunctions.php";
// include $webUIRoot. $libPath . "dbFunctions.php";
include $webUIRoot. $libPath . "logFunctions.php";
include $webUIRoot. $libPath . "moviesLib.php";
include $webUIRoot. $libPath . "discLib.php";

//define the log
$LOG = "./logs/movies.log";

//err reporting
error_reporting(E_ALL);         // Report all types of errors
ini_set('display_errors', 1);   //  show errors in output
ini_set('log_errors', 1);       // Log errors
ini_set('error_log', $LOG);     // Send errors to your defined log file

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command

//default output
$json = "{ \"errors\": \"none\"}";

//try to connect to db
$db = "movies";
$stmt = null;
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

//check for adult user
$isSignedIn = checkSignIn();
$isAdult = null;
if( $isSignedIn ):
	$isAdult = checkIsAdult(); //rtns 1 or 0
else:
	//set isAdult to no if user is not signed in, we can't tell, so assume they're not
	$isAdult = 0;
endif;

switch( $_REQUEST['command'] ):

	case "resetting-posters":
		$sql = "SELECT movieID,title,Poster,thumbPath FROM `movies` WHERE poster LIKE 'posters%' AND thumbPath ='/images/videoThumb.png'";
		$stmt = mysqli_prepare( $connection, $sql );
		$execute = mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		$data=[];
		while( $row = mysqli_fetch_assoc($result)):
			$data[] = $row;
		endwhile;
		//var_dump($data);
		for( $i=0;$i<count($data); $i++){
			echo " creating thumb for {$data[$i]['Poster']} \n";
			$cleanTitle = cleanTitleStr($data[$i]['title']); //rm non azAz0 char
			$nospaceTitle = replaceWhitespaces($cleanTitle);
			makeThumb( $nospaceTitle, "jpg" );
		}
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
		//URL encode, nb must use rawurlencode() not urlencode, otherwise space char handling goes awry and
		//does not work with javascript decodeURIComponent()
		$encodedContents = rawurlencode( $contents ); //encodeStrForJSON( $contents ); //above FIXME put this in epFunctions.php
		//write file contents to JSON data str
		$json = "{ \"errors\":\"none\", \"data\":\"$encodedContents\" }";
		break;
	//dvd ripping and fs commands
	case "eject":
		//get the device
		exec("lsblk | sed -n '/rom/p' | cut -c -3", $out );
		$deviceID = $out[0];
		//nb to make sudo eject command work, a line added to sudoers /usr/bin/eject
		exec("sudo eject /dev/$deviceID", $report );
		if( !empty($report[0]) ):
			$json = "{ \"errors\": \"cannot eject\"}";
		endif;
		break;
	case "get-details":
		//https://tv-api.com/
	
		// FIXME put this on datakey.io website, and use curl or file_get_contents() to fetch
		$apikey = "69fb5b0c";
		$title = urlencode( $_REQUEST['title'] );
		$year = $_REQUEST['year'];
		$resource = "http://www.omdbapi.com/?t=$title&type=movie&plot=full&y=$year&apikey=$apikey";
		$data = file_get_contents($resource);
		$json = "{ \"errors\": \"none\", \"data\": $data }";
		break;
	case "rip":
		/*
			data comes as
			groupID, 
			movie data
		*/
		
		#validate supplied data
		if( empty( $_REQUEST['Title'] ) ): #covers empty and not set
			#bail
			$json = "{ \"errors\": \"no title\"}";
			break;
		endif;
	
		# turn off auto commit  FIXME why so early ?
		mysqli_autocommit($connection, false );

		//start log
		logIt( $LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
		logIt( $LOG, "starting DVD rip of {$_REQUEST['Title']}" );

		#rm unwanted symbols for dvdbackup temp dir, for fs /srv/movies/moviename.mp4
		$cleanTitle = cleanTitleStr($_REQUEST['Title']); //rm non azAz0 char
		$nospaceTitle = replaceWhitespaces($cleanTitle);

		#######################################
		# duplicate ? 
		#######################################
		logIt( $LOG, "checking for a duplicate title in movies db");
		if ( checkForDbDuplicates( "movies", "movies", "Title", $_REQUEST['Title'] ) ): //dbFunctions.php
			$json = "{ \"errors\": \"duplicate\" }";
			break;
		endif;
		logIt( $LOG, "no duplicate found, pressing on");

		#######################################################################
		# fs db
		#######################################################################


		//FIXME this is not being used, I use dump_dvd bash script to get the transcoded size
		#getDVDsize();

		//$filePath = $aliasPath . $moviesDir . $nospaceTitle . "." . $encoding;
		//$contentType ="video/mp4";
		//$fsID = insertToFSdb( $_SESSION['serveruserID'], $_REQUEST['groupID'], $filePath, $contentType );
		// 
		// $fsID = insertMovieToFsDb( $nospaceTitle, $encoding, $serveruserID, $groupID );
		// if( $fsID == 0 ):
		// 	logIt( $LOG, "fs insert failed, bailing out" );
		// 	$json = jsonDbError(); //"{ \"errors\": \"fs insert failed\"}";
		// 	break;
		// endif;	

		#################################################################
		# set encoding 
		#################################################################
		$encoding = "mp4";

		#######################################################################
		# poster
		#######################################################################
		$imageType = pathinfo( $_REQUEST['Poster'], PATHINFO_EXTENSION );
		$posterAliasPath = makePoster( $nospaceTitle, $_REQUEST['Poster'], $imageType ); //moviesLib.php

		#######################################################################
		# thumb
		#######################################################################
		$thumbAliasPath = makeThumb( $nospaceTitle, $imageType ); // /lib/php/moviesLib.php

		#######################################################################
		# movie data
		#######################################################################

		//FIXME use insertMaxToMovieDb( $fsID, $arr ) 

		#########################################################
		# parse ratings data
		#########################################################

		// FIXME make this a function and call it here and around ln 446 (upload movie)

		// FIXME work out what we are getting !! there is no clue here

		logIt( $LOG, "parsing ratings string, looks like this {$_REQUEST['Ratings']}");
		$ratingsStr = "";
		//ratings may be a string 
		// FIXME handle empty string

		if( !is_string( $_REQUEST['Ratings'] ) ):
			foreach( $_REQUEST['Ratings'] as $item ):
				$ratingsStr .= "{$item['Source']}: {$item['Value']} ";
			endforeach;
			$ratingsStr = trim($ratingsStr);
		else:
			$ratingsStr = $_REQUEST['Ratings'];
		endif;

		# if no data from the API, conform the input arr (REQUEST[])
		// FIXME this could be a default setting earlier on, or during request to API

		if( empty($_REQUEST['imdbID']) ) {
			//don't replace Title or Year or Genre
			$_REQUEST['Rated']="";
			$_REQUEST['Released']="";
			$_REQUEST['Runtime']="";
			$_REQUEST['Director']="";
			$_REQUEST['Writer']="";
			$_REQUEST['Actors']="";
			$_REQUEST['Plot']="";
			$_REQUEST['Country']="";
			$_REQUEST['Language']="";
			$_REQUEST['Awards'] ="";
			$_REQUEST['Production']="";
			$_REQUEST['Website']="";
			$_REQUEST['imdbID']="";
			$_REQUEST['imdbRating']="";
			$_REQUEST['imdbVotes']="";
			$ratingsStr="";
		}

		# set the alias path to movie for db

		// FIXME use the constants in ini file for movies subdir

		$path = $ini['aliasPath'] . "movies/$nospaceTitle.$encoding"; 

		################################################################
		# insert data to tb
		################################################################
		logIt( $LOG, "start inserting movie data to db" );

		#nb Title remains as supplied, no need to validate or clean
		$sql="INSERT INTO `movies`
			(`aliasPath`, `Title`,`Rated`,`Released`,`Year`,`Runtime`,`Genre`,`Director`,`Writer`,`Actors`, `Plot`,
			`Country`,`Language`,
			`Awards`, `Production`,`Website`, 
			`imdbID`,`imdbRating`,`imdbVotes`,`Ratings`,
			`Poster`,`thumbPath`,`isAdult`) 
			VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
		$stmt = mysqli_prepare($connection, $sql);
		if( $stmt ===false):
			$dbErr = mysqli_error($connection);
			logIt( $LOG, "mysqli prepare failed, rolling back and aborting, error was $dbErr" );
			mysqli_rollback( $connection );
			#rm poster and thumb (will not fail if they don't actually exist and we are using defaults )
			unlink($posterRealPath);
			unlink($thumbRealPath);
			break;
		endif;
		mysqli_stmt_bind_param($stmt,'ssssssssssssssssssssssi', 
		$path, $_REQUEST['Title'], $_REQUEST['Rated'], 
		$_REQUEST['Released'],$_REQUEST['Year'],$_REQUEST['Runtime'], $_REQUEST['Genre'], $_REQUEST['Director'],
		$_REQUEST['Writer'], $_REQUEST['Actors'], $_REQUEST['Plot'],
		$_REQUEST['Country'],$_REQUEST['Language'],
		$_REQUEST['Awards'], $_REQUEST['Production'], $_REQUEST['Website'],
		$_REQUEST['imdbID'],$_REQUEST['imdbRating'],$_REQUEST['imdbVotes'], $ratingsStr,
		$posterAliasPath, $thumbAliasPath, $_REQUEST['isAdult'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$dbErr = mysqli_error($connection);
			//report error and exit
			mysqli_rollback( $connection );
			$errors = "could not add movie data, bailing on all";
			$json = "{ \"errors\": \"$errors\", \"dbErr\": \"$dbErr\", }";
			logIt( $LOG, "data insert failed, rolling back and aborting, error was $dbErr " );
			#rm poster and thumb (will not fail if they don't actually exist and we are using defaults )
			unlink($posterRealPath);
			unlink($thumbRealPath);
			break;
		endif;
		//commit
		mysqli_autocommit($connection, true );
		logIt( $LOG, "Movie data for {$_REQUEST['Title']} added successfully" );
	
		//rip the movie with makeMKV program
		# $nospaceTitle has no whitespace
		exec( "sudo dump_dvd --name $nospaceTitle --format mp4 > /dev/null 2>&1 &" );
		logIt($LOG, "starting to copy DVD from disc drive with makemkv and ffmpeg, returning to the browser now");

		break;
	case "upload-movie":

		logIt( $LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
		logIt( $LOG, "Starting to upload movie {$_FILES["movie_file"]["name"]} ");

		###################
		# check upload to /tmp
		#####################
		logIt( $LOG, "checking for file upload errors {$_FILES["movie_file"]["errors"][0] }");
		//$uploadErr = checkUploadFileForErrors( $_FILES["movie_file"]["errors"][0] ); //in hsfunctions
		//bail out if there is an upload error
		// if( $uploadErr ):
		// 	logIt( $LOG, "Error uploading the ripped DVD file, $uploadErr...");
		// 	$errors = "Film upload has failed. $uploadErr";
		// 	$json = "{ \"errors\": \"$errors\" }";
		// 	break;
		// else:
		// 	//false means no err found
		// 	logIt( $LOG, "DVD file has no errors, now saving to tmp");
		// endif;

		##############################
		# set path
		############################
		logIt( $LOG, "creating fs path");
		#sanitise title for fs
		$rawTitle = pathinfo( $_FILES["movie_file"]["name"], PATHINFO_BASENAME );
		logIt( $LOG, "raw title is $rawTitle");
		#rm unwanted char in a fs path
		$pattern  = "/[£%&*\(\){}#~!\"\'\@,\?$\\\[\]\/]/";
		logIt( $LOG, "removing unwanted char from raw title");
		$cleanTitle = preg_replace( $pattern, "", $rawTitle ); #Bug's Life  I,Robot, Bang!
		#replace whitespace
		$cleanTitle = str_replace( " ", "_", $cleanTitle );
		$realPath = $uploadPath . $moviesDir. $cleanTitle;
		logIt( $LOG, "fs path is $realPath");

		###################################
		# check supplied media format
		###################################
		# FIXME this may not be nec, if we are allowing user to transcode an unsupported media format
		#for now we are expected movies in supported formats only
		file_put_contents($LOG, "Validating media format \n", FILE_APPEND );
		$format = strtolower( pathinfo( $_FILES["movie_file"]["name"], PATHINFO_EXTENSION ) );
		if( validateMovieFormat( $format ) === false ):
			//error
			file_put_contents($LOG, "The format is not supported by browsers\n", FILE_APPEND );
			$errors = "unsupported format";
			$json = "{ \"errors\": \"$errors\" }";
			break;
		endif;
		file_put_contents($LOG, "Format $format is supported \n", FILE_APPEND );


		#######################################
		# duplicate ? 
		#######################################
		if ( checkFileDuplicate( $realPath, $LOG ) ):
			$json = "{ \"errors\": \"The movie is already uploaded\" }";
			break;
		endif;

		//move from tmp to fs 
		file_put_contents($LOG, "saving upload file to tmp\n", FILE_APPEND );
		if (!move_uploaded_file($_FILES["movie_file"]["tmp_name"], $realPath)):

			file_put_contents($LOG, "Could not upload the movie, move uploaded file function failed...\n", FILE_APPEND );
			$json = "{ \"errors\": \"Could not upload the movie, move_uploaded_file() failed\"}";
			break;

		endif;

		file_put_contents($LOG, "Uploaded movie {$_FILES["movie_file"]["name"]} moved from tmp to movies dir\n", FILE_APPEND );
		//set the hyperlink path
		$aliasPath = str_replace( $uploadPath, $aliasPath, $realPath );
		##########################################
		# convert to browser compat format
		##########################################
		/*
			FIXME target encoding is not being used yet, it would allow a user to upload a file 
			not compatible with a browser and convert it with ffmpeg to a browser playable format
			this would have to be in the background.
		*/
		$targetEncoding = $_REQUEST['targetEncoding']; 

		//turn off autocommit
		mysqli_autocommit( $connection, false );

		##########################################
		# create fs entry
		##########################################
		// file_put_contents($LOG, "Adding to fs table...\n", FILE_APPEND );
		// //FIXME make this a function
		// $sql = "INSERT INTO fs.fs ( filePath, serveruserID, groupID, filesize, contentType, groupPermissions,atime,mtime,ctime ) 
		// VALUES (?,?,?,?,?,?,?,?,?)";
		// $serveruserID = $_SESSION['serveruserID'];
		// $groupID = $_REQUEST['groupID'];
		// //get file size, we have 2 methods
		// //$size = filesize( $realPath ); 
		// //$fileSie = ( $size ) ? $size : 0; //in bytes
		// //or we can use $_FILES
		// $fileSize = $_FILES['movie_file']['size']; //t
		// $contentType = $_FILES['movie_file']['type'];
		// //default is r-, we want everyone to edit
		// $groupPermissions = "rw"; 
		// //file last access UNIX ts
		// $a = fileatime( $realPath );
		// $aTime =  ( $a ) ? $a : 0; //int a UNIX timestamp
		// //file last modified time UNIX ts
		// $m = filemtime( $realPath ); //int
		// $mTime = ( $m ) ? $m : 0;
		// //file inode change last time UNIX ts
		// $c = filectime( $realPath );
		// $cTime = ( $c ) ? $c : 0; //int
		// $stmt = mysqli_prepare($connection, $sql);
		// mysqli_stmt_bind_param($stmt,'siiissiii', $aliasPath, $serveruserID, $groupID, $fileSize, $contentType,$groupPermissions, 
		//  $aTime, $mTime, $cTime );
		// //run the query
		// $execute = mysqli_stmt_execute($stmt);
		// if( !$execute ):
		// 	//delete the file we uploaded and created, we haven't got a db entry for it 
		// 	unlink( $realPath );
		// 	file_put_contents($LOG, "Could not add to fs table, quitting...\n", FILE_APPEND );
		// 	$dbErrors = mysqli_error($connection);
		// 	$json = "{ \"errors\": \"$errors\", \"dbErrors\": \"$dbEsrrors\" }";
		// 	break;
		// endif;
		// //all ok, get insert id
		// $fsID = mysqli_insert_id( $connection );
		// //free memory 
		// mysqli_stmt_close( $stmt );	

		//user may have captured imdb meta data for the movie, Released data is our test
		if( isset( $_REQUEST['Released'] ) ):
			#######################################################################
			# poster
			#######################################################################
			file_put_contents($LOG, "Have movie data, processing...\n", FILE_APPEND );
			file_put_contents($LOG, "processing movie poster ...\n", FILE_APPEND );
			//get poster MIME type
			$posterImageType = pathinfo( $_REQUEST['Poster'], PATHINFO_EXTENSION );
			//fetch remote image data
			$data = file_get_contents( $_REQUEST['Poster'] );
			//write poster to fs
			$posterRealPath = $webUIRoot . $appsPath . $moviesDir ."posters/" . $cleanTitle . "." . $posterImageType;
			$savePoster = file_put_contents( $posterRealPath, $data );
			//check for success, else use default
			if ( !$savePoster ):
				$posterAliasPath = $videoDefaultPath; //from /etc/brainbox/brainbox.ini
			else:
				//create poster alias path (hyperlink) 
				$posterAliasPath = "posters/" . $cleanTitle . "." . $posterImageType;
			endif;
			#########################################
			# thumb
			#########################################
			file_put_contents($LOG, "Processing thumb...\n", FILE_APPEND );
			if( is_file($posterRealPath) ):
				$thumbRealPath = $webUIRoot . $appsPath . $moviesDir . "thumbs/" . $cleanTitle. "_thumb" . "." . $posterImageType; 
				//resize poster to thumb
				exec( "ffmpeg  -i $posterRealPath -vf scale=$thumbSize:-2  $thumbRealPath" ); // thumbsize is global	
				//set link path /hdd/apps/movies/thumbs/cleanTitle_thumb.jpg
				$thumbAliasPath = "thumbs/" . $cleanTitle. "_thumb" . "." . $posterImageType;
			else:
				$thumbAliasPath = $videoThumbDefaultPath;
			endif;

			file_put_contents($LOG, "finished handling poster and thumb\n", FILE_APPEND );

			###########################################
			# insert video data
			###########################################
			//we have extra data to process
			file_put_contents($LOG, "Adding movie and poster data...\n", FILE_APPEND );

			#parse ratings
			$ratingsStr = "";
			foreach( $_REQUEST['Ratings'] as $item ):
				$ratingsStr .= "{$item['Source']}: {$item['Value']} ";
			endforeach;
			$ratingsStr = trim($ratingsStr);

			$sql = "INSERT INTO `movies` (`aliasPath`,`imdbID`,`imdbRating`,`imdbVotes`,`Genre`,
			`Title`,`Released`,`Year`,`Rated`,`Runtime`,`Director`,`Writer`,`Actors`,
			`Plot`,`Awards`,`Country`,`Language`,`Ratings`,`Production`,`Website`,`Poster`,`thumbPath`)
			 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
			//prepare the db transaction
			$stmt = mysqli_prepare($connection, $sql);
			mysqli_stmt_bind_param($stmt,'isssssssssssssssssssss', $aliasPath,$_REQUEST['imdbID'],$_REQUEST['imdbRating'],
			$_REQUEST['imdbVotes'], $_REQUEST['Genre'],$_REQUEST['Title'],
			$_REQUEST['Released'],$_REQUEST['Year'],$_REQUEST['Rated'],$_REQUEST['Runtime'],$_REQUEST['Director'],
			$_REQUEST['Writer'],$_REQUEST['Actors'],$_REQUEST['Plot'],$_REQUEST['Awards'],$_REQUEST['Country'],
			$_REQUEST['Language'], $ratingsStr, $_REQUEST['Production'], $_REQUEST['Website'], 
			$posterAliasPath, $thumbAliasPath );
		else:
			//we have no internet movie data, just created row with fs link, and default poster and thumb
			$Poster = "/images/videoDefault.png";
			$thumbPath = "/images/videoThumb.png";
			$sql = "INSERT INTO `movies` (`aliasPath`,`Poster`,`thumbPath`) VALUES (?,?,?)";
			//prepare the db transaction
			$stmt = mysqli_prepare($connection, $sql);
			mysqli_stmt_bind_param($stmt,'sss', $aliasPath, $Poster, $thumbPath ); //
		endif;
		//run the query
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			file_put_contents($LOG, "Could not add movie data, rolling back...\n", FILE_APPEND );
			$json = "{ \"errors\":\"could not add poster and thumb, movie was uploaded ok\" }";
			mysqli_rollback($connection);
			unlink($realPath); // del movie
			unlink($posterRealPath); // del poster
			unlink($thumbRealPath); // del thumb
		endif;
		//commit all the above
		mysqli_commit( $connection );
		break;
	case "export-movie":
		$json = "{ \"errors\": \"you want to export your movie\"}";
		break;
	case "delete-movie":
		logIt( $LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
		logIt( $LOG, "deleting a movie");
		  // serverData.movieID = movieData.movieID;
		  // serverData.Poster = movieData.Poster;
		  // serverData.thumbPath = movieData.thumbPath;
		//  serverData.aliasPath = movieData.aliasPath;
		#FIXME VALIDATE data

		//Setting auto commit to false
		mysqli_autocommit( $connection, false );

		//NOTE we delete from fs parent table, and cascade to movies child tb		
		logIt( $LOG, "preparing to delete from db");
		$sql = "DELETE FROM `movies` WHERE `movieID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_REQUEST['movieID']);
		$execute = mysqli_stmt_execute($stmt);
		$affectedRows = mysqli_stmt_affected_rows($stmt);
		if( $affectedRows != 1 ):
			$json ="{ \"errors\":\"Could not delete\" }";
			mysqli_rollback($connection);
			break;
		endif;
		logIt( $LOG, "deleted movie in db");

		// delete movie file
		logIt( $LOG, "tying to delete movie file");
		logIt( $LOG, "obtaining real path from alias path {$_REQUEST['aliasPath']}");
		$realPath = str_replace( $aliasPath, $uploadPath, $_REQUEST['aliasPath'] );
		logIt($LOG," got this real path $realPath");
		if ( is_file( $realPath )):
			logIt( $LOG, "file exists, trying to delete");
			unlink( $realPath );
		endif;
		//test it
		if( is_file( $realPath ) ):
			$json = "{ \"errors\" : \"can't delete movie\" )";
			logIt( $LOG, "cannot delete {$_REQUEST['aliasPath']} from fs, bailing out and rolling back db");
			mysqli_rollback( $connection );
			break;
		endif;
		logIt($LOG,"delete successfull");

		//try to delete Poster
		logIt($LOG, "trying to delete the poster");
		$realPosterPath = $webUIRoot . $appsPath . "movies/" . $_REQUEST['Poster']; // "Poster" = "poster/postername.jgp 
		unlink($realPosterPath);
		if( is_file( $realPosterPath ) ):
			$json = "{ \"errors\" : \"can't delete poster\" )";
			logIt( $LOG, "can't delete poster {$_REQUEST['Poster']}, carry on regardless");
			//don't stop, we have deleted the film, that's the main thing
		endif;
		logIt($LOG, "poster deleted");

		//try to delete thumb
		logIt($LOG,"trying to delete the thumb image");
		$realThumbPath = $webUIRoot . $appsPath . "movies/" . $_REQUEST['thumbPath']; //thumbPath = "thumbs/thumbname.jgp 
		unlink($realThumbPath);
		if( is_file( $realThumbPath ) ):
			logIt( $LOG, "can't delete thumb, carry on regardless");
			//don't stop, we have deleted the film, that's the main thing
		else:
			logIt($LOG,"thumb successfully deleted");
		endif;
		mysqli_commit( $connection );
		logIt( $LOG, "Finished, db changes committed");
		
		break;
	case "capture-poster":
		//extract data from data str //png
		list( $type, $dataStr ) = explode(';', $_REQUEST['imageData'] );
		list( $base, $data )    = explode(',', $dataStr );
		$imageBin = base64_decode( $data );
		//create filename
		$movieID = $_REQUEST['movieID'];
		#rm unwanted symbols for dvdbackup temp dir, for fs /srv/movies/moviename.mp4
		$pattern  = '/[.£%&*\(\)\:\;{}#~!\"\'?\>\<@,$\\\[\]\/]/';
		$cleanTitle = preg_replace( $pattern, "", $_REQUEST['title'] ); #Bug's Life  I,Robot
		$cleanTitle = str_replace( " ", "_", $cleanTitle ); //The_Matrix
		$extn = substr( $type, strlen($type)-3, strlen($type) );
		$filename = "$cleanTitle.$extn";
		//get real filepath
		$posterPath = $webUIRoot . "apps/movies/posters/$filename";
		//write to file
		$writePoster = file_put_contents( $posterPath, $imageBin );
		if( $writePoster === false ):
			$json = "{
				\"errors\":\"I could not write the image to the server\"
			}";
		else:
			//update the db
			$sql = "UPDATE `movies` 
			SET `poster` = 'posters/$filename' 
			WHERE `movieID`=$movieID ";
			mysqli_query( $connection, $sql );
		endif;

		######################################################
		# thumb
		#####################################################
		//set default
		$thumbAliasPath = $videoThumbDefaultPath; #brainbox.ini
		if( is_file($posterPath)):
			logIt($LOG, "we have a poster, now create a thumb from it");
			#we have saved a poster
			$thumbFilename = $cleanTitle . "_thumb" . "." . $extn;
			$thumbPath = $webUIRoot . "/apps/movies/thumbs/$thumbFilename"; 

			logIt($LOG, "resizing poster to thumb" );
			// thumbsize is global
			exec( "ffmpeg  -i $posterPath -vf scale=$thumbSize:-2  $thumbPath" ); 
			//test it
			if(is_file($thumbPath)):				
				//set link path thumbs/cleanTitle_thumb.jpg
				$thumbAliasPath = "thumbs/$thumbFilename";
			endif;
		endif;
		
		//update db
		$sql = "UPDATE `movies` SET `thumbPath` = '$thumbAliasPath' WHERE `movieID`=$movieID ";
		mysqli_query( $connection, $sql );
		logIt($LOG, "finished handling poster and thumb" );
		break;
	case "get-movie-by-id":
		//FIXME is this being used?
		$sql = "SELECT * FROM `movies` 
		WHERE `movieID`=?
		AND {$_SESSION['groupsQuery']}
		AND isDeleted=0";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, 'i', $_REQUEST['movieID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( $execute ):
			$result = mysqli_stmt_get_result($stmt);
			$json = parseData($result);
		else:
			$json = jsonDbError();
		endif;
		break;
	case "fetch-movie-data":
		//FIXME I have removed groupsQuery when signed out, make sure the results are safe for children and consistent with isAdult etc
		//search by alias path str, the player receives the video thatway
		$path = $_REQUEST['v'];
		$sql = "SELECT * FROM `movies` 
		WHERE `aliasPath`=?
		AND isDeleted=0";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, 's', $path );
		$execute = mysqli_stmt_execute($stmt);
		if( $execute ):
			$result = mysqli_stmt_get_result($stmt);
			$json = parseData($result);
		else:
			$json = jsonDbError();
		endif;
		break;
	case "search":
		//FIXME can we deal with a query like "bugs life" which will not match with "bug's life"
		//what I have below is the wrong way around, I need to either add ' to bugs, or remove it from the db title

		//need to filter out adult if user is not adult
		$q = "%{$_REQUEST['q']}%"; // query = movie title or part of
		if( !$isAdult ):
			$sql = "SELECT `movieID`,`Title`,`Year`,`aliasPath`,`url`,`thumbPath`
				FROM `movies`
				WHERE `Title` LIKE ?
				AND `isDeleted`=0
				AND `isAdult`=0";
		else:
			$sql = "SELECT `movieID`,`Title`,`Year`,`aliasPath`,`url`,`thumbPath`
				FROM `movies`
				WHERE `Title` LIKE ?
				AND `isDeleted`=0"; //no isAdult=0 filter
		endif;
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'s', $q );
		$execute = mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		if( $result ):
			$json = parseData($result);
	    else:
			$json = jsonDbError();
		endif;
	    break;
	case "fetch-all":
		//validate data as int
		if( !isset( $_REQUEST['offset'] ) ) die();
		if( !isset( $_REQUEST['limit'] ) ) die();

		if( ! ctype_digit( strval($_REQUEST['offset']) ) ):
			$json ="{ \"errors\":\"data fault\" }";
			break;			
		endif;
		if( ! ctype_digit( strval($_REQUEST['limit']) ) ):
			$json ="{ \"errors\":\"data fault\" }";
			break;
		endif;
		$offset = $_REQUEST['offset'];
		$limit = $_REQUEST['limit'];

		//we checked if signed in as adult, now use it
		if( !$isAdult ):
			$sql = "SELECT `movieID`, `Title`, `Year`, `thumbPath`,`aliasPath` 
			FROM `movies` 
			WHERE  `isDeleted`=0
			AND `isAdult`=0
			LIMIT $limit
			OFFSET $offset";
		else:
			$sql = "SELECT `movieID`, `Title`, `Year`, `thumbPath`,`aliasPath`
			FROM `movies` 
			WHERE  `isDeleted`=0
			LIMIT $limit 
			OFFSET $offset";
		endif;
		$result = mysqli_query( $connection, $sql );
		if( $result ):
			$json = parseData($result);
		else:
			$json = jsonDbError();
		endif;
		break;
	case "email-movie-link":
		//3args = 1 movie public aliasPath 2 dest email 3 src email 4 message 
		//FIXME at present it is possible to access https://publichost/hdd/movies/moviename.mp4 
		//this is prob no ok, need a page to process a token, and return a webpage with 
		$json = "{ \"errors\": \"you want to email a link to your movie, that is nice\"}";
		break;
	case "add-to-hits":
		//on load
		$sql = "UPDATE `movies` SET `hits` = `hits`+1,`lastWatched`=NOW() WHERE `movieID` = ?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_REQUEST['movieID']);
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;
	case "save-last-position":
		//data = lastPosition, movieID
		$sql = "UPDATE `movies` SET `lastPosition` =? WHERE `movieID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'di', $_REQUEST['lastPosition'], $_REQUEST['movieID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;
	case "update-movie":
		$id 	= $_REQUEST['movieID'];
		//nb do NOT remove empty REQUEST elements, the user may be deleting an existing entry
		$edit='';
		foreach($_REQUEST as $key => $value)  {
			if( $key == 'movieID' ) continue;
			if( $key == 'command' ) continue;
			$value = str_replace("'","''", $value ); //esc single quotes
			$edit .= "`$key`='$value',";
		}
		$edit = substr($edit, 0, -1);
		$sql = "UPDATE `movies` SET $edit WHERE `movieID`=$id ";
		$query = mysqli_query( $connection, $sql );
		if( !$query ):
			$json = jsonDbError();
		endif;
		break;
	case "bin-movie":
		$sql = "
		UPDATE `movies`
		SET `isDeleted`=1 
		WHERE `movieID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_REQUEST['movieID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;	
	//wishlist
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
		( `serveruserID`,`groupID`,`title`, `comment` ) 
		VALUES ( ?,?,?,? )";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iiss", $_SESSION['serveruserID'], $_REQUEST['groupID'], 
		$_REQUEST['title'],  $_REQUEST['comment'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$sqlError = jsonDbError();
		else:
			$wishID = mysqli_insert_id($connection);
			$json ="{\"errors\":\"none\", \"wishID\":\"$wishID\"}";
		endif;
		break;
	case "update-wish":
		$sql = "UPDATE `wishlist` SET title=?,comment=?,groupID=? WHERE wishID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ssii", $_REQUEST['title'], $_REQUEST['comment'],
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
		die();

endswitch;

//commit anything not already committed
mysqli_autocommit( $connection, true );
//close any statements
if($stmt) mysqli_stmt_close( $stmt );
//close db conn
mysqli_close( $connection );

echo $json;
