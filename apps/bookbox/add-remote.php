<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<!-- #################################  upload books #########################################-->
<section class="main-content" >

	<div class="titleHeader">
	 <i class="fa fa-thumb-tack" ></i>  Add book from internet
	</div>

	<div class="subTitleHeader">
		<a href="index.php">Go back</a>
	</div>

	<div id="main" class="bb-container ">

		<legend>What is the book internet address?</legend>
		<input id="book-url" type="url" class="bb-input" placeholder="https://webresources.com/the_book_I_want.pdf" /> 

		<legend>Title (needed)</legend>
		<input id="book-title" type="text" class="bb-input"   /> 

		<legend>Author (needed)</legend>
		<input id="book-author" type="text" class="bb-input"  />

		<legend>Genre (optional)</legend>
		<select id="genre-select" class="bb-select" > 
			<option value=0 >Choose</option>
        </select>

		<legend>Who do you want to share this with?</legend>
		<select id="group-select" class="bb-select" > 
        </select>

		<legend>Tags (optional)</legend>
		<input id="book-tags" type="text" class="bb-input"  placeholder="optional keywords to tag it" maxlength="200" /> 

		<legend>Comment (optional)</legend>
		<div id="book-comment" contentEditable="true"  ></div> 

        <legend>Do you want to save a copy to your Brainbox?</legend>
        <p>If you don't save a copy, the original might disappear ... </p>
        <input type="checkbox" id="download-original" />

	    <button id="add-remote-book" class="inputBtn colour2 textcolour5">+</button>

	</div>

</section>
<script src="common.js" ></script>
<script src="/lib/js/nicEdit.js" ></script>
<script src="add-remote.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>