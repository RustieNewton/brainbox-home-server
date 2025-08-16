<?php
/*
	//fields to display are description, textBody, serverUser, timeUpdated, timeCreated, timeFinal
	//nb hsFunctions returns an array, a single line, one row, so values are addressed $row['colname']
	//src file will send id in POST[id] var
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";


$connection = connectToDb();
$sql = "SELECT * FROM `files`.`CMS` WHERE `id` = '{$_REQUEST['id']}'";
$result = mysqli_query($connection,$sql);
$row = mysqli_fetch_assoc($result);

//nb letters handled by CMSdisplayLetter AND CMSEditLetter
if ($row['CMSType']== "meetingNote") {$fileType = "Meeting note"; }
if ($row['CMSType']== "telNote") {$fileType = "Telephone note";}
if ($row['CMSType']== "fileNote") {$fileType = "File note";}
if ($row['CMSType']== "memo") {$fileType = "Memo";}

if(!empty($row['personName'])) {
	$thirdParty = $row['personName'];
} 
else {
	$thirdParty = 'No third parties';
}

//convert files db SQL datetime results to readable format, and create SESSION var to carry values to process page
$timeCreated = getDateForDisplay($row['timeCreated']);
$timeUpdated = getDateForDisplay($row['timeUpdated']);
$minElapsed = floor(time()-strtotime($row['timeUpdated']))/60 ; //floor() function rounds integers down
$days = floor($minElapsed/1440); //THIS COULD BE A FUNCTION
$hrs = floor(($minElapsed % 1440)/60);
$min =  floor($minElapsed % 60);

?>

<!--  DISPLAY THE FORMATTED FILE NOTE HERE -->
<div class="w3-container">
	<div>
		<div ><strong> Subject:  </strong><?= $row['subject']?></div>
		<div ><strong>Type:  </strong><?= $fileType ?></div>
		<div ><strong>Server user:  </strong><?= $row['serverUser'] ?></div>
		<div ><strong>Attendees: </strong> <?= $thirdParty ?></div>
	</div>

	<div>
		<form id=CMSform method="POST" action="/dbProcess.php" >
		<input type="hidden" name="id" value="<?= $row['id']?>" />
		<input type="hidden" name="doWhat" value="update" />
		<input type="hidden" name="toWhat" value="CMS document" />
		<input type="hidden" name="db" value="files" />
		<input type="hidden" name="table" value="CMS" />

		  <textarea name="message" style="width:100%;"> <?= $row['message']; ?></textarea>
		</form>
	</div>

	<div >
		<button form=CMSform type="submit" class="w3-btn w3-round-large w3-blue" >Save</button>
		<button style="display:inline-block" onclick="toggleModal('details')" class="w3-btn w3-round-large w3-blue-grey">Details</button>
		<form style="display:inline-block" action="/searchList.php" method="POST"> 
		  <input type="hidden" name="searchString" value="<?= $name ?>" />
		  <input type="submit" class="w3-btn w3-round-large colour3" value="Contact details"/>
		</form>
		<a href="/searchList.php" class="w3-btn w3-round-large w3-grey">Search results</a>
	</div>

	<div>
	  <p>Last updated (GMT): <?= $timeUpdated ?>. <?= "$days days: $hrs hours: $min min since last update." ?></p>
	  <p>Time created (GMT): <?= $timeCreated ?>.</p> 
	</div>
</div>

<!-- modal -->
<div id="details" class="w3-modal">
  <div class="w3-modal-content">
    <div class="w3-container">
      <span onclick="document.getElementById('details').style.display='none'" class="w3-button w3-display-topright">&times;</span>
        <p><strong>Place:</strong> from calendar</p> 
	<p><strong>Date:</strong> from calendar</p>
	<p><strong>Time:</strong> from calendar</p>	
    </div>
  </div>
</div>

<!-- script for rte (nicEdit) -->
<script type="text/javascript" src="./lib/nicEdit.js"></script>

<script type="text/javascript">
bkLib.onDomLoaded(function() { nicEditors.allTextAreas() });
</script>

<?php 
include './footer.php' 
?>
