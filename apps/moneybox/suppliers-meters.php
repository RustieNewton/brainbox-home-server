<?php
/*
	a UI page as a form for new supplier account
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-document"></i> Supplier contract tariff
	</div>

	<div class="subTitleHeader">
		<a href="/homebooksLanding.php">Homebooks</a> >
		<span onclick="window.history.back()" >Go back </span> 
	</div>

	<div id="main" class="inputForm">

		<legend>Monthly fixed charge?</legend> 
		<input type="number" step=any id="monthly-charge" />

		<legend>Daily fixed charge?</legend> 
		<input type="number" step=any id="daily-charge" />

		<legend>Usage rate?</legend> 
		<input type="number" step=any id="usage-rate" />

		<legend>Usage units?</legend> 
		<select id="usage-units" >
            <option selected >Choose</option>
            <option value="none" >Not charged for measurable stuff</option>
            <option value="kWh" >Kilowatt hours (electric) </option>
            <option value="minutes" >Minutes (telephone/mobile) </option>
            <option value="Mb" >Megabytes (data/broadband) </option>
            <option value="m3" >Cubic metres (mains gas or water) </option>
        </select>

		<legend>Tax rate?</legend>
        <p>VAT in UK for example </p> 
		<input type="number" value=20 step=1 id="tax-rate" />

		<button id="add-tariff" class="inputBtn colour2 textcolour5" >+</button>

		<!-- snackbar -->
		<div id="snackbar"></div>
	</div>
	
</section>
<script src="homebooks.js" ></script>
