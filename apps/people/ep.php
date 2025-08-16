<?php
/*
    people-ep.php 
    endpoint for webUI, mobile sync, browser addon 
    there are 4 tables
        people
        data
        relationships
        labels

relationship groups
    fetch-relationships
    add-relationship
    update-relationship    
    delete-relationship
    bin-relationship
    restore-relationship
names
    search-people
    add-person
    update-person
    bin-person
    delete-person
    restore-person
    email-person
addr data
    add-data
    update-data
    delete-data
sync
    import-contacts (one or more)
    export-contacts
    export-contact 

address labels
    fetch-labels  // people.labels 
    add-label
    update-label
    delete-label

    fetch-groups   // higher level relates to all tables
    fetch-permissions  //higher level it relates to all data
*/
//set the output format
header( 'Content-Type: application/json' );

include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; // starts a session, generates $ini arr from /etc/brainbox/brainbox.ini
include $webUIRoot. $libPath . "epFunctions.php";
include $webUIRoot. $libPath . "dbFunctions.php";
include $webUIRoot. $libPath . "logFunctions.php";

$signedIn = checkSignIn(); // exits/bails if no session set, no output

//try to connect to db
$db = "people";
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

//has  device has been registered while signed in?
$confirmedDevice = checkForConfirmedDevice(); //epFunctions bool

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command

//no reports please
error_reporting(0);

//debug
$debug = false;

//default output
$json = "{\"errors\":\"none\"}";

//set grou default
$groupID = ( empty( $_REQUEST['groupID'] ) ) ? $_SESSION['userDefaults']['dataGroupID']: $_REQUEST['groupID'];
$everybodyQuery = "`groupID` = (SELECT `groupID` FROM `sharing`.`groupNames` WHERE `groupName`='Everybody' )";

#logging
$LOG = $webUIRoot. $logPath . "people.log";

