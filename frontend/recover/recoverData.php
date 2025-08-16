<?php 
/*
	script to roll back table data to an earlier date on a table by table basis
	show all db tables

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

# write an option list of dates for the last 14 days staring yesterday
?>

<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-undo" ></i> Recover data
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a>
	</div>

	<main id="main" class="bb-container">
		<div id="user-interface" class="hidden" >
			<h3>
		    	What to do?
		    	<button class="toggle-btn" onclick="toggleInstructions()">Show</button>
		  	</h3>

			<div id="instructions" style="display: none;">
			  <ol>
			    <li>Select the database you need</li>
			    <li>Select the table in that database you want to recover</li>
			    <li>
			      Select a date to recover to. Data is saved for <b>14 days</b>.
			      <ul>
			        <li>"Today" refers to a backup from around <b>2:00 AM</b> this morning.</li>
			        <li>"Yesterday" and earlier are each based on overnight snapshots taken between 2:00–3:00 AM.</li>
			      </ul>
			    </li>
			    <li>Click "Restore data"</li>
			    <li>If there are any problems, go back one page and check the logs</li>
			  </ol>
			</div>


			<h3>Select the database you want</h3>
			 <select id="db-select" class="bb-select" ></select>
			 <select id="tb-select" class="bb-select" ></select>
			
			<h3>Select the date you want to go back to</h3>
			<select id="date-select" class="bb-select" ></select>

		    <button id="restore-data" class="bb-btn colour4 textcolour5 " >Restore data</button>
	 	</div>
	</main>

	<div id="snackbar" ></div>

</section>

<script src="common.js" ></script>
<script src="recoverData.js" ></script>

<?php 
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>