<?php
/* 
	DEPENDENCIES
	/lib/php/dbFunctions.php
	/lib/defuse/defuse-crypto.phar
*/
#crypto lib
use Defuse\Crypto\Key; //these classes are used in passwords-ep and other places
use Defuse\Crypto\Crypto;
use Defuse\Crypto\KeyProtectedByPassword;

//convert fetch() js strings to bool
function normalizeBool($value) {
    if (is_string($value)) {
        $value = strtolower(trim($value));
        if ($value === "null" || $value === "false" || $value === "") {
            return false;
        } elseif ($value === "true") {
            return true;
        }
    }
    return (bool) $value;
}
//fs
function checkFileDuplicate( $realPath, $logPath ) {
	
	logIt($logPath, "Checking for a duplicate file in fs" );
	if( is_file($realPath) ):
		logIt($logPath, "duplicate found" );
		return true;
	endif;
	return false;
}
function countFilesInDirectory( $realpath ) {
	// @ return num of files in a dir, excluding virtual links (dots . and ..)
	//@ $realpath is path to directory
	$fi = new FilesystemIterator( $realpath, FilesystemIterator::SKIP_DOTS );
	$num = iterator_count($fi);
	return $num;
}
//db
## check for duplicates in db  #######################################
function checkForDbDuplicates( $db, $tb, $col, $str ) {
	//compare supplied str with db result
	global $connection;
	if(!$connection) $connection = connectToDb();
	$sql = "SELECT 1 FROM `$db`.`$tb` WHERE `$col` = '$str'";
	$result = mysqli_query($connection, $sql);
	// echo "num of rows is " . mysqli_num_rows( $result );
	if( mysqli_num_rows($result) == 1 ): 
		return true;
	endif;

	return false;
}

