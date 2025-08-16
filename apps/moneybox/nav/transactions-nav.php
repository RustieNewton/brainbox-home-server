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
		<i class="fa fa-handshake-o"></i> Transactions
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.history.back()" >Go back</span>
	</div>

	<div class="finished-container">
	<h2>Search</h2>
	<a href="cashflow/search.php" >
	  <button>Search</button>
	</a>

	<h2>Money out</h2>
	<a href="payments-nav.php" >
	  <button >One-off</button>
	</a>
	<a href="suppliers-nav.php" >
	  <button >Direct debits</button>
	</a>
	<a href="suppliers-nav.php" >
	  <button >Standing orders</button>
	</a>

	<h2>Money in</h2>
	<a href="income-oneoff.php" >
	  <button >One-off</button>
	</a>
	<a href="income-nav.php" >
	  <button >Direct debits</button>
	</a>
	<a href="income-nav.php" >
	  <button >Standing orders</button>
	</a>
	

	<h2>Move money</h2>
	<a href="cash-withdrawal.php" >
	  <button>Withdrawal</button>
	</a>
	<a href="cash-deposit.php" >
	  <button>Deposit</button>
	</a>
	<a href="cash-transfer.php" >
	  <button>Transfer</button>
	</a>


	</div>

</section>
