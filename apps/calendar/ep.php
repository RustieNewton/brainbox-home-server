<?php
/*
	program location
		/apps/calendar/calender-ep.php

	REQUEST client 
		various UI making  AJAX calls to this process
		call is sent by both POST AND GET, hence the use of REQUEST
	returns
		errors  	default = 'none' else ... what went wrong
		insertID  for an insert
		array of data
*/
//set the output format, nb must be here, as functions below may return json and exit
header( 'Content-Type: application/json' );

require_once $_SERVER['DOCUMENT_ROOT'] . "/header.php";
//require_once $webUIRoot . $libPath . "accountsFunctions.php";
require_once $webUIRoot . $libPath . "epFunctions.php";
require_once $webUIRoot . $libPath . "logFunctions.php";
require $webUIRoot . $libPath . "calendar-lib.php";

//make sure there is a command
checkForCommand(); //returns a json err and bails if no command parameter key or value
checkSignIn(); //returns json err and bails if no session set
//confirm not timed out
checkTimeout($ini); //returns json error and bails if timed out
//set debug
$debug = false;
//no reports please
error_reporting(0);
//set default reply
$json ="{\"errors\":\"none\"}";
$LOG = "calendar.log";
logIt( $LOG, "API call to calendar recevied");

//conn to db
$db  = "calendar";
$calendarsTb = "calendars";
$eventsTb = "events";
$sharingTb = "sharing";
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

