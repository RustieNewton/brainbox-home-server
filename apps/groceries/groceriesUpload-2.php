<?php
/*
	data processing script
	takes grocery order in text format from a user UI web app
		1 text file selected and uploaded
		2 text in a textarea
    3 email conf

  there are 5 steps
				1 get data into lines
				2 parse each line into an array of  { item, qty, weight, vol, itemsPerPack, cost and category [TODO ] }
				3 insert array line by line into a db
				4 log and rtn html if nec
				5 update purchaseFrequency table

	nb Sainsburys email is in the form
		<br>item .....
		<br>item .....
		<br>item .....
		also it contains &#39; instead of ' single quote
	these need to be removed, but a test showed I could pass the email body message to this script and it will work, I copies the contents
	manually to a text file and uploaded, it is not bad
*/
session_start(); // nec to retrieve groups and user

//get the config var from ini file
$PATH = '/etc/brainbox/brainbox.ini';
$ini = parse_ini_file($PATH);
//get parsing lib
include  $ini['webUIRoot']. $ini['libPath'] . "parse_groceries.php";
include $ini['webUIRoot']. $ini['libPath'] . "homeserverFunctions.php";

//connect to db and check for existence of password for the website, suppress error printing
$connection = @mysqli_connect($ini['s'],$ini['u'],$ini['p']);
if( !$connection ):
	die( "I cannot connect to the database");
endif;

//send back some html
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

//1 put data into lines, 1 line per item
if(isset($_FILES['groceries']) && !empty($_FILES['groceries']['name'])):

	//TODO handle JSON data structure	 let's get Sainsbury's onboard!

	//handle CSV data structure
	if( pathinfo( $_FILES['groceries']['name'], PATHINFO_EXTENSION ) !== "txt" ) {
	   die('The file is not in text format. Cannot continue!<br>Either save the file with \'.txt\' at the end<br>or cut and paste the data.');
	}
	$txt_file = file_get_contents($_FILES['groceries']['tmp_name']);
	if(!$txt_file)
			die("file get contents failed.");
	$lines = explode(PHP_EOL, $txt_file);
	array_pop($lines); //remove last (empty) element, due to explode function

elseif( isset($_POST['textData']) && $_POST['textData'] ):

	//or handle data pasted into the textarea
	$lines = preg_split("/(\r\n|\n)/", $_POST['textData']);

endif;

$groupID = $_SESSION['userDefaults']['dataGroupID'];
$serveruserID = $_SESSION['serveruserID'];
$personID = $_POST['personID']; //from the select list
$purchaseDate = date("Y-m-d H:i:s", strtotime( $_POST['date'] ) );

//get the accountID for the supermarket
$sql = "SELECT `accountID` FROM `accounts`.`all_accounts` WHERE `personID`={$_REQUEST['personID']}";				
$fetched = getArrayFromDb( $sql );
if( $fetched === false ):
	$errors .= "couldn't fetch account number for selected supermarket". "<br>";
else:
	$accountID = $fetched[0]['accountID'];
endif;

###################################
# pass data to db
###################################
$duplicates = "";
$output = "";
$errors = "";
$message = "";

###################################
# parse lines in a data array
###################################
//returns item,cost,weight,volume,quantity,itemsPerPack array
foreach( $lines as $line ):

	$data = parseGroceryLine( $line );
	//calc a restock date
	//TODO	
//	$restockDate = getRestockDate( $itemArr['item'], $itemArr['indexID'], $purchaseDate ); //itemStr, indexID, purchaseDate
	//addItem( $data );

endforeach;

// function addItem( $data ) {

// 	global $connection, $purchaseDate, $accountID, $output, $duplicates;
// 	//check for duplicates in the db ISNT THERE A FUNCTION FOR THIS ?? TODO
// 	$checkDb = "SELECT 1 FROM `groceries`.`groceryPurchases` WHERE `purchaseDate` = '$purchaseDate' AND `item`='{$data['item']}'";
// 	$result = mysqli_query($connection, $checkDb);
// 	if(!$result)
// 		$errors .= "there was a problem checking for duplicates<br>$checkDb<br>" . mysqli_error($connection) . "<br>";

// 	mysqli_free_result($result);

// 	//log duplicates and move on
// 	if( mysqli_affected_rows($connection) > 0 ):
// 		$duplicates .= "{$data['item']}<br>";
// 	endif;

// 	$sql = "
// 	INSERT INTO `groceries`.`groceryPurchases`
// 	( `purchaseDate`, `item`, `totalCost`,`weight`,`volume`,`quantity`,`itemsPerPack`, `indexID`, `accountID` )
// 	VALUES
// 	('$purchaseDate','{$data['item']}','{$data['totalCost']}','{$data['weight']}','{$data['volume']}','{$data['quantity']}', 
// 	'{$data['itemsPerPack']}', {$data['indexID']}, '$accountID') ";

// 	$result = mysqli_query($connection,$sql);
// 	if( !$result ):
// 		 $errors .= "query failed. " . $sql . "<br>";
// 	else:
// 		(empty($data['itemsPerPack'])) ? $displayItemsPack = "" : $displayItemsPack = "Items per pack: {$data['itemsPerPack']}";
// 		(empty($data['weight'])) ? $displayWeight = "" : $displayWeight = "Weight: {$data['weight']} g";
// 		(empty($data['volume'])) ? $displayVol = "" : $displayVol = "Volume: {$data['volume']} ml";
// 		(empty($data['quantity'])) ? $displayQty = "" : $displayQty = "Qty of packs: {$data['quantity']}";

// 		$output.="
// 		<p><strong>{$data['item']}</strong> Packet or item cost:{$data['totalCost']} <br/>... $displayItemsPack $displayWeight $displayVol $displayQty</p>";
// 	endif;
// }

mysqli_close($connection);

//print a message
echo "
<div class=\"w3-container w3-padding-32 w3-large w3-centre\">
<p><a href=\"/index.php\"><button class=\"w3-btn w3-round-large colour2 textcolour5\">Finish</button></a></p>
<h4>Groceries uploaded</h4>
<hr>
<p>These were added</p>
$output
<hr>
<p>These were already in your grocery purchases</p>
$duplicates
<hr>
<p>Errors</p>
$duplicates
</div>";

?>
