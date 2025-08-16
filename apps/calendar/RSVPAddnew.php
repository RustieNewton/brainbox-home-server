<?php
/*
	TODO  SHOW BUSY TIMES IN CALENDAR MODAL  ..... WITH AJAX ?? 

	js reads Alice's calendar and collect busy times using AJAX 
	javascript sets class=busy for each datetime 1 hr she is busy

	the receiving php script parses out the list of dates, converts them to [what?] inserts them into an email
	produces an email RSVP to Bob and sends the email
	prints thank you to alice

	EMAIL TO BOB
	the email in html format gives Bob the dates selected by alice in a list, each has a hyperlink to her server,
	the hyperlink calls calendar3Pprocess.php which will update Alice's calendar with the date Bob selected, 
	an email is sent back to Bob with an ics file and a google calendar link to update his calendar.


	compare this to the ridiculous steps to include an ics in an email here
	https://knowledge.hubspot.com/articles/KCS_Article/Email/How-do-I-insert-a-Calendar-Invite-into-an-Email

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";


if($_SERVER['REQUEST_METHOD'] == 'POST'):
	//get private=TRUE, repeatRule=once, allDay=FALSE, selectedDates, description (event), addressee(email),message=[UI], geoLocation=[ui postcode or lat long]

	$domain = "newton.house"; // this is in config $FQDN or sim
	$htmlContent = "<p>{$_POST['message']} </p>"; //alice's message to bob

	//need to loop through the selectedDates, create a printable date display and write the button
	$times = explode(",", $_POST['selectedDates']);
	//result is in form hh:ii/dd/mm/yyyy
	// MAY BE AS WELL TO JUST SPLIT THE STRING HH:II FROM DD/MM/YYYY

	foreach($times as $event) {

	  $time = substr($event,0,5);
	  $date = substr($event,7,10);
	  $printableDate = "$time $date";
	  $startTime = "";
	  $endTime = "";

	$htmlContent .= "
	<p>Date and time: $printableDate</p>
	<p>
	<form action=\"https://$domain/calendar3Pprocess.php\" method=\"POST\">
	<input type=\"hidden\" name=\"description\" value=\"{$_POST['description']}\"  /> 
	<input type=\"hidden\" name=\"private\" value=\"{$_POST['private']}\"  /> 
	<input type=\"hidden\" name=\"selectedTime\" value=\"$event\"  /> 
	<input type=\"hidden\" name=\"allDay\" value=\"{$_POST['allDay']}\"  /> 
	<input type=\"hidden\" name=\"repeatRule\" value=\"{$_POST['repeatRule']}\"  /> 
	<input type=\"hidden\" name=\"addresseeID\" value=\"{$_POST['addressee']}\"  />
	<button type=\"submit\" >Accept</button>
	</form>
	</p>
	<p>&nbsp</p>";

	} //end foreach loop 

	$to      = $_POST['addressee'];
	$subject = $_POST['description'];

	// what are the headers ??
	// mime type = html, cc, bcc, etc who from
	$headers = "";
	echo $htmlContent;

	//http://php.net/manual/en/function.mail.php
	//mail($to,$subject,$message,$headers);

	echo "
	<div class=\"w3-container w3-center w3-padding-32\">
	<p>RSVP sent to {$_POST['addressee']}</p>
	<p><a href=\"/calendarList.php\" >Calendar</a></p>
	<p><a href=\"/calendarInvite.php\" >Again?</a></p>
	</div>
	";
	exit;
endif;

//get datalist of emails
$emailList = ""; //TODO this doesn't work ,,, getEmailAddresses();

?>

<div class="titleHeader">
	New meetup request
</div>
<div class="return-header">
	<a href="/calendarLanding.php" >Return to calendar overview</a>
</div>
<div class="inputForm">

	<form id="calendarInvite" action="<?= $_SERVER['PHP_SELF']?>" method="POST" >
	  <input  type="hidden" name="private" value="PRIVATE" />
	  <input  type="hidden" name="repeatRule" value="once" />
	 <input  type="hidden" name="selectedDates" id="selectedDates" value="" />

	<div>
		<legend>What event are you inviting them to?</legend> 
		  <input type="text" name="subject" class="w3-input" placeholder="max 150 characters" required />
	</div>

	<div>
		<legend >Who are you inviting?</legend>
		<input type="email" class="w3-select" name="addresseeID" list="foundAddresses" onkeyup="getAddressData(this.value,'email');"  
			value="" placeholder="type contact name" required />
	</div>

	<div>
		<legend>  Select a date then click + </legend> 
		  <input type="date" id="dateSelected" value="" /> <i class="fa fa-plus-circle" onclick="openCalendar()" ></i>  
	</div>

	<div>
		<legend>Write them a message:</legend> 
		  <input  type="text" name="message" class="w3-input" placeholder="Dear Bob, can we meet? "  required />
	</div>

	<div>
		<legend>  Where will you meet?
		<div><a href="<?= $postcodeLookup ?>" target="_blank"><i class="fa fa-plus-circle" ></i></a></div>
		</legend>
		<input type="text" class="w3-select" name="geoLocation" value="<?="$serverLocation, $serverPostcode, $serverLatLong";?>"/>
	</div>

	<div>
		<button  type="submit" class="inputBtn">+</button>
	</div>
	</form>

</div>
<div id="addressDatalist" ></div>

<!-- modal to select dates here -->
<div id="ID01" class="modal-container">
  <div class="search-list-modal-content" >

      
<div class="calendarRow" style=background:blue >
  <div class="w3-left"  onclick="move(-14)"><i class="fa fa-caret-left  fa-2x "></i></div> 
  <div class="w3-right" onclick="move(+1)" ><i class="fa fa-caret-right fa-2x "></i></div>
</div>

<div class="calendarRow">
	<div class="calHeader  ">Mon</div>
	<div class="calHeader ">Tue</div>
	<div class="calHeader ">Wed</div>
	<div class="calHeader  ">Thu</div>
	<div class="calHeader  ">Fri</div>
	<div class="calHeader weekend">Sat</div>
	<div class="calHeader weekend ">Sun</div>
</div>

<div class="calendarRow">
	<!-- dates pop by js -->
	<div id="mon" class="calHeader "></div>
	<div id="tue" class="calHeader"></div>
	<div id="wed" class="calHeader  "></div>
	<div id="thu" class="calHeader  "></div>
	<div id="fri" class="calHeader  "></div>
	<div id="sat" class="calHeader weekend"></div>
	<div id="sun" class="calHeader weekend "></div>
</div>

<div class=calendarRow >
	<div id="col1" class="unselected time" onclick="changeClass(this);">08:00</div>
	<div id="col2" class="unselected time" onclick="changeClass(this);">08:00</div>
	<div id="col3" class="unselected time" onclick="changeClass(this);">08:00</div>
	<div id="col4" class="unselected time" onclick="changeClass(this);">08:00</div>
	<div id="col5" class="unselected time" onclick="changeClass(this);">08:00</div>
	<div id="col6" class="unselected time w3-grey" onclick="changeClass(this);">08:00</div>
	<div id="col7" class="unselected time w3-grey" onclick="changeClass(this);">08:00</div>
</div>

<div class=calendarRow >
	<div id="col1" class="unselected time" onclick="changeClass(this);">09:00</div>
	<div id="col2" class="unselected time" onclick="changeClass(this);">09:00</div>
	<div id="col3" class="unselected time" onclick="changeClass(this);">09:00</div>
	<div id="col4" class="unselected time" onclick="changeClass(this);">09:00</div>
	<div id="col5" class="unselected time" onclick="changeClass(this);">09:00</div>
	<div id="col6" class="unselected time w3-grey" onclick="changeClass(this);">09:00</div>
	<div id="col7" class="unselected time w3-grey" onclick="changeClass(this);">09:00</div>
</div>
<div class=calendarRow >
	<div id="col1" class="unselected time" onclick="changeClass(this);">10:00</div>
	<div id="col2" class="unselected time" onclick="changeClass(this);">10:00</div>
	<div id="col3" class="unselected time" onclick="changeClass(this);">10:00</div>
	<div id="col4" class="unselected time" onclick="changeClass(this);">10:00</div>
	<div id="col5" class="unselected time" onclick="changeClass(this);">10:00</div>
	<div id="col6" class="unselected time weekend" onclick="changeClass(this);">10:00</div>
	<div id="col7" class="unselected time weekend" onclick="changeClass(this);">10:00</div>
</div>
<div class=calendarRow >
	<div id="col1" class="unselected time" onclick="changeClass(this);">11:00</div>
	<div id="col2" class="unselected time" onclick="changeClass(this);">11:00</div>
	<div id="col3" class="unselected time" onclick="changeClass(this);">11:00</div>
	<div id="col4" class="unselected time" onclick="changeClass(this);">11:00</div>
	<div id="col5" class="unselected time" onclick="changeClass(this);">11:00</div>
	<div id="col6" class="unselected time weekend" onclick="changeClass(this);">11:00</div>
	<div id="col7" class="unselected time weekend" onclick="changeClass(this);">11:00</div>
</div>
<div class=calendarRow >
	<div id="col1" class="unselected time" onclick="changeClass(this);">12:00</div>
	<div id="col2" class="unselected time" onclick="changeClass(this);">12:00</div>
	<div id="col3" class="unselected time" onclick="changeClass(this);">12:00</div>
	<div id="col4" class="unselected time" onclick="changeClass(this);">12:00</div>
	<div id="col5" class="unselected time" onclick="changeClass(this);">12:00</div>
	<div id="col6" class="unselected time w3-grey" onclick="changeClass(this);">12:00</div>
	<div id="col7" class="unselected time w3-grey" onclick="changeClass(this);">12:00</div>
</div>
<div class=calendarRow >
	<div id="col1" class="unselected time" onclick="changeClass(this);">13:00</div>
	<div id="col2" class="unselected time" onclick="changeClass(this);">13:00</div>
	<div id="col3" class="unselected time" onclick="changeClass(this);">13:00</div>
	<div id="col4" class="unselected time" onclick="changeClass(this);">13:00</div>
	<div id="col5" class="unselected time" onclick="changeClass(this);">13:00</div>
	<div id="col6" class="unselected time w3-grey" onclick="changeClass(this);">13:00</div>
	<div id="col7" class="unselected time w3-grey" onclick="changeClass(this);">13:00</div>
</div>
<div class=calendarRow >
	<div id="col1" class="unselected time" onclick="changeClass(this);">14:00</div>
	<div id="col2" class="unselected time" onclick="changeClass(this);">14:00</div>
	<div id="col3" class="unselected time" onclick="changeClass(this);">14:00</div>
	<div id="col4" class="unselected time" onclick="changeClass(this);">14:00</div>
	<div id="col5" class="unselected time" onclick="changeClass(this);">14:00</div>
	<div id="col6" class="unselected time w3-grey" onclick="changeClass(this);">14:00</div>
	<div id="col7" class="unselected time w3-grey" onclick="changeClass(this);">14:00</div>
</div>
<div class=calendarRow >
	<div id="col1" class="unselected time" onclick="changeClass(this);">15:00</div>
	<div id="col2" class="unselected time" onclick="changeClass(this);">15:00</div>
	<div id="col3" class="unselected time" onclick="changeClass(this);">15:00</div>
	<div id="col4" class="unselected time" onclick="changeClass(this);">15:00</div>
	<div id="col5" class="unselected time" onclick="changeClass(this);">15:00</div>
	<div id="col6" class="unselected time w3-grey" onclick="changeClass(this);">15:00</div>
	<div id="col7" class="unselected time w3-grey" onclick="changeClass(this);">15:00</div>
</div>
<div class=calendarRow >
	<div id="col1" class="unselected time" onclick="changeClass(this);">16:00</div>
	<div id="col2" class="unselected time" onclick="changeClass(this);">16:00</div>
	<div id="col3" class="unselected time" onclick="changeClass(this);">16:00</div>
	<div id="col4" class="unselected time" onclick="changeClass(this);">16:00</div>
	<div id="col5" class="unselected time" onclick="changeClass(this);">16:00</div>
	<div id="col6" class="unselected time w3-grey" onclick="changeClass(this);">16:00</div>
	<div id="col7" class="unselected time w3-grey" onclick="changeClass(this);">16:00</div>
</div>
<div class=calendarRow >
	<div id="col1" class="unselected time" onclick="changeClass(this);">17:00</div>
	<div id="col2" class="unselected time" onclick="changeClass(this);">17:00</div>
	<div id="col3" class="unselected time" onclick="changeClass(this);">17:00</div>
	<div id="col4" class="unselected time" onclick="changeClass(this);">17:00</div>
	<div id="col5" class="unselected time" onclick="changeClass(this);">17:00</div>
	<div id="col6" class="unselected time w3-grey" onclick="changeClass(this);">17:00</div>
	<div id="col7" class="unselected time w3-grey" onclick="changeClass(this);">17:00</div>
</div>
<div class=calendarRow >
	<div id="col1" class="unselected time" onclick="changeClass(this);">18:00</div>
	<div id="col2" class="unselected time" onclick="changeClass(this);">18:00</div>
	<div id="col3" class="unselected time" onclick="changeClass(this);">18:00</div>
	<div id="col4" class="unselected time" onclick="changeClass(this);">18:00</div>
	<div id="col5" class="unselected time" onclick="changeClass(this);">18:00</div>
	<div id="col6" class="unselected time w3-grey" onclick="changeClass(this);">18:00</div>
	<div id="col7" class="unselected time w3-grey" onclick="changeClass(this);">18:00</div>
</div>
<div class=calendarRow >
	<div id="col1" class="unselected time" onclick="changeClass(this);">19:00</div>
	<div id="col2" class="unselected time" onclick="changeClass(this);">19:00</div>
	<div id="col3" class="unselected time" onclick="changeClass(this);">19:00</div>
	<div id="col4" class="unselected time" onclick="changeClass(this);">19:00</div>
	<div id="col5" class="unselected time" onclick="changeClass(this);">19:00</div>
	<div id="col6" class="unselected time w3-grey" onclick="changeClass(this);">19:00</div>
	<div id="col7" class="unselected time w3-grey" onclick="changeClass(this);">19:00</div>
</div>
<div class=calendarRow >
	<div id="col1" class="unselected time" onclick="changeClass(this);">20:00</div>
	<div id="col2" class="unselected time" onclick="changeClass(this);">20:00</div>
	<div id="col3" class="unselected time" onclick="changeClass(this);">20:00</div>
	<div id="col4" class="unselected time" onclick="changeClass(this);">20:00</div>
	<div id="col5" class="unselected time" onclick="changeClass(this);">20:00</div>
	<div id="col6" class="unselected time w3-grey" onclick="changeClass(this);">20:00</div>
	<div id="col7" class="unselected time w3-grey" onclick="changeClass(this);">20:00</div>
</div>

<div> 
	<button onclick="closeCalendar();" class="w3-btn w3-round-large colour2"><i class="fa fa-check"></i></button>
	<button onclick="toggleModal('ID01');" class="w3-btn w3-round-large colour7">&times;</button>
</div>

 
  </div>
</div>
<!-- end modal -->

<!-- javascript -->
<script src="/lib/js/hs/homeServer.js"></script>
<script>
var start, mon, tue, wed, thu, fri, sat, sun, y ;

function formatDay(day) {
 
  var day  = new Date(day);
  var dd   = day.getDate();
  var mm   = day.getMonth()+1; //January is 0!
  var yy = day.getFullYear();

  if(dd<10){
    dd='0'+dd;
  } 
  if(mm<10){
    mm='0'+mm;
  } 
  var day = dd+'/'+mm + '/' + yy;
  return day;
}

function getMonday(start) {
  var q;
  q = start.getDay(start); // a day of the week number

  if(q == 6) { //mon = 6
	return start;
  } 
  if(q == 0) { //sun = 0, go back 6 days
 	start = start.setDate(start.getDate() - 6);
 	return start;
  } 
  q = q-1;
  start = start.setDate(start.getDate() - q )
	return start;
}

function fillCalendar(start) {

  mon = formatDay(start);
  tue = formatDay(start.setDate(start.getDate() + 1));
  wed = formatDay(start.setDate(start.getDate() + 1));
  thu = formatDay(start.setDate(start.getDate() + 1));
  fri = formatDay(start.setDate(start.getDate() + 1));
  sat = formatDay(start.setDate(start.getDate() + 1));
  sun = formatDay(start.setDate(start.getDate() + 1));
  //insert the formatted date into the modal cols
  document.getElementById('mon').textContent = mon;
  document.getElementById('tue').textContent = tue;
  document.getElementById('wed').textContent = wed;
  document.getElementById('thu').textContent = thu;
  document.getElementById('fri').textContent = fri;
  document.getElementById('sat').textContent = sat;
  document.getElementById('sun').textContent = sun;
  
  return mon, tue, wed, thu, fri, sat, sun;

}

function openCalendar() {
  //get date from UI 
  start = document.getElementById('dateSelected').value;
    //reminder if no date entered, and escape
  if(start == "") {
   alert('please enter a date');
   return;
  } 
  //turn UI into a date obj
  start = new Date(start);

  //calculate the monday for the selected date
  getMonday(start);

  //send the starting monday to a function to calc and set elements
  fillCalendar(start);
  
 //show modal calendar
  document.getElementById('ID01').style.display = 'block'; 
  return start ;
}

function closeCalendar() {
  //read the DOM for class=selected
  y = document.getElementsByClassName("selected time");

  //create a list of dates where time = selected text day = date associated with the col
  z = y.length; //dont reduce length by 1 even tho counter starts from 0, why? i<z not i<=z
  var dates = '';
  for(i=0; i<z; i++) {

//	dates += y[i].textContent + ',';
	
  	if(y[i].id == "col1") {
	//day is mon
	  dates += y[i].textContent + '/' + mon + ','; // a comma sep list hh:ii/dd/mm/yyyy no spaces
  	}  
  	if(y[i].id == "col2") {
	//day is tue
	  dates += y[i].textContent + '/' + tue + ',';
  	}
  	if(y[i].id == "col3") {
	//day is wed
	  dates += y[i].textContent + '/' + wed + ',';
  	}
  	if(y[i].id == "col4") {
	//day is thu
	  dates += y[i].textContent + '/' + thu + ',';
  	}
  	if(y[i].id == "col5") {
	//day is fri
	  dates += y[i].textContent + '/' + fri + ',';
  	}
  	if(y[i].id == "col6") {
	//day is sat
	  dates += y[i].textContent + '/' + sat + ',';
  	}
  	if(y[i].id == "col7") {
	//day is sun
	  dates += y[i].textContent + '/' + sun + ',';
  	}
	

  } //end for
  //strip out the last comma
  dates = dates.slice(0, -1);

  //put the list of dates into the input element with id=selectedDates
  document.getElementById('selectedDates').value = dates ;
  //document.getElementById('testOutput').value = dates ;

  //close the modal
  document.getElementById("ID01").style.display = 'none';
  if(dates == "") {
    alert('You didn\'t enter any times.');
  }

}

function move(days) {
//set the new monday as start, start is curr at Sun, ie go fwd 'days' ie +1 day or  -14
 start = new Date(start.setDate(start.getDate() + days));
 fillCalendar(start);
 y = document.getElementsByClassName("selected time");
 z = y.length; 
 for(i=0; i<z; i++) {
   y[i].className = "unselected time" ;
   //counts z correctly by only loops through once each click, leaving some elements unchanged
 }

}


function changeClass(x)  {
  x.className=(x.className=="unselected time")?"selected time":(x.className=="selected time")?"unselected time":"selected time";
   
}

</script>


