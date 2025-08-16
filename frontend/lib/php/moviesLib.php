<?php
/*
	movies functions
	shared by 
		upload movies
		rip dvd
		wishlist daemon
*/

//CONSTANTS
$finalMovieFormat 	= "mp4"; 
$tempFilepath1 		= "/tmp/recordedMovie-1.ts"; //this is ref in sev functions
$tempFilepath2 		= "/tmp/recordedMovie-2.ts";
$mergedFile  		= "/tmp/mergedFile.ts";
$twoPartMovieGap 	= 12 * 60; //largest is 11min
$movieGenreIndex 	= 16; //Movie genre index on the server

function setTimers( $config_uuid ) {

	global $LOG, $debug, $twoPartMovieGap, $movieGenreIndex;
	if( $debug ) echo "setting timers" . PHP_EOL;

	# get unscheduled wishes
	$unscheduledWishes = getUnscheduledWishes(); //rtns arr

	# got result?
	if( count( $unscheduledWishes) == 0 ):
		if( $debug ) echo  "no unscheduled movie wishes". PHP_EOL;
		return;
	endif;

	# get existing rec timers
	$scheduledRecordings = getScheduledRecordings(); //arr

	# get movies only
	$limit = 150; // 500 covers Wed-Sat 150 is a few hours more than 24hrs
	$json = getEpgByGenreKey( $movieGenreIndex, $limit );
	$arr = json_decode($json, true );
	$allMovies = $arr['entries'];
	#bail if no movies
	if( count( $allMovies ) == 0 || $allMovies == null ) {
		$report = "no movies ";
		if($debug) echo $report .PHP_EOL;
		logIt( $LOG, $report );
		return;
	}

	# screen out start time in the past
	$movies = filterEvents( $allMovies );

	# iter the wishes
	for( $i=0; $i<count($unscheduledWishes); $i++ ):
		if($debug) echo "checking {$unscheduledWishes[$i]['title']}\n";

		#iter the EPG movies
		for( $j=0; $j<count($movies); $j++ ):

			if( $debug ) echo  "checking EPG = {$movies[$j]["title"]} vs  {$unscheduledWishes[$i]["title"]}" . PHP_EOL;
			//$year = parseYearFromSubtitle( $movies[$j]["subtitle"]);
			//if( $debug ) echo  "the movie year is $year" . PHP_EOL;

			#skip if no genre avail, not nec if we have collected by genre
			//if( !array_key_exists("genre", $movies[$j]) ) continue;

			# skip if not a movie 
			//if( $movies[$j]['genre'][0] != $movieGenreIndex ) continue;

			//echo "found a movie {$movies[$j]["title"]} lookig for same title in wishlist\n";

			$isMatch = determineTitleMatch( $movies[$j]["title"], $unscheduledWishes[$i]["title"] );
			# go to next if no match
			if(!$isMatch ) continue;

			# handle matching title in EPG
			$report = "found a close enough match for {$movies[$j]["title"]}...";
			logIt($LOG, $report );
			if($debug) echo $report . PHP_EOL;

			# test for timer clash
			if( count($scheduledRecordings)>0 ):
				$report = "there are some scheduled recordings, looking for a clashing rec timer ...";
				logIt($LOG, $report );
				if($debug) echo $report . PHP_EOL;
				$proposedStart = $movies[$j]['start'];
				$proposedStop = $movies[$j]['stop'];
				$clash = testForTimerClash($proposedStart, $proposedStop, $scheduledRecordings );
				if( $clash ):
					$report = "timer clashes, won't set a recorder this time...";
					logIt( $LOG, $report );
					if($debug) echo $report . PHP_EOL;
					continue;
				endif;
				$report = "no timer clash ...";
				logIt( $LOG, $report );
				echo $report . PHP_EOL;
			else:
				$report ="there are no scheduled recordings, so no need to check for timer clash";
				echo $report .PHP_EOL;
				logIt( $LOG, $report );
			endif;

			# look for second part, sep by short program
			$report = "looking for 2 part movie";
			logIt($LOG, $report );
			if($debug) echo $report . PHP_EOL;

			$isTwoPartMovie = findTwoPartMovie( $movies[$j], $twoPartMovieGap ); //arr of 2 eventIds or false

			if( $isTwoPartMovie ):
				//log it
				$report = "found 2 part movie, here are some event ids";
				if($debug) echo $report .PHP_EOL;
				logIt( $LOG, $report );
				var_dump($isTwoPartMovie);
				$json1 = setRecording( $isTwoPartMovie[0], $config_uuid ); //rtns uuid of rec
				sleep(2);
				$json2 = setRecording( $isTwoPartMovie[1], $config_uuid );
			else:
				//log it
				$report = "we have a regular 1 part movie, all deliciously in one meaty mouthful";
				if($debug) echo $report .PHP_EOL;
				logIt( $LOG, $report );
				$event_id = $movies[$j]["eventId"];
				$json = setRecording( $event_id, $config_uuid ); //rtns uuid of rec
			endif;

			# get revised rec timers
			$scheduledRecordings = getScheduledRecordings(); //arr

			#update wishlist
			$isScheduled = setWishlistToScheduled($unscheduledWishes[$i]["wishID"], $isTwoPartMovie ); //rtn bool

			//update the wishlist with the exact EPG title
			updateWishlistTitle( $movies[$j]["title"], $unscheduledWishes[$i]["wishID"] ); //rtn bool

			//log it
			$report = "recording timer set for {$movies[$j]["title"]}";
			if( $debug ) echo  $report . PHP_EOL;
			logIt($LOG, $report );

			break; //break the j loop movie names
		endfor;

		sleep(1); //1 sec
	endfor;
}
function keepMovies() {
	global $LOG, $debug;
	if( $debug ) echo "fetching and saving any finished movie recordings" . PHP_EOL;

	//get the scheduled wishlist movies
	$wishes = getWishListScheduled();

	//get finished recordings
	$recordings = getFinishedRecordings(); //arr 

	// #iter the shorter arr first
	for( $i=0; $i<count($wishes); $i++ ):

		for( $j=0; $j<count($recordings); $j++ ):
			$report = "checking recording of {$recordings[$j]['disp_title']} vs wish title of {$wishes[$i]['title']}";
			if($debug) echo $report . PHP_EOL;
			logIt($LOG, $report );

			// check recordings for a wishlist movie
	 		if( $wishes[$i]['title'] == $recordings[$j]['disp_title'] ):

				// delete rec if it has errors
				if( $recordings[$j]['status'] != "Completed OK" ):
					$report = "recording of {$wishes[$i]['title']} finished but failed with errors on tv server, Deleting recording on server and resetting wishlist to unscheduled";
					if( $debug ) echo $report . PHP_EOL;
					logIt( $LOG, $report );
					deleteFinishedRecording($recordings[$j]['uuid']);
					resetWishlist( $wishID ); //all back to 0, we will set another timer when the film comes back
					break; //j loop only
				endif;

				$report = "processing a finished recording of {$wishes[$i]['title']}";
				if($debug) echo $report . PHP_EOL;
				logIt($LOG, $report );

				//FIXME this whole function needs to be put in the background
				processRecording( $wishes[$i], $recordings, $j );
				
			endif;
		endfor;
	endfor;
	if ($debug) echo "finished fetching and saving finished recordings" . PHP_EOL;
}
function filterEvents( $movies ) {
	# runtime is set by the program after reading config
	global $debug, $LOG, $runTime;

	$windowEnd = $runTime + 86400;
	//$fWindowEnd = date("l H:i", $windowEnd );
	//echo "window end is $fWindowEnd\n";

	$now = time();
	$newArr = [];
	for( $i=0; $i<count($movies); $i++ ):
		//$fStart = date("l H:i", $movies[$i]['start']);
		//echo "$i. filtering => {$movies[$i]['title']} start=$fStart window=$fWindowEnd\n";

		#filter past movies
		if( $movies[$i]['start'] < $now ):
			//if( $debug ) echo  "WARNING {$movies[$i]['title']} started in the past $fStart, removing...\n";
			//unset( $movies[$i] );
			continue; //skip future filter
		endif;
		#filter future movies
		if( $movies[$i]['start'] > $windowEnd ):
			//echo  "WARNING: movie {$movies[$i]['title']} starts $fStart. which is later than $fWindowEnd, removing...\n";
			//unset( $movies[$i] );
			continue;
		endif;
		# add to arr of movies we want to process
		$newArr[] = $movies[$i];
	endfor;

	return $newArr;
}
function testForTimerClash( $proposedStart, $proposedStop, $scheduledRecordings ) {

	for( $i=0; $i<count($scheduledRecordings); $i++ ):
		//if new timer start OR stop are inside ANY sch recording, rtn true = clash
	    //  "start_real": 1697230650,
      	// "stop_real": 1697239320,
		$existingStart = $scheduledRecordings[$i]['start_real'];
		$existingStop = $scheduledRecordings[$i]['stop_real'];
		$a = date("H:i", $existingStart );
		$b =  date("H:i", $existingStop );
		$c = date("H:i", $proposedStart );
		$d = date("H:i", $proposedStop );
		echo "existing timer for {$scheduledRecordings[$i]['disp_title']} from $a => $b\n";
		echo "proposed timer from $c => $d\n";
		if( $proposedStop >= $existingStart && $proposedStop <= $existingStop ) {
			echo "proposed stop time withing existing timer\n";
			return true; //proposedStop within existing timer
		}
		if( $proposedStart >= $existingStart && $proposedStart <= $existingStop ) {
			echo "proposed start time withing existing timer\n";
			return true; //proposedStart within existing timer
		}
		if( $proposedStart <= $existingStart && $proposedStop >= $existingStop ) {
			echo "proposed times overlap existing timer\n";
			return true; // movie overlaps existing timer start and stop
		}
		sleep(1);
	endfor;
	echo "no clash detected\n";
	return false;
}
function findTwoPartMovie( $movie, $twoPartMovieGap ) {

	global $LOG, $debug;
	# $movie is the event arr for the movie
	$eventID = $movie['eventId'];

	$nextEventID = $movie['nextEventId'];

	#get next event per EPG
	$nextEventJSON = searchEpgByEventID( $nextEventID );
	$nextEventArr = json_decode($nextEventJSON, true );
	$nextEvent = $nextEventArr['entries'][0];

	sleep(1);  //dont stress the server, just in case

	# TEST 1 = very short program?
	$dur = $nextEvent['stop'] - $nextEvent['start']; // ie could be 5-11min
	if( $dur > $twoPartMovieGap ) return false;

	# 1st test ok, get the next next event, we expect it to be the same movie
	$nextNextEventID = $nextEvent['nextEventId'];
	$nextNextEventJSON = searchEpgByEventID( $nextNextEventID );
	$nextNextEventArr = json_decode( $nextNextEventJSON, true );
	$nextNextEvent = $nextNextEventArr['entries'][0];


	# TEST 2  same title?
	if( $movie['title'] != $nextNextEvent['title'] ) return false;

	# both tests succ
	$events = [];
	$events[] = $eventID;
	$events[] = $nextNextEventID;
	return $events;
}
function processRecording( $wishes, $recordings, $j ) {

	global $debug, $LOG, $ini, $finalMovieFormat, $tempFilepath1, $tempFilepath2, $mergedFile, $connection;

	$errorFlag		= false;
	$wishID 		= null;
	$movieTitle 	= null;
	$year 			= null;
	$subTitle		= null;
	$serveruserID 	= null;
	$groupID 		= null;
	$srcFilepath1 	= null;
	$srcFilepath2	= null; //for 2 part movie
	$uuid1			= null;
	$uuid2			= null; //2 part movie

	$wishID = $wishes['wishID'];
	$movieTitle = $recordings[$j]['disp_title']; // or $wishes[$i]['title']
	$subTitle = $recordings[$j]["disp_subtitle"];
	$year = parseYearFromSubtitle( $recordings[$j]["disp_subtitle"] );
	$serveruserID = $wishes['serveruserID'];
	$groupID = $wishes['groupID'];
	$isTwoPart = $wishes['isTwoPart'];

	if( $debug ) echo  "it has this title $movieTitle" . PHP_EOL;
	if( $debug ) echo  "it has this plot $subTitle" . PHP_EOL;
	if( $debug ) echo  "it has this release year $year" . PHP_EOL;
	if( $debug ) echo  "it has this serveruser id $serveruserID" . PHP_EOL;
	if( $debug ) echo  "it has this group id $groupID" . PHP_EOL;
	if( $debug ) echo  "it has this id $wishID" . PHP_EOL;
	if( $debug ) echo  "is it a 2 part movie? $isTwoPart" . PHP_EOL;

	# set up clean title and filenames and path
	$cleanTitle = cleanTitleStr($movieTitle); // dodgy char but leaving whitespace
	if( $debug ) echo  "clean title is $cleanTitle".PHP_EOL;
	$nospaceTitle = replaceWhitespaces($cleanTitle); //a useable filename without extn
	if( $debug ) echo  "no space title is $nospaceTitle".PHP_EOL;
	$cleanFilename = "$nospaceTitle.$finalMovieFormat";
	if( $debug ) echo  "clean filename is $cleanFilename" .PHP_EOL;
	$destRealFilepath = $ini['uploadPath'] . $ini['moviesDir'] . $cleanFilename;
	if( $debug ) echo  "movie will be saved at $destRealFilepath" . PHP_EOL;

	# check for duplicate with dest path
	if( $debug ) echo  "checking for duplicates".PHP_EOL;
	if( is_file( $destRealFilepath) ):
		if( $debug ) echo  "duplicate, bailing".PHP_EOL;
		logIt( $LOG, "wishlist contained $movieTitle, but we already have it, its a duplicate, deleting movie from wishlist and bailing out" );
		deleteFromWishlist( $wishID );
		return 0;
	endif;

	# copy tv server file(s) to temp file path(s)
	if( $isTwoPart ):
		# if we had 2 recordings to copy and transcode at the same time
		$srcFilepath1 = $recordings[$j]['filename'];
		if( $debug ) echo  "copying 1st part from $srcFilepath1 to $tempFilepath1" . PHP_EOL;		
		copyFile( $tempFilepath1, $srcFilepath1 );  //void func
		$srcFilepath2 = $recordings[$j+1]['filename']; //next recording, they MUST be in this order FIXME check  it
		if( $debug ) echo  "copying 2nd part from $srcFilepath2 to $tempFilepath2" . PHP_EOL;		
		copyFile( $tempFilepath2, $srcFilepath2 );  //void func
		#prove it
		if( !is_file( $tempFilepath1 ) ):
			if( $debug ) echo  "copy failed, no file at $tempFilepath1".PHP_EOL;
			logIt( $LOG, "copy failed, no file at $tempFilepath1" );
			cleanupFiles(); //just in case
			# don't delete recording, it may be network unavail, try again in 1hr
			return 0;
		endif;
		if( !is_file( $tempFilepath2 ) ):
			if( $debug ) echo  "copy failed, no file at $tempFilepath2".PHP_EOL;
			logIt( $LOG, "copy failed, no file at $tempFilepath2" );
			cleanupFiles();
			return 0;
		endif;		
	else:
		# copy 1 file
		$srcFilepath = $recordings[$j]['filename'];
		if( $debug ) echo  "it has this path $srcFilepath" . PHP_EOL;
		# tmp is global
		copyFile( $tempFilepath1, $srcFilepath );  //void func
		if( $debug ) echo  "testing for copied file ". PHP_EOL;
		logIt( $LOG, "testing for copied file..." );
		if( !is_file( $tempFilepath1 ) ):
			if( $debug ) echo  "copy failed, no file at $tempFilepath1".PHP_EOL;
			logIt( $LOG, "copy failed, no file at $tempFilepath1" );
			# if we do nothing we can try again next time, likely to be network unavail
			return 0;
		endif;
	endif;
	$report = "copy with scp succeeded, moving on ...";
	if( $debug ) echo  $report. PHP_EOL;
	logIt( $LOG, $report );	

	if( $isTwoPart ):
		# join both ts files
		mergeTwoTSfiles( $tempFilepath1, $tempFilepath2 ); //void, $mergedFile is global const
		# transcode to mp4 or opus or webm, and clean up temp file
		transcodeFile( $mergedFile, $destRealFilepath ); // void func
	else:
		# transcode to mp4 or opus or webm, and clean up temp file
		transcodeFile( $tempFilepath1, $destRealFilepath ); // void func
	endif;
	# check it worked
	if( $debug ) echo  "testing for success ". PHP_EOL;
	if( !is_file( $destRealFilepath) ):
		if( $debug ) echo  "transcode failed, bailing".PHP_EOL;
		logIt( $LOG, "transcode failed, bailing" );
		resetWishlist( $wishID );
		# delete recording on server
		if( $isTwoPart ):
			$uuid1 = $recordings[$j]["uuid"]; //uniq id 32 char string for recording
			$uuid2 = $recordings[$j+1]["uuid"]; 
			deleteFinishedRecording( $uuid1 ); //tvhFunctions
			deleteFinishedRecording( $uuid2 ); 
		else:
			$uuid1 = $recordings[$j]["uuid"];
			deleteFinishedRecording( $uuid1 ); 
		endif;
		#clean up files
		cleanupFiles();
		return 0;
	endif;

	//update fs
	$fsID = insertMovieToFsDb( $nospaceTitle, $finalMovieFormat, $serveruserID, $groupID ); //fs id or false
	if( !$fsID ):
		if( $debug ) echo  "could not insert new movie file to fs tb, we really have to give up now".PHP_EOL;
		logIt( $LOG, "could not insert new movie file to fs tb, we really have to give up now" );
		cleanupFiles(); 
		resetWishlist( $wishID );
		//delete recording
		deleteFinishedRecording( $recordings[$j]["uuid"] ); //tvhFunctions
		# FIXME need to notify user to read logs, not sure how to sort this out
		return 0;
	endif;

	//fetch some movie data 
	$movieDataArr = getMovieData( $movieTitle, $year ); //nb movie title from epg not clean title
	# insert what data we have
	$insertMovie = false;
	if( $movieDataArr['imdbID'] ):
		$insertMovie = handleMaxMovieData( $fsID, $movieDataArr, $nospaceTitle );
	else:
		$insertMovie = handleMinMovieData($fsID, $movieTitle, $subTitle, $year);
	endif;

	if( !$insertMovie ):
		//report error and exit
		$dbErr = mysqli_error($connection);
		logIt( $LOG, "data insert failed,  aborting, error was $dbErr " );
		resetWishlist( $wishID );
		//delete recording
		deleteFinishedRecording( $recordings[$j]["uuid"] ); //tvhFunctions
		#rm poster and thumb (will not fail if they don't actually exist and we are using defaults )
		if( $debug ) echo  "removing poster and thumb from fs" .PHP_EOL;
		$cleanFilename = "$cleanTitle.$imageType";
		$posterRealPath = $ini['webUIRoot'] . $ini['appsPath'] . $ini['moviesDir'] ."posters/" . $cleanFilename;
		unlink($posterRealPath);
		$thumbRealPath = $ini['webUIRoot'] . $ini['appsPath'] . $ini['moviesDir'] . "thumbs/" . $cleanTitle . "_thumb" . "." . $imageType;
		unlink($thumbRealPath);
		return 0;
	endif;

	//or delete it
	$deleted = deleteFromWishlist( $wishID );
	if( !$deleted ):
		logIt( $LOG, "failed to update wish tb for isProcessed flag, continue anyway and warn user" );
		$errorFlag = true;
	endif;

	# notify user
	notifyUser($serveruserID, $movieTitle, $errorFlag );
}
function mergeTwoTSfiles( $tempFilepath1, $tempFilepath2 ) {

	global $LOG, $debug, $mergedFile;

	// # create a file called list.txt
	// $filelistFile = "/tmp/list.txt";
	// $content = "file '$tempFilepath1'\nfile '$tempFilepath2'";
	// file_put_contents( $filelistFile, $content ); //creates a new file if not exists
	// $command = "ffmpeg -f concat -i $filelistFile -c copy $mergedFile";

	# use cat, ts is one of the few formats that can simply be concatenated
	# per https://superuser.com/questions/692990/use-ffmpeg-copy-codec-to-combine-ts-files-into-a-single-mp4
	exec( "cat $tempFilepath1 $tempFilepath2  > $mergedFile" );
}
function getUnscheduledWishes() {

	global $debug, $connection;
	$sql = "SELECT wishID, title 
	FROM `movies`.`wishlist` 
	WHERE `isScheduled`=0";
	$stmt = mysqli_prepare( $connection, $sql );
	$execute = mysqli_stmt_execute($stmt);
	if( $execute ):
		$result = mysqli_stmt_get_result($stmt);
		if(!$result) return 0;
		$arr =[];
		while( $row = mysqli_fetch_assoc($result) ):
			$arr[] = $row;
		endwhile;
		return $arr;
	else:
		return 0;	
	endif;
}
function handleMinMovieData($fsID, $movieTitle, $subTitle, $year) {
	global $debug, $LOG, $connection;
	if( $debug ) echo  "no movi data found, using min data instead".PHP_EOL;
	//use slimline data
	//nb isAdult defaults to 1, we don't know the movie rating
	$insertMovie = insertMinToMovieDb( $fsID, $movieTitle, $subTitle, $year ); //bool 
	return $insertMovie;
}
function handleMaxMovieData($fsID, $movieDataArr, $nospaceTitle ) {

	global $debug, $LOG, $connection;

	//make a poster
	$imageType = pathinfo( $movieDataArr['Poster'], PATHINFO_EXTENSION );
	$posterURL = $movieDataArr['Poster'];
	$movieDataArr['posterAliasPath'] = makePoster( $nospaceTitle, $posterURL, $imageType );

	//make a thumb
	$movieDataArr['thumbAliasPath'] = makeThumb( $nospaceTitle, $imageType );
	//decide if isAdult
	$movieDataArr['isAdult'] = determineIsAdult( $movieDataArr['Rated']);

	//insert movie data
	$insertMovie = insertMaxToMovieDb( $fsID, $movieDataArr ); //bool
	return $insertMovie;
}
function determineIsAdult( $rated ) {
	if( $rated == "18") return 1;
	if( $rated == "15") return 1;
	if( $rated == "R") return 1;
	if( $rated == "R18") return 1;
	if( $rated == "PG-13") return 1;

	if( $rated == "PG") return 0;
	if( $rated == "12A") return 0;

	//G, U 12, TV-G, Not R
	return 0;
}
function validateMovieFormat( $format ) {
	$allowedFormats = ["ogg","mp4","webm","m4v"]; # FIXME this should go centrally, perhaps brainbox.ini
	if ( in_array( $format, $allowedFormats ) ):
		return true;
	endif;
	return false;
}
function cleanTitleStr($dirtyTitle) {
	$pattern  = '/[.£%&*()\:\;{}#~!\"\'?><@,$\\\[\]\/]/';
	$cleanTitle = preg_replace( $pattern, "", $dirtyTitle ); #Bug's Life  I,Robot
	return $cleanTitle;
}
function replaceWhitespaces($cleanTitle) {
	#replace whitespace
	$nospacesTitle = str_replace( " ", "_", $cleanTitle ); //The_Matrix
	return $nospacesTitle;
}
//nb this one is used in wishlist daemon, it is better than the one above, used in rip and upload movies
function insertMovieToFsDb( $nospaceTitle, $finalMovieFormat, $serveruserID, $groupID ) {

	global $debug, $connection, $ini, $LOG;
	if( $debug ) echo  "inserting movie file to fs table".PHP_EOL;

	$aliasPath = $ini['aliasPath'] . $ini['moviesDir'] . $nospaceTitle . ".". $finalMovieFormat;
	$realPath = $ini['uploadPath'] . $ini['moviesDir'] . $nospaceTitle . ".". $finalMovieFormat;
	$contentType = ( $finalMovieFormat == "mp4" ) ? "video/mp4" : NULL;
	$filesize = filesize( $realPath ); //in bytes
	$atime = time();
	$mtime = $atime;
	$ctime = $atime; 
	$sql = "INSERT INTO `fs`.`fs` ( `serveruserID`,`groupID`,`filePath`, `filesize`, `contentType` ) VALUES (?,?,?,?,?)";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, 'iisis', $serveruserID, $groupID, $aliasPath, $filesize, $contentType );
	$execute = mysqli_stmt_execute($stmt);
	if( $execute ):
		return mysqli_insert_id( $connection );
	else:
		$dbError = mysqli_error( $connection );
		logIt( $LOG, $dbError );
		return 0;	
	endif;
}
function makePoster( $nospaceTitle, $posterURL, $imageType ) {

	global $debug, $LOG, $ini;
	logIt( $LOG, "processing the poster");

	if( empty( $posterURL ) || $posterURL == 'N/A' ) {
		logIt( $LOG, "No movie poster supplied, using default poster path" );
		$posterAliasPath = $ini['videoDefaultPath']; //from /etc/brainbox/brainbox.ini
	}
	else {
		$cleanFilename = "$nospaceTitle.$imageType";
		//get realpath for getPoster() 
		$posterRealPath = $ini['webUIRoot'] . $ini['appsPath'] . $ini['moviesDir'] ."posters/" . $cleanFilename;
		$posterAliasPath = getPoster( $posterRealPath, $posterURL, $nospaceTitle, $imageType ); //rtns path or false
	}
	logIt( $LOG, "finished saving poster");
	return $posterAliasPath;
}
function getPoster( $posterRealPath, $posterURL, $nospaceTitle, $imageType ) {

	global $debug, $LOG, $ini;

	//get poster MIME type
	logIt( $LOG, "fetching movie poster fetched from $posterURL");

	//fetch remote image data
	$data = file_get_contents( $posterURL );
	if( !$data ):
		logIt( $LOG, "failed to fetch poster image data, using defaults" );
		$posterAliasPath = $ini['videoDefaultPath'];
	else:
		logIt( $LOG, "trying to write poster data to $posterRealPath");

		//write poster to fs webroot, /apps/movies/posters
		$savePoster = file_put_contents( $posterRealPath, $data );
		
		//check for success, else use default
		if ( !$savePoster ):
			$posterAliasPath = $ini['videoDefaultPath'];
			logIt( $LOG, "writing poster to fs at $posterRealPath failed, using default $posterAliasPath, EXITING" );
		else:
			logIt($LOG, "success");
			//create poster alias path (hyperlink), we remove the webroot, leaving the rel path the browser understands
			$posterAliasPath = "posters/" . $nospaceTitle . ".". $imageType; //leaves "posters/title.jpg"
			logIt( $LOG, "creating alias path for poster - $posterAliasPath");
		endif;
	endif;
	logIt($LOG, "finished with posters");
	return $posterAliasPath;
}
function makeThumb( $nospaceTitle, $imageType ) {

	global $LOG, $ini;
	logIt( $LOG, "processing thumb of poster" );

	$cleanFilename = "$nospaceTitle.$imageType";
	$posterRealPath = $ini['webUIRoot'] . $ini['appsPath'] . $ini['moviesDir'] ."posters/" . $cleanFilename;
	if( is_file($posterRealPath)):
		logIt( $LOG, "we have a poster, now create a thumb from it" );
		// set thumb fs dest path  ie /var/www/brainbox/apps/movies/thumbs/cleanFilename_thumb.jpg
		$thumbRealPath = $ini['webUIRoot'] . $ini['appsPath'] . $ini['moviesDir'] . "thumbs/" . $nospaceTitle . "_thumb" . "." . $imageType;
		#$thumbSize is set in /etc/brainbox/brainbox.ini
		logIt( $LOG, "resizing poster with ffmpeg from $posterRealPath to thumb at this path $thumbRealPath" );
		$thumbSize = $ini['thumbSize'];
		logIt( $LOG, "scale in brainbox.ini is $thumbSize" );

		# takes a few seconds
		exec( "ffmpeg -hide_banner -loglevel warning -i $posterRealPath -vf scale=$thumbSize:-2  $thumbRealPath" );

		//set link path thumbs/cleanFilename_thumb.jpg
		$thumbAliasPath = "thumbs/" . $nospaceTitle . "_thumb" . "." . $imageType; //this is why i have to split file and format strings
		if( !is_file($thumbRealPath) ):
			#thumb failed
			$thumbAliasPath = $ini['videoThumbDefaultPath'];
			logIt( $LOG, "failed to create thumb from poster with ffmpeg, using default $thumbAliasPath instead");
		else:
			logIt( $LOG, "thumb success, using this alias path - $thumbAliasPath");
		endif;
	else:
		$thumbAliasPath = $ini['videoThumbDefaultPath'];
		logIt($LOG,"cannot find a poster at $posterRealPath to create a thumb from, using default thumb alias $thumbAliasPath instead");
	endif;
	logIt( $LOG, "finished handling thumb" );
	return $thumbAliasPath;
}
function getDVDsize() {
			//if we mount it we might be able to stat it
		# this won't be right, because the transcoded file will be much smaller
		// $mountPath = "/temp/dvd"
		// mkdir( $mountPath );
		// $discDeviceName = getDeviceID();
		// $devicePath = "/dev/$discDeviceName";
		// mountDisc( $devicePath, $mountPath );
		// $videoPath = $mountPath ."/VIDEO_TS/";
		// $fullsize = getDirectorySize( $videoPath );
		// $filesize = $fullsize / 4; //estimated to be 4x smaller than unripped
		// exec( "sudo umount $devicePath");
}
function getDirectorySize( $dirPath ) {
	//du /media/rusty/FINDING_DORY/VIDEO_TS  returns this:
	//6951716	/media/rusty/FINDING_DORY/VIDEO_TS
	exec( "du $dirPath", $content);
	$dirSize = str_replace( $dirPath, "", $content[0]);
	$dirSize = trim( $dirSize );
	return $dirSize;
}
function insertMinToMovieDb( $fsID, $Title, $Plot, $year ) {
	global $debug, $connection;
	if( $debug ) echo "inserting min data to movie tb" .PHP_EOL;

	$sql = "INSERT INTO `movies`.`movies` ( `fsID`,`Title`, `Plot`,`Year`,`Released` ) VALUES (?,?,?,?,?)";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, 'issss',  $fsID, $Title, $Plot, $year, $year );
	$execute = mysqli_stmt_execute($stmt);
	if( $execute ):
		return 1;
	else:
		if( $debug ) echo  mysqli_error( $connection );
		return 0;	
	endif;
}
function insertMaxToMovieDb( $fsID, $arr ) {
	global $debug, $connection, $LOG;

	#parse ratings
	$ratingsStr = "";
	foreach( $arr['Ratings'] as $item ):
		$ratingsStr .= "{$item['Source']}: {$item['Value']} ";
	endforeach;
	$ratingsStr = trim($ratingsStr);

	$sql="INSERT INTO `movies`
		(`fsID`, `Title`,`Rated`,`Released`,`Year`,`Runtime`,`Genre`,`Director`,`Writer`,`Actors`, `Plot`,
		`Country`,`Language`,
		`Awards`, `Production`,`Website`, 
		`imdbID`,`imdbRating`,`imdbVotes`,`Ratings`,
		`Poster`,`thumbPath`,`isAdult`) 
		VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
	$stmt = mysqli_prepare($connection, $sql);
	mysqli_stmt_bind_param($stmt,'isssssssssssssssssssssi', 
		$fsID, $arr['Title'], $arr['Rated'], 
		$arr['Released'],$arr['Year'],$arr['Runtime'], $arr['Genre'], $arr['Director'],
		$arr['Writer'], $arr['Actors'], $arr['Plot'],
		$arr['Country'],$arr['Language'],
		$arr['Awards'], $arr['Production'], $arr['Website'],
		$arr['imdbID'],$arr['imdbRating'],$arr['imdbVotes'], 
		$ratingsStr, $arr['posterAliasPath'], $arr['thumbAliasPath'], $arr['isAdult'] );

		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			return 0;
		endif;
		return 1;
}
function getMovieData ( $title, $year ) {
	/*
		fetch url
		http://www.omdbapi.com/?t=[title]&type=[move/series/episode]&plot=[full/short]&y=[year]&apikey=[key]
		t=[film title] 
		type= [movie, series, episode ] opt (ie not series tv etc)
		plot= [full / short] optional, default = short
		y=[yyyy], opt, will return THE LATEST FILM by default
	*/
	global $debug;
	#https://imdb-api.com/en/API/SearchMovie/69fb5b0c/The%20return%20of%20the%20king
	if( $debug ) echo  "fetching some movie data".PHP_EOL;

	$apikey = "69fb5b0c";
	$movieDataUrl = "https://www.omdbapi.com";
	$url = "$movieDataUrl/?t=$title&type=movie&year=$year&plot=full&apikey=$apikey";
	$opts = array(
		"https"=>array( 
			"method"=>"GET"
		)
	);
	//this is an acceptable replacement for curl
	$context = stream_context_create($opts);
	$json = file_get_contents($url);
	$movieDataArr = json_decode($json, true ); // true=arr, false=obj
	return $movieDataArr;
}
function getWishListScheduled() {

	global $debug, $connection;
	if( $debug ) echo "fetching scheduled wishlist movies" .PHP_EOL;

	$sql = "SELECT * 
	FROM `movies`.`wishlist` 
	WHERE `isScheduled`=1 AND `isRecorded`=0 AND `isCopied` =0 AND `isTranscoded`=0 ";
	$stmt = mysqli_prepare( $connection, $sql );
	//mysqli_stmt_bind_param( $stmt, 'i', $_REQUEST['movieID'] );
	$execute = mysqli_stmt_execute($stmt);
	if( $execute ):
		$result = mysqli_stmt_get_result($stmt);
		if(!$result) return 0;
		$arr =[];
		while( $row = mysqli_fetch_assoc($result) ):
			$arr[] = $row;
		endwhile;
		return $arr;
	else:
		return 0;	
	endif;
}
function setWishlistToScheduled($wishID, $isTwoPartMovie ) {
	global $debug, $connection;
	if( $debug ) echo "setting wishlist movie to 'scheduled' (and isTwoPart if reqd) ..." . PHP_EOL;

	if( $isTwoPartMovie ):
		$sql = "UPDATE `movies`.`wishlist` SET `isScheduled`=1, `isTwoPart`=1 WHERE `wishID`=?";
	else:
		$sql = "UPDATE `movies`.`wishlist` SET `isScheduled`=1 WHERE `wishID`=?";
	endif;
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, 'i', $wishID );
	$execute = mysqli_stmt_execute($stmt);
	if( $execute ):
		return 1;
	else:
		return 0;	
	endif;
}
function updateWishlistForCopied($wishID) {
	global $debug, $connection;
	if( $debug ) echo "updating wishlist movie as copied ... ". PHP_EOL;

	$sql = "UPDATE `movies`.`wishlist` SET `isRecorded`=1, `isCopied`=1 WHERE `wishID`=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, 'i', $wishID );
	$execute = mysqli_stmt_execute($stmt);
	if( $execute ):
		return 1;
	else:
		return 0;	
	endif;
}
function updateWishlistForTranscoded($wishID) {

	global $debug, $connection;
	if( $debug ) echo  "updating wishlist for progress".PHP_EOL;

	$sql = "UPDATE `movies`.`wishlist` SET `isTranscoded`=1 WHERE `wishID`=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, 'i', $wishID );
	$execute = mysqli_stmt_execute($stmt);
	if( $execute ):
		if( $debug ) echo  "updating wishlist tb worked" . PHP_EOL;
		return 1;
	else:
		if( $debug ) echo  "updating wishlist tb failed". PHP_EOL;
		return 0;	
	endif;
}
function updateWishlistForProcessed( $wishID ) {

	global $debug, $connection;
	if( $debug ) echo  "updating wishlist tb for progress".PHP_EOL;

	$sql = "UPDATE `movies`.`wishlist` SET `isProcessed`=1 WHERE `wishID`=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, 'i', $wishID );
	$execute = mysqli_stmt_execute($stmt);
	if( $execute ):
		if( $debug ) echo  "wishlist movie updated". PHP_EOL;
		return 1;
	else:
		if( $debug ) echo  "update failed" . PHP_EOL;
		return 0;	
	endif;
}
function deleteFromWishlist( $wishID ) {

	global $debug, $connection;
	if( $debug ) echo  "deleting movie from wishlist, we are finished".PHP_EOL;

	$sql = "DELETE FROM `movies`.`wishlist` WHERE `wishID`=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, 'i', $wishID );
	$execute = mysqli_stmt_execute($stmt);
	if( $execute ):
		if( $debug ) echo  "wishlist movie deleted". PHP_EOL;
		return 1;
	else:
		if( $debug ) echo  "deletion failed" . PHP_EOL;
		return 0;	
	endif;
}
function resetWishlist( $wishID ) {

	global $debug, $connection;
	if( $debug ) echo  "resetting wishlist for this movie, isScheduled=0".PHP_EOL;

	$sql = "UPDATE `movies`.`wishlist` 
	SET isScheduled=0, isRecorded=0, isCopied=0, isTranscoded=0, isProcessed=0 
	WHERE `wishID`=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, 'i', $wishID );
	$execute = mysqli_stmt_execute($stmt);
	if( $execute ):
		if( $debug ) echo  "wishlist reset". PHP_EOL;
		return 1;
	else:
		if( $debug ) echo  "reset failed" . PHP_EOL;
		return 0;	
	endif;
}
function parseYearFromSubtitle( $subTitle ) {

	global $debug;
	//if( $debug ) echo "parsing year from EPG movie subtitle string" . PHP_EOL;

	# eg "A British mercenary driver finds himself involved in a people-smuggling plot. Starring Jason Statham. (2002)" 
	preg_match("/\((\d{4})\)/", $subTitle, $matchA );
	if( $matchA ) return $matchA[1];
	
	preg_match("/(19|20)[0-9]{2}/", $subTitle, $matchB ); 
	if ( $matchB ) return $matchB[0]; //matchB[1] = 19 or 20, capture group, so return matc
	return 0;
}
function notifyUser( $serveruserID, $Title, $errorFlag ) {

	global $debug, $LOG;
	if( $debug ) echo  "notifying user - whatever".PHP_EOL;

	if( $errorFlag ):
		logIt( $LOG, "insert of recorded movie $Title succeeded, there were errors, please check the log ");
	else:
		logIt( $LOG, "insert of recorded movie $Title succeeded, notify user $serveruserID ");
	endif;
}
function cleanupFiles() {

	# we define sev temp filepaths, so let's ref them, check them, rm them
	global $debug, $LOG, $tempFilepath1, $tempFilepath2, $mergedFile;

	if( $debug ) echo "cleaning up temp files" . PHP_EOL;
	logIt( $LOG, "cleaning up temp files");

	if( is_file($tempFilepath1) ) unlink( $tempFilepath1);
	if( is_file($tempFilepath2) ) unlink( $tempFilepath2);
	if( is_file($mergedFile) ) unlink( $mergedFile);
}
function transcodeFile( $tempFilepath, $destRealFilepath ) {

	global $LOG, $debug;

	//probesize default is 5M bytes
	//analyzeduration default is 5M microseconds or 5 seconds 10M is 10 sec

	//hwaccel flag means ffmpeg will try to use hw accel with GPU if it is avail
	//-vcodec h264_mmal does not work, see docs for notes on hw accel ffmpeg

	// -video_size 1280x720 [ 720p ]  hopefully to stop picture size 0x0 is invalid err msg
	// still getting [mpeg2video @ 0xf2ead0] "Invalid frame dimensions 0x0"

	//Could not find codec parameters for stream 2
	// [mpegts @ 0xf2a290] start time for stream 2 is not set in estimate_timings_from_pts
	// [mpegts @ 0xf2a290] PES packet size mismatch
	//i am trying -ac 2 to convert 5.1 surround sound to 2 stereo channels, i am losing sound on some devices
	
	//FIXME background and carry on?   > /dev/null 2>&1 &
	//FIXME use hardware accel
	// if I do I can't test for success and report
	$report = "transcoding movie to $destRealFilepath";
	if( $debug ) echo $report .PHP_EOL;
	logIt( $LOG, $report );
	$transcodeCommandStr = "ffmpeg  -probesize 100M -analyzeduration 100M -hide_banner -loglevel warning -i $tempFilepath -video_size 1280x720 -c:v libx264 -c:a aac -ac 2 $destRealFilepath ";
	exec( $transcodeCommandStr );
}
function copyFile( $tempFilepath, $srcFilepath ) {

	global $debug, $tvServerUser, $tvhostname, $LOG; //some const in tvhFunctions
	if( $debug ) echo  "tmp filepath is $tempFilepath" . PHP_EOL;

	$commandStr = "scp -B -C -T -p -q $tvServerUser@$tvhostname:\"'$srcFilepath'\"  $tempFilepath ";
	if( $debug ) echo  "scp command string is $commandStr" . PHP_EOL;
	exec( $commandStr );
	//there is nothing to return
	//but man scp states => exit is 0 on success,  > 0 for errors
}
function determineTitleMatch( $epgTitle, $wishlistTitle ) {

	global $debug;

	//exact match
	if( strtolower( $epgTitle ) == strtolower( $wishlistTitle ) ) return 1;

	//consider Rush Hour vs Rush Hour 3 => they are diff movies

	//consider Crocodile Dundee II or crocodile dundee 2
	if( preg_match("/\bII/",  $wishlistTitle ) ) $wishlistTitle = str_replace( "II", "2", $wishlistTitle );
	if( preg_match("/\bIII/", $wishlistTitle ) ) $wishlistTitle = str_replace( "III", "3", $wishlistTitle );
	
	//consider Star Trek: Deep space nine vs Star trek: deep space 9
	if( preg_match("/\bnine/",  $wishlistTitle ) ) $wishlistTitle = str_replace( "nine", "9", $wishlistTitle );
	if( preg_match("/\beight/", $wishlistTitle ) ) $wishlistTitle = str_replace( "eight", "8", $wishlistTitle );
	if( preg_match("/\bseven/", $wishlistTitle ) ) $wishlistTitle = str_replace( "seven", "7", $wishlistTitle );
	if( preg_match("/\bsix/",   $wishlistTitle ) ) $wishlistTitle = str_replace( "six", "6", $wishlistTitle );
	if( preg_match("/\bfive/",  $wishlistTitle ) ) $wishlistTitle = str_replace( "five", "5", $wishlistTitle );
	if( preg_match("/\bfour/",  $wishlistTitle ) ) $wishlistTitle = str_replace( "four", "4", $wishlistTitle );
	if( preg_match("/\bthree/", $wishlistTitle ) ) $wishlistTitle = str_replace( "three", "3", $wishlistTitle );
	if( preg_match("/\btwo/",   $wishlistTitle ) ) $wishlistTitle = str_replace( "two", "2", $wishlistTitle );
	if( preg_match("/\bone/",   $wishlistTitle ) ) $wishlistTitle = str_replace( "one", "1", $wishlistTitle );
	if( strtolower( $wishlistTitle ) == strtolower( $epgTitle ) ) return 1;

	if( preg_match("/\bII/",  $epgTitle ) )  $epgTitle = str_replace( "II", "2", $epgTitle );
	if( preg_match("/\bIII/", $epgTitle ) ) $epgTitle = str_replace( "III", "3", $epgTitle );

	if( strtolower( $wishlistTitle ) == strtolower( $epgTitle ) ) return 1;

	# for a suff long str check if it's close enough
	// ie consider "Lord of the Rings: Return of the king" vs "Lord of the rings return of the king"
	if( strlen($epgTitle) > 17 ) {
		//we have a fairly long str, try levenstein distance
		$distance = levenshtein( strtolower( $epgTitle ), strtolower( $wishlistTitle ) );
		if( $distance < 3 ){
			if( $debug ) echo  "found a title with a levenshtein distance of between 1 and 2" . PHP_EOL;
			return 1;	
		} 
	}
	//consider the EPG title of "Wallace and Gromit: The curse..." vs Wallace and Gromit: the curse of the were-rabbit"
	//ie there is a TRUNCATED title to match, oh good God they couldn't make this much harder
}
function getDVRconfigUUID() {
	global $debug;
	if( $debug ) echo "getting DVR uuid from tv server" . PHP_EOL;
	$json = getDvrConfigs();
	$configArr = json_decode( $json, true );
	return $configArr["entries"][0]['uuid'];
}
function updateWishlistTitle( $epgTitle, $wishID ) {
	global $debug, $connection;
	if($debug) echo "updating wishlist movie title to the one found in EPG" . PHP_EOL;

	$sql = "UPDATE `movies`.`wishlist` SET `title`=? WHERE `wishID`=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, 'si', $epgTitle, $wishID );
	$execute = mysqli_stmt_execute($stmt);
	if( $execute ):
		return 1;
	else:
		return 0;	
	endif;
}
?>