<?php
/*
    ep for vehicle data collection mobile app
    Sept 2023
    revisited with the inimitable chatGpt in Aug 2025, one of my last acts as a bloke !
*/

// functions THESE ARE REPEATED IN MOBILE CALL DATA PUSHES 
function getServeruserID(mysqli $connection, string $rsyncID, string $LOG): int
{
    // ✅ Validate input
    if (empty($rsyncID)) {
        $json = json_encode(["errors" => "You must provide an rsync id to sync"]);
        logIt($LOG, "Did not provide rsyncID, bailing out");
        echo $json;
        exit;
    }

    $sql = "SELECT `serveruserID` FROM `pwd`.`users` WHERE `rsyncID` = ? LIMIT 1";

    if ($stmt = mysqli_prepare($connection, $sql)) {
        mysqli_stmt_bind_param($stmt, 's', $rsyncID);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_bind_result($stmt, $serveruserID);

            if (mysqli_stmt_fetch($stmt)) {
                mysqli_stmt_close($stmt);
                return (int)$serveruserID;
            } else {
                mysqli_stmt_close($stmt);
                $json = json_encode(["errors" => "Rsync ID does not match, you are a very naughty boy"]);
                logIt($LOG, "Rsync ID not found, bailing");
                echo $json;
                exit;
            }
        } else {
            $dbErr = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            $json = json_encode(["errors" => "Database query failed, check logs"]);
            logIt($LOG, "Failed to fetch serveruserID for mobile call data push, SQL error: $dbErr");
            echo $json;
            exit;
        }
    } else {
        $dbErr = mysqli_error($connection);
        $json = json_encode(["errors" => "Database prepare failed, check logs"]);
        logIt($LOG, "Failed to prepare query for serveruserID fetch, SQL error: $dbErr");
        echo $json;
        exit;
    }
}
function testServerId($jsonArr, $LOG){
	
	if(empty($jsonArr['serverID'])){
		$json = "{ \"errors\": \"the server id was not supplied\"}";
		logIt( $LOG, "ERR: server id not supplied, bailing out...");
		echo $json;
		exit;	
	}
	logIt($LOG, "INFO: testing server id provided from device, we got {$jsonArr['serverID']}");

	// test machine id
	//  to prevent userA pushing to userB brainbox when in userB's home
	// check serverID matches server, no point in doing anything further if not
	// there is a 52 ^ 8 1 in 52 trillion chance of that 
	$LOCAL_SERVER_ID = getServerID();
	logIt($LOG, "INFO: local machine id is ... $LOCAL_SERVER_ID");

	if( $jsonArr['serverID'] != $LOCAL_SERVER_ID ) {
		$json = "{ \"errors\": \"the server id supplied does not match\"}";
		logIt( $LOG, "ERR: bailing out, server id provided does not match machine id ...");
		echo $json;
		exit;
	}
}
function getGroupID(mysqli $connection, int $serveruserID, string $LOG): ?int
{
    // Validate input
    if (empty($serveruserID)) {
        $json = json_encode(["errors" => "You must provide a server user ID to fetch a group ID"]);
        logIt($LOG, "ERR: Did not provide serveruserID, bailing out");
        echo $json;
        exit;
    }

    $sql = "SELECT `groupID` FROM `mobile_calls`.`sharing` WHERE `serveruserID` = ? LIMIT 1";

    if ($stmt = mysqli_prepare($connection, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $serveruserID);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_bind_result($stmt, $groupID);

            if (mysqli_stmt_fetch($stmt)) {
                mysqli_stmt_close($stmt);
                return $groupID !== null ? (int)$groupID : null;
            } else {
                mysqli_stmt_close($stmt);
                // No group found – we don’t hard-fail here, just log and return null
                logIt($LOG, "INFO: No groupID found for serveruserID: $serveruserID");
                return null;
            }
        } else {
            $dbErr = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            $json = json_encode(["errors" => "Database query failed, check logs"]);
            logIt($LOG, "ERR: Bailing out, failed to fetch groupID for serveruserID: $serveruserID. SQL error: $dbErr");
            echo $json;
            exit;
        }
    } else {
        $dbErr = mysqli_error($connection);
        $json = json_encode(["errors" => "Database prepare failed, check logs"]);
        logIt($LOG, "ERR: Bailing out, failed to prepare query for groupID fetch. SQL error: $dbErr");
        echo $json;
        exit;
    }
}
function validateCommand($jsonArr, $LOG) {
	if(empty($jsonArr['command'])) {
		$json = "{ \"errors\": \"no command supplied\"}";
		logIt( $LOG, "ERR: no command, bailing out...");
		echo $json;
		exit;
	}
	logIt($LOG,"INFO: got this command {$jsonArr['command']}");
}

