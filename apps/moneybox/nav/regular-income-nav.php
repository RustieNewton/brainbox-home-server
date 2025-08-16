<?php
/*

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		Income from regular payer
	</div>

	<div class="subTitleHeader" >
	<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
	<span onclick="window.history.back()" >Book income</span>
	</div>

	<div class="finished-container">

		<a href="../regular-cash-income.php" >
		  <button>Cash receipt</button>
		</a>

		<a href="../regular-bank-income.php" >
		  <button>Bank receipt</button>
		</a>
		
		<a href="../receivable-credit.php" >
		  <button>On credit</button>
		</a>

		<a href="../receivable-settle-cash.php" >
		  <button>Settle by cash</button>
		</a>
		<a href="../receivable-settle-bank.php" >
		  <button>Settle by bank</button>
		</a>

	</div>

</section>
