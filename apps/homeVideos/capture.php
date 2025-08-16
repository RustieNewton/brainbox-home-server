<?php
/*
	* take user content from device camera with getUserMedia()
	* pass to server
	* could be the basis of 
		videoCall
		babyCam
				
	*  nb door intercom is like this 

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

//video initial size
$w = "auto"; //"620";

//$connection = connectToDb();
//$sql = "SELECT * FROM `media`.`videos` WHERE `filePath` = '{$_GET['v']}'";
//$query = mysqli_query($connection,$sql);
//$result = mysqli_fetch_assoc($query);

?>

<div class="inputForm">

	<video width="<?= $w ?>" poster="/images/videoDefault.png" controls> <!-- nb poster=.. attribute shows an image -->
		<source src="" > 
		Your browser does not support HTML5 video.
	</video>

	<div>
		<button id="start-recording" >Record</button>
		<button id="pause-recording" >Pause</button>
		<button id="stop-recording" >Stop</button>
		<button id="save-recording" >Save</button>
		<button id="reset-recording" >Start again</button>
	</div>

</div>

<script>

var startBtn = document.querySelector('#start-recording');
var pauseBtn = document.querySelector('#pause-recording');
var stopBtn = document.querySelector('#stop-recording');
var saveBtn = document.querySelector('#save-recording');
var resetBtn = document.querySelector('#reset-recording');

//TODO listen for clicks handler

</script>

<?php 
include $_SERVER['DOCUMENT_ROOT'] . '/footer.php'; 

?>
