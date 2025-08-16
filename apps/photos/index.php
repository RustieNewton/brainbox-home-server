<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="landing">

	<div class="titleHeader">
		<i class="fa fa-camera"></i> Photos
	</div>

	<div class="nav-boxes">

  		<div class="nav-box"> 
  			<a href="list.php"  ><h3>Search</h3><i class="fa fa-search"></i></a>
  		</div>
  		<div class="nav-box"> 
  			<a href="/browser.php?scanPath=<?= $uploadPath . $_SESSION['serverUserHomeDir'] . $photosDir ?>" ><h3>Browse</h3><i class="fa fa-folder"></i></a>
  		</div>
  		<div class="nav-box"> 
  			<a href="capture.php"  ><h3>Take a photo</h3><i class="fa fa-thumb-tack"></i></a>
  		</div>
		<div class="nav-box"> 
			<a href="upload.php"  ><h3>Put on the box</h3><i class="fa fa-upload"></i></a>
		</div>
		<div class="nav-box"> 
			<a href="export.php"  ><h3>Take off the box</h3><i class="fa fa-download"></i></a>
		</div>
		<div class="nav-box"> 
			<a href="tagging.php"  ><h3>Tag people</h3><i class="fa fa-user"></i></a>
		</div>
		<div class="nav-box"> 
			<a href="help/index.php" ><h3>Learn more</h3><i class="fa fa-mortar-board"></i></a>
		</div>

	</div>

</section>

<script src="/apps/apps.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
