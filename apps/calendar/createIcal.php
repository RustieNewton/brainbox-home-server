<?php
/*
	input
		lines of text representing calender events in the form
			to generate a school calendar in csv and ics form

			4 September 2019 	Autumn term starts
			18 October 2019 	Autumn half term starts
			25 October 2019 	Autumn term restarts
			20 December 2019	Christmas vacation starts

			7 January 2020 		Easter terms starts
			17 February 2020 	Easter half term starts
			25 February 2020 	Easter term restarts
			24 April 2020 		Good Friday Holiday
			27 April 2020 		Easter Monday holiday
			16 April 2020 		Easter vacation starts

			7 May 2020 		Summer term starts
			9 June 2020 		Summer half term vacation starts
			16 June 2020 		Summer terms restarts
			15 July 2020 		Summer vacation starts

	output 
		ical formatted data file with .ics extension 
		BEGIN:VCALENDAR 
		VERSION:2.0 
		PRODID:-//hacksw/handcal//NONSGML v1.0//EN 
		CALSCALE:GREGORIAN 

		#event A
		BEGIN:VEVENT 
		DESCRIPTION:4 September 2019 Autumn term starts 
		DTSTART:20190904T000000Z 
		DTEND:20190904T000000Z 
		DTSTAMP:blah 
		UID:blah
		END:VEVENT 

		#event B
		BEGIN:VEVENT 
		DESCRIPTION:20 Dec 2019 Autumn term ends 
		DTSTART:20190904T000000Z 
		DTEND:20190904T000000Z 
		DTSTAMP:blah 
		UID:$uid
		END:VEVENT 

		END:VCALENDAR

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";


if($_SERVER['REQUEST_METHOD'] == 'POST'):

	//incl cal lib
	include $_SERVER['DOCUMENT_ROOT'] . "/lib/php/NLPFunctions.php";
	include $_SERVER['DOCUMENT_ROOT'] . "/lib/php/datetimeFunctions.php"; //##  convert SQL datetime format to iCal SQLtoICAL($date) 

	$data = $_POST['calendarText'];
	//validate file name, this will not be nec, as I've added required attrib to field
	( empty( $_POST['calendarName'] ) ) ? 
		$calName = "calendar":
		$calName = str_replace(" ", "_", $_POST['calendarName'] );
	
	//parse lines
	$lines = explode("\r\n", $data ); 
	
	//container for cal text file
	$icalFile = "";
	//var for the loop
	$ics 		= "";
	$description 	= "";
	$dtStart 	= "";
	$dtEnd 		= "";

	//start the file
	$icalFile .= "BEGIN:VCALENDAR" . PHP_EOL;
	$icalFile .= "VERSION:2.0" . PHP_EOL;
	$icalFile .= "PRODID:-//~Datakey/Brainbox v0.1//NONSGML//EN" . PHP_EOL;
	$icalFile .= "CALSCALE:GREGORIAN" . PHP_EOL;
 
	//loop the array of lines, parsing as we go
	foreach( $lines as $line ) {

		//skip if no data
		if($line=='') continue;

		//start the event
		$icalFile .= "BEGIN:VEVENT\n";

		//extract date
		$dateStringFound = getObjFromDateStr( $line ); //rtns the date obj or false
		if( $dateStringFound ) {
			$dtStart = date_format( $dateStringFound, "Ymd\T000000\Z" ); //  /T to escape, \Z same reason
			$dtEnd   = date_format( $dateStringFound, "Ymd\T235900\Z" ); 

		} 
		//tidy summary string, remove tabs and double spaces
		$line = preg_replace("/\t/", "", $line );
		$line = trim( $line );
		//remove date string
		$icalFile .= "SUMMARY:$line" . PHP_EOL;
		$icalFile .= "DTSTART:$dtStart" . PHP_EOL;
		$icalFile .= "DTEND:$dtEnd" . PHP_EOL;

		//close the event
		$nowObj = date_create(); //new date obj for curr time
		$dtstamp = date_format( $nowObj, "Ymd\THis\Z");  //TODO cope with local timezone
		$host = $_SESSION['userDefaults']['Email'];
		$uid = md5(uniqid(mt_rand(), true)) ."-" . $dtstamp . "@" . $host;
		$icalFile .= "DTSTAMP:$dtstamp" . PHP_EOL; 
		$icalFile .= "UID:$uid" . PHP_EOL;
		$icalFile .= "END:VEVENT" . PHP_EOL;

	}

	//close the file
	$icalFile .= "END:VCALENDAR";
	
	// do not cache the file
	header('Pragma: no-cache');
	header('Expires: 0');	
	//set MIME type in content-type header
	header("Content-type: text/calendar; charset=utf-8");
	header("Content-Disposition: attachment; filename=$calName.ics");
	echo $icalFile;
	exit;

endif;

//incl here to avoid being incl in the returned cal file
include $_SERVER['DOCUMENT_ROOT'] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section >
	<div class="titleHeader">
		<i class="fa fa-calendar-plus-o"></i> Create a calendar data file
	</div>
	<div class="subTitleHeader">
		<a href="landing.php" >Go back</a>
	</div>
	<main>
	<h3>Enter your date and event</h3>
	<ol>
		<li>one line per event</li>
		<li>just one date + description</li>
		<li>date can be 4/10/19 or 4 Oct `19 or 4 October 2019</li>
		<li>you may leave empty lines between events</li>
		<li>see example below</li>
	</ol>
	<button onclick="document.querySelector('#textarea').textContent=''" >Clear example</button>

	<form method=POST action="" >
	<textarea name="calendarText" id="textarea" style="width:100%;" rows=15>
	4 Sept `19 	Autumn term starts
	18 Oct '19 	Autumn half term starts
	25-10-2019 	Autumn term restarts
	20/12/2019	Christmas vacation starts

	7 Jan 2020 		Easter terms starts
	Feb 17, 2020 		Easter half term starts
	25 February 2020 	Easter term restarts
	24 April 2020 		Good Friday Holiday
	27 April 2020 		Easter Monday holiday
	16 April 2020 		Easter vacation starts

	30 Apr `20	Summer term starts
	21 May 2020	Summer half terms starts
	28 May '20	Summer term restarts
	13 July 2020	Summer vacation starts
	</textarea>

	<p><input name=calendarName value="" placeholder="give your calendar a name" required /></p>
	<p><button type=submit >Submit your calendar</button></p>
	</form>
	</main>

</section>

<script src="calendars.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>