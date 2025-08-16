<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content landing">

	<div class="titleHeader">
		<i class="fa fa-video-camera"></i> Home videos
	</div>

	<div class="nav-boxes">
	
		<div class="nav-box"> 
			<a href="capture.php"  ><h3>Make a video</h3><i class="fa fa-video-camera"></i></a>
		</div>
		<div class="nav-box"> 
			<a href="browse.php"><h3>Browse your videos</h3><i class="fa fa-folder-open"></i></a>
		</div>
		<div class="nav-box"> 
			<a href="list.php" ><h3>Old school search</h3><i class="fa fa-search"></i></a>
		</div>
		<div class="nav-box"> 
			<a href="upload.php" ><h3>Copy to the box</h3><i class="fa fa-upload"></i></a>
		</div>
		<div class="nav-box"> 
			<a href="export.php" ><h3>Take off box</h3><i class="fa fa-download"></i></a>
		</div>
		<div class="nav-box"> 
			<a href="help/index.php" ><h3>Learn</h3><i class="fa fa-mortar-board"></i></a>
		</div>
		
	</div>

</section>

<script src="/apps/apps.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
