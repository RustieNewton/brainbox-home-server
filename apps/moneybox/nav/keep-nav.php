<?php
/*
    navigation for buying assets

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		<i class="fa fa-credit-card"></i> Buying stuff
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.history.back()" >Go back</span>
	</div>

	<div class="finished-container">

		<a href="/apps/inventory/add.php" >
		  <button >Household stuff</button>
		</a>
		
		<a href="/apps/vehicles/add.php" >
	  		<button >Vehicles</button>
		</a>
		
		<a href="/apps/pets/add.php" >
	  		<button >Pets</button>
		</a>

		<a href="/apps/garden/add.php" >
		  <button>Garden and plants</button>
		</a>

		<a href="/apps/properties/add.php" >
		  <button>Property or real estate</button>
		</a>
	</div>
	

	</div>

</section>

