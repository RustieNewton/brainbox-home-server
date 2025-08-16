<?php
/*
    navigation for making a payment

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		<i class="fa fa-credit-card"></i> Money going out
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.history.back()" >Go back</span>
	</div>

	<div class="finished-container">


		<a href="../nav/keep-nav.php" >
		  <button >Something to keep</button>
		</a>
		
		<a href="../nav/expense-nav.php" >
	  		<button >Something to use up</button>
		</a>
		
		<a href="../nav/mixed-nav.php" >
	  		<button >Both!</button>
		</a>

		<a href="../nav/expense-nav.php" >
	  		<button >A service</button>
		</a>

		<a href="../nav/invest-nav.php" >
		  <button>Saving or investing</button>
		</a>

	</div>
	

	</div>

</section>

