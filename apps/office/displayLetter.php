<?php  
/*
	* recieves id as GET variable UI
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
//include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

//conn to db, get data
$connection = connectToDb();
if(!$connection) die ("Can't connect to db.");

$sql = " SELECT * FROM `files`.`CMS` WHERE `id` = '{$_GET['id']}' ";
$result = mysqli_query($connection, $sql);
if(!$result) {
	die('<div class="w3-container w3-center"><h3>Could not get files data:</h3></div>' . mysqli_error($connection)); 
}
$CMSdata = mysqli_fetch_assoc($result);
//check if doc has been finalised, ie sent out, if so no more editing allowed!
if($CMSdata['timeFinal'] == 'yes') {
	$date = date( 'H:i, j F Y', strtotime($CMSdata['timeUpdated']));
} 
else {
	$date= "Not final";
}
mysqli_free_result($result);

// get 3P data where we know the personName
$sql = " SELECT personID FROM `people`.`personList` WHERE `personName` = '{$CMSdata['personName']}' ";
$result = mysqli_query($connection, $sql);
$personData = mysqli_fetch_assoc($result);

//get title,postnom, addresses
$sql = " SELECT `addressLabel`,`addressValue` FROM `people`.`addressData` WHERE `personID` = '{$personData['personID']}' ";
$result = mysqli_query($connection, $sql);
if(!$result) {
	die('<div class="w3-container w3-center"><h3>Could not get the third party postal address:</h3></div>' . mysqli_error($connection)); 
}

$num = mysqli_affected_rows($connection);
if($num == 0) echo "no addresses or other data has been stored.";
	$address = "";
	$postcode = "";
	$company = "";
	$name = $CMSdata['personName'];

while($row = mysqli_fetch_assoc($result)) {

	if($row['addressLabel'] == 'title') {
		$name = "{$row['addressValue']} $name";	
	}
	if($row['addressLabel'] == 'post nomials') {
		$name = "$name {$row['addressValue']}";	

	}
	if(stripos($row['addressLabel'], "address") !== false) {
		//explode address string and 
		$bits = explode(",", $row['addressValue']);
		//search for postcode pattern with regex
		$regex = "/[a-zA-Z]{1,2}\d{1,2}\s*\d{1}([a-zA-Z]){2}/";
		foreach($bits as $key => $addressPart) {
			if(preg_match($regex, $addressPart, $match) > 0) {
				$postcode = "<p class=small>$addressPart</p>"; 
				unset($bits[$key]);
			}
		}
		//write the address html
		$address .= "<p class=small>{$bits[0]}</p>";
		$address .= "<p class=small> {$bits[1]} {$bits[2]}</p>";
		if(!empty($bits[3])) {$address .= "<p class=small>{$bits[3]}</p>"; }
		if(!empty($bits[4])) {$address .= "<p class=small>{$bits[4]}</p>"; }
		
	}
	//check for a company name
	if(stripos($row['addressLabel'], "company") !== false) {
		$company .= "<p class=small>{$row['addressValue']}</p>"; 
	}
}

//get users' default address and sign off
$userSignOff = $_SESSION['userDefaults']['Letter Sign Off Name'];  

?>
 <!-- HTML FORMATTED LETTER HERE -->
<body>
<div class="w3-container w3-padding-16 w3-small"> <!-- w3-small is font size 12pixels  -->

<div contenteditable="true" class="w3-right-align">

<p class=small>Hillside House</p>
<p class=small>Kirstead Green</p>
<p class=small>Norfolk</p>
<p class=small>NR15 1EB</p></div>


<div class="w3-right-align w3-padding-16"><p class=small><?= $date ?></p></div> 


<div contenteditable="true" class="w3-left-align w3-padding-16">
<p class=small><?= $name ?></p>
<?= $company ?>
<p class=small><?= $address ?></p>
<?= $postcode ?>
</div>

<div class="w3-left-align">
	<div contenteditable="true" class="w3-padding-8"><p><?= $CMSdata['salutation'] ?></p></div>
	<div contenteditable="true" class="w3-padding-8"><p><b><?= $CMSdata['subject'] ?></b></div>

	<div contenteditable="true" class="w3-padding-8"><?= $CMSdata['message']?></div>

	<div contenteditable="true" class="w3-center w3-padding-16"><p>Yours sincerely,</p></div>

	<div contenteditable="true" class="w3-center w3-padding-32"><p><b><?= $userSignOff ?></b></p></div>
	<div contenteditable="true" class="w3-left-align w3-padding-8"><p>Enc: <?= $CMSdata['enc'] ?></div>
	<div contenteditable="true" class="w3-left-align w3-padding-8"><p>CC: <?= $CMSdata['cc'] ?></div>
</div>

<!--
<div contenteditable="true"  id="envelopePadding" > 
CLICK HERE TO ADD EXTRA LINES FOR ENVELOPE PADDING HERE IF NEC, THEN OTHERWISE DELETE THIS.
<p>You will have to preview File > Print Preview. Or clicking ctl+P and viewing the result. If necessary add extra lines until a new page is created for the envelope.</p>
</div> 
-->

<!-- 
<svg x="10" y="10" height="1000" width="600">

  <text x="-350" y="250" transform="rotate(-90 0 0)"><?= "$title $firstName $lastName" ?></text>

  <text x="-350" y="275" transform="rotate(-90 0 0)"><?= $address ?></text>

</svg>
-->

<!-- 
	<div id="dragDiv">
	<div id="dragDivheader">Click here to move</div>
	<div><?= $name ?></div>
	<div><?= $address ?></div>
	<div><?= $postcode ?></div>

	</div>
-->

<script>
//Make the DIV element draggagle:
dragElement(document.getElementById(("dragDiv")));

function dragElement(elmnt) {
  var pos1 = 0, pos2 = 0, pos3 = 0, pos4 = 0;
  if (document.getElementById(elmnt.id + "header")) {
    /* if present, the header is where you move the DIV from:*/
    document.getElementById(elmnt.id + "header").onmousedown = dragMouseDown;
  } else {
    /* otherwise, move the DIV from anywhere inside the DIV:*/
    elmnt.onmousedown = dragMouseDown;
  }

  function dragMouseDown(e) {
    e = e || window.event;
    // get the mouse cursor position at startup:
    pos3 = e.clientX;
    pos4 = e.clientY;
    document.onmouseup = closeDragElement;
    // call a function whenever the cursor moves:
    document.onmousemove = elementDrag;
  }

  function elementDrag(e) {
    e = e || window.event;
    // calculate the new cursor position:
    pos1 = pos3 - e.clientX;
    pos2 = pos4 - e.clientY;
    pos3 = e.clientX;
    pos4 = e.clientY;
    // set the element's new position:
    elmnt.style.top = (elmnt.offsetTop - pos2) + "px";
    elmnt.style.left = (elmnt.offsetLeft - pos1) + "px";
  }

  function closeDragElement() {
    /* stop moving when mouse button is released:*/
    document.onmouseup = null;
    document.onmousemove = null;
  }
}
</script>

</body>
</html>
