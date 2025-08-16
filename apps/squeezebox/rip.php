<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "htmlHeader.php";
include $webUIRoot . "navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader ">
		Rip a music CD
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Return</a>
	</div>

	<div id="main" class="bb-container">

		<div>
			<h2>What to do?</h2>
			<ul>
				<li><strong>Rip multi-volume CDs in the correct order - vol 1 first</strong></li>
				<li>Make sure you are signed in, anyone can listen to your music, but it must have a owner</li>
				<li>put music CD in, close tray, wait for spinning to stop</li>
				<li>select format and Parental Advisory flag</li>
				<li>click 'rip'</li>
				<li>IF you get a warning <b>Can't find data</b> you should add the album and artist name and search. Select the best match, look for Jewel Case packaging - 100% match - the country you bought the CD in - and matching number of tracks</li>
				<li>Wait ... for the CD to eject</li>
			</ul>
		</div>

		<div id="rip-section" >
			<h4>Is the album Parental Advisory?
				<input type=checkbox id="parental-advisory" false >
				<span id="parental-advisory-info" style="color: blue; cursor: pointer;">More info?</span>
			</h4>
				
			<div>
				<h4>Convert to what format? <span id="audio-formats-info" style="color: blue; cursor: pointer;">More info?</span> </h4> 
				<!-- there is an arr of supported formats in hs.js -->
				<select id="format-select"  class="bb-select" ></select>	
			</div>
			<button id="rip" class="bb-btn block colour2 textcolour5" >Rip</button>

			<!-- try again button is hidden unless a release id has been selected -->
			<button id="try-again" class="bb-btn block colour1 textcolour5" style="display: none" >Select again</button>

		</div>

		<div id="mb-section" class="hidden" >
			<h3>Can't find data - Search for the album manually</h3>
			<p>Enter artist and album and click "Find album", then select an album and click "make selection"</p>
			<legend>Artist?</legend>			
			<input id="artist" class="bb-input" type="text" autocomplete="off" />

			<legend>Album?</legend>			
			<input id="title" class="bb-input" type="text" autocomplete="off" />

			<button id="check-mb" class="bb-btn colour4 textcolour5" >Find album</button>

		</div>

		
		<div id="snackbar" ></div>
		<div id="modal-container" ></div>
		
	</div>

</section>
	
<?php
	include $webUIRoot . "footer.php";
?>

<script src="common.js"></script>
<script src="rip.js"></script>
