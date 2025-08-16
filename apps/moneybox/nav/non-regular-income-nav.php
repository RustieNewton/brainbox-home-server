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
		<i class="fa fa-handshake-o"></i> Receive one-off income
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.history.back()" >Go back</span>
	</div>

	<div class="finished-container">

		<a href="../random-cash-income.php" >
		  <button>Cash receipt</button>
		</a>

		<a href="../random-bank-income.php" >
		  <button>Bank receipt</button>
		</a>
		
	</div>

</section>
