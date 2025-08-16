<?php
/*
	ep for recovering files and data
	also for exporting
*/
//set the output format, nb must be here, as functions below may return json and exit
header( 'Content-Type: application/json' );

include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; 
include $webUIRoot. $libPath . "epFunctions.php";
include $webUIRoot. $libPath . "logFunctions.php";
include __DIR__ . "/lib/recoveryLib.php"; # local lib

checkSignIn(); // exits/bails if no session set, no output

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command

//default output
$json = "{ \"errors\": \"none\"}";

//try to connect to db
$db = null;
$stmt = null;
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

//new file in app root
$LOG = "./logs/recover.log";

# set dest => is always /tmp/usb
$dest = "/tmp/usb";
$allowedFormats = ["sql","csv"];

//err reporting
error_reporting(E_ALL);         // Report all types of errors
ini_set('display_errors', 1);   //  errors in output
ini_set('log_errors', 1);       // Log errors
ini_set('error_log', $LOG);     // Send errors to your defined log file

switch( $_REQUEST['command'] ):
	case "mount-usb":
		# sudoers for this is /etc/sudoers.d/apache-mountUSB
		exec("sudo /usr/local/bin/brainbox/mount-usb.sh 2>&1", $report, $return_code);

		if( $return_code != 0 ) {
    		$json = json_encode(["errors" => "failed", "report" => $report]);
		}
		break;
	case "unmount-usb":
		# sudoers for this is also in /etc/sudoers.d/apache-mountUSB
		exec("sudo /usr/local/bin/brainbox/unmount-usb.sh 2>&1", $report, $return_code);
		if( $return_code != 0 ) {
    		$json = json_encode(["errors" => "failed", "report" => $report]);
		}
		break;
	//export files to USB
	case "get-dir-contents":
		//directoryToScan could be empty str
		$directoryToScan = $_REQUEST['directoryToScan'];

		# rm trailing / from user dir, it causes so many problems
		$userDir = substr($_SESSION['serverUserHomeDir'],0,-1); // no trailing / 
		# recreate req path
		$path = $uploadPath . $userDir . $directoryToScan . DIRECTORY_SEPARATOR;
		# validate dir
		if ( is_dir( $path ) ):
			$items = array_filter(glob($path . '*'), function($item) {
			    return basename($item) !== "recoverycipher";
			});
			$list = array_values(array_map(function($item) {
				return is_dir($item) ? $item . '/' : $item;
			}, $items));

			$json = json_encode(["errors" => "none", "data" => $list]);
		else:
			$json = json_encode( ["errors" => "failed", "report" => "$path"] );
		endif;
		break;
	case "copy-to-usb":

		# is the mount dir actually mounted? $dest is def in header
		if (!isUsbMounted($dest)) {
		    $json = json_encode(["errors" => "not mounted"]);
		    break;
		}

		###########################################
		# SET THE SRC
		###########################################
		# expected DATA  = $_REQUEST['path'] eg  '/archive/Annexe' 

		# remove leading / from $_REQUEST['path']
		$path = substr( $_REQUEST['path'], 1 );// rtn all char starting at index 1
		# nb uploadPath has trailing /
		$src = $uploadPath. $_SESSION['serverUserHomeDir'] . $path;
		# log req
		logIt( $LOG, "request from {$_SESSION['serverUser']} to copy files from $src");

		#################################################
		# set correct cp command str
		#################################################
		# set relevant command & validate $src	
		if( is_dir($src) ):
			$command = "cp -r '$src' '$dest' 2>&1"; # recursive flag for the dir
		elseif( is_file($src) ):
			$command = "cp '$src' '$dest' 2>&1"; # no recursive flag
		else:
			$json = json_encode(["errors" => "failed", "report" => "not a dir or a file $src"]);
			break;
		endif;
		######################################################
		# cp
		######################################################
		# use cp, should be ok because www-data is in groups and usb mounted as www-data
		exec( "$command", $report, $return_code );
		if( $return_code != 0 ) {
    		$json = json_encode(["errors" => "failed", "report" => $report, "command"=>"$command"]);
		}
		logIt($LOG, "result was $json");
		break;
	case "fetch-databases":
		$databases = getDatabaseList(); //lib
		$json = json_encode(["errors" => "none", "data" => $databases]);		
		break;
	//export data to USB
	case "fetch-tables-for-db":
		#validate
		if(empty($_REQUEST['db'])):
			$json = json_encode( ["errors" => "malformed request"] );
			break;
		endif;
		$db = $_REQUEST['db']; //escaped in getTableList()
		$tables = getTableList($db); //lib
		$json = json_encode(["errors" => "none", "data" => $tables]);	
		break;
	case "copy-all-tables":

		# is the mount dir actually mounted? $dest is def in header
		if (!isUsbMounted($dest)) {
		    $json = json_encode(["errors" => "not mounted"]);
		    break;
		}

		//data will be 	serverData.db ; serverData.format ;
		//validate format

		if( !in_array( $_REQUEST['format'], $allowedFormats) ):
			$json = json_encode( ["errors" => "malformed request"] );
			break;
		endif;
		//validate db

		$filename = "{$_REQUEST['db']}-all-tables.{$_REQUEST['format']}";
		//use mysql to write all tables in a db to a sql file
		if( $_REQUEST['format'] == $allowedFormats[0] ):
			//write to a filename on usb /tmp/usb

		endif;

		//use mysql to write all tables in a db to a csv file
		if( $_REQUEST['format'] == $allowedFormats[1] ):
			//write to a filename on usb /tmp/usb

		endif;

		break;
	case "copy-one-table":

		# is the mount dir actually mounted? $dest is def in header
		if (!isUsbMounted($dest)) {
		    $json = json_encode(["errors" => "not mounted"]);
		    break;
		}

		//data will be 	serverData.db ; serverData.format, serverData.tb;
	    $db = $_REQUEST['db'];
	    $tb = $_REQUEST['tb'];
	    $format = $_REQUEST['format'];
		//validate format
		if( !in_array( $format, $allowedFormats) ): //allowed formats in header
			$json = json_encode( ["errors" => "malformed request"] );
			break;
		endif;

		$filename = "$db-$tb.$format";
		$path = $dest . DIRECTORY_SEPARATOR . $filename;
		if( $format === 'sql' ):
	       // Export single table to SQL using `mysqldump`
	        $dbEsc = escapeshellarg($db);
	        $tbEsc = escapeshellarg($tb);
	        $pathEsc = escapeshellarg($path);
	        $user = DB_USER;
	        $pass = DB_PASS;
	        $host = DB_HOST;

	        $cmd = "mysqldump -u $u -p$p $dbEsc $tbEsc > $pathEsc"; //u and p are in ini
	        exec($cmd, $output, $exitCode);

	        if ($exitCode !== 0) {
	            $json = json_encode(["errors" => "mysqldump failed", "report" => $output]);
	            break;
	        }
		endif;
		if( $format === 'sql' ):
	    	// Escape identifiers
	        $dbEsc = mysqli_real_escape_string($connection, $db);
	        $tbEsc = mysqli_real_escape_string($connection, $tb);
	        $pathEsc = mysqli_real_escape_string($connection, $path);

	        $query = "
	            SELECT * FROM `$dbEsc`.`$tbEsc`
	            INTO OUTFILE '$pathEsc'
	            FIELDS TERMINATED BY ',' 
	            ENCLOSED BY '\"'
	            LINES TERMINATED BY '\\n'
	        ";

	        // Ensure the DB is selected
	        mysqli_select_db($connection, $dbEsc);

	        $result = mysqli_query($connection, $query);
	        if (!$result):
	        	$err = mysqli_error($connection);
	        	logIt($LOG, "mysql sql export failed, $err");
	            $json = json_encode([ "errors" => "MySQL export failed", "report" => "$err"]);
	            break;
	        endif;
		endif;
		break;
	//restore data from date
	case "restore-data-from-date":
		/* 	serverData.db = dbSelected;
			serverData.tb = tbSelected;
			serverData.date = dateSelected; */
		# validate db, tb, date
		$db = $_REQUEST['db'];
		$tb = $_REQUEST['tb'];
		$date = $_REQUEST['date'];
		# record it
		logIt( $LOG, "request to restore $db $tb to $date");

		//nb date part of the filepath is format YYYY-MM-DD
		$filePath = $uploadPath . $DBbackupDir . $db . '-' . $tb . '-' . $date . '.sql';
		if( is_file($filePath) ):
			$sql = "LOAD DATA LOW_PRIORITY INFILE '$filePath' REPLACE INTO TABLE `$db`.`$tb`";
			if( !mysqli_query( $connection, $sql ) ):
				$mysqlErr = mysqli_error($connection);
				$err = "could not backup $db $tb. Query was $sql. error was $mysqlErr";
				logIt($LOG, $err );
				$json = json_encode(["errors" => "recovery failed"]);
			endif;
			logIt($LOG,"recovery worked");
		else:
			$json = json_encode(["errors" => "no such data file"]);
			logIt($LOG,"no sql file for that date, something has gone wrong with the backup daemon");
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
		# no output for malformed command
		die();

endswitch;

if( $stmt ) mysqli_stmt_close($stmt);	

mysqli_close( $connection );

echo $json;