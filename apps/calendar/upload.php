<?php
/*
	* upload calendar data to database 
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content">

	<div class="titleHeader">
		<i class="fa fa-calendar"></i>  Upload a calendar
	</div> 


	<div class="subTitleHeader">
		<a href="landing.php" >Go back</a>
	</div>

	<div class="inputForm" >
		<form action="/calendarUpload-2.php" method="POST" enctype="multipart/form-data">
			<input type="hidden" name="doWhat" value="upload" />
		
			<div>
				<legend>Choose a file</legend>
				<input type="file" name="calendar" /> 
			</div>

			<div >
				<legend>Which calendar?</legend>	 
				<select class="w3-select" name="calendarID" onchange="displayWhat(this,'new');" >
				<?= $calList; ?>
				</select>
			</div>
			<!-- input hidden unless user selects  new list option above -->
			<div id="new"  style="display:none">
				<legend>New calendar name:</legend>
				<input type="text" class="w3-input" name="newCalendarName" /> 
			</div>

			<button type="submit" class="inputBtn colour2 textcolour5">+</button>

		</form>
	</div>
</section>

<script src="common.js" ></script>
<script src="calendars.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>