<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-lock" ></i> Data security
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a>
	</div>

	<main id="main" class="bb-container">
 		<h3> Data security</h3>
		<p>Backing up your personal, house, and family data is an important part of your personal life.</p>
		<p>The backup is carried out automatically by Brainbox every day.  You can change the time below.</p> 
		<p>It is backed up onto the Brainbox file system, but you can also choose to backup to a network harddrive (also known as a NAS). 
		Datakey has them, but there are also other manufuacturers who work with us to make their devices work seamlessly.</p> 
		<p>You can encrypt your data before backing it up.  It is scrambled so only you can read it with a key that only you should have.</p>

			<div class="slider-container">
				<label>Data backup</label>
				<span >Off</span>
				<div class="outer">
				  <div class="sliderX"></div>
				</div>
				<span>On</span>
			 </div>

	</main>

	<script src="common.js" ></script>
	<script src="backup.js" ></script>


</section>

	<?php 
		include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
	?>
