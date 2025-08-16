<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-user" ></i> Sharing
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a></span>
	</div>

	<main class="bb-container" >
	
		<h4 id="selectedGroupHeader">Choose a group</h4>
			
		<select id="group-select" class="bb-select" ></select>

		<!-- the IN dropzone -->
		<h3>Dropzone IN</h3>
		<div id="dropzoneIN" ></div> 

		<!-- the OUT dropzone -->
		<h3>Dropzone OUT</h3>
		<div id="dropzoneOUT" >

		</div> 

	</main>
	<!-- the snackbar message not being used after rewrite 10 Dec -->
	<div id="snackbar"></div>
	<div id="modal-container"></div>
</section>



<script src="common.js"></script>
<script src="usergroups.js" ></script>

<?php
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>