<?php
/*
    historyApp.php
    search and show browser history, allow deleting them
    need to consider serveruser and group permissions, history is sensitive!

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-bookmark-o"></i> Search your browsing history
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main id="main" >
		<!-- search -->
		<input id="search-input" placeholder="type to search browsing history" />
		<select id="interval-select" >
			<option value="0" >Choose</option>
			<option value="1" >Today</option>
			<option value="2" >Yesterday and today</option>
			<option value="3" >Last 3 days</option>
			<option value="7" >Last 7 days</option>
		</select>
		<!-- history items here -->
		<div id="items-container"></div>

		<!-- snackbar container 
		<div id="snackbar"></div>-->

		<!-- modal container 
		<div id="modal-container"></div>-->
	</main>

</section>
<script src="common.js" ></script>
<script src="history.js" ></script>
<?php 
 include $webUIRoot .  "footer.php";
?>
