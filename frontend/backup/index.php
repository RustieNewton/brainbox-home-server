<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="landing">

	<div class="titleHeader">
		<i class="fa fa-database"></i> Backup files and data
	</div>

	<div class="nav-boxes">

		<div class="nav-box"> 
			<a href="deviceSync.php" >
				<h3>Backup your device files</h3> 
				<i class="fa fa-cloud-upload"></i> </a>
		</div>
		
		<div class="nav-box"> 
			<a href="syncMethods.php" >
				<h3>Backup your Brainbox files</h3>
				<i class="fa fa-check-square"></i></a>
		</div>

<!-- 		<div class="nav-box"> 
			<a href="toggleFileBackup.php">
				<h3>Enable file backup</h3>
				<i class="fa fa-copy"></i></a>
		</div> -->

<!-- 		<div class="nav-box"> 
			<a href="toggleDataBackup.php"  >
				<h3>Enable data backup</h3>
				<i class="fa fa-copy"></i></a>
		</div> -->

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


