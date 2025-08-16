<?php
/*
    navigation for transaction reports
    report-nav.php
    choices are
		income
		expenses
		assets
		profit and loss
		balance sheet

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		Transaction reports
	</div>

	<div class="subTitleHeader" >
		<span onclick="window.location='/homebooksLanding.php'" >Landing</span> > 
		<span onclick="window.history.back()" >Go back</span>
	</div>

	<div class="finished-container">

		<a href="../transactions-income.php" >
			<button >Income</button>
		</a>

		<a href="../transactions-expenses.php" >
			<button >Expenses</button>
		</a>

		<a href="assets-nav.php" >
			<button >Assets</button>
		</a>

		<a href="../reports/PL.php" >
			<button >Profit and loss</button>
		</a>

		<a href="../reports/BS.php" >
			<button >Balance sheet</button>
		</a>

	</div>

</section>
