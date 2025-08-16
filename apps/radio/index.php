<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="landing">

	<div class="titleHeader">
		<i class="fa fa-podcast" ></i> Radio
	</div>

	<div class="nav-boxes">
	    <div class="nav-box"> <a href="radio.php" ><h3>Tune in</h3><i class="fa fa-podcast"></i></a></div>
	    <div class="nav-box"> <a href="recordings.php" ><h3>Radio recordings</h3><i class="fa fa-microphone"></i></a></div>
	    <div class="nav-box"> <a href="help/index.php"><h3>Learn more</h3><i class="fa fa-mortar-board"></i></a></div>
	</div>

</section>

<script src="/apps/apps.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
