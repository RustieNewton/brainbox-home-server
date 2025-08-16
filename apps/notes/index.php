<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="landing">
	<div class="titleHeader">
		<i class="fa fa-paperclip" ></i> Notes
	</div>

	<div class="nav-boxes">
		<div class="nav-box"> <a href="notesApp.php"><h3>Search</h3><i class="fa fa-search"></i></a></div>
		<div class="nav-box"> <a href="add.php"><h3>Add</h3><i class="fa fa-pencil"></i></a></div>
		<div class="nav-box"> <a href="video.php"  ><h3>Video note</h3><i class="fa fa-video-camera"></i></a></div>
		<div class="nav-box"> <a href="audio.php"  ><h3>Dictation</h3><i class="fa fa-microphone"></i></a></div>
		<div class="nav-box"> <a href="export.php"  ><h3>Export</h3><i class="fa fa-download"></i></a></div>
		<div class="nav-box"> <a href="help/index.php"  ><h3>Learn</h3><i class="fa fa-mortar-board"></i></a></div>
	</div>
	<div id="snackbar" ></div>
	
</section>

<script src="/apps/apps.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
