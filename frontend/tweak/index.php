<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="landing" >
	<div class="titleHeader">Tweak the box</div>

	<div class="nav-boxes">
		<!-- 	devices does not work well at present, the str varies with browser updates
		<div class="nav-box"> 
		  <a href="devices.php" ><h3>Devices</h3> <i class="fa fa-mobile"></i> <p>Identitfy your device</p></a>
		</div> -->
		<div class="nav-box"> 
		  <a href="services.php" ><h3>Stop & start things</h3> <i class="fa fa-power-off"></i> <p>Restart or shut services</p></a>
		</div>
		<div class="nav-box"> 
		  <a href="hddDiskUse.php" ><h3>Space</h3>  <i class="fa fa-hdd-o"></i>  <p>How much space?</p></a>
		</div>
		<div class="nav-box"> 
		  <a href="logs.php" ><h3>Logs</h3> <i class="fa fa-file-o"></i> <p>Look over what's been going on</p></a>
		</div>
		<div class="nav-box"> 
		  <a href="config.php"><h3>Brainbox settings</h3><i class="fa fa-book"></i> <p>Edit configuration</p></a>
		</div>
		<div class="nav-box"> 
		  <a href="serverStatus.php" ><h3>Status of the box</h3> <i class="fa fa-microchip"></i> <p>Brainbox status</p></a>
		</div>	
		<div class="nav-box"> 
		  <a href="nmap.php" ><h3>Network</h3> <i class="fa fa-map"></i> <p>What's on your network?</p></a>
		</div>
		<div class="nav-box"> 
		  <a href="debug.php" ><h3>Debugging</h3> <i class="fa fa-bug"></i> <p>Turn it on or off</p></a>
		</div>
		<div class="nav-box">
		 <a href="ssl.php" ><h3>Secure website</h3> <i class="fa fa-key"></i> <p>Set up secure website</p></a>
		</div>
	<!-- end boxes -->
	</div>

</section>

<?php 
 include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
