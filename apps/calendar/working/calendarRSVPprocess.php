<?php
//a script to process data input from remote request from 3P client (Bob) accepting an invitation sent from Alice by email.
//Bob sends back calendar name [type] (he doesn't see it, input from alice), her description, Bob's comments, her geolocation, and start and end times, a fixed repeat rule (once), fixed private flag ('false'),fixed allDay flag ('false') 
// need to send geolocation data too


if($_SERVER['REQUEST_METHOD'] == "POST") {
/*$connection = mysqli_connect($servername, $u, $p);
	if (mysqli_connect_errno()) {
	 printf("Connect failed: %s\n", mysqli_connect_error());
   	 exit();
	}
*/

//sanitize UI
foreach($_POST as &$element) {
	$element = str_replace("'","''", $element);
}

$description = preg_replace("/[\"%()@$!&?_:.#\/]/", "", $_POST['description']); 
//$_POST['comment'] = preg_replace("/[\"%()@$!&?_:.#\/]/", "", $_POST['comment']); //no single quotes, as they are escaped above
$geoLocation = preg_replace("/[\"%()@$!_:\/]/", "", $_POST['geoLocation']); //no single quotes, as they are escaped above

//process the datestring dateSelected hh:ii/dd/mm/yyyy
$event = $_POST['selectedTime'];
  $hh = substr($event,0,2); //start at 0, read for 5 char hh:ii
  $ii = substr($event,3,2); 
  $dd = substr($event,6,2);
  $mm = substr($event,9,2);
  $yy = substr($event,12,4);
$startTime = mktime($hh, $ii, 00, $mm, $dd, $yy);
$startTime = date("Y-m-d H:i:s", $startTime);
//get date into google cal format YYYYMMDDTHHMM00Z/YYYYMMDDTHHMM00Z
$googleDate  = $yy . $mm . $dd . 'T' . $hh . $ii . '00Z/';
$hh = $hh+1;
$endTime   = mktime($hh, $ii, 00, $mm, $dd, $yy); //add 1 hr
$googleDate .= $yy . $mm . $dd . $hh . $ii . '00Z';
$endTime   = date("Y-m-d H:i:s", $endTime);

//prepare the query WHICH CALEDNAR ??? type=alicesCalendar 
$sql = " INSERT INTO `calendar`.`calendar` 
(description,private,startTime,endTime,allDay,repeatRule,geoLocation,addresseeID) 
VALUES ( '{$_POST['description']}', 'FALSE', '$startTime','$endTime','FALSE','once','{$_POST['geoLocation']}','{$_POST['addresseeID']}' ) 
"; 
######################################################################
//$result = mysqli_query($connection, $sql);
//if(!$result) {
//	die('<h1>Could not add date to the calendar:</h1>' .mysqli_error($connection));
//}

// Free result set from select query
//mysqli_close($connection);

// send Alice a notification by IM, in her nav bar
//OS OS OS

//write a thank you with href embedded and file download from temp,  BOB WITH GOOGLE CAL FORMATTED HREF AND ICAL FILE
/*nb no styling is avail unless I send a token in the email to bob which matches, and allows access the page

*/
//prepare an iCal file to download


//[ref is https://blog.hubspot.com/marketing/google-calendar-invites-in-email-marketing

// get descr into google format 
//what+it+is+all+about%0A-some+more+details%0A%0Afinal+line  (use %0A for line break, 2 for break then empty line)
$description = str_replace("\n\r","%0A", $_POST['description']);
$description = str_replace(" ","+", $_POST['description']);
if($_POST['geoLocation'] == "") { $geoLocation = ""; } else { $geoLocation = "&location=" . $_POST['geoLocation'];}
$googleCalRef = "https://www.google.com/calendar/render?action=TEMPLATE&text=$description&dates=$googleDate&details=$description$geoLocation&sf=true&output=xml";
echo "
<div>Thank you. The event is confirmed with your counterparty.</div>
<div>Click <a href=\"$googleCalRef\" target=\"blank\">here</a> to add to your Google calendar</div>
<div>Click <a href=\"/tmp/$iCalRef\" download >here</a> to add to your Outlook calendar</div>
";
echo "DEBUGG  output<br>query was $sql <br> hr is $hh min is $ii,  google cal is $googleCalRef <br>";

} //end if post data received
else {
	echo "you've come here by mistake. Thank you.";
} //end else
?>
