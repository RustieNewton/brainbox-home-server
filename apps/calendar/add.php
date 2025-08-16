<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
include $_SERVER['DOCUMENT_ROOT'] . "/lib/php/calendar-lib.php";

//write select lists
//$calendarNames = getArrayFromDb("");
$groups 	= getOptionListWithID( $_SESSION['groupNames'], $_SESSION['userDefaults']['calendarGroupID'], false);
//$calList	= getOptionListWithID( $_SESSION['calendarNames'], $_SESSION['userDefaults']['calendarID'], true );
$classList 	= getClassOptionList('Public'); // NEED TO CREATE A USER DEFAULT
$statusList	= getStatusOptionList(null);

//datalist of people
//$peopleOptionList = getOptionList($_SESSION['people'], false, false); //DO not use id with datalist...
//$peopleList = "<datalist id='peopleList'>" . $peopleOptionList . "</datalist>";
//$tagList = getNewTagList();

#########################################
# HANDLE user input if posted in url
###########################################
(isset($_REQUEST['subject'])) ?
	$subject = $_REQUEST['subject'] :
	$subject = ""; 

if(isset($_REQUEST['date'])):
	$startDate = $_REQUEST['date'];
else:
	$startDate = date("Y-m-d"); //today
	$endDate   = $startDate; //today
endif;

if(isset($_REQUEST['time'])) {

	//see get time class in hsFunctions !!

	$match1[0] = "";
	$timePart = "";
	if(preg_match("/(am|pm|a.m.|p.m.)/", $_REQUEST['time'], $match1) >0) {
		//remove the am pm
		$timePart = trim(str_replace($match1[0], "", $_REQUEST['time']));		
	}
	//handle hrs and min ie 2.45
	if(preg_match("/\d+\.\d{2}/",$_REQUEST['time'],$match2) >0) { //this time validator needs to exclude imposs times ie 43.85
		$bits = explode(".", $_REQUEST['time']);
		$hr = $bits[0];
		$mn = $bits[1];
	} else {
		$hr = $timePart;
		$mn = "00";		
	}

	//if annot is pm add 12 hrs
	if(!empty($match1[0])) {
		$hr = (int)$hr; 
		$hr = $hr+12;  //leave (say) 3, or 15, nb 12.10 am is 00.10 in 24hr clock

	}

	$startTime = "$hr:$mn:00";
	$hr++;
	$endTime = "$hr:$mn:00";
}
else {
	$hr = (date("H") + 1) % 24; //H = 24 hr clock, no need for time() 
	$startTime = "$hr:00";
	$hr++;
	$endTime = "$hr:00";
}

//print the UI form
?>
<section class="main-content" >

	<div class="titleHeader" >
		<i class="fa fa-calendar-plus-o"></i> Add a calendar event
	</div>

	<div class="subTitleHeader">
		<a href="landing.php" >Go back</a>
	</div>

	<main class="inputForm" id="main">

		<!-- input button is styled to be fixed, top right, even during scrolling -->
		<!--  data-tooltip="Click to clop!." data-tooltip-position="right"-->

			<legend>What is the event?</legend>
			<input name="title" type="text" class="w3-select" value="<?= $subject ?>" placeholder=" Alicia's birthday party ... " required />
			
			<!-- calendarName defaults to default user calendar -->	
			<legend>Which calendar?</legend>
			<select name="calendarID" id="calendars" class="w3-select" onchange="showNew(this);" >
			</select>

			<div id="new"  style="display:none">
				<legend>New calendar name:</legend>
				<input name="newCalendar" type="text" /> 
			</div>

			<i class="far fa-clock textcolour4"></i>
			<!-- Rounded switch -->
			All day? <label  class="switch" for=allDayBtn>
			<input type=checkbox id="allDayBtn" />
			<span class="slider round"></span>
			</label>

			<div>
				<input name="d1"  type="date" value="<?= $startDate ?>" data-date-format="DD MMMM YYYY" required /> 
				<input name="t1"  type="time"  value="<?= $startTime ?>"  id="ts" />
			</div>
			<div>
				<input name="d2" type="date" value="<?= $endDate ?>"  data-date-format="DD MMMM YYYY" /> 
				<input name="t2" type="time" value="<?= $endTime ?>" id="te" />				
			</div>

			<hr>
			<legend>Add more detail? <span class="moreSmallBtn" onclick="toggleModal('furtherOptions')" ><i class="fa fa-plus-circle"></i></span></legend> 

			<div id="furtherOptions" style="display:none">

			<legend>Does it repeat? [need to repeat the modal in displayCalendar ]</legend>
			<select id="selectRepeat" class="w3-select" onchange=toggleRepeat(this.value)>
				<option value="">Does not repeat</option>
				<option value="daily">Every day</option>
				<option value="weekly">Every week</option>
				<option value="monthly">Every month</option>
				<option value="yearly">Every year</option>
			</select>
			<hr>

			<legend>Where is it?
			<a href="<?= $postcodeLookup ?>" target="blank"><i class="fa fa-plus-circle fa-2x moreSmallBtn"></i></a>
			</legend>
			<input name="location" type="text" value="<?= "$serverLocation, $serverPostcode" ?>"/>
			<input name="geo"      type="text" value="<?= "$serverLatLong" ?>"/>

			<hr>
			<!-- 3p defaults to empty -->	
			<legend>Anyone else there?</legend>
			<input name="personID" type="text" list="peopleList" placeholder=" start typing a name ..." >

			<hr>
			<legend>Share event with Brainbox users?</legend>
			<select name="groupID"  class="w3-select"  >
				<?= $groups ?>
			</select>

			<hr>

			<!-- comment defaults to empty -->
			<legend>Comment:</legend>
			<input name="comment" type="text" placeholder="Add a note" >

			<hr>
			<legend>Action:</legend>
			<input name="action" type="text" placeholder=" for example drive to Woking .... " >

			<hr>
			<!-- CLASS is set in iCal standards setting defaults to 'public' -->	
			<span>Public?:</span>
			<select name="class" class="w3-select"  >
				<?= $classList ?>
			</select>

			<!-- STATUS is set in iCal standards database defaults to 'confirmed' -->	
			<hr>
			<span>Confirmed?:</span>
			<select name="status" class="w3-select" >
				<?= $statusList ?>
			</select>
			</div>
			<button class="inputBtn colour2 textcolour5" id="add-event" >+</button>

			<!-- end of hidden div class=furtherOptions, showing or hiding additional options for the calendar entry -->
		</div> 

	</main>

	<div id="snackbar" ></div>

</section>

<script src="calendars.js"></script>

<script>

document.querySelector("#allDayBtn");
allDayBtn.addEventListener('click', toggleTime);
var ts = document.querySelector('#ts');
var te = document.querySelector('#te');

function toggleTime() {
    if (this.checked) {
	ts.style.display='none';
	te.style.display='none';
  }
    else {
	ts.style.display='inline-block';
	te.style.display='inline-block';
    }
}
</script>

<?php 
 include $webUIRoot .  "footer.php";
?>
