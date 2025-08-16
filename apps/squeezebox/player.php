<?php 
/*
	music player app
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section id="main-content">
	<div class="subTitleHeader" > 
		<span onclick="window.close()" >Close</span>
	</div>
	<!-- DISPLAY THE MUSIC PLAYER INTERFACE   -->
	<main class="audio-container">

		<!-- the player -->
		<div class="player-wrapper" >
		
			<div class="albumCover">
				<img id="album-image" height="400px" width="100%" src=""  />
			</div>
			
			<div class="albumTitles">
				<div id="artist" ></div>
				<div id="album"></div>
				<div id="first-release" ></div>
				<div id="genre" ></div>
			</div>
			
			<div id="song-title"></div>
			
			<!-- audio player goes here preload="auto" tabindex="0" controls=""  -->
			<audio id="audioPlayer" >
				<!-- flac file -->
				<source src="" type="audio/flac">
				<!-- wav file -->
				<source src="" type="audio/wav">
				<!-- mp3 file -->
				<source src="" type="audio/mp3">
				<!-- ogg vorbis file -->
				<source src="" type="audio/ogg">
				<!-- opus file -->
				<source src="" type="'audio/ogg'; codecs='opus'">
				<!-- weba file -->
				<source src="" type="audio/webm" >
				<!-- webm file -->
				<source src="" type="'audio/webm'; codecs='opus'">
				<!-- this apple codec and container is not yet supp by FF at Feb 2019  -->
				<source src="cafopus.caf" type='audio/x-caf; codecs="opus"'> 
				Sorry, your browser cannot play this type of audio.
			</audio>
			<div id="pauseNotice"></div>

			<!-- playlist buttons -->
			<!-- this is a CSS grid area -->
			<div class="playlistButtons">

				<button id="previous" class="row1" >&lt; Prev</button>
				<button id="playPause"class="row1" >Play</button> <!-- text set by js -->
				<button id="next" class="row1" >Next &gt;</button>

				<button id="repeat-album" class="row2" >Loop</button>
				<button id="stop"  class="row2" >Stop</button>
				<button id="repeat-track"  class="row2" >Repeat</button>

				<button id="playlist-data"  class="row3" >Playlist</button>
				<button id="muteBtn"  class="row3" ></button>  <!-- text set by js -->
				<button id="random" class="row3" >Shuffle</button>

				<div  class="row4" >More data!</div>
				<button id="track-data"  class="row5" >Track</button>
				<button id="album-data"  class="row5" >Album</button>
				<button id="band-data" class="row5" >Artist</button>
				
			</div>

			<div class="volume-container">
				Volume:&nbsp; <input type="range" id="vol-slider" min=0 max=10 value=6 />
			</div>
			
			<div class="time-container">
				<span id="current-time">00:00</span> 
				<progress id="progress-bar" value="0"></progress> 
				<span id="track-duration">00:00</span>
			</div>
		</div>

		<!-- </div> -->

		<!-- further album data  -->
		<div id="album-modal"></div>

		<!-- further track data  -->
		<div id="track-modal"></div>

		<!-- further band data  -->
		<div id="band-modal"></div>

		<!-- playlist modal  -->
		<div id="playlist-modal"></div>

		<!-- general modal nb we don't need all the containers above, just 1 will do  -->
		<div id="modal-container"></div>

		<!-- for searching emails -->
		<datalist id="datalist-container" ></datalist>

		<div id="snackbar" ></div>

	</main>

</section>

<script src="common.js"></script>
<script src="player.js"></script>

<?php 
include $webUIRoot . "footer.php";
?>
