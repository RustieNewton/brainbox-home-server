<?php
/*
	* NEED TO LOOK AT THIS AGAIN WITH EXTENSION IN MIND AND LAN VS WAN ACCESS
       THE SCRIPT WILL ONLY BE CALLED WHEN USER IS SIGNED IN AND VIA EXTERNAL DOMAIN 

	* input from bkmklet var are 
		1. url
		2. source (bookmarklet, bb )
		3. subject (page title)
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-thumb-tack"></i> Add a bookmark
	</div>

	<div class="subTitleHeader"  >
		<a href="index.php">Go back</a>
	</div>

	<main id="main" class="bb-container">

		<legend>Web address?</legend>
		<input id="url" type="url"  class="bb-input" placeholder="for instance - https://example.com" autocomplete="off" />

		<legend>Website title?</legend>
		<input id="title" class="bb-input" type="text" placeholder="my electric company"  />

		<legend>Change what kind of bookmark?</legend>
		<select  id="type-select"   class="bb-select"></select>

	    <legend>Tags, hashtags or labels?</legend>
	    <input id="tags" class="bb-input" type="text"  placeholder="... optional free form tags" autocomplete="off" />

		<legend>Share with who?</legend>
		<select  id="group-select" class="bb-select" ></select>

		<legend>What can sharers do?</legend>
		<select  id="permissions-select" class="bb-select" ></select>

		<!-- btn styled with css to be fixed top right  -->
		<button id="add-bookmark" class="inputBtn colour2 textcolour5" >+</button>


	</main>
	<script src="common.js" ></script>
	<script src="add.js" ></script>

</section>

<?php 
 include $webUIRoot .  "footer.php";
?>	