<?php
/*

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		<i class="fa fa-handshake-o"></i> Pay a one-off to someone
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> >
		<span onclick="window.location='expense-nav.php'" >Book a payment</span>
	</div>

	<div class="finished-container">

		<a href="../random-cash-payment.php" >
		  <button>Cash payment</button>
		</a>

		<a href="../random-bank-payment.php" >
		  <button>Bank payment</button>
		</a>
		
		<a href="../random-credit-card.php" >
		  <button>Credit or store card</button>
		</a>

	</div>

</section>
