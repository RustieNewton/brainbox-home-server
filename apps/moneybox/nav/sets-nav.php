<?php
/*
    navigation for making a payment
    payment-nav.php
    choices are
	cash
	bank account
	credit

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		<i class="fa fa-balance-scale"></i> Manage accounts
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.history.back()" >Go back</span>
	</div>

	<div class="finished-container">

		<a href="../sets-add.php" >
			<button >Add set</button>
		</a>

		<a href="../sets-list.php" >
			<button >List sets</button>
		</a>

		<a href="../accounts-close.php" >
			<button >Trial balance</button>
		</a>

		<a href="../accounts-close.php" >
			<button >Close</button>
		</a>

		<a href="../accounts-export.php" >
			<button >Export</button>
		</a>

	</div>

</section>