function parseData( $result ) {
	$data = [];
	while( $row = mysqli_fetch_assoc( $result ) ): 
		$data[] = $row;
	endwhile;
	//stringify arr for json
	$data = json_encode( $data );
	$json ="{\"data\":$data,\"errors\":\"none\"}";
	return $json;
} 
function jsonDbError() {
	global $connection;
	$dbErr = mysqli_error( $connection );				
	return "{ \"errors\":\"fail\", \"dbErr\":\"$dbErr\" }";
}
function removeWhitespace( $str ) {
   return str_replace( " ", "_", $str );
}
function checkForConfirmedDevice() {
	global $connection;

	if( empty( $_REQUEST['deviceStr'] ) ) return 0;
	
	$sql = "SELECT deviceID FROM `devices`.`devices` WHERE deviceStr=?";	
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, "s", $_REQUEST['deviceStr'] );
	mysqli_stmt_execute( $stmt );
	//mysqli_stmt_close($stmt); //gives Uncaught Error: mysqli_stmt object is already closed
	return  mysqli_stmt_affected_rows( $stmt ); //1 or 0
}
//used in many ep.php
function checkSignIn() {
	if( ! isset($_SESSION['serverUserTimeout']) ) return false;

	if( $_SESSION['serverUserTimeout'] > time() ):
		return true;
	else:
		return false;
	endif;
	// global $ini;

	// if( $_SESSION['signedIn'] ):
	// 	//have we timed out?
	// 	if( checkTimeout($ini) ){
	// 		return 0;
	// 	}
	// 	return 1;
	// endif;
	// return 0;
}
//used in endpoints
function checkTimeout($ini)  {
	if( $_SESSION['serverUserTimeout'] > time() ){
		return true;
	}
	//if not signed in, exit the ep and do nothing
	exit();
	// $timeout = confirmTimeout($ini); //check and advance SESSION timeout if nec
	// if( ! $timeout ):
	// 	//user is signed out
	// 	$_SESSION['signedIn'] = 0;
	// 	$_SESSION['serverUserTimeout'] = time()-60; //set it in the past
	// 	return 0;
	// else:
	// 	//set SESSION signed in flag
	// 	$_SESSION['signedIn'] = 1;
	// 	//how long till timeout?
	// 	$timeRemaining = advanceTimeout($ini); //sec
	// 	return $timeRemaining;
	// endif;
}
function advanceTimeout($ini) {
	//UNIX time
	$_SESSION['serverUserTimeout'] = time() + 3600; //($ini['timeoutMinutes']*60);
}
function checkForCommand() {
	global $LOG;
	//check for a command
	if( empty($_REQUEST['command']) ):
		$data = json_encode( $_REQUEST );
		logIt($LOG, $data );
		echo "{ \"errors\":\"no command given\" }";
		exit;
	endif;
}
function checkForDbConnection($ini,$db) {
	$connection = mysqli_connect( $ini['s'], $ini['u'], $ini['p'], $db );
	if( !$connection ):
		 echo "{\"errors\":\"Could not connect to the database\"}";
		 exit;
	endif;
	return $connection;
}
function checkForJsonBody() {

	//this is used for nested json data from client
	$headers = apache_request_headers();
	if( $headers["Content-Type"] == 'application/json' ):
		return true;
	endif;
	return false;
}
function convertRequestJsonBody() {
	//retrieve data
	$body = file_get_contents('php://input'); 
	//$body = stream_get_contents(STDIN);
	//convert json string in the request body to
	$dataArray = json_decode( $body, true ); //true = assoc arr
	return $dataArray;
}
// Get serveruserID using rsyncID
function getServeruserByRsync($rsyncID) {
	global $connection;

	// Use prepared statements to prevent SQL injection
	$stmt = mysqli_prepare($connection, "SELECT `serveruserID` FROM `pwd`.`users` WHERE `rsyncID` = ?");
	mysqli_stmt_bind_param($stmt, "s", $rsyncID);
	mysqli_stmt_execute($stmt);
	$result = mysqli_stmt_get_result($stmt);

	if (!$result || mysqli_num_rows($result) == 0) {
		die("fuck off");
	}

	$res = mysqli_fetch_assoc($result);
	
	return $res['serveruserID'];
}
//get serveruser for given rsyncid
function getRsyncId( $serveruserID ) {

	global $connection;
	$sql = "SELECT `rsyncID` FROM `pwd`.`users` WHERE `serveruserID`=?";
	$stmt = mysqli_prepare( $connection ,$sql );
	mysqli_stmt_bind_param( $stmt, "i", $serveruserID );
	mysqli_stmt_execute( $stmt );
	$result = mysqli_stmt_get_result( $stmt );
	$rows = mysqli_fetch_assoc( $result );
	mysqli_stmt_close( $stmt );
	if(count($rows) == 1):
		return $rows['rsyncID'];
	else:
		return false;
	endif;
}
####################################
# SIGN IN FUNCTIONS 
################################
function areWeSignedIn() {
	if(!$_SESSION) {
		return 0;
	}
	if( isset($_SESSION['signedIn']) && $_SESSION['signedIn']==1 ) {
		return 1;
	}
	return 0;
}
function getUserDataForSignIn ($user) {

	global $connection;
	//return var
	$data = false;

	$sql = " SELECT `serveruserID`,`serverUser`,`hash`,`loginFlag`,`protectedKey`,`adminPassword`,`homeDirectory`,`isAdult`
	FROM `pwd`.`users` 
	WHERE `serverUser`= ? OR `serveruserID` = ?";
	$stmt = mysqli_prepare($connection, $sql);
	mysqli_stmt_bind_param($stmt, 'ss', $user, $user );
	$execute = mysqli_stmt_execute($stmt);
	if( $execute ):
		
		$result = mysqli_stmt_get_result( $stmt );
		if( $result ):
			//count rows
			$rows = mysqli_affected_rows( $connection );

			if( $rows > 0 ):
				$data = mysqli_fetch_assoc( $result ); //only 1 row
			endif;
		endif;
	endif;
	mysqli_stmt_close($stmt);
	return $data;
}
function checkPasswordForSignIn($pass,$hash) {

	if( password_verify( $pass, $hash) ):
		return 1;
	endif;

	return 0;

}
//rtns serveruserID or false
function checkBrainboxPasswordHash( $user, $pass ) {

	global $connection;
	$sql = " SELECT `serveruserID`, `hash` FROM `pwd`.`users` WHERE `serverUser`=? ";
	$stmt = mysqli_prepare( $connection ,$sql );
	mysqli_stmt_bind_param( $stmt, "s", $user );
	mysqli_stmt_execute( $stmt );
	$result = mysqli_stmt_get_result( $stmt );
	$row = mysqli_fetch_assoc( $result );
	if( password_verify( $pass, $row['hash'] ) ):
		return $row['serveruserID'];
	else: 
		return false;
	endif;	
}
function incrementLoginFlag($serveruserID) {

	global $connection;
	$returnVal = false;
	$sql = " UPDATE `pwd`.`users` SET `loginFlag`=`loginFlag`+1 WHERE `serveruserID`=$serveruserID ";
	$stmt = mysqli_prepare($connection, $sql);
	$execute = mysqli_stmt_execute($stmt);
	if($execute) $returnVal = true;
	mysqli_stmt_close($stmt);
	return $returnVal;
}
function resetLoginFlag($serveruserID) {
	global $connection;
	$sql = " UPDATE `pwd`.`users` SET `loginFlag`=0 WHERE `serveruserID`= ? "; 
	$stmt = mysqli_prepare($connection, $sql);
	mysqli_stmt_bind_param($stmt, 'i', $serveruserID);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_close($stmt);
}
function getUserCryptoKey( $password, $protectedKey ) {

	#use verified password to unlock the protected key and save to session var
	//	$a = KeyProtectedByPassword::loadFromAsciiSafeString( $protectedKey ); //convert db key to ascii
	//	$b = $a->unlockKey($password); //unlock key obj with password
	$smashedKey = base64_decode( $protectedKey );
	$safeKey = Crypto::decryptWithPassword( $smashedKey, $password, false );
	$_SESSION["serverUserKey"] = $safeKey;
}
function establishSessionData($data) {

		#set debug default
		$_SESSION['debug']['expiry'] = time() - 10; //  UNIX time 10 seconds ago

		//pass user credentials to session
		$_SESSION['serveruserID'] = $data['serveruserID']; 
		$_SESSION['serverUser'] = $data['serverUser'];

		//defaults
		//$defaults = getArrayFromDb("SELECT * FROM `pwd`.`userDefaults` WHERE `serveruserID`={$_SESSION['serveruserID']}");
		//$_SESSION['userDefaults'] = $defaults[0];

		//recreate the users home dir inside /srv/
		$d = getArrayFromDb("SELECT `homeDirectory`,`familiarName` FROM `pwd`.`users` WHERE `serveruserID`={$data['serveruserID']}");
		$_SESSION['serverUserHomeDir'] = $d[0]['homeDirectory'] . "/";  //trailing /
		$_SESSION['familiarName'] = $d[0]['familiarName'];

		//people data
		//$_SESSION['people'] = getArrayFromDb("SELECT `personID`,`personName`,relationshipID,relationshipName FROM `people`.`people` JOIN `people`.`relationships` USING (`relationshipID`) WHERE `serveruserID`={$_SESSION['serveruserID']}");

		//$_SESSION['serverUsers'] = getArrayFromDb("SELECT `serveruserID`,`serverUser` FROM `pwd`.`users`");

		//get groupnames, I don't think this is nec
		//$_SESSION['groupNames']  = getArrayFromDb("SELECT `groupID`,`groupName` FROM `sharing`.`groupNames`"); 

		//groups sharing query - write a SQL query for user and sharing groups they are in
		if( $data['serverUser'] == 'Administrator' ):
			//admin sees all records, don't filter for sharing groups
			$_SESSION['groupsQuery'] = "";
			$_SESSION['groupsWriteQuery'] = "";
		else:
			//get groupID for the public group called "The World", changed apr 2025
			$groupSQL = "SELECT `groupID` FROM `sharing`.`userGroups` WHERE `serveruserID`={$_SESSION['serveruserID']} 
			UNION 
			SELECT `groupID` FROM `sharing`.`groupNames` WHERE `groupName`='The World' ";
			$userGroups = getArrayFromDb( $groupSQL );
			$commaList = "";
			foreach( $userGroups as $userGroup ) {
				$commaList .= "{$userGroup['groupID']},";
			}
			$commaList = substr($commaList, 0, -1);
			$_SESSION['groupsQuery'] = "(`serveruserID` = {$_SESSION['serveruserID']} OR `groupID` IN ($commaList) OR `groupID` IS NULL )";
			//control a user changing data if they are not the data owner 
			//NB if groupID IS NULL we shall assume it does not have rw permission, we need a positive statement
			$_SESSION['groupsWriteQuery'] = "( `serveruserID`={$_SESSION['serveruserID']} OR ( `groupID` IN ($commaList) AND groupPermissions = 'rw' ) ) ";
		endif;
		//$_SESSION['limit'] = "LIMIT 100";
		//$_SESSION['specialConditions'] = "`isDeleted`='false' ";

		$_SESSION['insideLAN'] = proveAtHome();
		//( $_SESSION['insideLAN'] ) ? setcookie("insideLAN",1,time()+3600):setcookie("insideLAN",0,time()+3600);

		$_SESSION['signedIn'] = 1;
		if( $data['adminPassword'] ):
			$_SESSION['adminPassword'] = 1;
		else:
			$_SESSION['adminPassword'] = 0;
		endif;
}

