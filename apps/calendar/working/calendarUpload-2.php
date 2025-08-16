<?php
/*
	takes 4? arguments POST data
	cal name
		1 calendar ID 
		2 newCalendarName
	data src
		3 calUrl (opt)
		4 $_FILES[file] (opt)

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
require $_SERVER['DOCUMENT_ROOT'] . '/lib/php/class.iCalReader.php';
require $_SERVER['DOCUMENT_ROOT'] . '/lib/php/calendar-lib.php';

//set some var
$report 	= "";
$errors 	= "";
$calendarFile 	= "";
$events 	= '';

# the input may be a url to an ics file, if so get it first
if(isset($_POST['calUrl'])):

	//clean the url, it may be webcal://....webcal
	//read first 6 char of url
	$a = substr( $_POST['calUrl'], 0, 6 );
	if( $a == 'webcal' ):
		$_POST['calUrl'] = str_replace( $a, "http", $_POST['calUrl'] );
	endif;
	$ical   = new ICal($_POST['calUrl']);
	$events = $ical->events();
	$calendarFile = $_POST['calUrl'];
	$extension = strtolower(pathinfo($_POST['calUrl'], PATHINFO_EXTENSION));

elseif($_FILES['calendar']):

	//capture uploaded file
	$calendarFile = $_FILES['calendar']['tmp_name'];
	//determine its extension
	$extension = strtolower(pathinfo($_FILES['calendar']['name'], PATHINFO_EXTENSION));
	if($extension =='ics'):
		//create cal obj
		$ical   = new ICal( $calendarFile );
		//fetch events
		$events = $ical->events();
	endif;

endif;

//connect to db
if( !$connection = connectToDb() )
	$errors .= "I could not connect to the database.";

//get calendar name 
if( !empty( $_POST['newCalendarName'] ) ):

	try{
		if( strlen( $_POST['newCalendarName'] )  > 24 ) 
			die ('The calendar name is too long, it must be less than 25 characters');

		$sql = "INSERT INTO `calendar`.`calendarNames` (`calendarName`,`serveruserID`) VALUES (?,?)";
		$stmt = mysqli_prepare($connection, $sql);
		if(!$stmt)
			die( "ERROR: Could not prepare query: $sql. " . mysqli_error($connection));
		$bind = mysqli_stmt_bind_param($stmt,'ss', $calendarName, $_SESSION['serveruserID']);
		if(!$bind)
			die( "ERROR: Could not bind parameters and statement: $sql. " . mysqli_error($connection));		
		$execute = mysqli_stmt_execute($stmt);
		if(!$execute):
			die( "ERROR: Could not execute prepared statement: $sql. " . mysqli_error($connection));		
		else:
			//get the id
			$_POST['calendarID'] = mysqli_insert_id($connection);
			//update SESSION[calendarNames]
			$_SESSION['calendarNames'][] = ['calendarID'=> $lastID, 'calendarName'=> $_POST['newCalendarName'] ];
		endif;
		mysqli_stmt_close($stmt);
	} 
	catch(Exception $e) {
		echo 'Caught exception: ',  $e->getMessage(), "\n";
	}

endif;

$groupID = $_SESSION['userDefaults']['calendarGroupID'];
$calendarID = $_POST['calendarID'];

$cols = "`calendarID`, `groupID`, `startDTG`, `endDTG`,`subject`, `comment`, `class`, `status`, `location`,`geo`,`freq` ,`byday`,`bymonth`,`bymonthday`, `interval`, `count`,`until`,`exdate` ";

//process csv file CAN THIS BE DONE WITH FILE INLOAD OR SIMILAR?
if ($extension == "csv"):

	if($handle = fopen($calendarFile, "r")):
		$row= 0;
		while ($data = fgetcsv($handle, 750, ",")):

			//skip first 1 rows of array
			if($row == 0):
				$row ++; 
				continue;
			endif;
			//start the values string
			$values = "'$calendarID','$groupID'";
			
			//cycle thro each col in the row
			$col = 0;		
			foreach($data as $item):
				//process day and time from proforma if day and time separated for easy user use
				switch($col):	
					case 0:
						$startDTG = date("H:i:s",strtotime($item));
						$values .= ",'$startDTG'";
						break;
					case 1:
						$endDTG = date("H:i:s",strtotime($item));
						$values .= ",'$endDTG'";		
						break;
			 		default:
						$values .= ",'$item'";	
				endswitch;

				$col ++;
		
			endforeach;

			$sql = " INSERT INTO `calendar`.`calendar` ($cols) VALUES ($values) ";	
			$result = mysqli_query($connection, $sql);
			if(!$result) 
				$errors .= "Could not add calendar data:<br>query was $sql <br>" . mysqli_error($connection);

			$row ++;

		endwhile;
	endif;

elseif ($extension == "ics"):

	foreach ($events as $event):

		//get timestamp and convert to UNIX then to SQL format
		$dtStart = $ical->iCalDateToUnixTimestamp( $event['DTSTART'] );
		$startDTG = date("Y-m-d H:i:s", $dtStart );
		$dtEnd = $ical->iCalDateToUnixTimestamp( $event['DTEND'] );
		$endDTG = date("Y-m-d H:i:s", $dtEnd );

		//nb summary must be set, it is the main descriptor of the event
		if(!isset($event['DESCRIPTION']))  	$event['DESCRIPTION'] = '';
		if(!isset($event['LOCATION']))  	$event['LOCATION'] = '';
		if(!isset($event['GEO']))  		$event['GEO'] = '';
		if(!isset($event['CLASS']))  		$event['CLASS'] = '';
		if(!isset($event['STATUS'])) 		$event['STATUS'] = '';
//i have removed URL because it will add to bookmarks, which could be a mess, for an uploaded calendar adding loads of new websites

//		if(!isset($event['URL'])) 		$event['URL'] = '';
//nbURL;VALUE=URI is possible
		if(!isset($event['FREQ'])) 		$event['FREQ'] = '';
		if(!isset($event['BYDAY'])) 		$event['BYDAY'] = '';
		if(!isset($event['BYMONTH'])) 		$event['BYMONTH'] = '';
		if(!isset($event['BYMONTHDAY'])) 	$event['BYMONTHDAY'] = '';
		if(!isset($event['INTERVAL'])) 		$event['INTERVAL'] = '';
		if(!isset($event['COUNT'])) 		$event['COUNT'] = '';
		if(!isset($event['EXDATE'])) 		$event['EXDATE'] = '';

		if( !isset( $event['UNTIL'] ) ): 
			$event['UNTIL'] = $startDTG;
		else:
			$event['UNTIL'] = calcUntilDate( $startDTG, $COUNT, $FREQ, $INTERVAL ); //function in /lib/php/calendar-lib
		endif;
		
		//write the query
		$values = "'$calendarID','$groupID','$startDTG','$endDTG','{$event['SUMMARY']}', '{$event['DESCRIPTION']}', '{$event['CLASS']}','{$event['STATUS']}',
		'{$event['LOCATION']}','{$event['GEO']}','{$event['FREQ']}','{$event['BYDAY']}', '{$event['BYMONTH']}', '{$event['BYMONTHDAY']}', 
		'{$event['INTERVAL']}','{$event['COUNT']}','{$event['UNTIL']}','{$event['EXDATE']}' " ;
		$sql = " INSERT INTO `calendar`.`calendar` ($cols) VALUES ($values)";
		$result = mysqli_query($connection, $sql);
		if(!$result):
			$errors .= "<p>Could not add calendar data:<br>query was $sql <br>" . mysqli_error($connection) . '</p>';
		else:
			$report .= "<p>added $startDTG: {$event['SUMMARY']}</p>";
		endif;
	endforeach;

else:
	die("The file must be either csv or ics, please try again. Your file is of the type: $extension ");
endif;


?>

<div class="w3-container w3-padding-32 w3-large w3-centre">	
	<?= $report ?>
	<?= $errors ?>
	<a href="/displayCalendar.php"><button class="w3-btn w3-round-large colour2 textcolour5">Calendar</button></a>
	<a href="/index.php"><button class="w3-btn w3-round-large colour4 textcolour5">Finish</button></a>
</div>
