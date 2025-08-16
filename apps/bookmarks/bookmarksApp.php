<?php
/*
    bookmarks.php
    search and show bookmarks, edit and delete them
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-bookmark-o"></i> Websites
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main id="main" >
		<!-- add item -->
		<button id="new-bookmark-btn" type="button" class="inputBtn colour2 textcolour5" title="add" >&#43;</button> 

		<!-- search -->
		<!-- <input id="search-input" placeholder="type to search all bookmarks" autocomplete="off" /> -->
		<!-- chat gpt version with x button -->
		<div class="search-container">
		    <input id="search-input" type="text" placeholder="type to search all bookmarks" autocomplete="off" />
		    <span id="clear-btn">&times;</span>
		</div>
		<!-- select list here -->
		<select id="type-select" class="bb-select">
			<option value=0 selected >Choose</option>
		</select> 

		<!-- list items here -->
		<div id="items-container"></div>

	</main>

</section>
<!-- <script src="functions.js" ></script> -->
<script src="common.js" ></script>
<script src="bookmarks.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
