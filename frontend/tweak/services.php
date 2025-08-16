<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER['DOCUMENT_ROOT'] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		Control your services
	</div>

	<div class="subTitleHeader">
		<a href="index.php">Go back</a> 
	</div>


	<div id="main" class="bb-container">

		<h3>Brainbox has several programs (services) which make it special.  You can turn them on or off here.</h3>
		<p>You can only view the status if you are signed in</p>
		<p>You can only restart, stop or start them if you are signed in as <b>administator</b></p>

		<div id="bbx-container" ></div>
		<div id="services-container" ></div>	
			
		<div id="snackbar" ></div>
		<div id="modal-container" ></div>
		<div id="spinner-container" ></div>
	</div>

</section>
<script src="common.js" ></script>
<script src="services.js" ></script>


<?php
  include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>



