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
		<i class="fa fa-list"></i> Custom address categories
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main id="main">
		<h3>You can add a new address category</h3>
		<p>Some labels you can't change such as "Telephone", "Address", "Website", "Email" </p>
		<p>You can add your own label, for example, "Second home address", "Office mobile"</p>

		<!-- add a label -->
		<button id="open-add-modal" class="inputBtn colour2 textcolour5">+</button>

		<!-- labels here -->
		<div id="items-container" ></div>


	</main>

</section>
<script src="common.js"></script>
<script src="labels.js"></script>
<?php
include $webUIRoot . "/footer.php";
?>

