<?php

/*
	a UI script to rip video DVD from a usb ODD CDROM plugged into a web/media server

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		Rip a film DVD
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Return to movies</a>
	</div>

	<div class="main bb-container" id="main" >
		<!-- hide the main ui unless user is signed in -->
		<section id="ui-section" class="hidden">
			<h3>Ian Structions</h3>
				<ol id="instructions">
				  <li>Put DVD into tray and close tray</li>
				  <li>Click 'find movie' and look for the movie year</li>
				  <li>Click 'get movie details'</li> 
				  <li>Select who you want to share it with</li> 
				  <li>Click 'rip'</li>
				</ol>

			<!-- show this button first time unless rip has been clicked -->
			<input id="input-movie-title" class="bb-input" placeholder="type movie name here" autocomplete=off />

			<input id="input-movie-year" class="bb-input" placeholder="type movie year after searching for it" autocomplete=off />
			<button id="search-imdb" class="bb-btn colour3 textcolour5 block" >Search for movie</button>

			<button id="get-details" class="bb-btn colour4 textcolour5" >Get movie details</button>

			<!-- movie poster goes here -->
			<div id="movie-title" ></div>
			<img id="movie-poster" />

			<h3>Is it unsuitable for children?</h3>
			<label>Yes</label><input id="is-adult" type="checkbox" />

			<h3>Share with whom?</h3>
			<select id="group-select" class="bb-select" ></select>

			<!-- we show genre and rating if we got no movie data -->
			<input id="input-movie-genre" class="bb-input hidden" placeholder="You can have more than 1 eg animation children's" />
			<input id="input-movie-rating" class="bb-input hidden" placeholder="eg PG U 15 18 Adult" />

			<div class="hidden" >
				<!-- we don't need this at present, dump_dvd only set to encode to mp4 format -->
				<legend>Which format?</legend> 
				<select id="encoding-select" class="bb-select" ></select>
			</div>


			<!-- could be achived with AJAX call to standalone php script calling bash script + server side messages ?? -->
			<button id="rip" class="hidden bb-btn colour2 textcolour5" >Rip DVD</button>
			
			<button id="eject" class="bb-btn colour2 textcolour5" >Eject</button>
		</section>
	</div>
	
	
</section>
<script src="auth.js" ></script>
<script src="common.js" ></script>
<script src="rip.js" ></script>

<?php 
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
