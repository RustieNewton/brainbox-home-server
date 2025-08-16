<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content">

	<div class="titleHeader">
		<i class="fa fa-book textcolour1" ></i> Books
	</div>

	<div class="nav-boxes">
		<div class="nav-box"> <a href="search.php"  ><h3>Search</h3><i class="fa fa-search"></i></a></div>
		<div class="nav-box"> <a href="browse.php" ><h3>Browse</h3><i class="fa fa-folder-open" ></i></a></div>
		<div class="nav-box"> <a href="upload.php"><h3>Upload</h3><i class="fa fa-thumb-tack"></i></a></div>
		<div class="nav-box"> <a href="add-remote.php"><h3>Add remote</h3><i class="fa fa-thumb-tack"></i></a></div>
		<div class="nav-box"> <a href="wishlist.php"  ><h3>Wishlist</h3><i class="fa fa-heart-o"></i></a></div>
		<div class="nav-box"> <a href="export.php"  ><h3>Take of the box</h3><i class="fa fa-cloud-download"></i></a></div>
		<div class="nav-box"> <a href="help/index.php"  ><h3>Learn more</h3><i class="fa fa-mortar-board"></i></a></div>
	</div>

</section>

<script src="/apps/apps.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
