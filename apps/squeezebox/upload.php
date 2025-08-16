<?php
/*

    upload.php
    upload a ripped album from device
    select a target encoding from browser-compat formats mp3, opus, ogg
    Name the album, artist, 
    - all this has been superceded by a nice search of musicbrainz 
    from the browser, I must have spend 100s of hours on this
    - all because the publishers want to control us

	    SUPERCEDED there is a LARGE problem with albums which have no ID3 data
	    I spent a LOT of time trying to make a silk purse from a pig's ear
	    there is a lot of code somewhere
	    but we need to check for ID3 first
	    if that fails we need to ask for a lot more info from the user
	    so there will be at least 2 steps

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-upload"></i> Add a music album in file form
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main id="main" class="bb-container" >
		<div>
			<h2>What to do?</h2>
			<ul>
				<li>Have your album ready</li>
				<li><strong>Do this at home</strong>, a public wifi may block your upload</li>
				<li>Select your files</li>
				<li>Try to make sure the album is complete</li>
				<li>The track filenames should <b>match the song titles</b> on the album</li>
				<li>If prompted enter artist and album, then select the album</li>
				<li>Select Parental Advisory flag</li>
				<li>If your music files are not playable by a browser, choose another format</li>
				<li>If you are changing the format it may take 20 minutes to upload, have a cup of tea and put your feet up</li>
			</ul>
		</div>
		<!-- 1 select your files -->
		<div id="files-section"  >
			<legend>Select your files</legend>
			<input id="file-select" class="custom-file-upload" type="file" multiple />
			<div id="files-status"></div>
		</div>

		<!-- 2 search for mbRelease -->
		<div id="mb-section" class="hidden" >
			<h3>Get useful album data</h3>
			<p>Enter artist and album and click "Find album"</p>
			<legend>Artist?</legend>			
			<input id="artist" class="bb-input" type="text" autocomplete="off" />

			<legend>Album?</legend>			
			<input id="title" class="bb-input" type="text" />

			<button id="check-mb" class="bb-btn colour4 textcolour5" autocomplete="=off" >Find album</button>
		</div>

		<!-- 3 even more -->
		<div id="more-info" class="hidden" >
			<!-- select a different release, brings up modal again -->
			<button id="try-again" class="bb-btn block colour1 textcolour5" >Select different release</button>

			<legend>Is the album Parental Advisory? 
			<input type=checkbox id="parental-advisory" false >
			<span id="parental-advisory-info" style="color: blue; cursor: pointer;">More info?</span>
			</legend>

			<legend>Is there more than 1 volume?
			<span id="parental-advisory-info" style="color: blue; cursor: pointer;">More info?</span>
			</legend>

			<select id="multi-volume-select" class="bb-select" >
			 	<option value=0 selected >No</option>
			 	<option value=1 >1st CD of multi-volume set</option>
			 	<option value=2 >2nd CD of multi-volume set</option>
			 	<option value=3 >3rd CD of multi-volume set</option>
			 	<option value=4 >4th CD of multi-volume set</option>
			</select>			
		</div>
		
		<!-- transcoding options -->
		<div id="transcode-section" class="hidden" >
			<p>This audio can't be played in your browser, do you want to convert it to another format?</p>
			<!-- read the file extn with js and report it show the follow div if it is not browser compat -->
			<legend>Convert to what format? <span id="audio-formats-info" style="color: blue; cursor: pointer;">More info?</span> </legend>
			<!-- there is an arr of supported formats in hs.js -->
			<select id="format-select"  class="bb-select" ></select>
		</div>

		<!-- hide the upload btn until we know we are ready -->
		<button id="upload-btn" class="bb-btn colour2 textcolour5 hidden" >Upload</button>
	</main>

</section>

<div id="modal-container" ></div>

<!-- mp3 tag reading lib -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jsmediatags/3.9.5/jsmediatags.min.js"></script>
<script src="common.js" ></script>
<script src="upload.js" ></script>

<?php 
include $webUIRoot . "footer.php";
?>
