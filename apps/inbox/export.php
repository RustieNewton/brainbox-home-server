<?php
/*
	* UI to print out a users 
		principal email username for each domain they control
		any aliases for their username

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
?>

<section class="main-content">

	<div class="titleHeader ">
		<i class="fa fa-cloud-download"></i> Export emails
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main>
	<h2>how to emails</h2>
		<pre>

		choose a format csv, sql, html
		click a button
		get a download file

		</pre>
	</main>
	
</section>
<script src="common.js"></script>
<?php 
 include $webUIRoot .  "footer.php";
?>
