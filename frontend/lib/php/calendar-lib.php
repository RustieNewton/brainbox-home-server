<?php
function calcUntilDate( $start, $count, $freq, $interval ) {

	//we are here because until is empty, must be calc
	// if count is ALSO 0 the user is specifying END NEVER, by implication
	if($count == 0 || strtolower( $count ) == 'null' ) return "2100-12-31"; 
	//TODO this could be in config ini file, as it it used in the db and might change

	switch( $_POST['freq'] ):

		case "DAILY":
			$p = ( $count  ) * $interval;
			$t = strtotime($start) + ( $p * 86400 );
		break;
		case "WEEKLY":
			$p = ( $count  ) * $interval;
			$t = strtotime($start) + ( $p * 7 * 86400 );
		break;
		case "MONTHLY":
			$t = ( $count )  * $interval;
			return date("Y-m-d H:i:s", strtotime("+$t months") );
		break;
		case "YEARLY":
			$p = ( $count  ) * $interval;
			$t = strtotime( $start ) + ( $p * 365.25 * 86400 );
		break;
	endswitch;

	return  date("Y-m-d H:i:s", $t );

}


## parse an iCal RRULE repeat rule
function parseRepeatRule($ruleString) {

	if(substr($ruleString,0,6) !='RRULE:') return false;

	$ruleString = str_replace('RRULE:','',$ruleString);
	$ruleString = explode(";",$ruleString);
	$repeatRules = array();
	foreach($ruleString as $rule) {
		$bits = explode("=",$rule); //key = $bits[0], val=$bits[1]
		$repeatRules[$bits[0]] = $bits[1];
	/*
		if($bits[0] == 'FREQ') 		$repeatRules[$bits[0]] = $bits[1];
		if($bits[0] == 'BYDAY') 	$repeatRules['BYDAY'] = $bits[1];
		if($bits[0] == 'BYMONTH') 	$repeatRules['BYMONTH'] = $bits[1];
		if($bits[0] == 'BYMONTHDAY') 	$repeatRules['BYMONTHDAY'] = $bits[1];
		if($bits[0] == 'BYYEARDAY') 	$repeatRules['BYYEARDAY'] = $bits[1];
		if($bits[0] == 'BYWEEKNO') 	$repeatRules['BYWEEKNO'] = $bits[1];
		if($bits[0] == 'BYSETPOS') 	$repeatRules['BYSETPOS'] = $bits[1];
		if($bits[0] == 'INTERVAL') 	$repeatRules['INTERVAL'] = $bits[1];
		if($bits[0] == 'COUNT') 	$repeatRules['COUNT'] = $bits[1];
		if($bits[0] == 'UNTIL') 	$repeatRules['UNTIL'] = $bits[1];
		if($bits[0] == 'EXDATE') 	$repeatRules['EXDATE'] = $bits[1];
	*/
	}
	return $repeatRules;
}

##############################
function checkIfExcluded( $excludedEvents, $unixDateToCheck ) {

	if( empty( $excludedEvents ) ) return false;

	foreach( $excludedEvents as $excludedEvent ):
		if( strtotime( $excludedEvent ) == $unixDateToCheck ):
			return true;
		endif;
	endforeach;

	return false;
}
###########################################

//generate UNIX time for weekly events where there is more than 1 day ie BYDAY = TU,TH
//arg
	//startDTG  formatted date string
	//byday     formatted iCal weekday MO/TU/WE ...
function getUnixForByday( $startDTG, $byday ) {

	//get unix time for event start
	$start = strtotime( $startDTG );

	//get Mon in unix of the week
	$dayNum = date("N", $start); 	// 1 (for Monday) through 7 (for Sunday)
	$mon = $start - ($dayNum -1) * 86400;

	$n="";
	switch($byday):
		case "MO":
			$n = 0;
		break;
		case "TU":
			$n = 1;
		break;
		case "WE":
			$n = 2;
		break;
		case "TH":
			$n = 3;
		break;
		case "FR":
			$n = 4;
		break;
		case "SA":
			$n = 5;
		break;
		case "SU":
			$n = 6;
			break;
	endswitch;

	$unixForByday = $mon + ( $n * 86400 ); 

	return $unixForByday;

}

/*
	calc a UNIX start DTG for a monthly event with multiple bydays 
	we use strtotime 'first/second [weekday] of [month] to get first MO or TU  then calc the 2nd MO by adding seconds
	it will handle 'last but one week of [monthname]' ie -2 but the calendar UI doesn't allow for the input to db, so it won't be parsed (yet)
	args
		repeating event startDTG  formatted date string 
		byday string such as 2MO ... 3TU ... -1FR .... -2SA  	
	returns UNIX int for revised startDTG
*/
function getUnixForBydayMonthly( $startDTG, $byday ) {

	//get unix time for event start
	$start = strtotime( $startDTG );

	$unix = "";
	$unixL = "";
	$weekNo = "";
	$weekDay = "";
	//get start date string
	$month = date("F", $start ); //F=> January-Dececember  M => Jan-Dec strtotime() needs month name not number
	$year = date("Y",  $start ); //YYYY
	$hr = date("H", $start ); //00-23  23 hr notation with leading zeros 
	$mn = date("i", $start ); //00-59  minutes with leading zeros, there is no format without leading zeros


	//isolate week number from -1SA or 2MO
	if(preg_match("/-\d/", $byday, $match)) {
		//we found a negative number
		$weekNo = $match[0];
		//get weekday   rtns MO,TU ...
		$weekDay = substr($byday, 2, 2);
	} 
	else {
		//get the number ie 1 or 2
		$weekNo  = substr($byday, 0, 1);
		//get weekday   rtns MO,TU ...
		$weekDay = substr($byday, 1, 2);
	}

	//calc midnight on first and last weekday of relevant weekday
	switch($weekDay) {
		case "MO":
			$unix = strtotime("first Monday of $month $year");
			$unixL = strtotime("last Monday of $month $year");
		break;
		case "TU":
			$unix = strtotime("first Tuesday of $month $year");
			$unixL = strtotime("last Tuesday of $month $year");
		break;
		case "WE":
		  $unix = strtotime("first Wednesday of $month $year");
		  $unixL = strtotime("last Wednesday of $month $year");
		break;
		case "TH":
			$unix = strtotime("first Thursday of $month $year");
			$unixL = strtotime("last Thursday of $month $year");
		break;
		case "FR":
			$unix = strtotime("first Friday of $month $year");
			$unixL = strtotime("last Friday of $month $year");
		break;
		case "SA":
			$unix = strtotime("first Saturday of $month $year");
			$unixL = strtotime("last Saturday of $month $year");
		break;
		case "SU":
			$unix = strtotime("first Sunday of $month $year");
			$unixL = strtotime("last Sunday of $month $year");
		break;
	}

	//calc midnight of actual weekday required eg 2nd MO
	//nb if num = 1 we don't change anything, it is the first, already calc
	switch($weekNo) {
		case "2":
		$unix = $unix + (1 * 7 * 86400);
		break;
		case "3":
		$unix = $unix + (2 * 7 * 86400);
		break;
		case "4":
		$unix = $unix + (3 * 7 * 86400);
		break;
		case "5":
		$unix = $unix + (4 * 7 * 86400);
		break;
		//last day
		case "-1":
		$unix = $unixL;
		break;
		case "-2":
		$unix = $unixL - (1 * 7 * 86400);
		break;
	}

	//add the time of day to midnight
	$unix += $hr * 3600; //sec
	$unix += $mn * 60;   //sec  leading zeros in $mn a not a problem, PHP conv str to int for us 

	//the start time in UNIX 
	return $unix;
}


?>
