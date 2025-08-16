<?php
/*
	* form to input UI to addressbook db
	* takes UI
		personName = ....
OS
	* needs a delete function to remove an added input, no longer required by user, ie add telephone input, delete telephone input
	* add input needs to read from default urls ie postcode lookup page
	
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
# grid section A
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<!-- grid section B -->
<section class="main-content" >

	<div class="titleHeader" >
		<i class="fa fa-address-card"></i> Add a new contact
	</div>
	<div class="subTitleHeader" >
		<a href="index.php" >Go back</a>
	</div>


	<main class=" bb-container" id="main">

		<button id="add-person" class="inputBtn colour2 textcolour5">+</button>

		<legend class="bb-legend">Person or company name:</legend>
		<input id="person-name" type="text" class="bb-input"  placeholder="eg Jason Statham or Acme BigCo Plc"  />

		<legend class="bb-legend">Relationship:</legend>
		<p>The sharing and permissions for this person is set by the relationship</p>
		<div class="">Edit relationship names and sharing <a href="relationships.php" >here</a></div>
		<select id="relationships-select" class="bb-select" ></select>


		<!--  ########### user adds input fields to div=collette ################## -->
		<div id="deidre" ></div>

		<button id="add-data" class="bb-btn block colour2 textcolour5" >Add data</button>



		
	</main>

</section>

<?
// grid section C 
include $webUIRoot . "/footer.php";
?>
<script src="common.js"></script>
<script src="add.js"></script>
