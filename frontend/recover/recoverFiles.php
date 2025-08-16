<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER['DOCUMENT_ROOT'] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-undo" ></i> File recovery
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a>
	</div>

	<main id="main" class="bb-container">
		<div id="recovery-explanation">
		  <h3>What is File Recovery?</h3>
		  <p>
		    Sometimes, things go wrong — maybe you accidentally deleted a file, or saved over something important by mistake. 
		    <strong>File recovery</strong> is like a time machine or a magic "undo" button. 🪄
		  </p>
		  <p>It helps you get back:</p>
		  <ul>
		    <li>A photo or video you lost 📷🎥</li>
		    <li>A file that was deleted by accident 🗑️</li>
		    <li>An older version of a document before it got changed ✏️</li>
		  </ul>
		  <p>
		    Think of it like going back in time to find your favorite toy after it got lost. 
		    <strong>File recovery</strong> lets you look at how things were before, and bring them back!
		  </p>
		  <h3>How do I do it?</h3>
		  <p>
		  	Good question, well presented. It depends on how you set it up.  Files have to be saved first, for you to get them back. There is no automatic file backup.  There are a number of methods.
		  </p>
		  <p>
		  	You need to go to setup and choose <a href="/backup/syncMethods.php" >here</a>
		  </p>
		</div>
	</main>
</section>


<?php 
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

