<?php
/*
	* data passed in URL
		REQUEST[v]  ie ?v=/hdd/videos/videoAlbum/video_to_play.mp4
	or
		REQUEST[url] ie ?url=https://www.youtube.com/embed/XGSy3_Czz8k

	* src may be 
		movie uploaded		/srv/usb/movies/
		internet video youtube, vimeo, dTube 
		brainboxTube  users share videos

	*	TODO a recorded streamed tv show

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<div class="subTitleHeader">	
		<span onclick="window.history.back()" class="arrowNavElement" >Return to movies</span>
		&nbsp;
		||&nbsp;
		<span onclick="window.close()" class="arrowNavElement" >Close</span>
	</div>

	<main id="main">
		<div id="video-container" >

			<!-- https://developer.mozilla.org/en-US/docs/Web/HTML/Element/video -->
			<!-- https://developer.mozilla.org/en-US/docs/Web/API/HTMLMediaElement = time,vol,duration and more-->
			<video poster="" preload="metadata"  crossorigin="anonymous" disablepictureinpicture=true disableremoteplayback=true > 
				<source src="" type="video/mp4" />
				<!-- <source src="" type="video/mp4;codecs='avc1.42E01E, mp4a.40.2'" />  -->
				<source src="" type="video/ogg" />
				<source src="" type="video/webM" /> 
				<!-- <track kind="subtitles" src="subtitles_es.vtt" srclang="es" label="Spanish" /> -->

				Your browser does not support HTML5 video.
			</video>

			<div id="controls-container" >
				<button id="toggle-fullscreen" class="arrowNavElement bb-btn colour2 textcolour5" >Full screen</button>
				<button id="toggle-play" class="arrowNavElement navInitElem bb-btn colour2 textcolour5" >Play</button>
				<button id="restart" class="arrowNavElement bb-btn colour2 textcolour5" >Restart</button>
				<button id="fastfwd" class="arrowNavElement bb-btn colour2 textcolour5" >>></button>
				<button id="rewind" class="arrowNavElement bb-btn colour2 textcolour5" ><<</button>	
				<button id="show-movie-options" class="arrowNavElement bb-btn colour2 textcolour5" >Options</button>
				<div>
					<input id="seekslider" type="range" value=0 min=0 max=100 step=1 />
					<span id="curr-time-text" ></span> / <span id="dur-time-text" ></span>
				</div>
			</div>

			<!-- for external sources ... 
			FIXME what can I do with this? -->
			<iframe class="hidden" frameborder="0" allowfullscreen  ></iframe> 
			
			<section id="options-container" class="hidden" >
				<div>
					<!-- copy video link -->
					<p>Copy movie link to your clipboard</p>
					<button id="copy-movie-link"  class="bb-btn colour2 textcolour5" >Copy movie link</button>
				</div>
				<div>
					<label>Title</label>  
					<input name="Title" id="movie-title" type="text" value="" class="arrowNavElement" />
					<button id="change-title" class="bb-btn colour2 textcolour5 arrowNavElement">Change title</button>
					<p>Rated: <span id="rated-display" ></span></p>
				</div>

				<div id="get-data-container" class="hidden" >
					<input name="Year" id="input-year" placeholder="enter a film year to search" class="arrowNavElement" /> 
					<button id="get-movie-data" class="bb-btn colour2 textcolour5 arrowNavElement"  >Get data</button> 
				</div>

				<div id="show-modal-container" class="hidden" >
					<button id="show-movie-modal" class="bb-btn colour2 textcolour5 arrowNavElement" >Movie details</button> 
				</div>

				<div>
					<p>Click to capture the still movie image to represent the movie when searching</p>
					<button id="capture-poster" class="bb-btn colour2 textcolour5 arrowNavElement" >Capture thumbnail</button> 
				</div>

				<div id="record-video-container" class="hidden" >
					<!-- record video which is not already on the server -->
					<p>Click to record the video stream</p>
					<button id="capture-stream"  class="bb-btn colour2 textcolour5">Record video</button> 
				</div>
				<div>
					<!-- delete the video -->
					<p>Delete the movie temporarily, you can get it back</p>
					<button id="bin-movie"  class="bb-btn colour2 textcolour5 arrowNavElement" >Bin movie</button>
				</div>
				<div>
					<p>Permanently delete the movie, this cannot be undone</p>
					<button id="delete-movie" class="bb-btn colour2 textcolour5 arrowNavElement" >Delete movie</button> 
				</div>
			</section>

			<div id="snackbar" ></div>
			
		</div>
	</main>
	
</section>
<script src="common.js" ></script>
<script src="moviesPlayer.js" ></script>