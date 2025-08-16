<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
require $webUIRoot . $libPath . "dbFunctions.php";
require $webUIRoot . $libPath . "homeserverFunctions.php";

//read from apps.lifestyleApps tb FIXME this needs to be client side
$appBoxes = getInstalledAppsForLandingPage( "news/info" );

?>

<section class="landing" >
	<div class="titleHeader">
		<i class="fa fa-info" ></i> News & information
	</div>

	<div class="nav-boxes" style="border: 2px solid red" >
		<!-- server or client to write app nav boxes here NB HAVE A SOLID RED BORDER TO DIFF FROM INSTALLED APPS -->
		<?=  $appBoxes ?>
		<div class="nav-box"> 
			<a href="help/help-info.php"><h3>Learn more</h3><i class="fa fa-mortar-board"></i></a>
		</div>
	</div>

</section>

<script src="/apps/apps.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