//this is called when user signs in successfully
//returns true is client is inside the house /LAN, false otherwise
function proveAtHome() {

	//is the request from a private IP address? if so we must be inside a house
	//they are internatial standard
	$localIPs = [ '192.168', '10.0.0', '10.0.1', '10.10', '10.1.1', '10.90', '176.16.0' ]; 
	foreach( $localIPs as $localIP ):
		if( preg_match("/^$localIP/", $_SERVER['REMOTE_ADDR'] ) ):
			//$_SESSION['clientIP'] = $localIP;
			return 1;
		endif;
	endforeach;

	return 0;
}
function getServerID() {

	return trim( file_get_contents( "/etc/machine-id" ) );
}
function getPublicDomain() {

	global $connection, $logPath, $dtg;
	$result = mysqli_query( $connection, "SELECT `name` FROM `domains`.`domain` WHERE `domainPriority`='primary' " );
	if( !$result ):
		//$errors = "Could not fetch server public address from the database";
		$msg = "$dtg: Extension queried db for Brainbox public internet address, calling " .$_SERVER['PHP_SELF']. ", but failed, error was "
			. mysqli_error( $connection ) . PHP_EOL;
		file_put_contents( $logPath, $msg, FILE_APPEND );
		return false;
	endif;
	$numRows = mysqli_num_rows( $result );
	if( $numRows == 1 ):
		$a = mysqli_fetch_assoc( $result );
		return $a['name'];
	else:
		$msg = "$dtg: Extension queried db for Brainbox public internet address, but failed, " . mysqli_error( $connection ) . PHP_EOL;
		file_put_contents( $logPath, $msg, FILE_APPEND );
		return false;
	endif;
}
function saveDeviceID( $deviceID, $deviceDesc, $serveruserID ) {

	global $connection;
	//sanity check vs db tb first, has the user already got a device id?
	if( checkDeviceID( $serveruserID ) ):
		//found an existing
		return false;
	endif;
	//insert new id into devices tb
	$sql = "INSERT INTO devices.devices (`deviceID`,`description`,`serveruserID`) VALUES ( '$deviceID','$deviceDesc',$serveruserID )";
	$stmt = mysqli_prepare( $connection ,$sql );
	$execute = mysqli_stmt_execute( $stmt );
	mysqli_stmt_close( $stmt );
	if( $execute ):
		return true;
	else:
		return mysqli_error($connection);		
	endif;
}
function checkDeviceID( $serveruserID ) {

	global $connection, $logPath, $dtg;
	$sql = "SELECT 1 FROM `devices`.`devices` WHERE `serveruserID`=?";
	$stmt = mysqli_prepare( $connection ,$sql );
	mysqli_stmt_bind_param( $stmt, "i", $serveruserID );
	mysqli_stmt_execute( $stmt );
	$result = mysqli_stmt_get_result( $stmt );
	mysqli_stmt_close( $stmt );
	if( !$result ):
		$msg = "$dtg: Android client sent its deviceID but db query failed, error was "	. mysqli_error( $connection ) . PHP_EOL;
		file_put_contents( $logPath, $msg, FILE_APPEND );
		return false;
	endif;
	$rows = mysqli_fetch_assoc( $result );
	if(count($rows) == 1):
		return true;
	else:
		$msg = "$dtg: Android client sent its deviceID but no match was found " . mysqli_error( $connection ) . PHP_EOL;
		file_put_contents( $logPath, $msg, FILE_APPEND );
		return false;
	endif;
}
//FIXME this can be conformed to app UI handling, they now work in basically the same way
function sendReplyToExtension( $flag ) {
	//flag is either 0 for u:p not matched, or 1 for u:p matched
	header('Content-Type: application/json');
	echo "{\"matched\": $flag }";
	exit;
}

