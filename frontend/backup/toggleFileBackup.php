<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-lock" ></i> Document and media security
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a>
	</div>

	<main id="main" class="bb-container">
        <h3 id="welcome-message"></h3>

		<legend>First run</legend>
		<p>Give a date and time for the first run</p>
		<input type="date" id="date" /><input type="time" value="02:30" id="time" />

		<legend>Interval</legend>
		<p>How many hours between backups</p>
		<input type="number" id="interval-seconds" value=24 min=0 max=24 />

			<div class="slider-container">
				<span >Off</span>
				<div class="outer">
				  <div class="sliderX"></div>
				</div>
				<span>On</span>
			 </div>
		<button id="update-sync" class="bb-btn colour4 textcolour5 hidden" >Change</button>

	</main>
	<script src="common.js" ></script>
	<script src="backup.js" ></script>

</section>

<?php 
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