//set the output format
header( 'Content-Type: application/json' );

//get the config var from ini file
$PATH = '/etc/brainbox/brainbox.ini';
$ini = parse_ini_file($PATH);

//lib
include $ini['webUIRoot']. $ini['libPath'] . "dbFunctions.php";
include $ini['webUIRoot']. $ini['libPath'] . "epFunctions.php";
include $ini['webUIRoot']. $ini['libPath'] . "logFunctions.php";
include $ini['webUIRoot']. $ini['libPath'] . "homeserverFunctions.php"; //random str

//log file
$appName = "backup/";
$logDir = "logs/";
$logFile = "glovebox.log";
$LOG = $ini['webUIRoot']. $appName. $logDir. $logFile;
echo $LOG;
exit;

//start log
logIt( $LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
logIt($LOG, "receiving vehicle data from gloveBox Android app");

//debug
$debug = true;

//err reporting
error_reporting(E_ALL);         // Report all types of errors
ini_set('display_errors', 0);   //  show NO errors in output
ini_set('log_errors', 1);       // Log errors
ini_set('error_log', $LOG);     // Send errors to your defined log file

// validate this is the correct server
testServerId($jsonArr, $LOG);

//make sure there is a command
validateCommand($jsonArr, $LOG);

//try to connect to db
$db = "vehicles";
$tb = "journey_log";
$stmt=null;
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

// fetch server user id using rsync id
$serveruserID = getServeruserID( $connection, $jsonArr['rsyncID'], $LOG );
// fetch group id for this user
$groupID = getGroupID( $connection,$serveruserID, $LOG );

// everything is in order, now collect json str of data from the body
$jsonStr = file_get_contents('php://input');
//validate it
if( empty($jsonStr) ) {
	$json = json_encode("errors" => "fucked up");
	logIt($LOG, "nothing in the json string body");
	echo $json;
	exit;
}

logIt($LOG, "got some data ...");
logIt($LOG, $jsonStr);

// convert data to arr
$jsonArr = json_decode($jsonStr, true);

//default output
$json = "{ \"errors\": \"none\"}";

switch($_REQUEST['command']):

	case "write-log":
		if( !$_REQUEST['logText'] ):
			$json = "{\"errors\":\"no log text received\"}";
			break;
		endif;
		//write the log text to the file
		logIt( $LOG, $_REQUEST['logText'] );
		break;
	case "set-vehicle-data":
		/*
				MULTIPART FORM DATA
				command: set-vehicle-data
				rsyncid: aH4Cj10W 
				appVersion: ...
				protocol: ...

				faultCodes: str

				startPosn: nnn.nnn,nnn.nnn  7 decimal point digits each
				endPosn: nnn.nnn,nnn.nnn

				startMilage: nnnnnn
				endMilage: nnnnnn

				startTime: unix timestamp
				endTime: unix ts

				carTelemetry: [ [int,int,int,latlong-str,int,int],[int,int,int,latlong-str,int,int],... ]

				what is the order of the numbers in the carTelemetry var?
					[A,B,C,D,E,F]
					"carSpeed"
					"engineLoad"
					"engineSpeed"
					"latLong" or "lat and long sep"
					"throttlePosition"
					"timingAdvanced"
					
				MariaDB [vehicles]> DESC telemetry;
				+--------------+-------------+------+-----+---------+----------------+
				| Field        | Type        | Null | Key | Default | Extra          |
				+--------------+-------------+------+-----+---------+----------------+
				| sampleID     | int(11)     | NO   | PRI | NULL    | auto_increment |
				| coreTelemetry| longtext    | NO   |     | NULL    |                |
				| addTelemetry | longtext    | YES  |     | NULL    |                |
				| startPosn    | varchar(50) | NO   |     | NULL    |                |
				| endPosn      | varchar(50) | NO   |     | NULL    |                |
				| startMilage  | int(11)     | YES  |     | NULL    |                |
				| endMilage    | int(11)     | YES  |     | NULL    |                |
				| startTime    | datetime    | NO   |     | NULL    |                |
				| endTime      | datetime    | NO   |     | NULL    |                |
				| faultCodes   | varchar(20) | NO   |     | NULL    |                |
				| appVersion   | varchar(10) | NO   |     | NULL    |                |
				| protocol     | varchar(10) | NO   |     | NULL    |                |
				+--------------+-------------+------+-----+---------+----------------+

		*/

		####################################################
		# insert to db 
		####################################################
		//get data from REQUEST
		$startPosn = $_REQUEST['startPosn'];
		$endPosn = $_REQUEST['endPosn'];
		$startMilage = $_REQUEST['startMilage'];
		$endMilage = $_REQUEST['endMilage'];
		$startTime = date( "Y-m-d H:i:s", $_REQUEST['startTime'] );
		$endTime = date( "Y-m-d H:i:s", $_REQUEST['endTime'] ); 
		$faultCodes = $_REQUEST['faultCodes'];
		$carTelemetryStr = $_REQUEST['carTelemetry'];
		$protocol = $_REQUEST['protocol'];
		$appVersion = $_REQUEST['appversion'];

		# write to file while testing
		$content = "protocol: $protocol, app version: $appVersion, start posn: $startPosn, end posn: $endPosn, start time: $startTime, end time, $endTime, fault codes: $faultCodes, start milage: $startMilage, end milage: $endMilage, telemetry data string recieved is => $carTelemetryStr" . PHP_EOL;
		logIt( $LOG, $content );

		# VALIDATE
		## FIXME for correct formats, and or convert 
		if( empty($startPosn) ):
			$json = "{ \"errors\": \"no start position supplied\"}";
			break;
		endif;
		if( empty($endPosn) ):
			$json = "{ \"errors\": \"no end position supplied\"}";
			break;
		endif;
		if( empty($startMilage) ):
			$json = "{ \"errors\": \"no start milage supplied\"}";
			break;
		endif;
		if( empty($endMilage) ):
			$json = "{ \"errors\": \"no end milage supplied\"}";
			break;
		endif;
		if( empty($_REQUEST['startTime']) ):
			$json = "{ \"errors\": \"no start time supplied\"}";
			break;
		endif;		
		if( empty($_REQUEST['endTime']) ):
			$json = "{ \"errors\": \"no end time supplied\"}";
			break;
		endif;		
		if( empty($_REQUEST['faultCodes']) ):
			$json = "{ \"errors\": \"no stored fault codes supplied\"}";
			break;
		endif;
		if( empty($_REQUEST['protocol']) ):
			$json = "{ \"errors\": \"no protocolsupplied\"}";
			break;
		endif;
		if( empty($_REQUEST['appversion']) ):
			$json = "{ \"errors\": \"no appversion supplied\"}";
			break;
		endif;

		# validate car telemetry (POST key = carTelemetry)
		/*
		{"data":[[51.541286,-0.1593521,1303,100,13,31,39],[51.541286,-0.1593521,4208,59,19,16,32],[51.541286,-0.1593521,2272,58,10,31,41],[51.541286,-0.1593521,4062,33,21,31,-1],[51.541286,-0.1593521,1354,59,-1,21,55],[51.541286,-0.1593521,1297,100,21,18,72],[51.541286,-0.1593521,1354,83,-5,19,114],[51.541286,-0.1593521,2441,39,17,31,39],[51.541286,-0.1593521,1354,39,21,21,51],[51.541286,-0.1593521,3787,62,-1,43,41],[51.541286,-0.1593521,4062,25,12,44,55],[51.541286,-0.1593521,3787,-1,21,43,51],[51.541286,-0.1593521,637,83,-5,18,51],[51.541286,-0.1593521,2441,45,21,21,68],[51.541286,-0.1593521,1354,25,13,16,51]]}
		*/
		// $carTelemetry = file_get_contents("./test.txt");
		$carTelemetryArr = json_decode($carTelemetryStr, true );
		$arrLen = count($carTelemetryArr['data']);
		if( $arrLen == 0 || $arrLen == 1 ):
			$json = "{ \"errors\": \"carTelemetry has len zero or 1, bailing out\"}";
			logIt( $LOG, "carTelemetry has len zero or 1, bailing out" );
			break;
		else:
			$dataValidationReport = "the carTelemetry contains $arrLen datapoints";
			logIt( $LOG, $dataValidationReport );
		endif;

		$sql = "INSERT INTO `vehicles`.`telemetry` 
		(`startPosn`,`endPosn`,`startMilage`,`endMilage`,`startTime`,`endTime`,`faultCodes`,`carTelemetry`,
			`protocol`,`appVersion`) 
		VALUES (?,?, ?,?, ?,?, ?,?, ?,? )";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "ssiissssss", $startPosn,$endPosn,$startMilage,$endMilage,$startTime,
		$endTime,$faultCodes,$carTelemetryStr, $protocol, $appVersion );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$dbErr = mysqli_error( $connection );
			$json = "{ \"errors\": \"could not insert vehicle data, $dbErr\"}";
		endif;
		break;
	default:
		$json = "{ \"errors\": \"I don't understand the command, please stop, I am frightened\"}";

endswitch;

mysqli_stmt_close( $stmt );

mysqli_close( $connection );

//flush results to client
echo $json;
