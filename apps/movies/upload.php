<?php
/*
	a form to take user input before uploading a dvd
	INCOMPLETE now using movies-ep 
	need to think about fetching data about movie before uploading, search with title and year
	collect data,
	add to formData multipart form
	add a blob from the file system usings elem.files[0]
	click to submit
	dont leave the page
	show result
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-upload" ></i> Upload a film
	</div> 

	<div class="subTitleHeader" > 
		<a href="index.php" >Return</a>
	</div>

	<main  id="main" class="bb-container" > 
			<section id="file-section">
				<h3>Select your ripped DVD or TV program</h3>
				<!-- nb only 1, not multiple name is not an array-->
				<label for="selected-movie" class="custom-file-upload">Select movie file</label>
				<input id="selected-movie" type="file" class="hidden"  /> 	
			</section>

			<section id="title-section" class="hidden" >
				<h3>Title?</h3>
				<input id="title" type="text" class="bb-input" />
			</section>

			<section id="year-section" class="hidden" >
				<h3>Year of film?</h3>
				<input id="year" type="text" class="bb-input" placeholder="search for movie if you don't know" />
				<button id="search-imdb" class="bb-btn colour3 textcolour5 block" >Search for movie</button>
				<button id="get-movie-data" class="bb-btn colour4 textcolour5" >Get movie data</button>
			</section>

			<!-- display a poster if we get one -->
			<img id="poster" />

			<section id="sharing-section" class="hidden" >

				<legend>Is it <b>un</b>suitable for children?</legend>
				<label>Yes</label><input id="is-adult" type="checkbox" />

				<h3>Share with whom?</h3>
				<select id="group-select" class="bb-select" ></select>
			</section>

			<section id="format-section" class="hidden">
				<h3>The movie cannot play in a browser - which format do you want to convert to?</h3> 
				<select id="encoding-select" class="bb-select" >
					<option value=0 >Choose</option>
				</select>
			</section>

			<!-- submit btn -->
			<button id="send-btn" class="bb-btn colour2 textcolour5 hidden" >+</button>


		<div id="spinner-container" ></div>
		<div id="snackbar" ></div>

	</main>

</section>

<script src="common.js" ></script>
<script src="upload.js"></script>