switch( $_REQUEST['command'] ):
//calendars
	case "get-calendars":
		$sql = "SELECT `calendarID`,`calendarName`,`groupID`,`groupPermissions`,`isDeleted`,`syncID`,
		`syncSelected` 
		FROM `calendars` WHERE `serveruserID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$json = jsonDbError();			
		else:
			$json = parseData( $result );
		endif;
		break;
	// case "fetch-calendar-by-id":
	// 	$sql = "SELECT * FROM `calendars` WHERE `calendarID`=?";
	// 	$stmt = mysqli_prepare( $connection ,$sql );
	// 	mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['calendarID'] );
	// 	$execute = mysqli_stmt_execute( $stmt );
	// 	$result = mysqli_stmt_get_result( $stmt );
	// 	if( !$result ):
	// 		$json ="{\"errors\":\"cannot fetch calendar data\"}";				
	// 	else:
	// 		$json = parseData( $result );
	// 	endif;
	// 	break;
	case "add-calendar":
		//get the sharing default
		$defaultGroupID = getSharingForUser( $db, $sharingTb, $_SESSION['serveruserID'] ); // epFunctions
		$sql = "INSERT INTO `calendars` ( `calendarName`,`serveruserID`,`groupID`) VALUES (?,?,?)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "sii", $_REQUEST['calendarName'], $_SESSION['serveruserID'], $defaultGroupID );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot add calendar\"}";
		else:
			$insertID = mysqli_insert_id( $connection );
			$json ="{ \"errors\":\"none\", \"insertID\":\"$insertID\" }";	
		endif;
		break;
	case "update-calendar":
		$sql = "UPDATE `calendars` SET `calendarName`=?,`groupID`=?,`groupPermissions`=? WHERE `calendarID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "sisi", $_REQUEST['calendarName'], $_REQUEST['groupID'], 
			$_REQUEST['groupPermissions'], $_REQUEST['calendarID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot update the calendar\"}";				
		endif;
		break;
	case "bin-calendar":
		$sql = "UPDATE `calendars` SET `isDeleted`=1 WHERE `calendarID`=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['calendarID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot put the calendar in the dustbin\"}";				
		endif;
		break;
	case "unbin-calendar":
		$sql = "UPDATE `calendars` SET `isDeleted`=0 WHERE `calendarID`=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['calendarID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot restore the calendar from the dustbin\"}";				
		endif;
		break;

	case "delete-calendar":
		$sql = "DELETE FROM `calendars` WHERE `calendarID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['calendarID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot delete calendar\"}";
		endif;
		break;
//sharing
	case "add-default-share":
		$sql = "INSERT INTO $sharingTb (`groupID`, `groupPermissions`) VALUES (?,?)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "is", $_REQUEST['groupID'], $_REQUEST['groupPermissions'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot add sharing and permissions default preference\"}";				
		endif;
		break;
	case "set-default-share":
		$sql = "UPDATE $sharingTb SET `groupID`=?, `groupPermissions`=? WHERE `serveruserID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "isi", $_REQUEST['groupID'], $_REQUEST['groupPermissions'], $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot update sharing and permissions default preference\"}";				
		endif;
		break;
	case "get-default-share":
		$sql = "SELECT `groupID`, `groupPermissions` FROM $sharingTb WHERE `serveruserID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot get sharing and permissions default preference\"}";
		else:
			$result = mysqli_stmt_get_result($stmt);
			$json = parseData( $result );			
		endif;
		break;
//subscriptions
	case "subscribe-calendar":

		break;
	case "unsubscribe-calendar":

		break;
	case "fetch-subscribed-calendar":
		//use a cal url, and file get contents then parse, and send back

		break;
//events
	case "get-month-events":
		if( $_REQUEST['month'] ):
			$month = $_REQUEST['month']; //in the form 1-12
		else:
			$month = date("m"); // number of curr month
		endif;
		if( $_REQUEST['year'] ):
			$year = $_REQUEST['year']; //in the form YYYY
		else:
			$year = date("Y"); 
		endif;
		#####################################
		# get UNIX time of event date
		#####################################
		/*
		$dayUNIX = strtotime( $eventDate ); //unix for event date
		$mn 	 = date("n", $dayUNIX); //1-12
		$yr      = date("Y", $dayUNIX); // 2018
		$startDoW  = date( "N",  $dayUNIX  ); //Mon=1, Sun=7
		$monthStartDate = date( "Y-m-d", mktime( 0, 0, 0, $mn, 1, $yr ) );
		//set start date, next and prev date for a given event date 
		switch($view) {
			case "day":
				$startDate = $eventDate; //use supplied formatted date
				$n = 1;
				//get MO or SU of the week for a given event date
				if( $weekStart == 'Sun' ):
					// ie event = Wed = 3, deduct 2 to get MO , 3 to get SU
					$adjustment = $startDoW; 
				else: 
					$adjustment = $startDoW - 1; 
				endif;
				//used to nav back to week view from day view
				$weekStartDate = date("Y-m-d",  $dayUNIX - ( 86400 * $adjustment ) ); 
				break;
			case "week":
				//get MO or SU of the week for a given event date
				if( $weekStart == 'Sun' ):	//TODO this is a cookie ??? or localStorage ?? ln 332
					// ie event = Wed = 3, deduct 2 to get MO , 3 to get SU
					$adjustment = $startDoW; 
				else: 
					$adjustment = $startDoW - 1; 
				endif;
				$startDate = date("Y-m-d",  $dayUNIX - ( 86400 * $adjustment ) ); 
				$n = 7;
				break;
			case "month":
				$startDate = $monthStartDate;
				$n = cal_days_in_month( CAL_GREGORIAN, $mn, $yr ); // also date("t", strtotime(eventDate) )
				break;
			//default is the number passed in the $view var
			default:
				$startDate = $eventDate;
				$n = $view;
		}
		//in all cases - recreate window display start in UNIX
		$windowUnixStart  = strtotime( $startDate );
		//reset recurrance end if event end is before the end of the window ie recurr end 15 Feb, window end is 28 Feb
		$windowUnixEnd = $windowUnixStart + ($n * 86400); // event time + window last day
		*/
		##########################################################################
		# get one-off event
		##########################################################################
		//fetch non repeating events for curr month
		$sqlA = "
		SELECT * 
		FROM `events` 
		JOIN `calendars` USING (`calendarID`)
		WHERE `isDeleted` = 0
		AND {$_SESSION['groupsQuery']}
		AND MONTH( dtstart ) = ? 
	    AND YEAR( dtstart ) = ?";
	    $stmt = mysqli_prepare( $connection ,$sqlA );
	    mysqli_stmt_bind_param( $stmt, "ii", $month, $year );
	    $execute = mysqli_stmt_execute( $stmt );
		if( $execute ):
			$result = mysqli_stmt_get_result( $stmt );
			$json = parseData( $result );
		else:
			$json = jsonDbError();
		endif;
		break;

		if($queryA):
			//pass the non repeats events into an array
			$dataA = [];
			while($a = mysqli_fetch_assoc($queryA)) {
				$dataA[] = $a;
			}
		endif;
		##########################################################################
		# get repeating events
		##########################################################################
		//get ALL and ONLY repeating events
		//freq is ENUM NONE, DAILY, WEEKLY .... YEARLY
		$sqlB =	"
		SELECT *
		FROM `events` 
		JOIN `calendars` USING (`calendarID`)
		JOIN repeating USING (repeatID)
		LEFT JOIN exdates USING (repeatID)
		WHERE `isDeleted`=0
		AND {$_SESSION['groupsQuery']} 
		AND DATE_ADD('$startDate', INTERVAL $n DAY ) > DATE(`dtstart`) 
		AND '$startDate' < `until`";

		$dailySql = "
		SELECT * FROM events 
		JOIN calendars USING (calendarID)
		JOIN repeating USING (repeatID)
		LEFT JOIN exdates USING (repeatID)
		WHERE freq = 'DAILY'
		AND NOW() > 
		AND NOW() < until";

		$dailyQuery = mysqli_query($connection, $dailySql );

		//EXPAND bydays, bymonthdays and bymonths if nec and ADD to events array
		if($queryB):

			$dataB = [];
			while($b = mysqli_fetch_assoc($queryB)):

				//rewrite the dtstart for each new repeating event row in the arr, even if it's well in the past
				//the algo in the next section uses the dtstart and increments fwd in blocks of q seconds until it finds the calendar window

					//we need an array of 1 or more data items, a single result will still be passed into a foreach loop
					$bydays = false;
					$bymonthdays = false;
					$bymonths = false;
					//if rpt rule has some data, put it in an array of 1 or more
					//nb a single item without commas eg MO will rtn an array of 1 ie $bydays[0] = 'MO'
					if( !empty( $b['byday'] ) ) $bydays = explode( ",", $b['byday'] );
					if( !empty( $b['bymonthday'] ) ) $bymonthdays = explode( ",", $b['bymonthday'] );
					if( !empty( $b['bymonth'] ) ) $bymonths = explode( ",", $b['bymonth'] );
					
					//expand byday string for WEEKLY freq ie TU,TH,FR
					if( $b['freq']== "WEEKLY" && $bydays ):

						foreach( $bydays as $byday ):
							//get unix time for each DoW with custom function in calendar-lib.php
							$unixBydayStart = getUnixForByday( $b['dtstart'], $byday );
							$unixBydayEnd   = getUnixForByday( $b['dtend']  , $byday );
							$b['dtstart'] 	= date("Y-m-d H:i:s", $unixBydayStart);
							$b['dtend'] 	= date("Y-m-d H:i:s", $unixBydayEnd  );
							//$b['byday'] 	= $byday; not written to html, i use db id to fetch the event data, don't need to amend by here

							//add changed row to output
							$dataB[] = $b;

						endforeach;

					// expand byday string fro MONTHLY freq repeating events ie 2MO,3MO,-1SA
					elseif( $b['freq']== "MONTHLY" && $bydays ):

						foreach( $bydays as $byday ):

							$unixBydayStart = getUnixForBydayMonthly( $b['dtstart'], $byday ); 
							$unixBydayEnd 	= getUnixForBydayMonthly( $b['dtend'],   $byday );
							$b['dtstart'] 	= date("Y-m-d H:i:s", $unixBydayStart); 
							$b['dtend'] 	= date("Y-m-d H:i:s", $unixBydayEnd  );

							//add changed row to output arr, one new row for each comma sep data point in the string
							$dataB[] = $b; 
						endforeach;

					//split out repeating events MONTHLY and bymonthday
					elseif( $b['freq']== "MONTHLY" &&  $bymonthdays ):

						//get the dtstart DoM, nb the SQL date will always be in the same form, ie DoM will always be len 2, but bymonthday cld be len 1
						$startDoM = substr( $b['dtstart'], 8, 2 );
						foreach( $bymonthdays as $bymonthday ):

							//nb the first day in the string (say 09,22,25) will be taken out and put back in, 
							//ie take out 09 put in 09, take out 09 put in 22, take out 09 put in 25
							$bymonthday = str_pad($bymonthday, 2, "0", STR_PAD_LEFT); 
							$b['dtstart'] 	= substr_replace( $b['dtstart'], $bymonthday, 8, 2 );
							$b['dtend'] 	= substr_replace( $b['dtend'], $bymonthday, 8, 2 );
							$dataB[] = $b;
						endforeach;

					//split out repeating events YEARLY bymonth and byday  ie bymonth = 3,6,9,12 byday= 2SA,2SU
					elseif( $b['freq']== "YEARLY" &&  $bymonths && $bydays ):

						//get the dtstart MoY
						$startMoY = substr( $b['dtstart'], 5, 2 );
						//get the dtstart DoM
						$startDoM = substr( $b['dtstart'], 8, 2 );

						foreach( $bymonths as $bymonth ):

							//pad the bymonth data from say 3 to 03
							$bymonth = str_pad($bymonth, 2, "0", STR_PAD_LEFT); 
							//replace dtstart with bymonth (incl orig event)
							$b['dtstart'] = substr_replace( $b['dtstart'], $bymonth, 5, 2 );
							
							foreach($bydays as $byday):

								$unixBydayStart = getUnixForBydayMonthly( $b['dtstart'], $byday ); 
								$unixBydayEnd 	= getUnixForBydayMonthly( $b['dtend'],   $byday );
								$b['dtstart'] 	= date("Y-m-d H:i:s", $unixBydayStart); 
								$b['dtend'] 	= date("Y-m-d H:i:s", $unixBydayEnd  );

								//add changed row to output
								$dataB[] = $b;

							endforeach;

						endforeach;

					//split out repeating events YEARLY bymonth and bymonthday  ie bymonth = 3,6,9,12 bymonthday= 20,27 (20th, 27th)
					elseif( $b['freq']== "YEARLY" &&  $bymonths && $bymonthdays ):

						//get the dtstart MoY, nb no need to pad 2 => 02 or 9 => 09 for DoM or MoY, strtotime() doesn't distinguish
						$startMoY = substr( $b['dtstart'], 5, 2 );
						//get the dtstart DoM
						$startDoM = substr( $b['dtstart'], 8, 2 );

						foreach($bymonths as $bymonth):

							//pad the bymonth data from say 3 to 03
							$bymonth = str_pad($bymonth, 2, "0", STR_PAD_LEFT); 
							//replace dtstart with bymonth (incl orig event)
							$b['dtstart'] = substr_replace( $b['dtstart'], $bymonth, 5, 2 );
							
							foreach( $bymonthdays as $bymonthday ):
								//pad bymonthday from say 3=>03
								$bymonthday = str_pad( $bymonthday, 2, "0", STR_PAD_LEFT ); 
								$b['dtstart'] = substr_replace( $b['dtstart'], $bymonthday, 8, 2 );			
								//add changed row to output
								$dataB[] = $b;
							endforeach;

						endforeach;

					else:
						//if we haven't dealt with a repeating event above, add the current event and go on
						//ie repeating but single events no comma sep values
						$dataB[] = $b;

					endif;
			endwhile;
		endif;
		##########################################
		# 1) TEST if rpt event recurrence is in CALENDAR WINDOW, save all instances in the window 
		##########################################
		foreach($dataB as $repeatEvent):

			//event unix start 
			$eventUnixStart = strtotime( $repeatEvent['dtstart'] ); //used for $a with $q and $eventStartTime
			//event unix end
			//TODO does this properly resolve the issue of UNIX time ending 2037 and my db datetime ending 2100 
			$processor = exec("uname -m");
			if( $processor == 'armv7l' && $repeatEvent['until'] == '2100-12-31' ):
				//we have a 32 bit processor, UNIX last date is 19 Jan 2038
				$repeatEvent['until'] = '2037-12-31';
			endif;
			$eventUnixEnd = strtotime($repeatEvent['until']);
			//extract the event time
			$eventStartTime = date( "H:i:s", $eventUnixStart );

			//reset start if event start is after the start of the window ie window start 1 Feb, event 19 Feb
			if($windowUnixStart < $eventUnixStart)
				$windowUnixStart = $eventUnixStart;

			if($windowUnixEnd > $eventUnixEnd)
				$windowUnixEnd = $eventUnixEnd;


			//define how many minutes and hours the event is
			$eventDuration = strtotime($repeatEvent['dtend']) - $eventUnixStart;

			//get array of exceptions, ie dates in a repeating series which are not events
			//first remove trailing , if found
			$excludedEvents =[];
			if( !empty( $repeatEvent['exdate'] ) ):
				//excluded events are recorded
				$repeatEvent['exdate'] = substr($repeatEvent['exdate'], 0, -1);
				//split into array
				$excludedEvents = explode(",", $repeatEvent['exdate']);
			endif;

			########################
			# daily events
			########################
			//nb ONLY need to do this if interval > 1 , but it is a consistent method and works for all cases, so leave it simple
			if($repeatEvent['freq'] == 'DAILY') {

				$q = $repeatEvent['interval']  * 86400;
				$ptr = $eventUnixStart; //UNIX time for event start
				while( $ptr <= $windowUnixEnd ):
					if( $ptr > $windowUnixStart ):
						//we are in the cal window
						//check if the $ptr is an excluded date,
						$exclude = checkIfExcluded( $excludedEvents, $ptr );  //rtns true or false
						if( !$exclude ):
							//event is not in excluded list
							$repeatEvent['dtstart'] = date("Y-m-d H:i:s", $ptr);
							$repeatEvent['dtend']   = date("Y-m-d H:i:s", $ptr + $eventDuration);
							//copy and add amended event to array
							$dataB[] = $repeatEvent;
						endif;
					endif;

					//add $q to pointer $ptr
					$ptr += $q;

				endwhile;
			}


			########################
			# weekly events
			########################
			if($repeatEvent['freq'] == "WEEKLY"):

				$q = $repeatEvent['interval'] * 7 *  86400; //get weekly interval $q in seconds 
				$ptr = $eventUnixStart; //UNIX time for event start
				while( $ptr <= $windowUnixEnd ):
					if( $ptr > $windowUnixStart ):
						//check if the $ptr is an excluded date,
						$exclude = checkIfExcluded( $excludedEvents, $ptr );  //rtns true or false
						if( !$exclude ):
							//event is not in excluded list
							$repeatEvent['dtstart'] = date("Y-m-d H:i:s", $ptr);
							$repeatEvent['dtend']   = date("Y-m-d H:i:s", $ptr + $eventDuration);
							//copy and add amended event to array
							$dataB[] = $repeatEvent;
						endif;
					endif;
					//add $q to $ptr
					$ptr += $q;

				endwhile;

			endif;


			########################
			# monthly events
			########################
			if( $repeatEvent['freq'] == "MONTHLY" ):

				$ptr = $eventUnixStart; //UNIX time for event start
				while( $ptr <= $windowUnixEnd ):
					if( $ptr > $windowUnixStart ):
						//check if the $ptr is an excluded date,
						$exclude = checkIfExcluded( $excludedEvents, $ptr );  //rtns true or false
						if( !$exclude ):
							//event is not in excluded list
							$repeatEvent['dtstart'] = date("Y-m-d H:i:s", $ptr);
							$repeatEvent['dtend']   = date("Y-m-d H:i:s", $ptr + $eventDuration);
							//copy and add amended event to array
							$dataB[] = $repeatEvent;
						endif;
					endif;

					//use STRTOTIME to advance date pointer
					$ptr = strtotime("+{$repeatEvent['interval']} months", $ptr);

				endwhile;

			endif;

			########################
			# yearly events
			########################
			if( $repeatEvent['freq'] == "YEARLY" ):

				$q = $repeatEvent['interval'] * 365.25 * 86400; //account for leap years
				$ptr = $eventUnixStart; //UNIX time for event start
				while( $ptr <= $windowUnixEnd ):
					if( $ptr > $windowUnixStart ):
						//check if the $ptr is an excluded date,
						$exclude = checkIfExcluded( $excludedEvents, $ptr );  //rtns true or false
						if( !$exclude ):
							//event is not in excluded list
							$repeatEvent['dtstart'] = date("Y-m-d H:i:s", $ptr);
							$repeatEvent['dtend']   = date("Y-m-d H:i:s", $ptr + $eventDuration);
							//copy and add amended event to array
							$dataB[] = $repeatEvent;
						endif;
					endif;
					//add $q to $ptr
					$ptr += $q;

				endwhile;

			endif;

		endforeach;

		#########################
		# ADD repeating and non repeating event arrays together, and sort them by day and time
		############################
		//merge arrays
		$data = array_merge($dataA,$dataB);

		//sort by start date and time
		usort($data, function($a1, $a2) {
		   $v1 = strtotime($a1['dtstart']);
		   $v2 = strtotime($a2['dtstart']);
		   return $v1 - $v2; // $v2 - $v1 to reverse direction
		});

		if( !$data ):
			$json ="{\"errors\":\"cannot fetch events\"}";				
		else:
			$jsonData = json_encode( $data );
			$json ="{\"data\":$jsonData,\"errors\":\"none\"}";
		endif;
		break;
	case "get-events-by-calendar":
		//is this the same as get all events, but filtered for 1 calendar?
		//use groupQuery ?? in session 
		//HANDLE REPEATING EVENTS
		$sql = "SELECT * FROM `events` 
		WHERE `calendarID`=? 
		AND `startdt` BETWEEN ? AND ?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iss", $_SESSION['calendarID'], $_REQUEST['startdt'], $_REQUEST['enddt'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$json ="{\"errors\":\"cannot fetch calendars\"}";				
		else:
			$json = parseData( $result );
		endif;
		break;
	case "get-event-by-id":
		$sql = "SELECT * FROM `events` WHERE `eventID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_SESSION['eventID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$json = jsonDbError();
		else:
			$json = parseData( $result );
		endif;
		break;
	case "add-event":
		//turn off auto commit
		mysqli_autocommit( $connection, false );

		//if no device id found add one, Android app will add device id, browser will not
		if( empty( $_REQUEST['deviceID'] ) ):
			$_REQUEST['deviceID'] = NULL;
		endif;

		//remember all day...
		if( $_REQUEST['isAllday'] == 'true' ): //a str
			$_REQUEST['isAllday'] = 1;
		else:
			$_REQUEST['isAllday'] = 0;
		endif;
		//personID is an empty str if not set
		if( $_REQUEST['personID'] == "" ) $_REQUEST['personID'] = NULL;

		//separate event from repeating data
		$sql = "INSERT INTO `events` (`deviceID`,`calendarID`,`personID`,`isAllday`,`dtstart`,`dtend`,`tags`,
		`url`,`title`,
		`class`,`status`,`description` ) 
		VALUES (?,?,?,?,?,?,?,?,?,?,?,?)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iiiissssssss", 
		$_REQUEST['deviceID'],$_REQUEST['calendarID'], $_REQUEST['personID'],
		$_REQUEST['isAllday'], $_REQUEST['dtstart'],$_REQUEST['dtend'],
		$_REQUEST['tags'],$_REQUEST['url'],$_REQUEST['title'],$_REQUEST['class'],$_REQUEST['status'],
		$_REQUEST['description'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
			//$json ="{\"errors\":\"cannot add event\"}";
			break;
		else:
			//get insert id
			$insertID = mysqli_insert_id($connection);
		endif;
		//if repeating data, add it
		if( $_REQUEST['freq'] != "NONE" ):
			//validate count, interval etc

			//calc until date
			$until = calcUntilDate( $_POST['dtstart'], $_POST['count'], $_POST['freq'], $_POST['interval'] );


			//create sql
			//prepare
			//execute
			//if ok commit and exit
			//else rollback and issue err

		endif;
		//if all ok, commit and send back the id
		mysqli_autocommit( $connection, true );
		$json = "{\"errors\":\"none\",\"insertID\":$insertID }";
		break;
	case 'add-exdate':	
		//write sql string nb using CONCATENATE TO add the exDate as a string of csv 2019-08-04,2019-08-24 etc THIS IS UNLIKELY TO BE USED
		$sql = "UPDATE `exdates` 
		SET `exDate`= CONCAT(`exDate`, ',{$_POST['exDate']}') 
		WHERE `id`='{$_POST['id']}'";
		$query = mysqli_query( $connection, $sql );
		if( $query ):
			$errors = "I could not add ex date";
		endif;
		break;
	case 'remove-exdate':	
		//write sql string nb using CONCATENATE TO add the exDate as a string of csv 2019-08-04,2019-08-24 etc THIS IS UNLIKELY TO BE USED
		$sql = "UPDATE `exdates` 
		SET `exDate`= CONCAT(`exDate`, ',{$_POST['exDate']}') WHERE `id`='{$_POST['id']}'";
		$query = mysqli_query( $connection, $sql );
		if( $query ):
			$errors = "I could not add ex date";
		endif;
		break;
	case "update-event":
		//TODO handle exdate, needs to be a comma sep str  2019-08-04,2019-08-24 etc this may be done client side or here
		$sql = "UPDATE `events` SET `calendarID`=?,`personID`=?,`dtstart`=?,`dtend`=?,`freq`=?,`byday`=?,`bymonth`=?,`bymonthday`=?,`interval`=?,
		`count`=?,`until`=?,`exdate`=?,`tags`=?,`title`=?,`action`=?,`class`=?,`status`=?,`description`=?,`url`=?,`location`=?,`geo`=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iisssssssssssssssssss", $_REQUEST['calendarID'],$_REQUEST['personID'],$_REQUEST['dtstart'],$_REQUEST['dtend'],
		$_REQUEST['freq'], $_REQUEST['byday'],$_REQUEST['bymonth'],$_REQUEST['bymonthday'],$_REQUEST['interval'],$_REQUEST['count'],$_REQUEST['until'],
		$_REQUEST['exdate'], $_REQUEST['tags'],$_REQUEST['title'],$_REQUEST['action'],$_REQUEST['class'],$_REQUEST['status'],$_REQUEST['description'],
		$_REQUEST['url'],$_REQUEST['location'],$_REQUEST['geo'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot update the calendar\"}";				
		endif;
		break;
	case "delete-event":
		$sql = "DELETE FROM `events` WHERE eventID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['eventID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot delete event\"}";
		endif;
		break;
//log
	case "get-log-content":
		if( ( $content = file_get_contents($LOG) ) == false ):
			$json = "{ \"errors\": \"none\" }";
		else:
			$cleanContent = urlencode($content);
			$json = "{ \"errors\": \"none\", \"data\": \"$cleanContent\" }"; //nb no need to url encode, its POST data
		endif;
		break;
//default
	default:
		//serialse whatever was sent
		$data = json_encode( $_REQUEST );
		$json = "{ \"echo\": $data }";				
endswitch;

//close the statment
if( $stmt ) 	mysqli_stmt_close( $stmt );
//close the connection
mysqli_close( $connection );

//return the result
echo $json;
