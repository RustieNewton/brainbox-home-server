<?php
/*
	test for restockDate function which calc new restock date when an item is added to purchase tb
	function is getRestockDate( itemArray, purchaseDate )
	supply a k1 restock id, purchase date assumed today
	function is in parse_groceries.php
*/
//lib file
include "/var/www/brainbox/header.php";
require "/var/www/brainbox/lib/php/epFunctions.php"; // for mysql conn
include "../lib/restockLib.php";

//set the db and tb
$db  = "groceries";
$connection = checkForDbConnection($ini,$db);
if(!$connection) die("could not connect to db");

echo "starting" .PHP_EOL;
echo "CLI program in PHP to train daily usage rate and update database with that and inferred restock date.\n";
/*
wait for coreID from user
$handle = fopen ("php://stdin","r");
$coreID = (int) trim( fgets($handle) );
if( !is_int( $coreID ) ){
    echo "ABORTING!\n";
    exit;
}
*/

//fetch all core items
echo "fetching a list of core item IDs...\n";
$coreItems = getCoreItems(); // coreID, itemStr, dailyUsageRate
if( !$coreItems ) die("could not get core item IDs");
//set the min number of datapoints we need to calc a restock date
$minDatapoints = 4;

for( $i=0; $i<count($coreItems); $i++ ) {

	echo "~~~~~~~~~~~~~~~~~~~~~~~~~~~~\n";
	echo "calculating for item => {$coreItems[$i]['itemStr']}...\n";

	//get all purchases of this core item from purchases tb
	$purchases = getPurchasesForItem( $coreItems[$i]['coreID'] );
	echo "found " . count($purchases) . " purchases for this item => {$coreItems[$i]['itemStr']}\n";
	if( count($purchases) <= $minDatapoints ):
		echo "not enough data for {$coreItems[$i]['itemStr']}, less than $minDatapoints datapoints\n";
		continue;
	endif;

	//get data on this item
	$itemData = getCoreData( $coreItems[$i]['coreID'] );

	//capture init value of dur
	$trainedDUR = $itemData[0]['dailyUsageRate'];
	$defaultSize = $itemData[0]['defaultItemSize'];
	$numOfPurchases = count( $purchases );

	//iter the purchases for given core item, starting at index 1
	for( $j=1; $j<$numOfPurchases; $j++ ) {
		echo "~~~~~~~~~~~~~~~~~~~~~~~~~~~~\n";
		echo "j is $j\n";
		$tempDUR = calculateDUR( $j, $purchases, $defaultSize );
		if( $tempDUR == false ) continue;
		echo "temp dur selected is $tempDUR\n";
		$gradientDescentFactor = selectGradientDescentFactor( $trainedDUR, $tempDUR ); //rtns -0.3 say
		echo "gradient descent factor calculated is $gradientDescentFactor\n";
		echo "trained dur is $trainedDUR\n";
		$newDUR = $trainedDUR * (1+$gradientDescentFactor);
		echo "re-trained daily usage rate is $newDUR\n";
		//swap
		$trainedDUR = $newDUR;
	}
	//now we have finished training on this 1 core item
	echo "we have finished training on {$itemData[0]['itemStr']}\n";
	echo "the starting DUR was {$itemData[0]['dailyUsageRate']}\n";
	echo "the trained DUR is now $trainedDUR\n";

	//use trained DUR to calc restock date
	 echo "using the new trained daily usage rate to calc the restock date based on the last purchase\n";
	 
	//get the last purchase for training
	$lastIndex = $numOfPurchases-1;
	$lastPurchase = $purchases[$lastIndex];
	$restockDate = calculateRestockDate( $lastPurchase, $trainedDUR, $defaultSize );
	echo "restock date calculated is to buy on $restockDate \n";
	
	//update core table
	$update = updateCoreTable( $trainedDUR, $restockDate, $coreItems[$i]['coreID'] );
	if( $update == false ) {
		echo "did not update the table \n";
		echo mysqli_error($connection) . PHP_EOL;
		continue;
	}

}

echo "finished\n" . PHP_EOL;