<?php
/*
    musicList.php
    search albums and tracks
    return a link to the album
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-music"></i> Search music
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main id="main">
	
		<!-- search -->
		<!-- chat gpt version with x button -->
		<div class="search-container">
		    <input id="search-input" type="text" placeholder="type to search your music" autocomplete="off" />
		    <span id="clear-btn">&times;</span>
		</div>

		<!-- list note items here -->
		<div id="items-container"></div>

		<!-- snackbar container 
		<div id="snackbar"></div>-->

		<!-- modal container
		<div id="modal-container"></div> -->

	</main>

</section>
<script src="common.js" ></script>
<script src="search.js" ></script>
<?php 
include $webUIRoot . "footer.php";
?>


