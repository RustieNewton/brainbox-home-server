<?php
/*
	* a script to generate a UI 
	* examines the HDD and outputs all possible information about it that PHP can muster
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-mobile"></i> Confirm your device
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a>
	</div>

	<div id="main" class="bb-container" >

		<h3>What is this for?</h3>
		<p>If you confirm your device and browser while you are signed in 
        you can view anything on Brainbox
        which is shared with <strong>Everyone</strong> using a confirmed device and without being signed in.</p>
        <p>This means that you can view those things without signing in each time.</p>
        <p><b><i>Be sure to share with <strong>Everyone</strong> only what you want everyone to see!</i></b></p>
        <p></p>

        <div id="not-confirmed" class="hidden">
            <h3>Your device is not confirmed, add it here</h3>

            <legend>Simple description of the device?</legend>
            <input id="description" class="bb-input" placeholder="example - My iPhone" />

            <legend>Maker of the device</legend>
            <input id="maker" class="bb-input" placeholder="for example Sony, Samsung, Huwei, Apple, Lenovo" />

            <legend>Model of the device</legend>
            <input id="model" class="bb-input" placeholder="try settings > about phone" />

            <button id="confirm-device" class="bb-btn colour4 textcolour5" >Add</button>
        </div>

		 <div id="confirmed" class="hidden" >
            <legend>Your device is confirmed, delete it here</legend>
            <button id="delete-device" class="bb-btn colour4 textcolour5" >Delete</button>
        </div>

	</div>


</section>
<?php
  include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
<script src="common.js" ></script>
<script src="devices.js" ></script>
