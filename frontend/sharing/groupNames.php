<?php
/*
	a script to show and edit the names of sharing groups 
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<section class="titleHeader ">
		<i class="fa fa-comment-o" ></i> Sharing groups
	</section>

	<section class="subTitleHeader" > 
		<a href="index.php" >Go back</a></span>
	</section>

	<main id="main">

		<!-- add a grp -->
		<button id="add-group" class="inputBtn" >+</button>
		<div id="report-container" ></div>
		<div id="items-container" ></div>
		
	</main>


	<!-- the snackbar div -->
	<div id="snackbar" ></div>

	<!-- a modal to add  a new group -->
	<div id="modal-container" ></div>

	<!-- spinner -->
	<div id="spinner-container" ></div>

</section>

<script src="common.js"></script>
<script src="group-names.js"></script>

<?php
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>