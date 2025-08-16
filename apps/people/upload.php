<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
?>

<!-- #################################  addressbk inputs #########################################-->
<section class="main-content" >
	<div class="titleHeader">
		<i class="fa fa-address-card-o "></i> Upload addressbook
	</div> 

	<div class="subTitleHeader" > 
		<a href="index.php">Back</a> | <a href="help/help-addressbook.php" >How to upload addressbook</a>
	</div>

	<div class="inputForm bb-container" id="main" >

		<form action="/addressbookUpload-2.php" method="POST" enctype="multipart/form-data">

		<button type="submit" class="inputBtn colour2 textcolour5">+</button>

		<legend>Select an addressbook file:</legend>
		<div><input type="file" name="addressbook" id="addressbook" /></div> 

		<legend>Select a source:</legend>	
		<div><input type="checkbox" name="proforma"> Proforma</div>
		<div><input type="checkbox" name="google"> Google</div>
		<div><input type="checkbox" name="outlook"> Outlook</div>
		<div><input type="checkbox" name="apple"> Apple</div>
		</form>
		
	</div>
</section>

<script src="people.js" ></script>

<?php
include $_SERVER['DOCUMENT_ROOT'] . '/footer.php';
?>
