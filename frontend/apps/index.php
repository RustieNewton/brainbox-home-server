<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="landing">

	<div class="titleHeader">
		<i class="fa fa-android" ></i> Brainbox server apps
	</div>
	
	<div class="nav-boxes">
		<div class="nav-box"> 
		  <a href="app-display-choices.php" ><h3>Show/hide apps</h3> <i class="fa fa-th"></i></a>
		</div>
	   <div class="nav-box"> 
	   	<a href="developer.php" ><h3>Developer zone</h3><i class="fa fa-terminal"></i></a>
	   </div>
	   <div class="nav-box"> 
	   	<a href="appStore.php" ><h3>Browse apps</h3><i class="fa fa-cubes"></i></a>
	   </div>
	   <div class="nav-box"> 
	   	<a href="help-apps.php"><h3>Learn</h3><i class="fa fa-mortar-board"></i></a>
	   </div>
	</div>

</section>

<?php
  include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