#AUTH
function checkForAdminUser() {
		//exit if not administrator with json err msg
		if( strtolower( $_SESSION['serverUser'] ) != 'administrator' ):
			echo "{ \"errors\":\"unauthorised\" }";
			exit;
		endif;
}
//if signed in
function checkPermissions( $db, $tb, $col, $id ){
	global $connection;
	//is the user the owner OR (in a sharing group AND the row group permissions = rw) ?
	// $_SESSION["groupsWriteQuery"] str = ( `serveruserID`=14 OR ( `groupID` IN (4,5,6) AND groupPermissions = 'rw' ) )
	$sql = "SELECT 1 FROM `$db`.`$tb` WHERE `$col`=$id AND {$_SESSION["groupsWriteQuery"]}"; //groupwrite has()
	$stmt = mysqli_prepare($connection, $sql);
	mysqli_stmt_execute( $stmt );
	/* store the result in an internal buffer */
	mysqli_stmt_store_result($stmt);
	$count = mysqli_stmt_num_rows($stmt);
	return  $count; //1 or 0

}
###############################
# user already signed in 
##############################################
function checkServerPassword( $brainboxPass, $hash ) {

	#pass hash as arg 2 as we may have it when signing in
	#otherwise fetch it in a second operation
	if( !$hash ) $hash = getPasswordHash();
	if( password_verify( $brainboxPass, $hash) ):
		return true;
	endif;

	return false;
}
//get password hash
function getPasswordHash() {
	global $connection;
	$sql = "SELECT `hash` FROM `pwd`.`users` WHERE `serveruserID`={$_SESSION['serveruserID']} "; 
	$query = mysqli_query( $connection, $sql );
	$result = mysqli_fetch_assoc($query);
	return $result['hash'];
}

