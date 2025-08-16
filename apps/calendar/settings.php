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
		<i class="fa fa-cogs"></i> Calendar settings
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main class="main bb-container">

		<!-- default sharing -->
		<section class="bb-container" style="border: 4px solid var(--colour4); margin-bottom:10px">
			<legend class="bb-legend" >Automatically share calendars with?</legend>
			<select id="share-select" class="bb-select" ></select>
			<legend class="bb-legend" >What can they do?</legend>
			<select id="permissions-select" class="bb-select" ></select>

			<button id="change-default-sharing-btn" class="bb-btn colour4 textcolour5 hidden" >Change</button>
			<button id="create-default-sharing-btn" class="bb-btn colour4 textcolour5 hidden" >Create</button>
		</section>
		<!-- default calendar -->
		<section class="bb-container" style="border: 4px solid var(--colour4); margin-bottom:10px">
			<legend class="bb-legend" >Which is your default calendar?</legend>
			<select id="share-select" class="bb-select" ></select>
			<button id="change-default-btn" class="bb-btn colour4 textcolour5 hidden" >Change</button>
			<button id="create-default-btn" class="bb-btn colour4 textcolour5 hidden" >Create</button>
		</section>
        
	</main>

</section>

<?php
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

<script src="common.js"></script>
<script src="settings.js"></script>
