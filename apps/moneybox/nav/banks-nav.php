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
		<i class="fa fa-bank"></i> Bank accounts
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.history.back()" >Go back</span>
	</div>

	<div class="finished-container">

		<a href="../bank-add.php" >
		<button >Add a bank</button>
		</a>

		<a href="../bank-account-add.php" >
		<button >Add bank account</button>
		</a>

		<a href="../banks-list.php" >
		<button >List bank accounts</button>
		</a>

		<a href="../transaction-import.php" >
		<button >Import transactions</button>
		</a>

		<a href="../reconciliation.php" >
		<button >Import rules</button>
		</a>

	</div>

</section>