//validate date format YYYY-MM-DD HH:mm:ss
//drafted and tested 10 Nov 2022
function checkDbDateFormat( $formattedDate ) {
	
	$pattern = "/^(19|20)([0-9]){2}-(0[1-9]|1[0-2])-(3[0-1]|2[0-9]|1[0-9]|0[1-9])\s(2[0-3]|[0-1][0-9]):([0-5][0-9]):([0-5][0-9])$/";
	if( preg_match( $pattern, $formattedDate ) ):
		return true;
	endif;
	return false;
}
################ SHARING   #################
function getSharingForUser($db,$tb,$serveruserID) {
	global $connection;
	$sql = "SELECT `groupID` FROM `$db`.`$tb` WHERE `serveruserID`=?";
	$stmt = mysqli_prepare($connection, $sql);
	mysqli_stmt_bind_param($stmt,'i', $serveruserID );
	$execute = mysqli_stmt_execute($stmt);
	$result = mysqli_stmt_get_result( $stmt );
	$a = mysqli_fetch_assoc($result);
	mysqli_stmt_close($stmt);
	return $a['groupID'];
}
################# PARENTAL CONTROLS ################# WIP
function checkIsAdult() {
	global $connection, $LOG;
	if ( !mysqli_ping($connection) ){
		logIt( $LOG, "the db conn does not exist, or is broke");
		return;
	}
	$db = "pwd";
	$tb = "users";
	$sql = "SELECT `isAdult` FROM `$db`.`$tb` WHERE `serveruserID` = {$_SESSION['serveruserID']}";
	$result = mysqli_query( $connection, $sql );
	$row = mysqli_fetch_assoc( $result );
	return $row['isAdult'];
}
//new march 2025
function getWorldGroupID( $database="sharing", $table="groupNames" ) {
	global $connection;
	$sql = "SELECT `groupID` 
	FROM `$database`.`$table` 
	WHERE `groupName`='The world' "; 
	$query = mysqli_query( $connection, $sql );
	if( ! $query ) return 0;
	if( $result = mysqli_fetch_assoc($query) ) {
		return $result['groupID'];
	} 
	return 0;
}
//new march 2025
function getHouseholdGroupID( $database="sharing", $table="groupNames" ) {
	global $connection;
	$sql = "SELECT `groupID` 
	FROM `$database`.`$table` 
	WHERE `groupName`='Household Brainbox users' "; 
	$query = mysqli_query( $connection, $sql );
	if( ! $query ) return 0;
	if( $result = mysqli_fetch_assoc($query) ) {
		return $result['groupID'];
	} 
	return 0;
}

// getEverybodyGroupID( ) => uses sharing and groupNames
// getEverybodyGroupID( database: "differentDb", table: "differentTable") => uses diff db and tb
//valid from PHP8+
function getAdultsGroupID( $database="sharing", $table="groupNames" ) {
	global $connection;
	$sql = "SELECT `groupID` 
	FROM `$database`.`$table` 
	WHERE `groupName`='Adults' "; 
	$query = mysqli_query( $connection, $sql );
	if( ! $query ) return 0;
	if( $result = mysqli_fetch_assoc($query) ) {
		return $result['groupID'];
	} 
	return 0;
}
function getNobodyGroupID($database="sharing", $table="groupNames") {
	global $connection;
	$db = "sharing";
	$tb = "groupNames";
	$sql = "SELECT `groupID` 
	FROM `$database`.`$table` 
	WHERE `groupName`='Nobody' "; 
	$query = mysqli_query( $connection, $sql );
	if( ! $query ) return 0;
	if( $result = mysqli_fetch_assoc($query) ) {
		return $result['groupID'];
	} 
	return 0;
}