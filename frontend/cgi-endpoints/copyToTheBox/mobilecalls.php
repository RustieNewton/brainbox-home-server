<?php
/*
    ep for mobile app call data
*/

//set the output format
header( 'Content-Type: application/json' );

//get the config var from ini file
$PATH = '/etc/brainbox/brainbox.ini';
$ini = parse_ini_file($PATH);

//lib
include $ini['webUIRoot']. $ini['libPath'] . "dbFunctions.php";
include $ini['webUIRoot']. $ini['libPath'] . "epFunctions.php";
include $ini['webUIRoot']. $ini['libPath'] . "logFunctions.php";
include $ini['webUIRoot']. $ini['libPath'] . "homeserverFunctions.php";

//log file
$appName = "backup/";
$logDir = "logs/";
$logFile = "copyToTheBox.log";
$LOG = $ini['webUIRoot']. $appName. $logDir. $logFile;

// functions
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
/**
 * Fetch the personID from people.data based on a phone number match
 *
 * @param string $numberToMatch
 * @param mysqli $connection
 * @param string $LOG
 * @return ?int
 */
function fetchPersonId(string $numberToMatch, mysqli $connection, string $LOG): ?int
{
    // Normalize number: remove non-digits
    $normalizedNumber = preg_replace('/\D+/', '', $numberToMatch);

    if (empty($normalizedNumber)) {
        error_log("[$LOG] Empty or invalid phone number provided: $numberToMatch");
        return null;
    }

    // SQL query:
    // Use REPLACE and REGEXP_REPLACE to normalize addressValue for comparison
    $query = "
        SELECT personID 
        FROM data 
        WHERE REGEXP_REPLACE(addressValue, '[^0-9]', '') LIKE CONCAT('%', ?, '%') 
        LIMIT 1
    ";

    if ($stmt = $connection->prepare($query)) {
        $stmt->bind_param('s', $normalizedNumber);
        $stmt->execute();
        $stmt->bind_result($personID);

        if ($stmt->fetch()) {
            $stmt->close();
            return (int)$personID;
        }

        $stmt->close();
    } else {
        error_log("[$LOG] Failed to prepare SQL statement: " . $connection->error);
    }

    return null;
}
function addSMSToEvents($smsBody, $connection, $LOG, $serveruserID) {
    // 1️⃣ Check if SMS indicates a reminder
    if (!preg_match('/\b(reminder|appoint\w*)\b/i', $smsBody)) {
        logIt($LOG, "SMS skipped: Not a reminder");
        return;
    }

    logIt($LOG, "SMS reminder found: processing for event data");

    // 2️⃣ Initialize parsed data
    $eventData = [
        'dtstart' => null,
        'dtend' => null,
        'duration' => null,
        'title' => null,
        'description' => $smsBody,
        'eventLocation' => null
    ];

    // 3️⃣ Extract potential datetime values
    // Look for date/time pattern (e.g., 2025-08-06 14:30 or 06/08/2025 2:30pm)
    // format to mysql datetime if found
    if (preg_match('/(\d{4}-\d{2}-\d{2}(?:\s+\d{1,2}:\d{2})?)/', $smsBody, $matches)) {
        $eventData['dtstart'] = date('Y-m-d H:i:s', strtotime($matches[1]));
    }

    // Look for end datetime
    if (preg_match('/until\s+(\d{4}-\d{2}-\d{2}(?:\s+\d{1,2}:\d{2})?)/i', $smsBody, $matches)) {
        $eventData['dtend'] = date('Y-m-d H:i:s', strtotime($matches[1]));
    }

    // Look for duration
    if (preg_match('/(\d+)\s*(?:hours?|hrs?|minutes?|mins?)/i', $smsBody, $matches)) {
        $eventData['duration'] = (int)$matches[1] * (stripos($matches[0], 'hour') !== false ? 60 : 1);
    }

    // Look for title (basic assumption: first capitalized phrase after "reminder" or "appointment")
    if (preg_match('/(?:reminder|appointment)[:\-]?\s*(.+?)(?:\sat|\son|\Z)/i', $smsBody, $matches)) {
        $eventData['title'] = trim($matches[1]);
    }
	if (!empty($eventData['title'])) {
		logIt($LOG, "no title identified, bailing out...");
		return;
	}

    // Look for location
    if (preg_match('/at\s+([A-Za-z0-9\s]+)(?:\.|$)/i', $smsBody, $matches)) {
        $eventData['eventLocation'] = trim($matches[1]);
    }

    // 4️⃣ Handle missing dtend or duration → make all day
    if (!$eventData['dtstart']) {
        $eventData['dtstart'] = date('Y-m-d 00:00:00'); // default to today
    }
    if (!$eventData['dtend'] && !$eventData['duration']) {
        $eventData['dtend'] = date('Y-m-d 23:59:59', strtotime($eventData['dtstart']));
    } elseif (!$eventData['dtend'] && $eventData['duration']) {
        $eventData['dtend'] = date('Y-m-d H:i:s', strtotime($eventData['dtstart']) + ($eventData['duration'] * 60));
    }

    // 5️⃣ Search for duplicate events (match dtstart and title OR description)
    $stmt = $connection->prepare("
        SELECT `eventID` 
        FROM `calendar`.`events` 
        WHERE `dtstart` = ? 
        AND `title` LIKE ?
    ");
    $title = "%" . $eventData['title'] . "%";
    $stmt->bind_param('ss', $eventData['dtstart'], $title);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        logIt($LOG, "Duplicate event found. Skipping insert.");
        $stmt->close();
        return;
    }
    $stmt->close();

    // 6️⃣ Lookup calendarID
    $stmt = $connection->prepare("SELECT `calendarID` FROM `calendar`.`calendars` WHERE `serveruserID` = ?");
    $stmt->bind_param('i', $serveruserID);
    $stmt->execute();
    $stmt->bind_result($calendarID); // store result to this var
    $stmt->fetch();
    $stmt->close();

    if (!$calendarID) {
        logIt($LOG, "No calendar found for user $serveruserID");
        return;
    }

    // 7️⃣ Insert new event
    $stmt = $connection->prepare("
        INSERT INTO `calendar`.`events` (calendarID, dtstart, dtend, duration, title, description, eventLocation)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        'ississs',
        $calendarID,
        $eventData['dtstart'],
        $eventData['dtend'],
        $eventData['duration'],
        $eventData['title'],
        $eventData['description'],
        $eventData['eventLocation']
    );
    $stmt->execute();
    $stmt->close();

    logIt($LOG, "New event added: {$eventData['title']} on {$eventData['dtstart']}");
}
//start log
logIt( $LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
logIt( $LOG, "receiving mobile call or SMS records from CopyToTheBox device");

//err reporting
error_reporting(E_ALL);         // Report all types of errors
ini_set('display_errors', 0);   //  show NO errors in output
ini_set('log_errors', 1);       // Log errors
ini_set('error_log', $LOG);     // Send errors to your defined log file

//debug
$debug = true;

// collect json str of data from the body
$jsonStr = file_get_contents('php://input');
// log data 
//logIt($LOG, $jsonStr);
$jsonArr = json_decode($jsonStr, true);

// validate this is the correct server
testServerId($jsonArr, $LOG);

//make sure there is a command
validateCommand($jsonArr, $LOG);

//try to connect to db
$db = "mobile_calls";
$calls_tb = "calls";
$sms_tb = "sms";
$stmt=null;
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

// fetch server user id using rsync id
$serveruserID = getServeruserID( $connection, $jsonArr['rsyncID'], $LOG );
// fetch group id for this user
$groupID = getGroupID( $connection,$serveruserID, $LOG );

//default output
$json = "{ \"errors\": \"none\"}";

//we could also have a device ID from the device
//this would be belt and braces, SAS coders don't use belts or braces

switch($jsonArr['command']):
		
	case "save-calls":

		#######################################################
		# get data 
		#######################################################
		$calls = $jsonArr['calls'];

		//we will rec a data payload of mobile calls
		//"date":"Thu Apr 29 12:29:56 GMT+01:00 2021" // parsed to SQL format on device
		//"number":"07825227356"  // string, not sure of the format
		//"duration":"319", // int in seconds
		//"type": //call types are INCOMING, OUTGOING, MISSED, REJECTED, UNKNOWN
		//"carrier":"giffgaff"

		##################################################
		# loop data and insert
		##################################################
		$allowedCallTypes = ["INCOMING", "OUTGOING", "MISSED", "REJECTED", "UNKNOWN"];
		
		//we will put the str into an arr and then loop it
		// IGNORE explanatin: If a duplicate key violation occurs (based on your UNIQUE index), MySQL silently ignores that row (no error thrown)
		$sql = "INSERT IGNORE INTO $calls_tb (`serveruserID`,`groupID`,`personID`,`duration`,`date`,`number`,`type`,`carrier`) 
		VALUES (?,?,?,?,?,?,?,?)";
		$stmt = mysqli_prepare($connection, $sql);
		for( $i=0; $i<count( $calls ); $i++ ):
			// try to find a matching person in people db
			$personID = fetchPersonId($calls[$i]['number'], $connection, $LOG);

			// validate the type 
			$type = $calls[$i]['type'] ?? 'UNKNOWN'; // Fallback if 'type' key is missing
			$callType = in_array($type, $allowedCallTypes, true) ? $type : 'UNKNOWN';

			mysqli_stmt_bind_param( $stmt,'iiiissss', 
				$serveruserID, 
				$groupID,
				$personID,
				$calls[$i]['duration'], 
				$calls[$i]['date'], 
				$calls[$i]['number'], 
				$callType, 
				$calls[$i]['carrier']
			);
			$execute = mysqli_stmt_execute($stmt);
			// for debugging
			logIt($LOG, "inserting $callType: {$calls[$i]['number']} on {$calls[$i]['date']}");

			if( !$execute ):
				//log err and continue
				//$dbErr = mysqli_error( $connection );
				logIt( $LOG, "one call could not be inserted $callType: {$calls[$i]['number']} on {$calls[$i]['date']}, we soldier on regardless" );
			endif;
		endfor;

		logIt( $LOG, "finished inserting mobile call details");
		mysqli_stmt_close( $stmt );
		break;
	case "save-sms":

		if( empty($jsonArr['sms-data']) ) {
			//bail out
			logIt($LOG, "save sms command called, but no SMS supplied");
			$json = json_encode(["errors" => "no SMS data supplied"]);
			echo $json;
			exit;
		}
		$smsData = $jsonArr['sms-data']; // json arr 

		##################################################
		# loop data and insert
		##################################################
		/*
		db structure
		CREATE TABLE `sms` (
		  `smsID` int(11) NOT NULL AUTO_INCREMENT,
		  `serveruserID` int(11) NOT NULL,
		  `groupID` int(11) DEFAULT NULL,
		  `date` datetime NOT NULL,
		  `number` varchar(25) NOT NULL,
		  `type` enum('INBOX','SENT','DRAFT','UNKNOWN') DEFAULT NULL,
		  `message` varchar(255) NOT NULL,
		  `threadID` int(11) NOT NULL,
		  PRIMARY KEY (`smsID`),
		  UNIQUE KEY `unique_sms` (`serveruserID`,`date`,`number`,`type`,`threadID`),
		  KEY `groupID` (`groupID`),
		  CONSTRAINT `sms_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE,
		  CONSTRAINT `sms_ibfk_2` FOREIGN KEY (`groupID`) REFERENCES `sharing`.`groupNames` (`groupID`) ON DELETE SET NULL
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
		
		// data received in the form...
      	// sms.addProperty("date", formattedDate); // SQL formatted
        // sms.addProperty("address", address); // this is the sender's mobile number for INCOMING or yours for OUTGOING
        // sms.addProperty("body", body); // the message
        // sms.addProperty("type", type); // ENUM ( INBOX SENT DRAFT UNKNOWN )
		//sms.addProperty("threadId", threadId); // links sms into conversations
		*/

		//we will put the str into an arr and then loop it
		// see calls for explan of IGNORE statement
		$sql = "INSERT IGNORE INTO `$sms_tb` (`serveruserID`,`groupID`,`date`,`number`,`type`,`message`,`threadID`) 
		VALUES (?,?,?, ?,?,?,?)";
		$stmt = mysqli_prepare($connection, $sql);

		$allowedSMSTypes = ["INBOX", "SENT", "DRAFT", "UNKNOWN"];

		for( $i=0; $i<count( $smsData ); $i++ ):

			// read the message, if it is an event make sure its in the calendar!
			addSMSToEvents($smsBody, $connection, $LOG, $serveruserID);
			// validate the type 
			$type = $smsData[$i]['type'] ?? 'UNKNOWN'; // Fallback if 'type' key is missing
			$smsType = in_array($type, $allowedSMSTypes, true) ? $type : 'UNKNOWN';
			mysqli_stmt_bind_param( $stmt,'iissssi', 
				$serveruserID, 
				$groupID, 
				$smsData[$i]['date'], 
				$smsData[$i]['address'], // = "number" in tb
				$smsType,  // validated and set prev
				$smsData[$i]['body'],  // = "message" in tb
				$smsData[$i]['threadId'] 
			);
			$execute = mysqli_stmt_execute($stmt);
			// log it for testing
			logIt($LOG, "inserting SMS; $smsType, {$smsData[$i]['address']}, message was {$smsData[$i]['body']}");
			if( !$execute ):
				//log err and continue
				logIt( $LOG, "this one could not be inserted, we soldier on regardless" );
			endif;

		endfor;
		logIt($LOG, "inserted SMS messages to table, life is good");
		break;
	default:
      		$json = "{ \"errors\": \"please stop Dave, I'm frightened\"}";

endswitch;

mysqli_close( $connection );
	
//flush results to client
echo $json;

