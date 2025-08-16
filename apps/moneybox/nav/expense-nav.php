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
		<i class="fa fa-credit-card"></i> Book a payment
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.history.back()" >Go back</span>
	</div>

	<div class="finished-container">

		<a href="../nav/payment-supplier-nav.php" >
		  <button >Repeated person</button>
		</a>
		
		<a href="../nav/payment-random-nav.php" >
	  		<button >Random person</button>
		</a>
		
		<a href="../cash-withdrawal.php" >
		  <button>Cash withdrawal</button>
		</a>

	</div>
	

	</div>

</section>

