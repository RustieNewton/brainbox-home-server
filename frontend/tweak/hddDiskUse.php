<?php
/*
	* a script to generate a UI 
	* examines the HDD and outputs all possible information about it that PHP can muster
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

//set some var
$hdd = $uploadPath; //ie /srv/usb/

//get HDD free disk space
$freeDiskSpace = disk_free_space("$hdd");
$freeBytes = $freeDiskSpace/ (1024*1024*1024);
$freeBytes = number_format($freeBytes);

//get HDD total disk space
$totalDiskSpace = disk_total_space("$hdd");
$totalBytes = $totalDiskSpace/ (1024*1024*1024);
$totalBytes = number_format($totalBytes);

//used
$usedDiskSpace = $totalDiskSpace - $freeDiskSpace;
$usedBytes = $usedDiskSpace/ (1024*1024*1024);
$usedBytes = number_format($usedBytes);

$percentUsed = ($usedDiskSpace / $totalDiskSpace )*100;

?>
<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-hdd-o"></i> Disk space
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a>
	</div>

	<div class=inputForm >
		<h3>Your total disk space</h3>
		<p><?= $totalBytes ?> gigaBytes</p>

		<h3>Your used disk space</h3>
		<p><?= $usedBytes ?> gigaBytes</p>

		<progress id=myBar value="" max="100"></progress> 

	</div>

<?php
  include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
</section>

<script>
var elem = document.getElementById("myBar");
var width = <?= $percentUsed ?>;
elem.value = width;
</script>
