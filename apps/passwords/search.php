<?php
/*
    passwordsApp.php
    search and show bookmarks, edit and delete them
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-key"></i> Find website logins
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Return to passwords</a>
	</div>

	<main id="main">

		<!-- search -->
		<!-- chat gpt version with x button -->
		<div class="search-container">
		    <input id="search-input" class="bb-input arrowNavElement navInitElem" autocomplete="off" />
		    <span id="clear-btn">&times;</span>
		</div>

		<!-- list passwords here -->
		<div id="items-container"></div>

	</main>
</section>

<script src="common.js"></script>
<script src="search.js"></script>

<?php 
 include $webUIRoot .  "footer.php";
?>