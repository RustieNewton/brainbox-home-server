<?php
/*
	* can handle REQUEST data in url
		listName 	= name+of+List
		summary		= thing+to+remember
	FIXME handle a NLQ from the user with a listname and a summary
	use params global var in functions.js, captured in init()
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
 
?>

<section class="main-content" >

	<section class="titleHeader">
		<i class="fa fa-list"></i> Add to list
	</section>

	<section class="subTitleHeader">
		<a href="index.php" >Go back</a>  
	</section>

	<main id="main" >




			<legend class="bb-legend">Item summary</legend>
			<input id="summary" type="text" class="bb-input" value="" placeholder="for example buy eggs"  autocomplete="off" />

			<legend class="bb-legend">Which list?</legend> 
			<select id="lists-select" class="bb-select" ></select>

			<legend class="bb-legend">Add more detail?</legend>
			<span><i id="more-detail" class="fa fa-plus-circle" style="font-size:xx-large" ></i></span>

			<div id="further-options" class="hidden" >

				<legend class="bb-legend">Add a description?</legend>
				<textarea id="description" autocomplete="off" ></textarea>

				<legend class="bb-legend">Tag?</legend>
				<input id="tags" list="datalist-output" type="text" class="bb-input" placeholder="type a tag"  autocomplete="off" />

				<legend class="bb-legend">
					Schedule the item? <span onclick="toggleViz('lists-date');"><i class="fa fa-check moreSmallBtn"></i></span>
				</legend>

				<div class="lists-date" style="display:none">
					<!-- nb labels dont seem to layout well-->
					<input type="date" id="d" value="" />
					<input type="time" id="t1" value="" size="20" />					
					<input type="time" id="t2" value="" size="20" />
				</div>

				<legend class="bb-legend">Add a link?</legend>
				<input id="url" type="url" class="bb-input" placeholder="optional eg. https://www.sainsbury's.com/?list=23&id=342" />

				<legend class="bb-legend">Location?</legend>
				<input id="geoLocation" type="text" class="bb-input" value="" />

			</div>

			<button id="insert-item" class="inputBtn colour2 textcolour5">+</button>


	</main>

</section>

<?php
include $webUIRoot . "/footer.php";
?>

<script src="common.js"></script>
<script src="add.js"></script>