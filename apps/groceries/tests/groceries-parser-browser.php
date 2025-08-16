<?php

/*
	test script in working to trial the grocery parse and restockDate functions

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; //brings in homeserverFunctions.php
include $_SERVER['DOCUMENT_ROOT'] . "/htmlHeader.php";

//the parsing lib
include "../lib/groceriesLib.php";

$output = "";

if( $_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['item']) ):

	$line = $_POST['item'];
	$output .= "before: " . $line ."</br>";
	##########################################
	# parse function
	##########################################
	$itemArr = parseGroceryLine( $line );

	$output .= "w:{$itemArr['weight']},v:{$itemArr['volume']},q:{$itemArr['quantity']},ipp:{$itemArr['itemsPerPack']},tc:{$itemArr['totalCost']},<br>" ;
	$output .= "string remainder: " . $line ."</br>";

	##########################################
	# restock function
	##########################################
	$purchaseDate = date("Y-m-d");  //today
	$restockDate = getRestockDate( $itemArr, $purchaseDate ); //itemArray, purchaseDate rtns date or false
	if( $restockDate === false ) $restockDate = "no result";
	$output .= "restock date calc as ... " . $restockDate;

endif;

?>
<h2>grocery parsing test page</h2>
<pre>include "/apps/groceries/lib/groceriesLib.php";</pre>
<p>enter a grocery item test string and see what array is returned</p>
<p>assumes purchase date is today</p>

<form method=POST action="" >
<input name="item" style="width:400px; height:40px" placeholder="paste or type the grocery item here"  />
<button style="background:red">send</button>
</form>
<?= $output ?>

