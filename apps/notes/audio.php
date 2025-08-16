<?php
/*
	/apps/notes/audio.php
	
	capture a still image with getUserMedia() and post to server
	getUserMedia() capture a video stream
	on button click take a still from the video stream
	pass it to canvas element to display
	pass it to a media variable
	on clicking 'submit' create a form, add the media variable, post to server, capture reply, display

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<section class="titleHeader ">
		<i class="fa fa-microphone"></i> Audio note
	</section>

	<section class="subTitleHeader" > 
		<a href="index.php" >Go back</a>
	</section>
	<!-- signed out warning -->
	<div id="warning-container"></div>

	<main id="main" style="padding: 10px 20px">

		<i class="fa fa-microphone" style="font-size:x-large" ></i>	
		<div id="messageElement"  style="margin-bottom: 15px;font-size:large"	></div>

		<button type=button id="start-audio" class="bb-btn  colour4 textcolour5" >Start</button>
		<button type=button id="pause-audio" class="bb-btn  colour1 textcolour5" >Pause</button>
		<button type=button id="stop-audio"  class="bb-btn  colour7 textcolour5" >Stop</button>
		<button type=button id="retry-audio" class="bb-btn  colour4 textcolour5" >Start again</button>
		<button type=button id="send-audio"  class="bb-btn  colour2 textcolour5" >Send</button>

		<!-- snackbar container -->
		<div id="snackbar"></div>
		<!-- sign in modal -->
		<div id="signin-container"></div>

	</main>

</section>
<script src="common.js" ></script>
<script src="audio.js" ></script>

<?php
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>