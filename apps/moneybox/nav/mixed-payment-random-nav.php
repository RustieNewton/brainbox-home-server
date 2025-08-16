<?php
/*

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		<i class="fa fa-handshake-o"></i> Pay random person for mixed bag
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> >
		<span onclick="window.location='mixed-nav.php'" >Book a mixed payment</span>
	</div>

	<div class="finished-container">

		<a href="../random-mixed-cash-payment.php" >
		  <button>Cash payment</button>
		</a>

		<a href="../random-mixed-bank-payment.php" >
		  <button>Bank payment</button>
		</a>
		
		<a href="../random-mixed-credit-card.php" >
		  <button>Credit or store card</button>
		</a>

	</div>

</section>
