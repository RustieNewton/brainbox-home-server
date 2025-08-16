<?php
#  /apps/inBox/browser.php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
//section A
include $webUIRoot . "/navBar.php";

?>

<!-- section B -->
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-folder-o textcolour7"></i> Browse email attachments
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

	</main>

</section>
<?php
	// section C
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

<script src="common.js" ></script>
<script src="browser.js" ></script>
