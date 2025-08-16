<?php 
/*
	* UI page for first time setup
	* no nav bar
*/

include $_SERVER["DOCUMENT_ROOT"] . '/htmlHeader.php';
//get the machine id
$machine-id = file_get_contents("/etc/machine-id");
$contents = "machineID = " . $machine-id;
$path = "/etc/brainbox/brainbox.ini";
file_put_contents( $path, $contents, FILE_APPEND );

?>

<section class="top-section w3-center colour1 textcolour5">

	<div id="brain-icon" >
		<i class="fas fa-brain"></i>
	</div>
	<div class="w3-center w3-xxxlarge">
		<p>Welcome to your BrainBox</p>
		<p>Let's get you up and running</p>
		<a class="w3-btn colour2 textcolour5 w3-hover"  href="/setUp-2.php">Begin</a>

	</div>


</section>



