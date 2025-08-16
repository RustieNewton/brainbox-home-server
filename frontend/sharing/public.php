<?php
/*
	interface to manage documents available to the world
	the public dir is /srv/public on the server fs

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<section class="titleHeader ">
		<i class="fa fa-comment-o" ></i> Public documents
	</section>

	<section class="subTitleHeader" > 
		<a href="index.php" >Go back</a></span>
	</section>

	<main id="main" class="bb-container" >
		<h2>What is it?</h2>
		<p>You can put files into a public place where anyone in the world can get it. You can share a document, or photo, or video with people.</p>
		<h2>Is it safe?</h2>
		<p>Yes, they can only see documents you add, you control what is there</p>
		<h2>Can I see it?</h2>
		<p>Yes,it is here  <a href="publicFileList.php" >Open</a> </p>
		<h2>How do I do it?</h2>
		<p>You can share a document, video or photo by finding it in the applicable app, you will find a button to share it</p>
	</main>

	<!-- the snackbar div -->
	<div id="snackbar" ></div>

	<!-- a modal to add  a new group -->
	<div id="modal-container" ></div>

</section>

<script src="common.js"></script>
<script src="group-names.js"></script>

<?php
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>