<?php
/*
    copy selected music to a USB stick stuck the server
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-music"></i> Export music
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main id="main">
	
		<div>
			<ul>
				<li>give some instructions</li>
				<li>a simpler version would allow only albums and only 1 at a time</li>
				<li>search action for an album or a track</li>
				<li>select action, deselect action</li>
				<li>may need select USB action, so need to list USB devices</li>
				<li>copy selected action</li>
				<li>ep must take a list of album real paths or track realpaths and iterate and cp to USB destination realpath - use copy() or exec("command str")</li>
				<li>work in the background</li>
			</ul>		
		</div>

		<!-- search 
		<input id="search-input" placeholder="type to search your music" autocomplete="off" />
		-->
		<!-- list search result items here 
		<div id="items-container"></div>
		-->
	</main>

</section>
<script src="common.js" ></script>
<script src="export.js" ></script>

<?php 
include $webUIRoot . "footer.php";
?>