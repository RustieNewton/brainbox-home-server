<?php
/*
	a script to show and edit the names of relationships 
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content">

	<div class="titleHeader ">
		<i class="fa fa-users"></i> Relationships
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main id="main">

		<!-- add a relationship -->
		<button id="open-add-relationship-modal" class="inputBtn colour2 textcolour5">+</button>

		<!-- relationships here -->
		<div id="items-container" ></div>


	</main>

</section>

<?php
include $webUIRoot . "/footer.php";
?>
<script src="common.js"></script>
<script src="relationships.js"></script>
