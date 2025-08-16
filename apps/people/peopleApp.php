<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
//grid section A
include $webUIRoot . "/navBar.php";

?>
<!-- grid section B -->
<section class="main-content" >

	<section class="titleHeader ">
		<i class="fa fa-address-card"></i> People
	</section>

	<section class="subTitleHeader">
		<a href="index.php" >Go back</a> || <span onclick="window.close()">Close</span>
	</section>
	

	<main id ="main" >
		<!-- add item -->
		<button id="goto-add"  class="inputBtn colour2 textcolour5" title="add" >&#43;</button>

		<!-- search -->
		<input id="search-input" placeholder="type to search all contacts" />

		<!-- select list here -->
		<select id="relationships-select" class="bb-select" >
			<option value=0 selected >Choose</option>
		</select>

		<!-- items here -->
		<div id="items-container"></div>

		<!-- snackbar container - following added by initDevice() in hs.js
		<div id="snackbar"></div>-->

		<!-- modal container 
		<div id="modal-container"></div>-->
		
		<!-- sign in modal 
		<div id="signin-container"></div>-->
	</main>

</section>

<!-- grid section C -->
<?php
include $webUIRoot . "/footer.php";
?>
<script src="common.js"></script>
<script src="people.js" ></script>
