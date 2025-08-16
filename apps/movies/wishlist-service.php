<?php
/*
	daemon service for recording movies on movie wishlist
	2 steps
		1 set record timer on gogglebox (TVH standalone server connected to TV aerial)
		2 fetch recording when done, transcode, update movie and wishlist db, notify
	I am going to run this either in the browser or console
	console is better, there is no runtime limit

*/
/*
	SET movie
	* how many rows in EPG db covers 24 hours and can they all be fetched AT ONCE? I had issues with limit=2000
	* handle remakes 
		deconflict with year
	 	it would be easier if the user could be encouraged to add a year to wishlist, it makes matching easy
	* what about childrens cartoons? Wallace & Grommit: Grand day out ?? what genre do they have? 
		TEST over xmas
	* BBC films BBC4 BBC1  ITV etc ?? 
		TEST will have to check over the weekend

	//consider the EPG title of "Wallace and Gromit: The curse..." vs Wallace and Gromit: the curse of the were-rabbit"
	//ie there is a TRUNCATED title to match, oh good God they couldn't make this much harder

	GET movies
	* this is a long process, create a child process and go on, but it will only transcode 1,3 a day and it runs daily
	* use hardware accel, job on PPH
	* what is the best size, and format ? and therefore ffmpeg command str
		mp4 or opus or webm? curr using $finalMovieFormat = "mp4";
		size it -s 740x540 ?
	* can I stream while a recording is running? TEST it
	* handle 2 part films ie Transporter we have 2 files, 
	* handle shutdown cleanly
		probably good to start a child process for each recording transfer
	* notify user
		email? twitter? fb?
	* call datakey.io for movie api, I've just copied it from datakey.io/api/ep.php
	* add atime etc to insert to fs db fuction

	NOTES
		scp 
		 -C      Compression enable.
		 -B      Selects batch mode (prevents asking for passwords or passphrases)	
		-p 		to preserve atime mtime etc
		-q 		for quiet
	 	-o 		ssh_option
	             Can be used to pass options to ssh in the format used in ssh_config(5).  This is useful for specifying options for which
	             there is no separate scp command-line flag.  For full details of the options listed below, and their possible values, see
	             ssh_config(5).

			exit is 0 on success,  > 0 for errors

		ffmpeg thumb err
			swscaler @ 0x23b80e0] deprecated pixel format used, make sure you did set range correctly
		on transcode failure ln 87
			 need to delete the recording on gogglebox, this daemon set it, transcode failed, so start agai
		 	reset wishlist to all 0 ie isScheduled=0 
			this daemon will look again tomorrow and set another rec timer on this film, and we go again
			 notify user of all this good stuff

		 these constants in tvhFunctions are dodgy
			$tvServerUser = "pi"; 
			$tvhostname = "192.168.0.12"; //"gogglebox";	
*/

//get the config var from ini file
$PATH = '/etc/brainbox/brainbox.ini';
$ini = parse_ini_file($PATH);

//lib
include $ini['webUIRoot']. $ini['libPath'] . "dbFunctions.php"; //conn
include $ini['webUIRoot']. $ini['libPath'] . "epFunctions.php"; //not sure if this is nec
include $ini['webUIRoot']. $ini['libPath'] . "logFunctions.php";
include $ini['webUIRoot']. $ini['libPath'] . "tvhFunctions.php"; //API for recordings only
include $ini['webUIRoot']. $ini['libPath'] . "moviesLib.php";

# set debug
$debug = true;
error_reporting(E_ALL);

# set log
$LOG= "./logs/wishlist.log";
logIt( $LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
logIt( $LOG, "starting wishlist daemon");
if( $debug ) echo "starting jackIntheBox\n";

# connect to wishlist db
$db = "movies";
$connection = checkForDbConnection( $ini, $db ); //returns conn, or bails with json
if($connection == false ) {
	logIt($LOG, "no conn to db, bailing out");
	exit;
}


# get dvr config uuid
$config_uuid = getDVRconfigUUID();

$checkForStartPeriod = "60"; //check for initial start hr every n min
$routineStartHr  = file_get_contents("./wishlist.config");
$runTime = null; //the UNIX time to run, advanced 24hrs after each run

logIt( $LOG, "reading start hour from config file, it is $routineStartHr" );
if( $debug ) echo "reading start hour from config file, it is $routineStartHr" . PHP_EOL;

//main loop
while( true ):

	//check if the routine has started yet, based on hardcoded start hour
	if ($runTime == null ):
		//check the start hour
		$currentStartHr = date("H", time());
		if( $debug ) echo "current hour is $currentStartHr" . PHP_EOL;
		if( $currentStartHr == $routineStartHr ):
			$runTime = time(); //now
		else:
			if($debug) echo "sleeping for $checkForStartPeriod sec then checking again\n";
			sleep( $checkForStartPeriod ); //wait n min			
		endif;
	endif;

	if( $runTime == time() ):
		$report ="runtime is now, running setTimers()";
		if( $debug ) echo $report .PHP_EOL;
		logIt( $LOG, $report );
		setTimers( $config_uuid );

		// $report = "running keepMovies()";
		// if( $debug ) echo $report . PHP_EOL;
		// logIt( $LOG, $report );
		// keepMovies(); // needs part to run in the background? prob not because the progr runs again in 24hrs

		$runTime = time() + 86400;
		$report = "running again at " . date("H:i j M Y", $runTime);
		if( $debug ) echo $report . PHP_EOL;
		logIt( $LOG, $report );
	endif;

endwhile;

?>