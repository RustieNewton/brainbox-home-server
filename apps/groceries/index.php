<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="landing">
	<div class="titleHeader">
		<i class="fa fa-shopping-cart" ></i> Groceries landing page
	</div>

	<div class="nav-boxes">
		<div class="nav-box"> <a href="groceriesApp.php" ><h3>Grocery list</h3><i class="fa fa-list"></i></a></div>
		<div class="nav-box"> <a href="search.php"  ><h3>Search</h3><i class="fa fa-search"></i></a></div>
		<div class="nav-box"> <a href="reorder.php"  ><h3>Reorder</h3><i class="fa fa-pencil"></i></a></div>
		<div class="nav-box"> <a href="upload.php"><h3>Upload</h3><i class="fa fa-upload"></i></a></div>
		<div class="nav-box"> <a href="help/index.php"  ><h3>Learn more</h3><i class="fa fa-mortar-board"></i></a></div>

	</div>
	<div id="snackbar" ></div>
	
</section>

<script src="/apps/apps.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