switch($_REQUEST['command']):

	//relationships
	case "fetch-user-relationships":
		if( $signedIn ):		
			$sql = "SELECT relationshipID, relationshipName,groupID,groupPermissions 
			FROM `relationships` 
			WHERE isCustom=1
			AND {$_SESSION['groupsQuery']}"; 
		elseif ( !$signedIn && $confirmedDevice  ):
			$sql = "SELECT relationshipID, relationshipName,groupID,groupPermissions 
			FROM `relationships` 
			WHERE isCustom=1
			AND $everybodyQuery";
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
        $stmt = mysqli_prepare($connection, $sql);
        $execute = mysqli_stmt_execute($stmt);
		if( $execute ):
			$result = mysqli_stmt_get_result( $stmt );
	       	$json = parseData( $result );
        else:
            $json = jsonDbError();
        endif;
        break;
	case "fetch-all-relationships":
		if( $signedIn ):		
			$sql = "
			SELECT relationshipID, relationshipName,groupID,groupPermissions 
			FROM `relationships` 
			WHERE isCustom=0
			UNION
			SELECT relationshipID, relationshipName,groupID,groupPermissions 
			FROM `relationships` 
			WHERE isCustom=1 
			AND {$_SESSION['groupsQuery']}";
		elseif ( !$signedIn && $confirmedDevice  ):
			$sql = "
			SELECT relationshipID, relationshipName,groupID,groupPermissions 
			FROM `relationships` 
			WHERE isCustom=0
			UNION
			SELECT relationshipID, relationshipName,groupID,groupPermissions 
			FROM `relationships` 
			WHERE isCustom=1 
			AND $everybodyQuery";
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
        $stmt = mysqli_prepare($connection, $sql);
        $execute = mysqli_stmt_execute($stmt);
		if( $execute ):
			$result = mysqli_stmt_get_result( $stmt );
	       	$json = parseData( $result );
        else:
            $json = jsonDbError();
        endif;
        break;
	case "fetch-relationship-by-id":
		if( $signedIn ):		
			$sql = "SELECT * FROM `relationships` 
			WHERE `relationshipID`=? 
			AND {$_SESSION['groupsQuery']}";
		elseif ( !$signedIn && $confirmedDevice  ):
			$sql = "SELECT * FROM `relationships` 
			WHERE `relationshipID`=? 
			AND $everybodyQuery";
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
        
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt,'i', $_REQUEST['relationshipID'] );
        $execute = mysqli_stmt_execute($stmt);
		if( $execute ):
			$result = mysqli_stmt_get_result( $stmt );
	       	$json = parseData( $result );
        else:
            $json = jsonDbError();
        endif;
        break;
	case "add-relationship":
		//must be signed in
		if( !$signedIn ):
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
        //nb isCustom field default is 1 ( = custom )
        $sql = "INSERT INTO `relationships` (`relationshipName`,`serveruserID`,`groupID`,`groupPermissions`) 
        VALUES (?,?,?,?)";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt,'siis',$_REQUEST['relationshipName'],$_SESSION['serveruserID'],$_REQUEST['groupID'],$_REQUEST['groupPermissions']);
        $execute = mysqli_stmt_execute($stmt);
        if(!$execute):
			$json = jsonDbError();
		else:
			//send back last insert id
			$insertID = mysqli_insert_id( $connection );
			$json = "{\"errors\":\"none\", \"insertID\": $insertID }";	
        endif;
        break;
	case "update-relationship":
		//this requires permissions, either user owns the relationship, or is in a sharing group and group has rw perm
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, "relationships", "relationshipID", $_REQUEST['relationshipID'] );//db,tb,col name, rowid
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		//validate data payload
		if( !$_REQUEST['relationshipName'] ): //not null
			$json = "{\"errors\":\"no relationship name\"}";
			break;
		endif;
        $sql = "UPDATE `relationships` 
	    SET `relationshipName`=?, `groupPermissions`=?, `groupID`=?
        WHERE `relationshipID`=? ";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt,'ssii', $_REQUEST['relationshipName'], $_REQUEST['groupPermissions'], 
        	$_REQUEST['groupID'], $_REQUEST['relationshipID']);
        $execute = mysqli_stmt_execute($stmt);
        if( !$execute ):
            $json = jsonDbError();
        endif;
        break;
	case "update-relationship-name":

		//validate data payload
		if( !$_REQUEST['relationshipName'] ):
			$json = "{\"errors\":\"no relationship name\"}";
			break;
		endif;
		if( !$_REQUEST['relationshipID'] ):
			$json = "{\"errors\":\"no relationship id\"}";
			break;
		endif;
		//nb the isCustom=1 condition should not be nec, as the frontend logic should prevent it
        $sql = "UPDATE `relationships` SET `relationshipName`=? WHERE `relationshipID`=? AND `isCustom`=1";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt,'si', $_REQUEST['relationshipName'], $_REQUEST['relationshipID']);
        $execute = mysqli_stmt_execute($stmt);
        if( !$execute ):
            $json = jsonDbError();
        endif;
        break;
	case "delete-relationship":
		//this requires permissions, either user owns the relationship, or is in a sharing group and group has rw perm
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, "relationships", "relationshipID", $_REQUEST['relationshipID'] );//db,tb,col name, rowid
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
        $sql = "DELETE FROM `relationships` WHERE `relationshipID`=?";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt,'i', $_REQUEST['relationshipID'] );
        $execute = mysqli_stmt_execute($stmt);
        if(!$execute):
            $json = jsonDbError();
        endif;
        break;
	//people
	case "search-people":
		$q = "%{$_REQUEST['q']}%";
		if( $signedIn ):		
			$sql = "
			SELECT p.`personID`,`relationshipID`,`personName`,`relationshipName`
			FROM `people` `p`
			LEFT JOIN `relationships` USING (`relationshipID`)
			LEFT JOIN `data` USING (`personID`)
			WHERE ( `personName` LIKE ? OR `addressValue` LIKE ?  )
			AND `p`.`isDeleted`=0 
			AND {$_SESSION['groupsQuery']} 
			GROUP BY personID"; 
		elseif ( !$signedIn && $confirmedDevice  ):
			$sql = "
			SELECT `p`.`personID`,`relationshipID`,`personName`,`relationshipName`
			FROM `people` `p`
			LEFT JOIN `relationships` USING (`relationshipID`)
			LEFT JOIN `data` USING (`personID`)
			WHERE ( `personName` LIKE ? OR `addressValue` LIKE ?  )
			AND `p`.`isDeleted`=0 
			AND $everybodyQuery
			GROUP BY `personID`"; 
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt,'ss', $q, $q );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();	
		else:
			$result = mysqli_stmt_get_result( $stmt );
			$json = parseData( $result );
		endif;
		break;
	case "fetch-by-id":
		if( $signedIn ):		
			$sql = "SELECT `personID`,`relationshipID`,`personName`,`relationshipName`
			FROM `people` 
			LEFT JOIN `relationships` USING (`relationshipID`)
			WHERE `personID`=? 
			AND `people`.`isDeleted`=0 
			AND {$_SESSION['groupsQuery']}";
		elseif ( !$signedIn && $confirmedDevice  ):
			$sql = "SELECT `personID`,`relationshipID`,`personName`,`relationshipName`
			FROM `people` 
			LEFT JOIN `relationships` USING (`relationshipID`)
			WHERE `personID`=? 
			AND `people`.`isDeleted`=0 
			AND $everybodyQuery";
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt,'i', $_REQUEST['personID'] );
        $execute = mysqli_stmt_execute($stmt);
		if( $execute ):        
			$result = mysqli_stmt_get_result( $stmt );
	       	$json = parseData( $result );
        else:
            $json = jsonDbError();
        endif;
        break;
	case "fetch-by-id-with-required":
		//we have a required data and person
		// required = website, telephone, address, email,social,birthday
		$required = "%{$_REQUEST['required']}%";
		$sql = "SELECT `addressLabel`,`addressValue`
		FROM `data`
		WHERE `personID`=?
		AND `addressLabel` LIKE ?"; //nb may need to put groups query 
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt,'is', $_REQUEST['personID'], $required );
        $execute = mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result( $stmt );
		$arr = mysqli_fetch_all( $result ); // NB THIS IS USEFUL !!
		$numRows = count($arr);
        if( $numRows  ==1  ):
			//just address data
			$data = json_encode($arr[0]);
			$json = "{\"errors\":\"none\", \"data\": $data }";
		elseif( $numRows > 1 ):
			$data = json_encode($arr);
			$json = "{\"errors\":\"none\", \"data\": $data }";
		elseif( $numRows == 0):
			$json = "{\"errors\":\"no results\"}";
        else:
            $json = jsonDbError();
        endif;
        break;
	case "fetch-people-by-relationship":
		if( $signedIn ):		
			$sql = "SELECT `personID`,`relationshipID`,`personName`,`relationshipName`
			FROM `people` 
			LEFT JOIN `relationships` USING (`relationshipID`)
			WHERE `relationshipID`=? 
			AND `people`.`isDeleted`=0 
			AND {$_SESSION['groupsQuery']}";
		elseif ( !$signedIn && $confirmedDevice  ):
			$sql = "SELECT `personID`,`relationshipID`,`personName`,`relationshipName`
			FROM `people` 
			LEFT JOIN `relationships` USING (`relationshipID`)
			WHERE `relationshipID`=? 
			AND `people`.`isDeleted`=0 
			AND $everybodyQuery";
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt,'i', $_REQUEST['relationshipID'] );
        $execute = mysqli_stmt_execute($stmt);
		if( $execute ):
			$result = mysqli_stmt_get_result( $stmt );
	       	$json = parseData( $result );
        else:
            $json = jsonDbError();
        endif;
        break;
	case "add-person":
		//must be signed in
		if( !$signedIn ):
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		logIt($LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
		logIt($LOG, "Starting to add {$_REQUEST['personName']} to people db");
		mysqli_autocommit($connection, false );

		//TODO thumbnail image of person
		//will arrive as base64 encoded binary probably
		logIt($LOG, "Handling image data...");
		$thumbPath = null;
		$imageData =null;
		if( empty($_REQUEST['imageData']) || !isset($_REQUEST['imageData']) ):
			logIt($LOG, "We have no image data, what a shame");
			$imageData = null;
			$thumbPath = "/images/personDefault.png";
		else:
			logIt($LOG, "We have image data, we are so very lucky, I feel blessed");
			$imageData = $_REQUEST['imageData'] ;
			$thumbPath = null;
		endif;

		//nb no sharing or permissions in this table, they are in relationships tb
		logIt($LOG, "Trying to insert new person");
		$sql = "INSERT INTO `people` (`personName`, `relationshipID`, `thumbPath`, `imageData` ) 
		VALUES (?,?,?,?)"; 
		//nb for some reason a whitespace is added sometimes
		$_REQUEST['personName'] = trim($_REQUEST['personName']);
    	$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'siss', $_REQUEST['personName'], $_REQUEST['relationshipID'], 
		 $thumbPath, $imageData );
    	$execute = mysqli_stmt_execute($stmt);
		if(!$execute):
			$logErr = mysqli_error( $connection );
			$json = jsonDbError();
			mysqli_autocommit($connection, true );
			logIt($LOG, "Tried to add {$_REQUEST['personName']} to people db, failed failed miserably, $logErr");
	   		break;
      	endif;
		//get id of person just entered
		$personID = mysqli_insert_id( $connection );
		mysqli_stmt_close( $stmt );
		#logit
		logIt( $LOG, "added with id $personID");
		
		//enter related address data
		logIt( $LOG, "trying to add address data to data tb");
		if( !empty( $_REQUEST['data'] ) ):
			$sql = "INSERT INTO `data` (`personID`, `addressLabel`,`addressValue` ) 
			VALUES (?,?,?)"; 
			$stmt = mysqli_prepare($connection, $sql);
			//loop data points and update data tb
			//nb data comes as a str not an arr, convert str to arr
			$data = explode( ",", $_POST['data'] );
			$j=0;
			$label = "";
			$value = "";
			//loop arr in groups of 2
			for( $i=0; $i< count($data); $i++ ):
				if( $j == 0 ):
					$label = $data[$i];
					$j++;
				else:
					$value = $data[$i];
					if($value):
						//enter data
						mysqli_stmt_bind_param($stmt,'iss', $personID, $label, $value );
						$execute = mysqli_stmt_execute($stmt);
						if( !$execute ):
							$json = jsonDbError();
							logIt( $LOG, "could not add an address datapoint, bailing on all, what a shame, we were doing so well");
							mysqli_rollback($connection);
							break 2;
						endif;
					endif;
					//reset var
					$j = 0;
				endif;
			endfor;
			logIt( $LOG, "Address data added");
		else:
			logIt( $LOG, "No address data found for {$_REQUEST['personName']}\n");
		endif;

		$json = "{\"errors\":\"none\",\"personID\":\"$personID\" }";
		mysqli_commit($connection);	
		logIt( $LOG, "Finished adding {$_REQUEST['personName']} to people db");  
     	break;
	case "update-relationship-by-person":
		//this requires permissions, either user owns the relationship, or is in a sharing group and group has rw perm
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, "relationships", "relationshipID", $_REQUEST['relationshipID'] );//db,tb,col name, rowid
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
        $sql = "UPDATE `people` SET `relationshipID`=? WHERE `personID`=? ";
		$stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt,'ii', $_REQUEST['relationshipID'], $_REQUEST['personID']);
        $execute = mysqli_stmt_execute($stmt);
        if(!$execute):
            $json = jsonDbError();
		endif;
		break;
	case "delete-person":
		//requires perm
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, "relationships", "relationshipID", $_REQUEST['relationshipID'] );//db,tb,col name, rowid
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
        $sql = "DELETE FROM `people` WHERE `personID`=? ";
	    $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt,'i', $_REQUEST['personID']);
        $execute = mysqli_stmt_execute($stmt);
        if(!$execute):
            $json = jsonDbError();
        endif;
        break;
	case "bin-person":
		//this requires permissions, either user owns the relationship, or is in a sharing group and group has rw perm
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, "relationships", "relationshipID", $_REQUEST['relationshipID'] );//db,tb,col name, rowid
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
        $sql = "UPDATE `people` SET isDeleted=1 WHERE `personID`=?";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt,'i', $_REQUEST['personID']);
        $execute = mysqli_stmt_execute($stmt);
        if(!$execute):
			$json = jsonDbError();
        endif;
        break;
	//data
	case "match-email":
		//validate
		if( !$_REQUEST['q'] ):
			die("please don't muck about, it is not nice");
		endif;
		
		//NB I am using q as a std var name when populating a datalist, to keep to this name
		//rtns an array of matching emails
		$q = "%{$_REQUEST['q']}%";
		$sql = "
		-- SELECT `fromEmail` AS `toEmail`,`fromName` AS `toName`,`personID`  
		-- FROM `emails` 
		-- WHERE (`fromEmail` LIKE ? OR `fromName` LIKE ? )
		-- AND {$_SESSION['groupsQuery']}
		-- AND `isDeleted`=0 
		-- UNION
		-- SELECT `fromEmail` AS `toEmail`,`fromName` AS `toName`,`personID` 
		-- FROM `emails` 
		-- WHERE (`toEmail` LIKE ? OR `toName` LIKE ? )
		-- AND {$_SESSION['groupsQuery']}
		-- AND `isDeleted`=0 
		-- GROUP BY `fromEmail`, `toEmail`	
		-- UNION 
		SELECT `addressValue` AS `toEmail`,`personName` AS `toName`, `personID`
		FROM `people`.`people` 
		JOIN `people`.`data` USING (`personID`)
		WHERE `addressLabel` LIKE '%email%' 
		AND `addressValue` LIKE ? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "s", $q );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot fetch emails\" }";	
		else:
			$json = parseData( $res );
		endif;
		break;
	case "fetch-data-by-person":
		if( $signedIn ):		
			$sql = "SELECT `dataID`, `addressLabel`,`addressValue` 
			FROM `data` 
			LEFT JOIN people USING (personID)
			LEFT JOIN relationships USING (relationshipID)
			WHERE `data`.`personID`=?
			AND {$_SESSION['groupsQuery']}"; 
		elseif ( !$signedIn && $confirmedDevice  ):
			$sql = "SELECT `dataID`, `addressLabel`,`addressValue` 
			FROM `data` 
			LEFT JOIN people USING (personID)
			LEFT JOIN relationships USING (relationshipID)
			WHERE `data`.`personID`=?
			AND $everybodyQuery";
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
        $stmt = mysqli_prepare( $connection, $sql);
        mysqli_stmt_bind_param($stmt,'i', $_REQUEST['personID'] );
        $execute = mysqli_stmt_execute( $stmt );
        $result = mysqli_stmt_get_result( $stmt );
        if( !$result ):
            $json = jsonDbError();		
        else:
            $json = parseData( $result );
        endif;
        break;
	case "add-data":
		//this requires permissions, either user owns the relationship, or is in a sharing group and group has rw perm
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, "relationships", "relationshipID", $_REQUEST['relationshipID'] );//db,tb,col name, rowid
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		//add a single datapoint for a contact
        $sql = "INSERT INTO `data` ( `addressLabel`, `addressValue`, `personID` ) VALUES (?,?,?)";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt,'ssi', $_REQUEST['addressLabel'], $_REQUEST['addressValue'], $_REQUEST['personID']);
        $execute = mysqli_stmt_execute($stmt);
        if( !$execute ):
            $json = jsonDbError();
        endif;
        break;
	case "update-data":
		//this requires permissions, either user owns the relationship, or is in a sharing group and group has rw perm
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, "relationships", "relationshipID", $_REQUEST['relationshipID'] );//db,tb,col name, rowid
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		mysqli_autocommit( $connection, false ); //commit is after switch block
		logIt($LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
		logIt($LOG, "starting to update {$_REQUEST['personName']}");

		//update whole person and related data
		// handle it thumbnail separately
		$sql = "UPDATE `people` SET `personName`=?,`relationshipID`=? WHERE `personID`=? ";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'sii', $_REQUEST['personName'], $_REQUEST['relationshipID'], 
		$_REQUEST['personID']);
        $execute = mysqli_stmt_execute($stmt);
		if(!$execute):
			logIt($LOG, "could not update the person table, bailing out, with the head held low");
			$json = jsonDbError();
			break;
		endif;
		
		logIt($LOG, "Successfully updated people table, looking for old data to update");
		//update existing data
		if( !empty( $_REQUEST['oldData'] ) ):
			logIt($LOG, "found old data to update, updating now ...");
			$sql = "UPDATE `data` SET  `addressLabel`=?, `addressValue`=? WHERE `dataID`=? ";
			$stmt = mysqli_prepare($connection, $sql);

			//we get a 1 dim arr like this "[0]Alias name,[1]dr who,[2]Title,[3]lord"
			//so we have to iter one by one and keep count in 2s or 3s
			$data = explode(",", $_POST['oldData'] );

			$j=0;
			$id = "";
			$value = "";
			//loop data points and update data tb
			for( $i=0; $i< count($data); $i++ ):

				if( $j == 0 ):
					$dataID = $data[$i];
					$j ++;
				elseif( $j == 1 ):
					//this is no nec, we can't change the label
					$label = $data[$i];
					$j++;
				else:
					$value = $data[$i];
					//enter data
					mysqli_stmt_bind_param($stmt,'ssi', $label, $value, $dataID );
					$execute = mysqli_stmt_execute($stmt);
					if( !$execute ):
						logIt( $LOG, "oh God it's failed again, trying to add old data");
						mysqli_rollback( $connection );
						$json = jsonDbError();
						break 2;
					endif;

					//reset var
					$j = 0;
					$id = "";
					$value = "";
				endif;
			endfor;
		endif;
		
		//insert new data
		if( !empty( $_REQUEST['newData'] ) ):

			logIt( $LOG, "got some new data, trying to insert it");
			$sql = "INSERT INTO `data` (`personID`, `addressLabel`,`addressValue` ) VALUES (?,?,?)"; 
			$stmt = mysqli_prepare($connection, $sql);

			//we have a 1 dim arr of keys, and values, so we have to iter one by one and keep count
			$data = explode( ",", $_POST['newData'] );
			$j=0;
			$label = "";
			$value = "";
			//loop arr in groups of 2
			for( $i=0; $i< count($data); $i++ ):

				if( $j == 0 ):
					$label = $data[$i];
					$j++;
				else:
					$value = $data[$i];
					if($value):
						//enter data
						mysqli_stmt_bind_param($stmt,'iss', $_REQUEST['personID'], $label, $value );
						$execute = mysqli_stmt_execute($stmt);
						if( !$execute ):
							logIt($LOG, "oh good grief, it did not work, what am I going to do?");
							$json = jsonDbError();
							mysqli_rollback($connection);
							break 2;
						endif;
					endif;
					//reset var
					$j = 0;
				endif;
			endfor;
			
		endif;
        break;
	case "delete-data":
		//this requires permissions, either user owns the relationship, or is in a sharing group and group has rw perm
		if( $signedIn ):
			//check for permission
			$hasPermission = checkPermissions( $db, "relationships", "relationshipID", $_REQUEST['relationshipID'] );//db,tb,col name, rowid
			if( !$hasPermission ): //1 OR 0
				$json ="{ \"errors\":\"You don't have permission\" }";
				break;
			endif;
		else:
			$json = "{ \"errors\": \"not signed in \"}";
			break;
		endif;
		//delete individual datapoint for a contact
        $sql = "DELETE FROM `data` WHERE `dataID`=? ";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt,'i', $_REQUEST['dataID'] );
        $execute = mysqli_stmt_execute($stmt);
        if( !$execute ):
            $json = jsonDbError();
        endif;
		break;
	//import
    case "import-csv-contacts":

        include './lib/csv_to_array.php';

		if( pathinfo( $fileName, PATHINFO_EXTENSION ) != "csv" ):
			$errors = 'You have not submitted a csv file';
			$json = "{\"errors\":\"$errors\"}";
			break;
		endif;
	
		//make sure at least one tick box is ticked
		if(!isset($_POST['proforma']) && !isset($_POST['google']) && !isset($_POST['apple']) && !isset($_POST['outlook']) ):
			$errors = 'You must select a source, go back and tick either proforma, google, apple etc';
				$json = "{\"errors\":\"$errors\"}";
			break;
		endif;
			
		//put csv data into an assoc array with cols as keys	
		$data = csv_to_array($tempFile); 

		######################## homeserver own proforma #################################
		if(!empty($_POST['proforma'])):

			foreach ($data as $row):
				$list = " 'NULL', '$timeUpdated' ";
				foreach ($row as $key => $value ): //get each col in turn
					$value = str_replace("'","''", $value); //escape single quotes
					// use html spec chars to avoid any mischief ??
					if($key=="birthday") { 
						$value = date("Y-m-d", strtotime($value)); 
					}
					$list .= ", '$value' ";
				endforeach;

				//insert to db
				$query = " INSERT INTO `people` VALUES ( $list ) ";
				$result = mysqli_query($connection, $query);
				if(!$result) { 
					$errors = 'could not add contact data';
					$json = "{\"errors\":\"$errors\"}";
					break;
				}
			endforeach;
		endif;
		
		############################ google ######################
		if(!empty($_POST['google'])):

			foreach ($data as $row) { //get each row in turn
				if(!empty($row['Birthday'])) { 
					$row['Birthday'] = date("Y-m-d", strtotime($row['Birthday'])); 
				}
				if($row['Phone 1 - Type'] == "Mobile") {$mobilePhone = $row['Phone 1 - Value']; }
				if($row['Phone 1 - Type'] == "Work")   {$workPhone =  $row['Phone 1 - Value']; }
				if($row['Phone 1 - Type'] == "Home")   {$homePhone = $row['Phone 1 - Value']; }
				if($row['Phone 2 - Type'] == "Mobile") {$mobilePhone = $row['Phone 2 - Value']; } else {$mobilePhone = 'Not set';}
				if($row['Phone 2 - Type'] == "Work")   {$workPhone =  $row['Phone 2 - Value']; } else {$workPhone = 'Not set';}
				if($row['Phone 2 - Type'] == "Home")   {$homePhone = $row['Phone 2 - Value']; } else {$homePhone = 'Not set';}
				$fb = $row['IM 1 - Value']; //empty because no col for it in google, they have IM ....
				$link = ''; //website ??
				$work1 = '';
				$work2 = '';
				$work3 = '';
				$work4 = '';
				$workPostcode = '';
				$replaceThese = array("My Contacts", " ", ":","*"); //things to remove from Group Membership in next line
				if(!empty($row['Group Membership'])) {
					$row['Group Membership'] = str_replace($replaceThese, "", $row['Group Membership']);
				}
				//manually map csv cols to ALL db cols, including null  
				$list = " 'NULL', '$timeUpdated', '{$row['Name Prefix']}', '{$row['Given Name']}', '{$row['Family Name']}', 
				'{$row['Maiden Name']}', '{$row['Name Suffix']}', '{$row['Birthday']}', '{$row['Group Membership']}', '{$row['Notes']}',
				'{$row['Organization 1 - Name']}', '{$row['E-mail 1 - Value']}', '{$row['E-mail 2 - Value']}', '$link', '$mobilePhone',
				'$workPhone', '$homePhone', '$fb', '{$row['Address 1 - Street']}','{$row['Address 1 - City']}',
				'{$row['Address 1 - Region']}', '-', '{$row['Address 1 - Postal Code']}','{$row['Address 1 - Country']}', 
				'$work1','$work2','$work3','$work4','$workPostcode' "; // 29 cols

				//insert to db TODO this is rubbish, so old I can't even remember a table having this structure
				$query = " INSERT INTO `people` VALUES ( $list ) ";
				$result = mysqli_query($connection, $query);
				if(!$result) { 
					$errors = 'could not add contact data';
					$json = "{\"errors\":\"$errors\"}";
					break;
				} //end result error
			} //end foreach loop	
		endif; 

		#############################  outlook #########################################
		if(!empty($_POST['outlook'])) {
			
			foreach ($data as $row) { //get each row in turn
				$fb = ''; // no col in outlook
				$maidenName = ''; //no col in outlook
				$link = $row['Web Page']; 
				$homeStreet1 = $row['Home Street'].$row['Home Street 2'] ;
				if(!empty($row['Birthday'])) { 
					$row['Birthday'] = date("Y-m-d", strtotime($row['Birthday'])); 
				}
				$list = " 'NULL', '$timeUpdated', '{$row['Title']}', '{$row['First Name']}', '{$row['Last Name']}', 
				'$maidenName', '{$row['Suffix']}', '{$row['Birthday']}', '{$row['Categories']}', '{$row['Notes']}',
				'{$row['Company']}', '{$row['E-mail Address']}', '{$row['E-mail 2 Address']}', '$link', '{$row['Mobile Phone']}',
				'{$row['Business Phone']}', '{$row['Home Phone']}', '$fb', '$homeStreet1','{$row['Home Street 3']}',
				'{$row['Home City']}', '{$row['Home State']}', '{$row['Home Postal Code']}','{$row['Home Country']}', 
				'{$row['Business Street']}','{$row['Business Street 2']}','{$row['Business City']}','{$row['Business State']}',
				'{$row['Business Postal Code']}' "; //29 cols 

				//insert to db
				$query = " INSERT INTO `addressBook`.`addressbook` VALUES ( $list ) ";
				$result = mysqli_query($connection, $query);
				if(!$result) { 
					$errors = 'could not add contact data';
					$json = "{\"errors\":\"$errors\"}";
					break;
				} 
			}//end foreach
		} //end outlook

		############################## apple ###################
		if(!empty($_POST['apple'])) {
			$errors = 'could not add contact data';
			$json = "{\"errors\":\"$errors\"}";
			break;
		}

		break;
    case "import-vcard-contacts":
		include './lib/Contact_Vcard_Parse.php';
		if (pathinfo($fileName,PATHINFO_EXTENSION) == "vcf"):
			$parse = new Contact_Vcard_Parse();
			$cardinfo = $parse->fromFile($_FILES['addressbook']['tmp_name']);

		endif;
		break;
	//export
    case "export-contact-to-vcard":
    	//TODO use the /working/code to create an array for export

		//TODO this needs to be a function, DRY do not repeat yurself fetch a person and their related data, put it into a nice format
		$outArr = [];
		$i = 0; //outArr index, one for each discrete person
		$currentName = ""; //$result is not an array, can't use $result[0][personName]
		$firstTime = true;
		foreach( $result as $row ):
			if( $firstTime ):
				//capture the current name first row only (nb can't access object like an array)
				$currentName = $row['personName'];
				$outArr[0]['personID'] = $row['personID'];
				$outArr[0]['personName'] = $row['personName'];
				$outArr[0]['relationshipName'] = $row['relationshipName'];
				$outArr[0]['relationshipID'] = $row['relationshipID'];
				$firstTime = false;
			endif;
			if( $currentName != $row['personName'] ):
				//set the new name
				$currentName = $row['personName'];
				//advance the index for new person
				$i++;
				//save the new name 
				$outArr[$i]['personID'] = $row['personID'];
				$outArr[$i]['personName'] = $row['personName'];
				$outArr[$i]['relationshipName'] = $row['relationshipName'];
				$outArr[$i]['relationshipID'] = $row['relationshipID'];
			endif;
				
		endforeach;
		
		break;
    case "export-contact-to-csv":
		//FIXME this prob deserves a dataFileFunctions.php function, because it will get reused
        break;
	case "export-to-public-dir":
		//FIXME this could be good,
		//we write a vcard to /hdd/public/mycontactdetails.vcf
		//we can email the link to anyone, or link it on a website, or whateer we like
		break;
	//labels (have no owner, or sharing)
    case "fetch-labels":
        $sql = "SELECT * FROM `labels`"; 
        $stmt = mysqli_prepare( $connection, $sql);
        $execute = mysqli_stmt_execute( $stmt );
        if( !$execute ):
            $json = jsonDbError();
		else:
			$result = mysqli_stmt_get_result( $stmt );
            $json = parseData( $result );
        endif;
		break;
    case "fetch-label-by-id":
        $sql = "SELECT * FROM `labels` WHERE labelID=?"; 
		$stmt = mysqli_prepare( $connection, $sql);
		mysqli_stmt_bind_param($stmt,'i',$_REQUEST['labelID'] );
        $execute = mysqli_stmt_execute( $stmt );
        if( !$execute ):
            $json = jsonDbError();
		else:
			$result = mysqli_stmt_get_result( $stmt );
            $json = parseData( $result );
        endif;
		break;
    case "fetch-custom-labels":
        $sql = "SELECT * FROM `labels` WHERE isCustom=1"; 
        $stmt = mysqli_prepare( $connection, $sql);
        $execute = mysqli_stmt_execute( $stmt );
        if( !$execute ):
            $json = jsonDbError();
		else:
			$result = mysqli_stmt_get_result( $stmt );
            $json = parseData( $result );
        endif;
		break;
	case "add-label":
		$sql = "INSERT INTO `labels` (`label`,`isCustom`) 
		VALUES (?,?)";
		$isCustom = 1;
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt,'si',$_REQUEST['label'], $isCustom );
        $execute = mysqli_stmt_execute($stmt);
        if(!$execute):
			$json = jsonDbError();
		else:
			//send back last insert id
			$insertID = mysqli_insert_id( $connection );
			$json = "{\"errors\":\"none\", \"insertID\": $insertID }";	
        endif;
		break;
	case "update-label":
        $sql = "UPDATE `labels` SET `label`=? WHERE `labelID`=? ";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param( $stmt,'si', $_REQUEST['label'], $_REQUEST['labelID'] );
        $execute = mysqli_stmt_execute($stmt);
        if( !$execute ):
            $json = jsonDbError();
        endif;
		break;
	case "delete-label":
		$sql = "DELETE FROM `labels` WHERE `labelID`=?";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt,'i', $_REQUEST['labelID'] );
        $execute = mysqli_stmt_execute($stmt);
        if(!$execute):
            $json = jsonDbError();
        endif;
		break;
	//default
    default:
        $errors = "please stop Dave, I'm frightened";
        $json = "{ \"errors\": \"$errors\"}";

endswitch;

mysqli_commit( $connection );
if( isset($stmt) ) mysqli_stmt_close( $stmt );
mysqli_close( $connection );

//flush results to client
echo $json;
