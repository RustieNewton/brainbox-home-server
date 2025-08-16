<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-calculator" ></i> Home Books
	</div>

	<div class="nav-boxes">
	    <div class="nav-box"> <a href="nav/out-nav.php" >
			<h3>Money out</h3><i class="fa fa-gbp"></i></a>
	    </div>
	    <div class="nav-box"> <a href="nav/income-nav.php" >
			<h3>Money in</h3><i class="fa fa-gbp"></i></a>
	    </div>
	    <div class="nav-box"> <a href="transfer.php" >
			<h3>Transfer money</h3><i class="fa fa-gbp"></i></a>
	    </div>
	    <div class="nav-box"> <a href="shopping.php" >
			<h3>Shopping list</h3><i class="fa fa-list"></i></a>
	    </div>
	    <div class="nav-box"> <a href="nav/accounts-payable-nav.php" >
			<h3>People I pay</h3><i class="fa fa-user-o"></i></a>
	    </div>
	    <div class="nav-box"> <a href="nav/accounts-receivable-nav.php" >
			<h3>People paying me</h3><i class="fa fa-user-o"></i></a>
	    </div>
	    <div class="nav-box"> <a href="/apps/properties/" >
			<h3>Property</h3><i class="fa fa-home"></i></a>
	    </div>
	    <div class="nav-box"> <a href="/apps/vehicles/" >
			<h3>Vehicles</h3><i class="fa fa-car"></i></a>
	    </div>
	    <div class="nav-box"> <a href="/apps/inventory/" >
			<h3>Household stuff</h3><i class="fa fa-umbrella"></i></a>
	    </div>
	    <div class="nav-box"> <a href="/apps/pets/" >
			<h3>Pets</h3><i class="fa fa-paw"></i></a>
	    </div>
	    <div class="nav-box"> <a href="/apps/growbox/" >
			<h3>Garden plants</h3><i class="fa fa-leaf"></i></a>
	    </div>
	    <div class="nav-box"> <a href="/apps/collectibles/" >
			<h3>Collectibles</h3><i class="fa fa-glass"></i></a>
	    </div>
	    <div class="nav-box"> <a href="/apps/investments/" >
			<h3>Investments</h3><i class="fa fa-gbp"></i></a>
	    </div>
	    <div class="nav-box"> <a href="/apps/savings/" >
			<h3>Savings</h3><i class="fa fa-gbp"></i></a>
	    </div>
	    <div class="nav-box"> <a href="nav/banks-nav.php" >
			<h3>Bank accounts</h3><i class="fa fa-bank"></i></a>
	    </div>
	    <div class="nav-box"> <a href="cards.php" >
			<h3>Debit cards</h3><i class="fa fa-credit-card"></i></a>
	    </div>

	    <div class="nav-box"> <a href="credit-cards.php" >
			<h3>Credit cards</h3><i class="fa fa-credit-card"></i></a>
	    </div>
	    <div class="nav-box"> <a href="nav/reports-nav.php"  >
			<h3>Reports</h3><i class="fa fa-bar-chart"></i></a>
	    </div>
	    <div class="nav-box"> <a href="nav/tax-nav.php"  >
			<h3>Tax</h3><i class="fa fa-percent"></i></a>
	    </div>
	    <div class="nav-box"> <a href="nav/sets-nav.php"  >
			<h3>Manage accounts</h3><i class="fa fa-pencil"></i></a>
	    </div>

	</div>

</section>
<script>
	const appName = "home books";
</script>
<script src="/apps/apps.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>

