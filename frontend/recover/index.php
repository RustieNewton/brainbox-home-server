<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
?>

<section class="landing">

	<div class="titleHeader">
	<i class="fa fa-database"></i> Recover files and data 
	</div>

	<div class="nav-boxes">
		
		<div class="nav-box"> 
			<a href="recoverFiles.php" >
				<h3>Recover files</h3>
				<i class="fa fa-undo"></i></a>
		</div>
		<div class="nav-box"> 
			<a href="exportFiles.php"  >
				<h3>Export files</h3>
				<i class="fa fa-usb"></i></a>
		</div>

		<div class="nav-box"> 
			<a href="recoverData.php"  >
				<h3>Recover data</h3>
				<i class="fa fa-undo"></i></a>
		</div>
		<div class="nav-box"> 
			<a href="exportData.php"  >
				<h3>Export data</h3>
				<i class="fa fa-usb"></i></a>
		</div>

		<div class="nav-box"> 
			<a href="help/index.php"  >
				<h3>Learn more</h3>
				<i class="fa fa-mortar-board"></i></a>
		</div>
		<div class="nav-box"> 
			<a href="logs.php" >
				<h3>Logs</h3>
				<i class="fa fa-file-o fa-fw"></i></a>	
		</div>
	</div>

</section>

<?php 
 include $_SERVER['DOCUMENT_ROOT'] . "/footer.php" 
?>


