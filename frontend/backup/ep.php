<?php
/*
	ep for backup tables
*/
//set the output type
header( 'Content-Type: application/json' );

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $ini['webUIRoot'] . $ini['libPath'] . "epFunctions.php";
include $ini['webUIRoot'] . $ini['libPath'] . "logFunctions.php";
include "./lib/backupLib.php"; # lib for this ep

$LOG = "./logs/backup.log";

//err reporting
error_reporting(E_ALL);         // Report all types of errors
ini_set('display_errors', 1);   //  errors in output
ini_set('log_errors', 1);       // Log errors
ini_set('error_log', $LOG);     // Send errors to your defined log file

//debug
$debug = false;

//default output
$json = "{ \"errors\": \"none\"}";

//make sure there is a command
checkForCommand();

//make sure there is a db conn
$db = null;
$stmt=null;
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

# github url components (common to all)
$rawContentUrl = "https://github.com";  // prev used this "https://raw.githubusercontent.com";
$githubUsername = "RustieNewton";
$androidBranch ="raw/main";

# phone and tablet repo
$androidRepo = "copytothebox-android";
$phoneApkDir = "phone-apks"; // phone subdir
$tabletApkDir = "tablet-apks"; // tablet subdir
$apkName = "copytothebox-android-latest.apk"; // tablet and phone

// linux desktop copytothebox
$linuxDesktopRepo= "copytothebox-linux-desktop";
$zipFilename = "copytothebox-latest.zip";
$installFilename = "install.sh";
$instructionsFilename = "INSTRUCTIONS";

