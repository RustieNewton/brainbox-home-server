<?php
/*
    navigation for paying in cash to a bank
        paying cash received from 
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		<i class="fa fa-credit-card"></i> Book income
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.history.back()" >Go back</span>
	</div>

	<div class="finished-container">

		<a href="../nav/regular-income-nav.php" >
		  <button >Regular income</button>
		</a>
		
		<a href="../nav/non-regular-income-nav.php" >
	  		<button >Anyone else</button>
		</a>
		
		<a href="../cash-deposit.php" >
		  <button>Cash deposit</button>
		</a>

	</div>
	

	</div>

</section>

