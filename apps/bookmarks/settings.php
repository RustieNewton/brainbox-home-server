<?php
/*
    settings for email
*/
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
?>

<section class="main-content">

	<div class="titleHeader">
		<i class="fa fa-cogs"></i> Bookmark settings
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main class="main bb-container">

		<!-- default sharing -->
		<section class="bb-container" style="border: 4px solid var(--colour4); margin-bottom:10px">
			<legend class="bb-legend" >Automatically share bookmarks with</legend>
			<select id="share-select" class="bb-select" ></select>
			<button id="change-default-sharing-btn" class="bb-btn colour4 textcolour5 hidden" >Change</button>
			<button id="create-default-sharing-btn" class="bb-btn colour4 textcolour5 hidden" >Create</button>
		</section>


		<!-- Send out of office reply -->
        <section class="bb-container"  style="border: 4px solid var(--colour4); margin-bottom:10px">
			<legend class="bb-legend" >Something needs turning on or off?</legend>
			<p>some words here</p>
			<div class="slider-container">
				<span >Off</span>
				<div class="outer">
					<div class="sliderX" id="some-id"></div>
				</div>
				<span>On</span>
			</div>
			<button id="change-out-of-office-message-btn" class="bb-btn colour4 textclour5" >Change</button>
		</section>
		
       	<!-- blocked emails FIXME the elem height is not flexing to fit the rows -->
        <section class="bb-container"  style="height: 500px; border: 4px solid var(--colour4); margin-bottom:10px">
			<legend class="bb-legend" >some other setting?</legend>
			<p>some info</p>
			<div id="items-container" ></div>
		</section>
        
	</main>

</section>

<?php
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

<script src="common.js"></script>
<script src="settings.js"></script>