################################################
switch( $_REQUEST['command'] ):
	case "update-copytothebox-linux-desktop":

		# fetch zip, install, and instructions from github and save to apps dir
		# https://github.com/RustieNewton/copytothebox-linux-desktop/raw/main/copytothebox-latest.zip etc
		$url = "$rawContentUrl/$githubUsername/$linuxDesktopRepo/$androidBranch"; // constants
		
		// zip url
		$zipURL = "$url/$zipFilename";
		//set dest dir
		$destDir = __DIR__ . DIRECTORY_SEPARATOR . "apps" . DIRECTORY_SEPARATOR . "linux-desktop";

		# make a cURL call (or equiv) to zipUrl and write data to apps/linux-desktop
		logIt($LOG, "getting latest zip file");
		$data1 = file_get_contents($zipURL);
		$destPath1 = "$destDir/$zipFilename";
		logIt($LOG,"writing file to bbx");
		if( ! file_put_contents($destPath1, $data1) ):
			$json = "{ \"errors\": \"failed to fetch zip file\"}";
			logIt($LOG, "failed to fetch zip file");
			break;
		endif;
		
		//call for install file
		$installScriptURL = "$url/$installFilename";
		# make a cURL call (or equiv) to zipUrl and write data to apps/linux-desktop
		$data2 = file_get_contents( $installScriptURL );
		$destPath2 = "$destDir/$installFilename";
		if( ! file_put_contents($destPath2, $data2) ):
			$json = "{ \"errors\": \"failed to fetch install file\"}";
			logIt($LOG, "failed to fetch install file");
			break;
		endif;

		// call for user instructions file
		$instructionsURL = "$url/$instructionsFilename";
		# make a cURL call (or equiv) to zipUrl and write data to apps/linux-desktop
		$data3 = file_get_contents($instructionsURL);
		$destPath3 = "$destDir/$instructionsFilename";
		if( ! file_put_contents($destPath3, $data3) ):
			$json = "{ \"errors\": \"failed to fetch instructions file\"}";
			logIt($LOG, "failed to fetch instructions file");
			break;
		endif;
		logIt($LOG, "fetched all recent copytothebox linux-desktop files to apps dir, ready for user download and install");
		break;
	case "update-copytothebox-android-phone":

		# set src url
		# formerly used this but
		# https://raw.githubusercontent.com/RustieNewton/copytothebox/main/phone-apks/copytothebox-android-latest.apk

		# this is a better url according to chatgpt using the standard "blob" download URL
		# https://github.com/RustieNewton/copytothebox-android/raw/main/tablet-apks/copytothebox-android-latest.apk

		$srcURL = "$rawContentUrl/$githubUsername/$androidRepo/$androidBranch/$phoneApkDir/$apkName"; // constants

		# set dest dir and path
		$destDir = __DIR__ . DIRECTORY_SEPARATOR . "apps" . DIRECTORY_SEPARATOR . "android-phone";
		$destPath = "$destDir/$apkName";

		# make a cURL call (or equiv) 
		logIt($LOG, "getting copytothebox android phone latest apk file");
		if(!$data = file_get_contents($srcURL)) {
			$json = "{ \"errors\": \"failed to fetch file\"}";
			logIt($LOG, "failed to fetch file, bailing ...");
			break;			
		}

		// write it to dest file
		logIt($LOG,"writing latest mobile phone apk to Brainbox");
		if( ! file_put_contents($destPath, $data) ):
			$json = "{ \"errors\": \"failed to write file\"}";
			logIt($LOG, "failed to write file, bailing ...");
			break;
		endif;
		logIt($LOG, "fetched OK");
		break;
	case "update-copytothebox-android-tablet":

		# set src url
		# https://raw.githubusercontent.com/RustieNewton/copytothebox-android/main/tablet-apks/copytothebox-android-latest.apk

		$srcURL = "$rawContentUrl/$githubUsername/$androidRepo/$androidBranch/$tabletApkDir/$apkName"; // constants

		# set dest dir and path
		$destDir = __DIR__ . DIRECTORY_SEPARATOR . "apps" . DIRECTORY_SEPARATOR . "android-tablet" ;
		$destPath = "$destDir/$apkName";

		# make a cURL call (or equiv) 
		logIt($LOG, "getting copytothebox android tablet latest apk file");
		if(!$data = file_get_contents($srcURL)) {
			$json = "{ \"errors\": \"failed to fetch file\"}";
			logIt($LOG, "failed to fetch file, bailing ...");
			break;			
		}

		// write it to dest file
		logIt($LOG,"writing latest tablet flavour (default) apk file to Brainbox");
		if( ! file_put_contents($destPath, $data) ):
			$json = "{ \"errors\": \"failed to write file\"}";
			logIt($LOG, "failed to write file, bailing ...");
			break;
		endif;
		logIt($LOG, "fetched OK");
		break;
	case "enable-sync":
		$sql = "INSERT INTO sync.sync (`firstrun`,`intervalSeconds`,`serveruserID`) VALUES (?,?,?)";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'sii', $_REQUEST['firstrun'],  $_REQUEST['intervalSeconds'], $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = "{ \"errors\": \"could not enable file backup routine\"}";
		endif;
		break;
	case "disable-sync":
		$sql = "DELETE FROM sync.sync WHERE serveruserID=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = "{ \"errors\": \"could not enable file backup routine\"}";
		endif;
		break;
	case "update-sync":
		$sql = "UPDATE sync.sync SET firstrun=?, intervalSeconds=? WHERE serveruserID=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'sii', $_REQUEST['firstrun'], $_REQUEST['intervalSeconds'],$_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = "{ \"errors\": \"could not update file backup routine\"}";
		endif;
		break;
	case "get-sync-data":
		$sql = "SELECT * FROM sync.sync WHERE serveruserID=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		$rows = mysqli_fetch_all( $result, MYSQLI_ASSOC ); #assoc arr
		if( count($rows) > 0 ):
			//user has set something up
			$data = json_encode( $rows );
			$json = "{ \"errors\": \"none\", \"data\": $data }";
			//$json = parseData( $result );
		elseif( count($rows) == 0 ):
			//no sync set up for this user
			$json = "{ \"errors\": \"not enabled\"}";
		else: 
			$json = "{ \"errors\": \"could not fetch sync data\"}";
		endif;
		break;
	case "add-rsync":

        break;
    case "delete-rsync":

        break;
    case "request-faf":
        /*
       		 alice req to bob to backup to his server
		*/
		#format a date a 0230 hrs the next day
		$firstrun = mktime( 02, 30, 00, date("n") , date("j")+1, date("Y") );
		$period = 86400; # daily
		$isScrambled = ( !empty( $_REQUEST['scrambled '] ) ) ? 1 : 0;
		$syncID = insertDbSync( $firstrun, $period, $isScrambled ); 
		#add half empty row and wait for bob to complete it
		$opts ="rtpz";
		if( !empty( $_REQUEST['u']) ):
			$opts .=  $_REQUEST['u'];  # "rtpzu";
		endif;
		initDbFaF( $syncID, $opts );

		$len = 32; #32 char token
		$days = 2; # 3 days for bob to confirm
		$token = generateAuthToken ( $len, $days ); #gen and save token, rtns token or false
		//if( $token === false ) bail out FIXME 
		$toEmail = $_REQUEST['toEmail']; #bob's email addr
		$toName = $_REQUEST['toName'];  # bobs name
		$send = sendFaFRequest( $toEmail, $toName, $token );
		if( $send === false ):
			//$json = err
		endif;
		break;		
	case "confirm-faf": 
		//Bob end
		//data recd from alice = token, alice domain
		#set up rsync server config
		# generate rsync 8 char key
		$rsyncID = random_str( 8 );
		#create new mirror dir 
		$moduleName = createRsyncMirrorDir(); # creates new dir and rtns /srv/faf subdir name ie mirror2 or false
		//if( $newdir === false ) bail out, it didn't work

		#prepare the path name in rsync module
		$syncPath = $uploadPath . $fafDir . $moduleName;  # /srv/faf/mirror2
		$hostsAllow = $_REQUEST['aliceDomain'];
		# write new module to /etc/rsyncd.conf
		$add = addRsyncModule( $rsyncID, $moduleName, $syncPath, $hostsAllow ); #adds to rsyncd.conf and rtns true, else f
		//if $add == false bail out
		#all ok at server end, don't restart rsync yet, update alice first
		$token = $_REQUEST['token'];
		$a = getArrayFromDb("SELECT `name` FROM mailserver.virtual_domains WHERE domainPriority='primary'");
		$bobDomain = $a['name'];
		#bob sends an api req to alice domain (hostsAllow), with an auth token recd from alice, plus gen rsyncID and bob pub dom
		$answer = confirmWithAlice( $hostsAllow, $token, $rsyncID, $bobDomain ); #rtn arr from alice
		if( $answer['errors'] == 'none' ):
			#all krect
			$json = "{ \"errors\":\"none\", \"details\":\"you have allowed a remote brainbox friend or family to backup to your box\" }";
		else:
			$json = "{ \"errors\":\"could not process reqest to allow a new FaF backup\" }";
		endif;
		break;
	case "add-faf":
		//alice end
		# rec token from bob, rsyncID, and bobs domain
		# check token
		# if ok, update sync.faf for rsyncID and bobs domain
		# if ok return errors: none to bob, or some err
		break;
    case "delete-faf":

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
		//data recd = log filename of the log

		# allow only admin user to view
		//checkForAdminUser(); //exit if not administrator with json err "unauth"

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
		$errors = "please stop Dave, I'm frightened";
		$json = "{ \"errors\": \"$errors\"}";

endswitch;

if( $stmt ) mysqli_stmt_close($stmt);	

mysqli_close( $connection );

echo $json;