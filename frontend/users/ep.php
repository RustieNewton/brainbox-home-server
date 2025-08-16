<?php
/*
	program location
		/users/users-ep.php
		
	interface for pwd db
		tables
			users
			userDefaults
			userData
			labels ( for userData )
	* added this ep to sudoers file oct 2021
	* this is prob not nec now as file perm have been changed to allow apache to delete see note on file perm
*/

//set the output format, nb must be here, as functions below may return json and exit
header( 'Content-Type: application/json' );

include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; 
include $webUIRoot. $libPath . "epFunctions.php";
include $webUIRoot. $libPath . "logFunctions.php";
include $webUIRoot. $libPath . "homeserverFunctions.php"; //for random str
include __DIR__ . "/lib/usersLib.php"; # local lib

#require_once $webUIRoot . $libPath . "defuse/defuse-crypto.phar"; //dependancy of epFunctions
require_once  $ini['webUIRoot'] .  "vendor/autoload.php"; 
# FIXME the namespaces are def in epFunctions
use Defuse\Crypto\Key; //these classes are used in passwords-ep and other places
use Defuse\Crypto\Crypto;

checkSignIn(); // exits/bails if no session set, no output

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command

//default output
$json = "{ \"errors\": \"none\"}";

//try to connect to db
$db = "pwd";
$stmt = null;
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

//new file in app root
$LOG = "./logs/users.log";
//err reporting
error_reporting(E_ALL);         // Report all types of errors
ini_set('display_errors', 1);   //  errors in output
ini_set('log_errors', 1);       // Log errors
ini_set('error_log', $LOG);     // Send errors to your defined log file

