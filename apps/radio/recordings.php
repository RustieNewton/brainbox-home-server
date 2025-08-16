<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="landing">

	<section class="titleHeader">
		<i class="fa fa-microphone" ></i> Radio recordings
	</section>

	<section class="subTitleHeader" >
		<span onclick="window.location.href='index.php'" >Go back</span>
	</section>
	
	<main class="main-content">

		<div id="items-container" ></div>

	</main>
	<div id="modal-container"></div>
	<div id="snackbar" ></div>
	
</section>

<script src="common.js" ></script>
<script src="recordings.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
