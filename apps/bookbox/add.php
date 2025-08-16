<?php
/*
	a UI page to a add a physical book
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-book textcolour2"></i> Add a digital book
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Return</a>
	</div>

	<main id="main" class="bb-container">

		<!-- fetch all account sets on selected fetch line2 below and pop select list-->
		<legend>Which set of accounts?</legend>
		<select id="set-select" class="bb-select"></select>

		<!-- TODO sort this out, there may only be one account -->
		<legend>What type of book?</legend>
		<select id="line-select" class="bb-select"></select>

		<legend>ISBN number?</legend> 
		<input type="file" id="isbn" class="bb-input" />
		<p>scan it from your phone</p>
		
		<legend>Author?</legend> 
		<input type="text" id="author" class="bb-input" placeholder="Thomas Mann" />

		<legend>Title?</legend> 
		<input type="text" id="title" class="bb-input" placeholder="Death in Venice" />

		<!-- FIXME populate this from somewhere, datakey or db tb -->
		<legend>Genre?</legend> 
		<select id="genre-select" class="bb-select"></select>

		<button id="add-book-account" class="inputBtn colour2 textcolour5" >+</button>

		<!-- snackbar 
		<div id="snackbar"></div>-->
	</main>
	
</section>
<?php
	// section C
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
<script src="/lib/js/nicEdit.js" ></script>
<script src="common.js" ></script>
<script src="add.js" ></script>
