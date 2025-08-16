<?php
/*
	* receives POST from calendar UI with 
		id event id (db row id)

	* returns a JSON array of
		id
		 freq         
		 byday        
		 bymonth      
		 bymonthday   
		 byweekno     
		 byyearday    
		 bysetpos     
		 wkst         
		 interval     
		 count        
		until
		exdate
		calendarName
		serverUser
		group
		tag1
		tag2
		tag3
		startDTG
		endDTG
		subject
		action
		class
		status
		comment
		link
		personName
		geoLocation


*/

//make sure user is signed in
include $_SERVER['DOCUMENT_ROOT']. '/header.php';
//a list of what we get from the db!
$id 		="";
$freq   	="";      
$byday  	="";      
$bymonth	="";      
$bymonthday	="";
$wkst         	="";
$interval     	="";
$count        	="";
$until		="";
$exdate		="";

$calendarName	="";
$serveruserID	="";
$group		="";
$tag1		="";
$tag2		="";
$tag3		="";
$startDTG	="";
$endDTG		="";
$subject	="";
$action		="";
$class 		="";
$status		="";
$comment	="";
$url		="";
$personName	="";
$geoLocation	="";
$error 		= "none";
$json_array 	= "";
if($_GET) $_POST = $_GET;

if(isset($_POST['id'])):

	if($connection = connectToDb()):
//TODO decide if calendarName is actually nec, the PHP script writes a select list with value=calenderID and text=calendarName
//TODO this is also true of groupName and groupID

		//NB seem to need ON clause instead of USING clause for groupNames
		$sql = "
		  SELECT `calendar`.*, `personName`, `url`, `groupName`, `calendarName` 
		  FROM `calendar`.`calendar`
		  LEFT JOIN `people`.`personList`  USING (`personID`)
		  LEFT JOIN `files`.`bookmarks`  USING (`bookmarkID`)
		  LEFT JOIN `pwd`.`groupNames`  ON calendar.groupID = groupNames.groupID 
		  LEFT JOIN `calendar`.`calendarNames`  USING (`calendarID`)
		  WHERE `id`='{$_POST['id']}' ";

		$result = mysqli_query($connection, $sql);
		if($result):
			//there is only 1 row
			$row = mysqli_fetch_assoc($result);
			//unset( $row['personID'], $row['bookmarkID']);
			$json_array = json_encode( $row );

		else:
			$error = mysqli_error( $connection );
			$json_array = "{ \"error\": \"$error\" } ";
		endif;

		mysqli_free_result($result);
	
	else:
		$json_array = "{ \"error\":\"I couldn't connect to the db\"} ";

	endif;
else:
	$json_array = "{ \"error\":\"you didn't send an id for the event\"} ";
endif;

header('Content-Type: application/json');
echo $json_array;
