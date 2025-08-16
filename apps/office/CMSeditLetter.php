<?php
/*
	* input src is searchList modal or dbProcess after new CMS doc is inserted
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";


//get data sent 
$id = $_REQUEST['id'];

$connection = connectToDb();
	if (!$connection) {
	 printf("Connect failed: %s\n", mysqli_connect_error());
   	 exit;
	}

// generate SQLi query string for finding a search result based on user input
$sql = " SELECT * FROM `files`.`CMS` WHERE `id` = '$id' " ;
$result = mysqli_query($connection, $sql);
if(! $result ) {
	die('<div class="w3-container w3-center"><h3>Could not get files data:</h3></div>' . mysqli_error($connection)); 
}
if(mysqli_num_rows($result) == 0 ) {
	die ('<div class="w3-container w3-center"><h3>Sorry, no results!</h3></div>');
} 
$row = mysqli_fetch_assoc($result);
mysqli_free_result($result);
mysqli_close($connection);

//check if doc has been finalised, ie sent out, if so no more editing allowed!
if($row['timeFinal'] == 'yes') {
	die('<div class="w3-container w3-center"><h3>The document has been finalised and sent, you can\'t edit it.</h3>
	<p><a href="/searchList.php" class="w3-btn w3-round-large colour2 textcolour5">Search results</a></p>
	<p><a href="/index.php" class="w3-btn w3-round-large colour2 textcolour5">Finish</a></p></div>');
} 

//convert SQL datetime results to readable format
$timeCreated = getDateTimeForDisplay($row['timeCreated']);
$timeUpdated = getDateTimeForDisplay($row['timeUpdated']);
$minElapsed = floor(time()-strtotime($row['timeUpdated']))/60 ; //floor() function rounds integers down
$days = floor($minElapsed/1440); //THIS COULD BE A FUNCTION
$hrs = floor(($minElapsed % 1440)/60);
$min =  floor($minElapsed % 60);

?>

<!--  DISPLAY THE UN-FORMATTED LETTER HERE -->
<div class="w3-container w3-padding">
	<form name="letterForm" action="/dbProcess.php" method="POST" >
	<input type="hidden" name="doWhat" value="update"/>
	<input type="hidden" name="toWhat" value="CMS document"/>
	<input type="hidden" name="id" value="<?= $row['id'] ?>"/>
	<input type="hidden" name="db" value="files"/>
	<input type="hidden" name="table" value="CMS"/>

	<div>
		<span style="width:100px">Name:</span> 
		<input type="text" name=personName value="<?= $row['personName'] ?>" style="width:100%;height:30px" />
	</div>
	<div>
		<span style="width:100px">Address:</span>
		<input type="text" name=address value="<?= $row['address'] ?>"  style="width:100%;height:30px" />
	</div>
	<div>
		<span style="width:100px">Salutation:</span> 
		<input type="text" name="salutation" value="<?= $row['salutation'] ?>"  style="width:100%;height:30px" /> 
	</div>
	<div>
		<span style="width:100px">Letter subject:</span> 
		<input type="text" name="subject" value="<?= $row['subject']?>"  style="width:100%;height:30px" /> </div>

	<div>
		<span style="width:100px">Copies to:</span> 
		<input type="text" name="cc" value="<?= $row['cc']?>"  style="width:100%;height:30px" />
	</div>
	<div>
		<span style="width:100px">Enclosures:</span> 
		<input type="text" name="enc" value="<?= $row['enc'] ?>"  style="width:100%;height:30px" />
	</div>
	<div>
		<p>Content of the letter</p>
		<textarea name="message" id="area51" style="width:100%" rows="5" ><?= $row['message']; ?></textarea>
	</div>

	<div>
		<label for="timeFinal">Final draft?</label> 
		<input type="checkbox" name="timeFinal" id="timeFinal"  value="yes" onclick="check()">
		<span class="colour2 textcolour5 w3-padding" onclick="uncheck()" style="cursor:pointer" >Uncheck</span>
	</div>
	<div>
		<button type="submit" class="inputBtn colour2 textcolour5" onclick="nicEditors.findEditor('area51').saveContent();">tick</button>
	</div>
	</form>

<!--UI HERE -->


<!-- nav BUTTONS HERE -->
        <div style="text-align: left">
	<div style="display:inline-block"><a href="/searchList.php" class="w3-btn w3-round-large colour2 textcolour5">&laquo;Search results</a></div>
	<div style="display:inline-block"> 
	  <a href="/searchList.php?id="<?= $_POST['id'] ?>" class="w3-btn w3-round-large colour2 textcolour5">Edit db&raquo;</a>
	</div>
	<div style="display:inline-block"> 
	  	<a href="/CMSdisplayLetter.php?id=<?= $_POST['id'] ?>" target="_blank" class="w3-btn w3-round-large colour2 textcolour5">View letter</a>
	</div>
   </div>
<!--TIME HERE -->
	<div><p>Text last updated (GMT): <?php echo $timeUpdated ?>. <?php echo "$days days: $hrs hours: $min min since last update." ?> </p></div>
	<div><p>Time created (GMT): <?php echo $timeCreated ?>. </p></div>
</div>
<!--draft script to alert that Final draft? checkbox has been check, and what it means -->

<!-- script for rte (nicEdit) -->
<script type="text/javascript" src="./lib/nicEdit.js"></script>

<script type="text/javascript">
bkLib.onDomLoaded(
  function() { 
     new nicEditor().panelInstance('area51');
}
);

function check() {
    document.getElementById("timeFinal").checked = true;
    window.alert('You have checked the Final Draft box.  Is this the final draft? If not please uncheck the box, you cannot make further changes after a draft is finalised.');
}

function uncheck() {
    document.getElementById("timeFinal").checked = false;
}
</script>

<?php 
	include './footer.php' 
?>
