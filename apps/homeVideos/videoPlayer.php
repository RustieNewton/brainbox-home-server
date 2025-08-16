<?php
/*
	data passed as GET request
		GET[v]  ie /hdd/videos/videoAlbum/video_to_play.mp4

	* 2 poss urls 
		1) Brainbox hosted 
		2) web hosted video

	* src may be 
		user video 		/srv/usb/videos/ 
		movie uploaded		/srv/usb/movies/
		TODO a recorded streamed tv show
		youtube video or 
		other internet video
		dTube
		brainboxTube  users share videos

	* TODO handle youtube video urls 
	* TODO and dTube urls
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

//$h = "315";
$w = "620";

/*
$db = "videos";
$connection = mysql_connect( $s, $u, $p, $db ); 
//fetch video or movie data
$sql = "
SELECT subject FROM `videos` WHERE `filePath`='{$_GET['v']}' AND serveruserID = '{$_SESSION['serveruserID']}'
UNION 
SELECT subject FROM `media`.`movies` WHERE `filePath`='{$_GET['v']}' OR `url`='{$_GET['v']}' AND serveruserID = '{$_SESSION['serveruserID']}'";
$query = mysqli_query($connection,$sql);

if($query):
	$result = mysqli_fetch_assoc($query);
else:
	echo mysqli_error($connection);
endif;
*/
//set url for Brainbox server hosted videos 
$url = $_REQUEST['v']; 

if(!isset($_REQUEST['v'])): 
	die('oops, you haven\'t specified a video to play.');
endif;
//print page with <video> tags
?>
<section >
	<div class="subTitleHeader">
		<span onclick="window.close()" >Close</span>
	</div>

	<div class="inputForm">

		<video width="<?= $w ?>"  controls> <!--removed height="<?= $h ?>" nb poster=.. attribute shows an image -->

			<source src="<?= $url ?>" type="video/mp4;codecs='avc1.42E01E, mp4a.40.2'" > 
			<source src="<?= $url ?>" type="video/ogg">
			<source src="<?= $url ?>" type="video/webM"> 

			Your browser does not support HTML5 video.
		</video>
		<h4>Press Enter for the awesome fullscreen experience. Press again to exit fullscreen</h4>

		<legend>Subject</legend>  
		<input name=subject type=text style="width:350px" value="<?= $result['subject'] ?>" />
		<button id="change-title" >Change title</button> 

		<legend>People in the video</legend>  
		<input name=people type=text style="width:350px" placeholder="type a name" />

		<button id="tag-some-people" >Tag people</button>
		<button id="get-film-data" >Film data</button> 
		<input name=filmYear placeholder="enter a film year to search" /> 
		<button id="get-film-data" >Get film data</button> 

	</div>
</section>

<script>
//fullscreen API
document.addEventListener("keydown", function(e) {
	//IF enter key is pressed, toggle

	if (e.keyCode == 13) {
		toggleFullScreen();
	}

}, false )

var videoElement = document.querySelector("video");
    
function toggleFullScreen() {
    if (!document.mozFullScreen && !document.webkitFullScreen) {
      if (videoElement.mozRequestFullScreen) {
        videoElement.mozRequestFullScreen();
      } else {
        videoElement.webkitRequestFullScreen(Element.ALLOW_KEYBOARD_INPUT);
      }
    } else {
      if (document.mozCancelFullScreen) {
        document.mozCancelFullScreen();
      } else {
        document.webkitCancelFullScreen();
      }
    }
}
//TODO nb we either need to fetch film data for the first time from API or fetch it from the db
var changeTitleBtn = document.querySelector('#change-title');
changeTitleBtn.addEventListener('click', function (e) {
	alert('change film title!')

});

var getFilmDataBtn = document.querySelector('#get-film-data');
getFilmDataBtn.addEventListener('click', function (e) {
	alert('get some data!')

});

var tagSomePeopleBtn = document.querySelector('#tag-some-people');
tagSomePeopleBtn.addEventListener('click', function (e) {
	alert('tag some people!')

});

</script>

<?php
	include './footer.php'; 
?>
