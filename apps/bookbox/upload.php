<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<!-- #################################  upload books #########################################-->
<section class="main-content" >

	<div class="titleHeader">
	 <i class="fa fa-thumb-tack" ></i>  Upload books
	</div>

	<div class="subTitleHeader">
		<a href="index.php">Go back</a>
	</div>

	<div id="main" class="bb-container ">

		  <legend>Select your book(s)</legend>
		  <input type="file" id="file-input" name="my_file" /> 

		  <legend>Title:</legend>
		  <input type="text" class="w3-select" id="bookTitle"  required /> 

		  <legend>Author:</legend>
		  <input type="text" class="w3-select" id="bookAuthor" required />

		  <legend>Genre:</legend>
		  <input type="text" class="w3-select" id="genre" placeholder="optional genre" maxlength="100" /> 

		  <legend>Tags:</legend>
		  <input type="text" class="w3-select" id="tags" placeholder="optional keywords to tag it" maxlength="200" /> 

		  <legend>Comment:</legend>
		  <div contentEditable="true" id="comment" style="border: 1px solid gray"></div> 

		  <button id="add" class="inputBtn colour2 textcolour5">+</button>

	</div>

</section>

<script src="books.js" ></script>
