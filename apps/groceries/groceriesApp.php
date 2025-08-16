<?php
/*
	* a front end script, the backend is an application which generates a grocery list from grocery data 
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER["DOCUMENT_ROOT"] . "/navBar.php";

//do not cache this server response, the thing keeps changing, and service worker and js do the logic
//https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Cache-Control
//this DOES work for FF ESR that I am using
header("Cache-Control: no-store"); //mod version
header("Cache-Control: no-cache, must-revalidate"); // HTTP 1.1
header("Pragma: no-cache"); // HTTP 1.0
header("Expires: Wed, 1 Jan 2020 00:00:00 GMT"); //past or future??

?>
<section class="main-content" >

	<div class="titleHeader" >
		<!-- <i class="fa fa-shopping-cart" ></i> Make a grocery list  -->
		<span id="report-view" >On the shelf</span>
	</div>

	<!-- this is now in the menu-->
	<div class="subTitleHeader" >
		<a href="index.php" >Go back</a> &nbsp;|
		<span id="main-menu" style="float:right"> OPTIONS <i class="fa fa-bars" ></i> </span>

	</div>

	<main id="main">

		<button class="inputBtn" id="open-add-modal-btn" >+</button>

		<!-- 	LIST here  -->		
		<section id="grocery-list-output" ></section>

		<!-- user reports/messages here, like "no items found" -->		
		<section id="grocery-list-messages" ></section>

		<!-- modal filled by js 
		<section id="item-modal-output" style="z-index:2" > </section>-->

		<!-- search, confirm etc 
		<section id="ui-modals" ></section>-->

		<!-- datalist, modal container, sign in container all added by initApp()  -->

	</main>

</section>

<?php
	// section C
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

<script src="functions.js" ></script>
<script src="common.js" ></script>
<script src="modals.js" ></script>
<script src="groceries.js" ></script>
<script src="/lib/js/jsPDF/src/jspdf.js" ></script>
<script src="/lib/js/jsPDF/src/libs/FileSaver.js" ></script>
