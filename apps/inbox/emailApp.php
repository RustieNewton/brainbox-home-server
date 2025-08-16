<?php
/*
    emailsApp.php
    show emails in a list, edit and delete them
    a select list will offer
	unread
	unlabelled sent
	labels a-z, including unlabelled

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-paper-plane"></i> Emails
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>


	<main id="main">
		<!-- search emails -->
		<input id="search-input" class="bb-input" placeholder="type to search content" />

		<!-- add item -->
		<button id="add-email" type="button" class="inputBtn colour2 textcolour5" title="add" >&#43;</button>

		<!-- select list for unread,read,starred, binned etc here -->
		<select id="filter-select" class="bb-select" >
			<option value="unread" selected >Unread</option>
			<option value="read" >Read</option>
			<option value="sent" >Sent</option>
			<option value="starred" >Starred</option>
			<option value="unstarred" >Not starred</option>
			<option value="binned" >Binned</option>
			
		</select>
		<!-- select list here -->
		<select id="labels-select" class="bb-select" ></select>

		<!-- list emails here -->
		<div id="items-container"></div>


	</main>
	
</section>
<script src="common.js"></script>
<script src="email.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>

