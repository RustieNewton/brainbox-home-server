<?php
/*

    playlists.php
    add songs to a playlist
    genre or mixed label
    add new playlist
    rename playlist
    delete playlist
    add, delete song in playlist

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-list-ul"></i> Playlists
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main id="main">
		<!-- the main concept is that data is passed to musicPlayer
		which makes fetch calls to db based on the data
			ie 
			fetch a random playlist
			fetch a genre rand playlist
			fetch an album called x from artist y
			random album from artist y
			fetch a named playlist
		all these should be matched in chatterbox handling of spoken command for the same
		-->
		<button id="open-add-playlist-modal" class="inputBtn colour2 textcolour5" >+</button>

		<p>Play random</p>
		<button id="play-random-playlist" class="bb-btn">Random tracks</button>
		<button id="play-random-album" class="bb-btn">Random album</button>
<hr>
		<p>Play genre</p>
		<select id="genre-select" class="bb-select" >
			<option value=0>Choose</option>
		</select>
		<button id="play-genre-playlist" class="bb-btn">Random tracks</button>
		<button id="play-genre-album" class="bb-btn">Random album</button>
<hr>
		<select id="playlist-select" class="bb-select"  >
			<option value=0>Choose</option>
		</select>
		<button id="play-selected-playlist" class="bb-btn">Play</button>
		<button id="edit-selected-playlist" class="bb-btn">Edit</button>
		<button id="delete-selected-playlist" class="bb-btn">Delete</button>
		<button id="open-add-track-modal" class="bb-btn">Add track</button>

		<!-- list playlist tracks here -->
		<div id="items-container"></div>


	</main>

</section>

<script src="common.js" ></script>
<script src="playlists.js" ></script>

<?php 
include $webUIRoot . "footer.php";
?>
