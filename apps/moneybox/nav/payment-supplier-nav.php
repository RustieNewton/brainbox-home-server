<?php
/*
    navigation for transactions
    transctions-nav.php
    choices are
	search
	manage regular payment
	manage regular income
	one off payments
	one off income

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		<i class="fa fa-handshake-o"></i> Pay a repeated person
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> >
		<span onclick="window.location='expense-nav.php'" >Book a payment</span>
	</div>

	<div class="finished-container">

		<a href="../supplier-cash-payment.php" >
		  <button>Cash payment</button>
		</a>

		<a href="../supplier-bank-payment.php" >
		  <button>Bank payment</button>
		</a>
		
		<a href="../supplier-credit.php" >
		  <button>On credit</button>
		</a>

		<a href="../supplier-settle-cash.php" >
		  <button>Settle owed by cash</button>
		</a>
		<a href="../supplier-settle-bank.php" >
		  <button>Settle owed by bank</button>
		</a>

		<a href="../supplier-credit-card.php" >
		  <button>Credit or store card</button>
		</a>

		<a href="supplier-mandates.php" >
		  <button>Mandates</button>
		</a>

	</div>

</section>
