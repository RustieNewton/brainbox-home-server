<?php
/*
	/apps/notes/video.php
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<section class="titleHeader ">
		<i class="fa fa-video-camera"></i> Video note
	</section>

	<section class="subTitleHeader" > 
		<a href="index.php" >Go back</a>
	</section>

	<!-- signed out warning -->
	<div id="warning-container"></div>

	<main id="main" >
		<video id="video" width="420" height="340" style="border: 1px black solid; display:block"  ></video>

		<button id="start" class="bb-btn colour4 textcolour5">Start</button>
		<button id="pause" class="bb-btn colour3 textcolour5">Pause</button>
		<button id="stop" class="bb-btn colour7 textcolour5">Stop</button>
		<button id="send" class="bb-btn colour2 textcolour5">Send</button>

		<!-- snackbar container -->
		<div id="snackbar"></div>

		<!-- sign in modal -->
		<div id="signin-container"></div>

	</main>
</section>

<script src="common.js" ></script>
<script src="video.js" ></script>

<?php
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>