#MAIN HANDLER
switch( $_REQUEST['command'] ):
	//users
	case "get-all-users":
		//for admin eyes only
		checkForAdminUser();
		
		$sql = "SELECT serveruserID, serverUser FROM `users` WHERE isCustom=1";
		$stmt = mysqli_prepare( $connection ,$sql );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( $result ):
			$json = parseData( $result );	
		else:
			$json ="{ \"errors\":\"cannot fetch all users\" }";				
		endif;
		break;
	case "get-user-by-id":
		//exit if not the user in question or administrator
		// if( $_SESSION['serveruserID'] || strtolower($_SESSION['serverUser']) != 'administrator' ):
		// 	$json ="{ \"errors\":\"you cannot access this user's data, and you are not administrator, you are a very naughty boy\" }";
		// 	break;
		// endif;
		//fetch user data for the signed in user 
		$sql = "SELECT `serverUser`,`serveruserID`,`familiarName` 
		FROM `users` 
		WHERE `serveruserID` ={$_SESSION['serveruserID']} ";
		$stmt = mysqli_prepare( $connection ,$sql );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( $result ):
			$json = parseData( $result );
		else:
			$json ="{ \"errors\":\"cannot fetch user data\" }";				
		endif;
		break;
	case "add-user":

		//data recd is str serverUser, a name prob, str password, prob "password"

		//log it
		logIt( $LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
		logIt( $LOG, "starting to add new user");

		//for admin eyes only
		logIt( $LOG, "checking if command comes from administrator");
		checkForAdminUser(); // echos json msg "unauthorised and exits"
		logIt( $LOG, "it does, pressing on");

		############################################################
		#validate data
		############################################################
		logIt( $LOG, "checking if data is valid");
		# nb alpha numeric server user name is validated when create the dir name
		if(!isset($_REQUEST['password']) || empty($_REQUEST['password']) || !isset($_REQUEST['serverUser']) || empty($_REQUEST['serverUser']) ):
			$json ="{ \"errors\":\"invalid data\" }";
			logIt( $LOG, "it is not, bailing out");
			break;
		endif;
		logIt( $LOG, "it is fine, pressing on");

		# FIXME this needs to be clean
		$validServerUser = $_REQUEST['serverUser'];

		#####################################################
		#check for duplicate username
		#######################################################
		logIt( $LOG, "checking for duplicate user in db");
		$db = "pwd";
		$tb = "users";
		$col = "serverUser";
		$str = $validServerUser;
		$isDuplicate = checkForDbDuplicates( $db, $tb, $col, $str ); #epFunctions
		if( $isDuplicate ):
			$json ="{ \"errors\":\"duplicate username\" }";
			break;
		endif;
		logIt( $LOG, "no duplicate user, pressing on");

		#######################################################
		# generate home Directory name
		#######################################################
		$userDirName = createHomeDirectoryName($validServerUser);
		if( $userDirName === false ):
			$json ="{ \"errors\":\"invalid username\" }";
			logIt( $LOG, "cannot make a valid home dir name from {$validServerUser}");
			break;
		endif;
		logIt( $LOG, "home directory will will be $userDirName");

		#set the user dir
		$userdirRealpath = $uploadPath . $userDirName;
		logIt( $LOG, "user directory filepath will be $userdirRealpath");


		# id for rsync modules, for db
		$rsyncID = random_str( 8 ); //in hsFunctions.php
		logIt( $LOG, "creating rysnc id, it is $rsyncID");  //FIXME use this as user parent dir name instead of username which may change

		###########################################################
		# defuse encrypted key
		###########################################################
		logIt( $LOG, "Creating Defuse encrypted key");
		$safeKey = Key::createNewRandomKey()->saveToAsciiSafeString();
		if( !$safeKey ):
			$json ="{ \"errors\":\"could not create a defuse key, bailing out\" }";
			break;
		endif;
		$content = "encrypting the defuse key with password supplied";
		logIt( $LOG, $content );
		//FIXME add bail out on err
		$smashedKey = Crypto::encryptWithPassword( $safeKey, $_REQUEST['password'], false); // string
		$dbKey = base64_encode( $smashedKey ); //588 char

		# create a password hash using PHP password hashing function
		$content = "creating password hash for password supplied";
		logIt($LOG, $content );
		$options = ['cost' => 12];
		$hash = password_hash( $_REQUEST['password'], PASSWORD_DEFAULT, $options ); //rtns false on failure, or 512 char beginning with def10000def50200
		if( !$hash ):
			$content = "could not create a password hash, bailing out";
			logIt( $LOG, $content );
			$json ="{ \"errors\":\"Could not create a password hash, bailing on all\" }";
			break;
		endif;

		# insert new user data 
		logIt( $LOG, "inserting user data");
		mysqli_autocommit( $connection, false );
		$sql = "INSERT INTO `users` (`serverUser`, `hash`, `protectedKey`,`rsyncID`,`homeDirectory`)
		VALUES (?,?,?,?,?)";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "sssss", $_REQUEST['serverUser'], $hash, $dbKey, $rsyncID, $userDirName );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$content = " could not add to table, bailing out";
			logIt( $LOG, $content );
			$json ="{ \"errors\":\"cannot add new user to users table, bailing on all\" }";
		endif;
		logIt($LOG, "finished inserting user data");

		##############################################################
		# ADD dir to fs  
		##############################################################
		# /srv is root:root 750 
		# therefore we cannot write a new dir with apache
		# we use a bash script plus sudo and clear the bash to script with sudoers
		# lets put the bash script in /usr/local/bin/brainbox/create-user-dir.sh

		# homeDirectory = user directory name
		# userDir = full path to user dir
		logIt( $LOG, "making user dir, using create-user-dir.sh for ... $userDirName at $userdirRealpath");
		# /srv is hardcoded in the bash script to avoid lots of pain
		exec( "sudo /usr/local/bin/brainbox/create-user-dir.sh $userDirName"); #pass userdir only
		
		#test it
		if( !is_dir( $userdirRealpath ) ):
			logIt( $LOG, "mkdir failed, bailing out");
			$json = "{ \"errors\":\"mkdir failed, bailing out\" }";
			mysqli_rollback( $connection );
			break;
		endif;
		logIt( $LOG, "dir created ...");

		# #########################################################################
		# create user subdir after reading list from brainbox.ini 
		###################################################################################
		#get user sub dir names from ini, using headers flag
		logIt( $LOG, "reading brainbox.ini for user dir to create user subdir");
		$iniWithHeader = parse_ini_file("/etc/brainbox/brainbox.ini", true); //rtns arr with headers
		$userDirectories = $iniWithHeader['user directories'];
		
		#create the user subdir
		//chatgpt rewrite
		foreach ($userDirectories as $userSubdir):
			# refined for clarity
		    $path = $uploadPath . $userDirName . DIRECTORY_SEPARATOR . $userSubdir;

		    logIt($LOG, "Creating $userSubdir @ $path");

		    if (!mkdir($path, 0777)) {
		        logIt($LOG, "Could not create $path, rolling back");

		        mysqli_rollback($connection);

		        cleanupEmptyUserDir($uploadPath, $userDirName); # lib

		        $json = '{ "errors": "Could not add user, check the logs" }';
		        echo $json;
		        break 2;  // exit out of parent structure
		    }

		    chown($path, 'www-data');
		    chgrp($path, 'www-data');
		endforeach;

		#########################################################################
		# write new modules for the user to rsync conf 
		 ###################################################################################

		#nb it is root:www-data 660 so apache can change it
		$rsyncConf = "/etc/rsyncd.conf";
		logIt( $LOG, "writing new user modules to $rsyncConf");
		#read modules from rsync.conf in this dir, moved to conf dir may 2025
		$rsyncModulesText = file_get_contents("./conf/rsync.conf");
		# replace {$rsyncID} placeholder with user's actual rsyncID
		$rsyncModulesText = str_replace( "{rsyncID}", $rsyncID, $rsyncModulesText );
		# replace {userDir} placeholder with the actual user dir path
		$rsyncModulesText = str_replace( "{userDir}", $userdirRealpath, $rsyncModulesText );
		//prove it in the logs
		logIt( $LOG, "adding this edited text to rsync conf file...");
		logIt( $LOG, $rsyncModulesText );
		$modules = file_put_contents( $rsyncConf, $rsyncModulesText, FILE_APPEND ); //rtns false on failure
		//clean up and bail out on fail
		if( !$modules ):
			$content = " could not write rsync modules for new user to $rsyncConf file";
			logIt( $LOG, $content );
			$json ="{ \"errors\":\"add user failed - check logs\" }";
			mysqli_rollback( $connection );

			// ROLLBACK FS
			cleanupEmptyUserDir($uploadPath, $userDirName);

			break;
		endif;

		# RESTART RSYNC SERVER, proved to work
		logIt( $LOG, "restarting rsync server");
		# sudoers file permits no password (see tweak notes and ep)
		exec( "sudo /bin/systemctl restart rsync");

		#commit the db transaction
		mysqli_autocommit( $connection, true ); //commits curr tx

		//add to log
		$content = "New user added by administrator, \n\ttheir name is {$_REQUEST['serverUser']}, \n\tTEMP password is {$_REQUEST['password']}";
		logIt( $LOG, $content );
		break;
	case "update-user":
		//exit if not the user in question or administrator
		if( $_SESSION['serveruserID']  != $_REQUEST['serveruserID'] && strtolower($_SESSION['serverUser']) != 'administrator' ):
			$json ="{ \"errors\":\"you cannot make changes to another user, and you are not administrator, you are a very naughty boy\" }";
			break;
		endif;
		$sql = "UPDATE `users` SET `serverUser`=?,`familiarName`=? WHERE `serveruserID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ssi", $_REQUEST['serverUser'], $_REQUEST['familiarName'], $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot update user data\" }";
		endif;
		break;
	case "delete-user":
		# THIS NEEDS SOME SOLID POLICY THOUGHT
		# DELETING A USER DELETES ALL DATA, AND ALL FILES FOREVER
		# ALSO PLEASE DO NOT DEV THIS ON A LIVE SERVER !!!!

		//start log
		logIt( $LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
		logIt( $LOG, "deleting a user");

		//for admin eyes only
		logIt( $LOG, "checking if command comes from administrator");
		checkForAdminUser(); // echos json msg "unauthorised and exits"
		logIt( $LOG, "it does, pressing on");

		#add some development env protection, I really don't want to delete myself
		# don't delete primary user - that's me
		if( $_SESSION['serveruserID'] == 14 ):
			$json ="{ \"errors\":\"cannot delete primary user - she is worth so much\" }";
			logIt( $LOG, "please don't try to delete Primary user, it will cause so much pain");
			exit;
		endif;

		#validate data
		if( !isset($_REQUEST['serveruserID']) || empty($_REQUEST['serveruserID']) ):
			$json ="{ \"errors\":\"invalid data\" }";
			logIt( $LOG, "invalid data, bailing out");
			break;
		endif;

		########################################################
		# capture the home dir name, do this BEFORE del user!
		####################################################
		logIt( $LOG, "getting user data before deleting row");
		$sql = "SELECT `serverUser`,`homeDirectory`,`rsyncID` FROM `users` WHERE `serveruserID`=?";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$dbErr = mysqli_error( $connection );
			$json ="{ \"errors\":\"cannot get data for user before deleting, bailing out\", \"dbErr\":\"$dbErr\" }";
			logIt( $LOG, "cannot get data for user before deleting, bailing out");
			break;
		endif;
		$result = mysqli_stmt_get_result( $stmt );
		$row = mysqli_fetch_assoc( $result );
		$userDirName = $row['homeDirectory']; // eg John_Cleese, Michael_Palin
		logIt($LOG, "user dir to delete is $userDirName");
		$serverUser = $row['serverUser'];
		logIt( $LOG, "user name is $serverUser");

		// don't delete the administrator
		// we have to wait until now because we don't know the admin user ID until we search for it, and the delete is done by user ID
		if( strtolower($serverUser) == "administrator" ):
			$json ="{ \"errors\":\"cannot delete administrator\" }";
			logIt( $LOG, "cannot delete administrator");
			exit;
		endif;

		#validate user dir name
		if( empty( $userDirName ) ):
			$json ="{ \"errors\":\"No home directory stored in the user table.\" }";
			logIt( $LOG, "no user dir found in users table, bailing out, it is too dangerous");
			break;
		endif;

		# validate user dir exists
		if( !is_dir( $uploadPath . $userDirName ) ): //uploadPath has trailing /
			$json ="{ \"errors\":\"No home directory found.\" }";
			logIt( $LOG, "no home dir for this user found, bailing out, it is too dangerous");
			break;
		endif;

		//set auto commit off
		mysqli_autocommit($connection, false );

		//delete user in pwd table
		//nb ALL RECORDS with this owner in all tables linked to this user will disappear
		logIt( $LOG, "deleting user data from users table");
		$sql = "DELETE FROM `pwd`.`users` WHERE `serveruserID` = ?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$dbErr = mysqli_error( $connection );
			logIt( $LOG, "cannot delete user from users table, bailing out");
			$json ="{ \"errors\":\"cannot delete user from database, $dbErr\" }";
			mysqli_rollback( $connection ); //resets autocommit
			break;
		endif;

		######################################################
		# handle rsync conf
		######################################################
		logIt( $LOG, "removing user modules from rsync conf file");
		$rsyncConf = $ini['rsyncConf'];  // /etc/rsyncd.conf
		$pattern = $row['rsyncID'];
		
		# loop the lines looking for search pattern match [vu65efsi_videos] 
		$linesToDelete = 7; //del 7 lines including pattern line and blank following space line, see format in user-add, above
		$lines = file($rsyncConf); //arr
		#take a copy if undo is nec (ie user dir del fails)
		$rsyncOrig = $lines;
		$start = false;
		foreach( $lines as $key => $line ):
			//have we found the pattern?
			if( strpos( $line, $pattern ) !== false ) $start = true;

			if( $start && $linesToDelete <= 7 ):
				#delete this line
				unset( $lines[$key]);
				#reduce the counter
				$linesToDelete--;
				#reset counter after 7 runs
				if( $linesToDelete == 0 ):
					$linesToDelete = 7; //reset counter
					$start = false; //reset flag
				endif;
			endif;
		endforeach;
		//conv arr to a str
		$editedConfig = implode("", $lines); //each line term \n already, no need to add \n

		//overwrite the file contents with the cleaned text
		if( !file_put_contents( $rsyncConf, $editedConfig ) ):
			mysqli_rollback( $connection );
			$json ="{ \"errors\":\"failed to edit rsync conf\" }";
			break;
		endif;
		logIt($LOG, "finished editing rsync.conf to remove this user's modules");

		###########################################################
		# handle fs
		###########################################################
		logIt( $LOG, "removing user dirs and files");
		$isDeleted = deleteUserFiles($uploadPath, $userDirName);
		if( $isDeleted === false ):
			logIt($LOG, "failed to delete user dir and files at $userDirName");
			mysqli_rollback( $connection );
			$json ="{ \"errors\":\"failed to delete user files\" }";
			break;
		endif;

		########################################
		#commit db
		########################################
		logIt( $LOG, "committing database changes");
		mysqli_autocommit( $connection, true );

		# restart rsync (wait till fs proved)
		logIt( $LOG, "restarting rsync server");
		# sudoers file permits no password (see tweak notes and ep)
		exec( "sudo /bin/systemctl restart rsync");	

		//add to log
		logIt( $LOG, "user deleted");
		break;
	//user data table
	case "get-user-data":
	
		if( empty($_REQUEST['serveruserID']) || !isset($_REQUEST['serveruserID']) ) :
			$json ="{\"errors\":\"no data\"}";
			break;
		endif;
		//exit if not administrator or the same user
		# nb this is not the same test as administrator test used in create and delete user 
		if( $_REQUEST['serveruserID'] != $_SESSION['serveruserID'] && strtolower( $_SESSION['serverUser'] ) != 'administrator' ):
			$json ="{\"errors\":\"you are not allowed to fetch this user's data {$name}\"}";
			break;
		endif;
		//FIXME organise the data better, key value pairs
		$sql = "SELECT `dataID`,`label`,`value` FROM `userData` WHERE serveruserID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		$arr = [];
		if( $result ):
			while($row = mysqli_fetch_assoc( $result ) ):
				$arr[] = $row;
			endwhile;
			$data = json_encode( $arr );
			$json ="{ \"errors\":\"none\", \"data\": $data }";
			//nb parseData adds the errors:none
			//$json = parseData( $result );
		else:
			$json ="{ \"errors\":\"cannot fetch user data\" }";
		endif;
		break;
	case "add-user-data":
		//exit if not administrator or the same user
		if( strtolower( $_SESSION['serverUser'] ) != 'administrator' && $_REQUEST['serveruserID'] != $_SESSION['serveruserID']):
			$json ="{\"errors\":\"you are not allowed to add to this user's data\"}";
			break;
		endif;
		$sql = "INSERT INTO `userData` (`serveruserID`, `label`, `value`)
		VALUES (?,?,?)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iss", $_SESSION['serveruserID'], $_REQUEST['hash'],
		$_REQUEST['protectedKey'],$_REQUEST['rsyncID'],$_REQUEST['homeDirectory']);
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot add new user\" }";
		endif;
		break;
	case "update-user-data":
		//exit if not administrator or the same user
		if( strtolower( $_SESSION['serverUser'] ) != 'administrator' && $_REQUEST['serveruserID'] != $_SESSION['serveruserID']):
			$json ="{\"errors\":\"you are not allowed to change this user's data\"}";
			break;
		endif;
		$sql = "UPDATE `userData` SET `label`=?, `value`=? WHERE `dataID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ssi", $_REQUEST['label'],$_REQUEST['value'],$_REQUEST['dataID']);
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot update the user's data\" }";				
		endif;
		break;
	//nb don't all delete all user data, seems ott		
	case "delete-user-data":
		//exit if not administrator or the same user
		if( strtolower( $_SESSION['serverUser'] ) != 'administrator' && $_REQUEST['serveruserID'] != $_SESSION['serveruserID']):
			$json ="{\"errors\":\"you are not allowed to change this user's data\"}";
			break;
		endif;
		$sql = "DELETE FROM `userData` WHERE `dataID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['dataID']);
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot delete this item of data\" }";				
		endif;
		break;
	//data labels
	case "fetch-data-labels":
		$sql = "SELECT * FROM `labels`";
		$stmt = mysqli_prepare( $connection ,$sql );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( $result ):
			$json = parseData( $result );
		else:
			$json ="{ \"errors\":\"cannot fetch labels\" }";
		endif;
		break;
	case "add-data-label":
		$sql = "INSERT INTO `labels` (`label`, `value`) VALUES (?,?)"; //nb default for isCustom = 1
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ss", $_REQUEST['label'],$_REQUEST['value'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot add user data label\" }";
		endif;
		break;
	case "update-data-label":
		$sql = "UPDATE `labels` SET `label`=? WHERE `id`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "si", $_REQUEST['label'],$_REQUEST['id'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot update the user data label\" }";				
		endif;
		break;
	//user defaults table
	case "fetch-user-defaults":
		//exit if not administrator or the same user
		if( strtolower( $_SESSION['serverUser'] ) != 'administrator' && $_REQUEST['serveruserID'] != $_SESSION['serveruserID']):
			$json ="{\"errors\":\"you are not allowed to fetch this user's defaults\"}";
			break;
		endif;
		$sql = "SELECT * FROM `userDefaults` WHERE `serveruserID` = ?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$json ="{ \"errors\":\"cannot fetch user defaults\" }";
		else:
			//nb parseData adds the errors:none
			$json = parseData( $result );
		endif;
		break;
	case "update-user-defaults":
		//exit if not administrator or the same user
		if( strtolower( $_SESSION['serverUser'] ) != 'administrator' && $_REQUEST['serveruserID'] != $_SESSION['serveruserID']):
			$json ="{\"errors\":\"you are not allowed to update this user's defaults\"}";
			break;
		endif;
		$sql ="UPDATE `userDefaults` SET 
		docGroupID=?, dataGroupID=?, contactsGroupID=?, emailGroupID=?, 
		calendarGroupID=?, mediaGroupID=?, emailID=?, calendarID=?, 
		`Letter Sign Off Name`=?, bankaccountID=?, audio_transcode=?, audio_original=?, 
		audio_format=?, video_transcode=?, video_original=?, video_format=?, ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iiiiiiiisissssss", 
		$_REQUEST['docGroupID'],$_REQUEST['dataGroupID'],$_REQUEST['contactsGroupID'],$_REQUEST['emailGroupID'],
		$_REQUEST['calendarGroupID'],$_REQUEST['mediaGroupID'],$_REQUEST['emailID'],$_REQUEST['calendarID'],
		$_REQUEST['signoff'],$_REQUEST['bankaccountID'],$_REQUEST['audio_transcode'],$_REQUEST['audio_original'],
		$_REQUEST['audio_format'],$_REQUEST['video_transcode'],$_REQUEST['video_original'],$_REQUEST['video_format']);
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot update the user defaults\" }";				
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
		//serialse whatever was sent
		$data = json_encode( $_REQUEST );
		$json = "{ \"echo\": $data }";				
endswitch;

if( isset($stmt) ) mysqli_stmt_close( $stmt );
//close the connection
mysqli_close( $connection );

//return the result
echo $json;
