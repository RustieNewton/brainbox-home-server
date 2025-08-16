<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="landing">

	<div class="titleHeader">
		<i class="fa fa-address-card" ></i> People
	</div>
	 
	<div class="nav-boxes">


		<div class="nav-box"> <a href="peopleApp.php"  ><h3>Search</h3><i class="fa fa-search"></i></a></div>
		<div class="nav-box"> <a href="add.php"><h3>Add</h3><i class="fa fa-thumb-tack"></i></a></div>
		<div class="nav-box"> <a href="relationships.php"  ><h3>Relationships</h3><i class="fa fa-list"></i></a></div>
		<div class="nav-box"> <a href="labels.php"  ><h3>Address categories</h3><i class="fa fa-list"></i></a></div>
		<div class="nav-box"> <a href="upload.php"  ><h3>Put on the box</h3><i class="fa fa-upload"></i></a></div>
		<div class="nav-box"> <a href="export.php?db=people&amp;tb=personList"  ><h3>Take off the box</h3><i class="fa fa-download"></i></a></div>
		<div class="nav-box"> <a href="birthdays.php"  ><h3>Birthdays</h3><i class="fa fa-birthday-cake"></i><</a></div>
		<div class="nav-box"> <a href="help/index.php"  ><h3>Learn more</h3><i class="fa fa-mortar-board"></i></a></div>

	</div>

</section>

<!-- to increment the hits for this app, and perhaps more -->
<script src="/apps/apps.js" ></script>

<?php
  include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
