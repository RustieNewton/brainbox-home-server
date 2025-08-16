<?php
/*
	a script to show and edit the names of email labels
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content">

	<div class="titleHeader ">
		<i class="fa fa-list"></i> Email labels
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main>
			 <!-- add a label -->
		<div id="add-container" >
			 <input id="newLabelName" placeholder="type a new email label, then click +"  />
			 <button id="add" >+</button>
		</div>	

		<!-- labels here -->
		<div id="items-container" ></div>

	</main>
	
</section>

<script src="common.js"></script>
<script src="labelNames.js"></script>


<?php 
 include $webUIRoot .  "footer.php";
?>
