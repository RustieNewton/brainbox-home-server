<?php
/*
    navigation for listing assets
    assets-nav.php
    choices are
		properties
		vehicles
		inventory
		savings
		collectibles
		pets
		investments

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		List assets
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.history.back()" >Go back</span>
	</div>

	<div class="finished-container">
		<a href="/apps/properties/list.php" >
			<button >Properties</button>
		</a>
		<a href="/apps/vehicles/list.php" >
			<button >Vehicles</button>
		</a>
		<a href="/apps/inventory/list.php" >
			<button >Household stuff</button>
		</a>
		<a href="/apps/pets/list.php" >
			<button >Pets</button>
		</a>
		<a href="/apps/investments/list.php" >
			<button >Investments</button>
		</a>
		<a href="/apps/savings/list.php" >
			<button >Savings</button>
		</a>
		<a href="/apps/collectibles/list.php" >
			<button >Collectibles</button>
		</a>
	</div>

</section>
