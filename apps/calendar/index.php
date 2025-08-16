<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="landing">
	<div class="titleHeader">
		<i class="fa fa-calendar-o" ></i> Calendars
	</div>

	  <div class="nav-boxes">
		<div class="nav-box"><a href="displayCalendar.php"><h3>View</h3><i class="fa fa-calendar"></i></a></div>
  		<div class="nav-box"><a href="add.php"><h3>Add</h3><i class="fa fa-calendar-plus-o"></i></a></div>
		<div class="nav-box"><a href="subscribe.php"  ><h3>Subscribe</h3><i class="fa fa-calendar-check-o"></i></a></div>
		<div class="nav-box"><a href="createIcal.php"  ><h3>Publish a calendar</h3><i class="fa fa-bullhorn"></i></a></div>
		<div class="nav-box"><a href="RSVPAddnew.php"  ><h3>Arrange meetup</h3><i class="fa fa-users"></i></a></div>
		<div class="nav-box"><a href="calendars.php"  ><h3>Calendars</h3><i class="fa fa-list"></i></a></div>
		<div class="nav-box"> <a href="settings.php"><h3>Settings</h3><i class="fa fa-cogs"></i></a></div>
		<div class="nav-box"><a href="upload.php"  ><h3>Import</h3><i class="fa fa-upload"></i></a></div>
		<div class="nav-box"><a href="export.php?db=calendar&amp;tb=calendar" ><h3>Export</h3><i class="fa fa-download"></i></a></div>
		<div class="nav-box"> <a href="log.php"><h3>Log</h3><i class="fa fa-file-o"></i></a></div>
		<div class="nav-box"><a href="help/index.php"  ><h3>Learn more</h3><i class="fa fa-mortarboard"></i></a></div>
	</div>
</section>

<script src="/apps/apps.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>

