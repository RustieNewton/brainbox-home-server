<?php
/*
<!-- #################################  bookmarks inputs #########################################-->
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-upload "></i>  Upload bookmarks
	</div> 

	<div class="subTitleHeader" > 
		<a href="landing.php" >Go back</a>
	</div>

	<main class="inputForm" > 

		<form>

			<div>
			<legend>Select a file:</legend>	
			<input type="file" name="filename" required />
			</div> 	

			<button type="submit" class="inputBtn colour2 textcolour5">+</button>

		</form>	

		<div>

		<legend>Scan your computer or device for bookmarks:</legend>	
			<button onclick="alert('lets hop to it')">Scan</button>
		</div> 	

	</main>

</section>
<script src="functions.js" ></script>
<script src="bookmarks.js" ></script>
<?php 
include './footer.php'; 
?>

