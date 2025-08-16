<?php
/*
	export books
	TODO how is this going to work??
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
?>

<section class="main-content">

	<div class="titleHeader">
		<i class="fa fa-book textcolour7"  ></i> Export your books
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Return</a>
	</div>

	<main id="main" class="bb-container">
		how is this going to work?
	</main>

</section>

<?php
	// section C
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
<script src="common.js" ></script>
<script>
function initApp() {
	console.log("export loaded, js in html, UFN");
}
</script>