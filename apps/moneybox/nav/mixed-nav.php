<?php
/*
    navigation for making a mixed payment (expense and asset )
dr  asset acc     10
dr  asset acc     5
dr  expense    7
cr  bank acc  22

or
cr  supplier
cr  supplier
cr  bank acc
data to send
book trans 1st
we need to create a new inventory acc for each household item

then offer to put more data in for each asset item

when match bank import to transactions
get last import date
get list of bank transactions ( cr or dr = bank acc ) since last import date
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		<i class="fa fa-credit-card"></i> 
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.history.back()" >Go back</span>
	</div>

	<div class="finished-container">

		<a href="../nav/mixed-payment-supplier-nav.php" >
		  <button >Repeat person</button>
		</a>
		
		<a href="../nav/mixed-payment-random-nav.php" >
	  		<button >Single use person</button>
		</a>
		
    </div>

</section>

