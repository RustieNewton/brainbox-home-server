<?php
	include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
	include $webUIRoot . "/htmlHeader.php";
	
	//section A
	include $webUIRoot . "/navBar.php";
?>
<!-- section B -->
<section class="main-content" >

	<section class="titleHeader ">
		<i class="fa fa-list"></i> RSS feeds
	</section>

	<section class="subTitleHeader">
		<a href="index.php" >go somewhere but I don't know where yet</a>
	</section>

	<main id="main" >

		<h4>Select an RSS source to view</h4>
		<select id="sourceSelector" class="bb-select"></select>
		<!-- channel > title >   channel > image > url -->
		<div id="rss-title"></div>

		<div id="items"></div>

	</main>

</section>

<script src="rss.js" ></script>