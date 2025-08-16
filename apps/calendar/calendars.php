<?php
/*
	a script to show and edit the names of calendars
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content">

	<section class="titleHeader ">
		<i class="fa fa-list"></i> Calendars
	</section>

	<section class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</section>

	<main>
		<button id="add-modal-btn" class="inputBtn colour2 textcolour5">+</button>

		<!-- lists here -->
		<div id="items-container" ></div>

		<!-- modal here 
		<div id="modal-container" ></div>-->

		<!-- snackbar here 
		<div id="snackbar" ></div> -->
	</main>

</section>

<script src="common.js" ></script>
<script src="calendars.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>