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
		<i class="fa fa-handshake-o"></i> Pay a regular person for a mixed bag
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> >
		<span onclick="window.location='mixed-nav.php'" >Book a mixed payment</span>
	</div>

	<div class="finished-container">

		<a href="../supplier-mixed-cash-payment.php" >
		  <button>Cash payment</button>
		</a>

		<a href="../supplier-mixed-bank-payment.php" >
		  <button>Bank payment</button>
		</a>
		
		<a href="../supplier-mixed-credit.php" >
		  <button>On credit</button>
		</a>

		<a href="../supplier-mixed-credit-card.php" >
		  <button>Credit or store card</button>
		</a>

	</div>

</section>
