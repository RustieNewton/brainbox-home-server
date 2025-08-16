<?php
/*
    browse books
    list them in 20s
    back and fwd buttons
    links to open, and delete and edit s
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
//section A
include $webUIRoot . "/navBar.php";

?>
<!-- section B -->
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-book textcolour7"></i> Browse books
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Return</a>
	</div>

	<main id="main" >
		<!-- fwd and back nav buttons -->
		<div>
		<button id="previous" class="bb-btn colour4" >Previous</button>
		<button id="next" class="bb-btn colour4" >Next</button>
		</div>

		<!-- note items here -->
		<div id="items-container"></div>

		<!-- all containers are created in the app on load with deviceInit()
		<div id="snackbar"></div>-->

		<!-- modal container 
		<div id="modal-container"></div>-->

		<!-- sign in modal 
		<div id="signin-container"></div>-->

		<!-- add container 
		<div id="add-container"></div>-->
	</main>

</section>
<?php
	// section C
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

<script src="common.js" ></script>
<script src="browse.js" ></script>
