<?php 
include $_SERVER["DOCUMENT_ROOT"] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot .  "/navBar.php";

?>

<section class="landing">

    <div class="titleHeader">
		<i class="fa fa-list"></i> Lists
    </div>

    <div class="nav-boxes">
		<div class="nav-box"> <a href="listsApp.php"><h3>Get lists</h3><i class="fa fa-search"></i></a></div>
		<div class="nav-box"> <a href="add.php"><h3>Add</h3><i class="fa fa-thumb-tack"></i></a></div>
		<div class="nav-box"> <a href="listNames.php" ><h3>List names</h3><i class="fa fa-list"></i></a></div>
		<div class="nav-box"> <a href="export.php"  ><h3>Export</h3><i class="fa fa-download"></i></a></div>
		<div class="nav-box"> <a href="settings.php"  ><h3>Settings</h3><i class="fa fa-cogs"></i></a></div>
		<div class="nav-box"> <a href="/logs/.php"  ><h3>Logs</h3><i class="fa fa-file-o"></i></a></div>
		<div class="nav-box"> <a href="help/index.php"  ><h3>Learn more</h3><i class="fa fa-mortar-board"></i></a></div>
    </div>
	<div id="snackbar" ></div>
</section>

<script src="/apps/apps.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
