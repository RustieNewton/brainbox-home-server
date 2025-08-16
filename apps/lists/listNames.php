<?php
/*
	a script to show and edit the names of lists 
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content">

	<section class="titleHeader ">
		<i class="fa fa-list"></i> Lists
	</section>

	<section class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</section>

	<section id="main" class="bb-container">

		<!-- add a new list -->
		<button type="button" id="open-add-modal" class="inputBtn colour2 textcolour5">+</button>	

		<!-- lists here -->
		<div id="items-container" ></div>


	</section>

</section>

<script src="common.js"></script>
<script src="listNames.js"></script>

<?php
include $webUIRoot . "/footer.php";
?>
