<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="landing">

	<section class="titleHeader">
		<i class="fa fa-podcast" ></i> Radio player
	</section>

	<section class="subTitleHeader" >
		<span onclick="window.location.href='index.php'" >Go back</span>
	</section>
	
	<main class="main-content">
	    <div id="radio-container">

	        <!-- Station Info -->
	        <div id="station-info" >
	        	<h2 id="station-name" class></h2>
	            <a id="station-link" target="_blank">Visit Station</a>
	            <div>
	            	<span id="station-language"></span>
	            	<span id="station-country"></span>
	            	<span id="station-genre"></span>
	            </div>
	        </div>

	        <!-- Station Icon -->
	        <div id="icon-container">
	            <img id="station-icon" src="images/radioDefault.png" alt="Station Icon">
	        </div>
	        
	        <!-- now playing -->
	       	<h2 id="now-playing-container">	
	       		<span class="textcolour1" >Now Playing: </span>
	       		<span id="now-playing" class="textcolour7"></span>
	       	</h2>

	        <!-- all/filtered Stations -->
	        <section class="radio">
		        <label for="stations-select">Select a Station:</label>
		        <select id="stations-select"></select>

		        <label for="choose-filter">Change station filter</label>
		        <select id="choose-filter">
		        	<option value="0" >Choose one</option>
		        	<option value="language" >By language</option>
		        	<option value="country" >By country</option>
		        	<option value="genre" >By genre</option>
		        </select>
		        <label for="filter-select" >The list</label>
		        <select id="filter-select" ></select>
	    	</section>

	        <!-- fav stations -->
	        <section class="radio">
		        <label for="favourites-select">Favourite Stations:</label>
		        <select id="favourites-select" ></select>
		        <button id="add-to-favourites" class="bb-btn colour4 textcolour5">Add favourite</button>
		        <button id="remove-from-favourites" class="bb-btn colour1 textcolour5">Remove this</button>
	    	</section>

	    	<!-- radio urls db server -->
	    	<section class="radio">
		        <label for="server-select">Select a source:</label>
		        <select id="server-select"></select>
		        <button id="select-server-btn" class="bb-btn">Select</button>
	    	</section>

	        <!-- Audio Player (not visible) -->
	        <audio id="radioPlayer" crossorigin="anonymous" ></audio>

			<!-- Vote Button -->        
	        <section class="radio">
		        <button id="vote" class="bb-btn colour2 textcolour5">Vote for this station</button>
	    	</section>

	        <!-- Recording Section -->
	        <section class="radio">
		        <button id="reveal-recorder" class="bb-btn colour4 textcolour5">Open Recorder</button>
		        <div id="recorder-container" class="hidden">
		            <button id="record" class="bb-btn">Start Recording</button>
		            <button id="stop" class="hidden bb-btn">Stop Recording</button>
		            <div id="recording-details" class="hidden">
		            	<div>
		                <label for="artist">Artist:</label>
		                <input type="text" id="artist" autocomplete="off">
		            	</div>
		            	<div>
		                <label for="title" class="block">Title:</label>
		                <input type="text" id="title" autocomplete="off">
		            	</div>
		                <button id="upload" class="bb-btn">Save</button>
		                <button id="reset" class="bb-btn">Reset</button>
		            </div>
		            <canvas id="audio-visualiser"></canvas>
	        </section>
	    </div>
	</main>
	<!-- snack bar -->
	<div id="snackbar" ></div>
</section>

<script src="common.js" ></script>
<script src="radio.js" ></script>
<script src="radio-recorder.js"></script>
<script src="https://cdn.jsdelivr.net/npm/hls.js@latest"></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
