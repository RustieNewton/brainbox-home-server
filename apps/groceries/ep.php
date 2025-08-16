<?php
/*
	program location
		/apps/groceries/groceriesEP.php

	overview
		manages 2 tables,
			1 current order ( purchases )
			2 past purchases ( groceryPurchases )

	REQUEST client 
			/groceriesApp.php by AJAX call
		call is sent by both POST AND GET, hence the use of REQUEST

	command  					args

		get-supermarkets		-
		get-sections			-
		get-pricing-methods		-
		set-pricing-method		pm = int between 1-10
		get-index				- get a list of itemID, itemStr
		fetch-smart-order		date window
		get-current-order		none
		get-item-by-id			none
		sync-order				arr of items in the client
		search					str
		add-to-current-order	array
		update-item				array
		delete-one	id
		delete-all
		make-celebration		id
		never-again				itemID
		next-week				id
		confirm-one				id, personID
		confirm-all				personID
		test-ping				-  //client pings when online after being offline

	returns
		errors  none/what went wrong
		inserID  for an insert
		array of matched items or current order
*/
//set the header
header("Content-Type: application/json");

//include header
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
require $webUIRoot . $libPath . "accountsFunctions.php";
require $webUIRoot . $libPath . "epFunctions.php"; //parse data only at present
require $webUIRoot . $libPath . "logFunctions.php";

require __DIR__ . "/lib/groceriesLib.php";
require __DIR__ . "/lib/restockLib.php";

// session_start(); we have header

//is there a commnad?
checkForCommand();

//are we signed in?
// I think that groceries are not really very secret ... 
//checkSignIn(); //returns json err and bails if no session set

//checkTimeout($ini); //returns json error and bails if timed out

$LOG = "./groceries.log";

//err reporting
error_reporting(E_ALL);         // Report all types of errors
ini_set('display_errors', 1);   //  errors in output
ini_set('log_errors', 1);       // Log errors
ini_set('error_log', $LOG);     // Send errors to your defined log file

//set default reply
$json ="{ \"errors\":\"none\" }";

//set debug
$debugging = true;

//set the db and tb
$stmt = null;
$db  = "groceries";
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

switch( $_REQUEST['command'] ):
		//nb i am using null col name to pick up item id in second part of union statement, it returns null from core tb, and itemID from items tb, and ordering by purchase frequency
		//FIXME it would be better to send 2 lists, core and items, as merging them with UNION is tortuous
		case "simple-search":
			if( !$_REQUEST['q'] ):
				echo "{ \"errors\":\"no search term supplied - get a life\" }";
				exit;
			endif;

			//I am changing this to not select price, weights and measures, and selecting defaultPricingMethod				
			// FIXME order by frequency as well also 
			$q = "%{$_REQUEST['q']}%" ;
			$sql = "
			SELECT 
			`i`.`coreID`,
			`i`.`itemID`,
			`i`.`itemStr`,
			`c`.`sectionID`,
			`s`.`methodID` AS `pm`,
			`c`.`defaultSize`
			FROM `items` `i`
			JOIN `core` `c` USING (`coreID`)
			JOIN `sections` `s` USING (`sectionID`) 
			WHERE `i`.`itemStr` LIKE ? 
			AND `i`.`neverAgain`=0
			
			UNION

			SELECT 
			`coreID`,
			0 AS `itemID`,
			`c`.`itemStr`,
			`c`.`sectionID`,
			`s`.`methodID` AS `pm`,
			`c`.`defaultSize`
			FROM `core` `c`
			JOIN `sections` `s` USING (`sectionID`)
			WHERE `itemStr` LIKE ?

			ORDER BY itemID,coreID ASC "; //, CHAR_LENGTH(`itemStr`) itemID=0 means core first
			//nb only need 1 ORDER BY statement after the union of both SELECT statements

			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "ss", $q, $q );
			mysqli_stmt_execute( $stmt );
			$result = mysqli_stmt_get_result($stmt);
			if( $result ):
				$json = parseData( $result );
			else:
				$dbError = mysqli_error( $connection );
				$json ="{ \"errors\":\"could not complete simple search\", \"dbError\":\"$dbError\" }";
			endif;
			break;
		case "get-related-pricing":
			// user can compare to what they are purchasing now
			// fetch price per unit for given foodstuff from purchases
			// £/kg, £/l, £/m, £/unit
			//take 1 datapoint, being itemID and coreID, itemID may be 0 coreID will always be INT
			$coreID = $_REQUEST['coreID'];
			$itemID = $_REQUEST['itemID'];

			//validate
			if( !$coreID ):
				$json = "{\"errors\": \"no core id specified, I am disapppointed in you, you have let me down\"}";
				break;
			endif;


			//handle core id only
			$limit = 10;
			$sql = "
			SELECT purchaseDate, (ic/iw)*1000 AS icbw, ic/iv AS icbv, ic/il AS icbl 
			FROM purchases
			WHERE coreID = ? 
			AND confirmed=1
			ORDER BY purchaseDate DESC 
			LIMIT $limit";
			//the SELECT statement will return NULL if dividing by 0, ie if iv=0 because it is an apple
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "i", $coreID );
			$execute = mysqli_stmt_execute( $stmt );
			if($execute):
				$result = mysqli_stmt_get_result($stmt);
				$json = parseData( $result );
			else:
				$dbError = mysqli_error( $connection );
				$json ="{ \"errors\":\"could not get related pricing\", \"dbError\":\"$dbError\" }";
			endif;
			break;
		case "search-purchases":
			// used in search app
			$offset = $_REQUEST['offset'];
			$rowCount = $_REQUEST['rowCount'];
			$q = "%{$_REQUEST['q']}%" ;
			$sql = "
			SELECT `itemStr`,`ic`,`purchaseDate`,`imgUrl`,`iw`,`iv`
			FROM `purchases`
			JOIN `core` USING(`coreID`)
			WHERE `core`.`itemStr` LIKE ?
			UNION
			SELECT `itemStr`,`ic`,`purchaseDate`,`imgUrl`,`iw`,`iv`
			FROM `purchases`
			JOIN `items` USING(`itemID`)
			WHERE `items`.`itemStr` LIKE ? 
			ORDER BY `itemStr`,`purchaseDate`
			LIMIT $offset, $rowCount";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "ss", $q, $q );
			$execute = mysqli_stmt_execute( $stmt );

			if( $execute):
				$result = mysqli_stmt_get_result($stmt);
				$json = parseData( $result );
			else:
				$dbError = mysqli_error( $connection );
				$json ="{ \"errors\":\"could not search purchases for the item\", \"dbError\":\"$dbError\" }";
			endif;
			break;
		case "nutrition-search":
			$foodName = "%{$_REQUEST['itemStr']}%";
			$sql = "SELECT nutritionID,foodName FROM nutrition WHERE foodName LIKE ?";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "s", $foodName );
			mysqli_stmt_execute( $stmt );
			$result = mysqli_stmt_get_result( $stmt );
			$json = parseData( $result );
			mysqli_stmt_close( $stmt );
			break;
		case "get-nutrition-by-id":
			$sql = "SELECT * FROM nutrition WHERE nutritionID=?";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['nutritionID'] );
			mysqli_stmt_execute( $stmt );
			$result = mysqli_stmt_get_result( $stmt );
			$json = parseData( $result );
			mysqli_stmt_close( $stmt );
			break;
		case "barcode-search":
			//search items table for supplied barcode
			//NB we are not searching a 3p db, though that would be great
			//nb don't filter for 'never again', just tell the punter the facts
			//get data for the latest purchase
			$sql = "SELECT 
				`i`.`itemStr`,`i`.`imgUrl`, `i`.`nutritionID`,
				`r`.`subs`,`r`.`section`,`r`.`pm`, `r`.`useByDays`, `r`.`sellByDays`,`r`.`celebrationDate`,
				`q`, `ipp`,`iw`,`pw`,`iv`,`pv`,`ic`,`pc`,`icbw`,`icbv`
				FROM `items` `i`
				LEFT JOIN `products` `r` USING (`coreID`)
				LEFT JOIN `purchases` `p` USING (`itemID`)
				WHERE `barcode` =? 
				ORDER BY p.purchaseDate DESC 
				LIMIT 1";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "s", $_REQUEST['barcode']);
			mysqli_stmt_execute( $stmt );
			$result = mysqli_stmt_get_result( $stmt );
			$json = parseData( $result );
			mysqli_stmt_close( $stmt );
			break;
		case "get-sections":
			$sql = " SELECT `sectionID`,`sectionName` FROM `sections` ";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_execute( $stmt );
			$result = mysqli_stmt_get_result( $stmt );
			if( !$result ):
				$json = "{ \"errors\": \"cannot get sections\" }";	
			else:
				$json = parseData( $result );
			endif;
			break;
		case "get-pricing-methods":
			//I reset the pricing methods table and updated sections for new numbers Oct 2023
			//I added isPack and explanatory to help me and unwitting punters from falling into the devil's hands
			$sql = " SELECT `methodID`,`optgroup`,`method`,`isPack`,`explanatory` 
			FROM `pricing`";  
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_execute( $stmt );
			$result = mysqli_stmt_get_result( $stmt );
			if( !$result ):
				$json = "{ \"errors\": \"cannot get pricing methods\" }";	
			else:
				$json = parseData( $result );
			endif;
			break;
		case "get-current-order":
			/*
				not fetching these at present ... useByDays, sellByDays
				fetching from 3 tables, purchases, core, items
				core and items have several cols in kind, ie itemStr, subs, nutritionID, img url
				the long select statment is prob nec to separate the core items from the item tb items in the purchases tb
			*/
			$sql = "
			SELECT `c`.`itemStr`, 
			`p`.`purchaseID`, `p`.`coreID`, `p`.`itemID`, `c`.`sectionID`, 
			`ic`,`pc`, `q`, `ipp`, `iw`, `pw`, `iv`, `pv`, `p`.`il`, `p`.`pl`, `p`.`pm`, `p`.`defaultSize`
			FROM `purchases` `p`
			JOIN `core` `c` USING(`coreID`) 
			WHERE `confirmed`=0 AND `itemID`=0
			UNION
			SELECT `i`.`itemStr`, 
			`p`.`purchaseID`, `p`.`coreID`, `p`.`itemID`, `c`.`sectionID`, 
			`ic`, `pc`, `q`, `ipp`, `iw`, `pw`, `iv`, `pv`, `p`.`il`, `p`.`pl`,  `p`.`pm`, `p`.`defaultSize`
			FROM `purchases` `p`
			JOIN `items` `i` USING(`itemID`) 
			JOIN `core` `c` WHERE `i`.`coreID`=`c`.`coreID` 
			AND `confirmed`=0"; 
			//items JOIN core to pick up sectionID
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_execute( $stmt );
			$result = mysqli_stmt_get_result( $stmt );
			if( !$result ):
				$dbError = mysqli_error( $connection );
				$json ="{ \"errors\":\"could not fetch current order\",\"dbError\":\"$dbError\" }"; 
			else:
				$json = parseData( $result );
			endif;
			break;
		case "get-smart-order":
			# nb the strategy is to fetch core items that we will prob run out of in 'window' days
			# we are NOT fetching items, the user can use the core items to make a refined choice, or not as they please 
			# $_REQUEST[window] is an integer number of days
			# FIXME try using itemRating to help choose suitable suggestions

			# log it
			logIt( $LOG, "preparing a smart order for you" );
			#validate
			if( !$_REQUEST['window'] ):
				logIt( $LOG, "no order window, bailing out" );
				$json ="{ \"errors\":\"no order window\" }";
				break;
			endif;

			/* set autocommit to off */
			mysqli_autocommit( $connection, false );

			############################################################
			# 1 select from core table for items that need restocking
			###########################################################
			$sql = "SELECT `coreID`, 0 AS `itemID`, `itemStr`, `sectionID`, `defaultSize`, `s`.`methodID` AS `pm` 
			FROM `core` 
			JOIN `sections` `s` USING (`sectionID`)
			WHERE `restockDate` BETWEEN NOW() AND DATE_ADD( NOW(), INTERVAL ? DAY )";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['window'] );
			mysqli_stmt_execute( $stmt );
			$result = mysqli_stmt_get_result( $stmt );
			if( !$result ):
				$dbError = mysqli_error( $connection );
				$json ="{ \"errors\":\"could not fetch smart order\",\"dbError\":\"$dbError\" }"; 
			else:
				//put fetched items into an arr
				$items = [];
				while( $row = mysqli_fetch_assoc( $result ) ): 
					$items[] = $row;
				endwhile;
			endif;
			mysqli_stmt_close( $stmt );

			//we are building a recommendation list here, this is quite cool

			###############################################################################
			#  2 we can look for most frequent purchases, order by freq
			############################################################################
			$thisManyMonths = 6;
			$thisManyItems = 5;
			//search for core items first
			$sql = "SELECT `coreID`, `itemID`, `itemStr`, `sectionID`, `defaultSize`, `s`.`methodID` AS `pm`
			FROM `purchases` 
			JOIN `core` USING(`coreID`) 
			JOIN `sections` `s` USING (`sectionID`)
			WHERE `purchaseDate` > DATE_SUB( NOW(), INTERVAL $thisManyMonths MONTH )
			AND `itemID` = 0
			GROUP BY `coreID`
			ORDER BY COUNT(`coreID`) DESC 
			LIMIT $thisManyItems";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_execute( $stmt );
			$result = mysqli_stmt_get_result( $stmt );
			if( !$result ):
				$dbError = mysqli_error( $connection );
				logIt( $LOG, "error fetching random core stuffs for smart order, $dbError");
			else:
				//add to arr
				while( $row = mysqli_fetch_assoc( $result ) ): 
					$items[] = $row;
				endwhile;
			endif;
			mysqli_stmt_close( $stmt );

			//search for items in items table second
			$sql = "SELECT `p`.`coreID`, `p`.`itemID`, `i`.`itemStr`, `c`.`sectionID`, `c`.`defaultSize`, 
			`s`.`methodID` AS `pm`
			FROM `purchases` `p`
			JOIN `core` `c` USING(`coreID`)
			JOIN `items` `i` USING (`itemID`)
			JOIN `sections` `s` USING (`sectionID`)
			WHERE `purchaseDate` > DATE_SUB( NOW(), INTERVAL $thisManyMonths MONTH )
			AND `itemID` !=0 
			GROUP BY `itemID`
			ORDER BY COUNT(`itemID`) DESC 
			LIMIT $thisManyItems";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_execute( $stmt );
			$result = mysqli_stmt_get_result( $stmt );
			if( !$result ):
				$dbError = mysqli_error( $connection );
				logIt( $LOG, "error fetching random items for smart order, $dbError");
			else:
				//add to arr
				while( $row = mysqli_fetch_assoc( $result ) ): 
					$items[] = $row;
				endwhile;
			endif;
			mysqli_stmt_close( $stmt );

			#############################################################
			# 3 CHOOSE RANDOM ITEMS from previous purchases
			#############################################################
			$thisManyRandomItems = 5;
			$sql = "SELECT `p`.`coreID`, `p`.`itemID`, `c`.`itemStr`, `c`.`sectionID`, `c`.`defaultSize`, 
			`s`.`methodID` AS `pm`
			FROM `purchases` `p`
			JOIN `core` `c` USING(`coreID`)
			JOIN `sections` `s` USING(`sectionID`)
			ORDER BY RAND() 
			LIMIT $thisManyRandomItems ";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_execute( $stmt );
			$result = mysqli_stmt_get_result( $stmt );
			if( !$result ):
				$dbError = mysqli_error( $connection );
				logIt( $LOG, "error fetching random items for smart order, $dbError");
			else:
				//add to arr
				while( $row = mysqli_fetch_assoc( $result ) ): 
					$items[] = $row;
				endwhile;
			endif;
			mysqli_stmt_close( $stmt );

			//sort items arr before checking for duplicates
			usort( $items, fn($a, $b) => $a['coreID'] <=> $b['coreID']);

			//delete duplicates
			//for some reason using unset upsets json_encode, after using unset I get an object of objects, instead 
			//of an array of objects
			//the approach will be to create a new array
			$filteredItems = [];
			for( $i=0; $i<count($items); $i++ ):
				//cmp the current item string to the next one
				if( $items[$i]['coreID'] == $items[$i+1]['coreID'] ) {
					continue;
				}
				//save item to the new arr
				$filteredItems[] = $items[$i];
			endfor;

			//update purchases tb
			if( $filteredItems ):
				//insert smart order items to purchases
				$sql = "INSERT INTO purchases ( coreID, itemID, pm ) VALUES (?,?,?)";
				$stmt = mysqli_prepare( $connection, $sql );
				foreach( $filteredItems as &$item ):
					mysqli_stmt_bind_param( $stmt, "iii", $item['coreID'], $item['itemID'], $item['pm'] );
					$execute = mysqli_stmt_execute( $stmt );
					//if failure, log it
					if( !$execute ):
						logIt($LOG, "could not insert item with coreID of {$item['coreID']}");
					else:
						//get the insert id purchaseID, we need it if we want to delete a single unconfirmed item
						$item['purchaseID'] = mysqli_insert_id( $connection );
					endif;
				endforeach;
			endif;
			mysqli_stmt_close( $stmt );

			//commit purchases insert
			mysqli_commit( $connection );

			//prepare data for client 
			$data = json_encode( $filteredItems );
			$json ="{\"data\":$data,\"errors\":\"none\"}";
			break;
		case "add-barcode":
			//add a barcode to an item
			$sql = "UPDATE `items` SET `barcode`= ? WHERE `itemID`=?";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "si", $_REQUEST['barcode'], $_REQUEST['itemID']);
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				$json ="{\"errors\":\"could not add the barcode\"}";
			endif;
			break;
		case "add-to-current-order":

			/* set autocommit to off */
			mysqli_autocommit( $connection, false );

			###########################################################
			# handle new item if flagged
			###########################################################
			$itemID = false;
			if( $_REQUEST['newItem'] ): // 1 or 0

				$sql = "INSERT INTO `items` (`coreID`, `itemStr` ) VALUES (?,?)";
				$stmt = mysqli_prepare( $connection, $sql );
				mysqli_stmt_bind_param( $stmt, "is", $_REQUEST['coreID'], $_REQUEST['itemStr'] );
				$execute = mysqli_stmt_execute( $stmt );
				$itemID = mysqli_insert_id( $connection );
			else:
				$itemID = $_REQUEST['itemID'];
			endif;

			############################################################
			# INSERT the data to purchases
			###############################################################
			$sql = "INSERT INTO `purchases` (coreID, itemID, pm, q, isPack, ipp, iv, pv, iw, pw, il, pl, ic, pc, defaultSize )
			VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "iiiiiiiiiiiiddi", 
				$_REQUEST['coreID'], $itemID, 
				$_REQUEST['pm'], 
				$_REQUEST['q'], $_REQUEST['isPack'], $_REQUEST['ipp'],
				$_REQUEST['iv'], $_REQUEST['pv'],
				$_REQUEST['iw'], $_REQUEST['pw'],
				$_REQUEST['il'], $_REQUEST['pl'],
				$_REQUEST['ic'], $_REQUEST['pc'], 
				$_REQUEST['defaultSize']
			);
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				$dbError = mysqli_error( $connection );
				$json ="{  \"errors\":\"purchase insert failed, rolling all back\", \"dbError\":\"$dbError\" }";
				mysqli_rollback( $connection ); 
				break;
			endif;
			$insertID = mysqli_insert_id( $connection );
			mysqli_commit( $connection );
			$json ="{ \"purchaseID\":$insertID, \"itemID\":$itemID, \"errors\":\"none\" }"; 
			break;
		case "update-purchase":

			/* set autocommit to off */
			mysqli_autocommit( $connection, false );

			/*
				1 update purchase tb
				2 update core tb subs 
			*/
			####################################################
			# insert new item if nec
			####################################################
			if( $_REQUEST['newItem'] ): // 1 or 0

				$sql = "INSERT INTO `items` (`coreID`, `itemStr` ) VALUES (?,?)";
				$stmt = mysqli_prepare( $connection, $sql );
				mysqli_stmt_bind_param( $stmt, "is", $_REQUEST['coreID'], $_REQUEST['itemStr'] );
				$execute = mysqli_stmt_execute( $stmt );
				$itemID = mysqli_insert_id( $connection );
			else:
				$itemID = $_REQUEST['itemID'];
			endif;
			##################################################
			# update purchases
			##################################################
			//nb don't update defaultSize, it never changes, def in core 
			$sql = "UPDATE `purchases` 
			SET `coreID`=?,`itemID`=?,
			`q`=?,`ipp`=?,`pm`=?,`isPack`=?,
			`iw`=?,`pw`=?,
			`iv`=?,`pv`=?,
			`il`=?,`pl`=?,
			`ic`=?,`pc`=?
			WHERE `purchaseID`=? ";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "iiiiiiiiiiiiddi", $_REQUEST['coreID'], $itemID, 
				$_REQUEST['q'], $_REQUEST['ipp'], $_REQUEST['pm'], $_REQUEST['isPack'],
			$_REQUEST['iw'], $_REQUEST['pw'], 
			$_REQUEST['iv'], $_REQUEST['pv'], 
			$_REQUEST['il'], $_REQUEST['pl'], 
			$_REQUEST['ic'], $_REQUEST['pc'],
			$_REQUEST['purchaseID'] );
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				$dbError = mysqli_error($connection);
				$json = "{ \"errors\":\"update failed\", \"dbError\":\"$dbError\" }";
				logIt( $LOG, $dbError );
				break;
			endif;

			/* try to commit transaction */
			mysqli_commit( $connection );

			break;
		case "next-week":
			//data recd is coreID and purchaseID
			/*
				1 rm item from current order and
				2 update daily usage rate DUR and restock date in core tb
					how to do this?
					take the number of days since the last purchase to curr restock date D1
					take the D1 and add 7 days = D2
					multiply curr DUR by D2 / D1
			*/
			if( !isset($_REQUEST['coreID']) || !isset($_REQUEST['purchaseID']) ):
				$json ="{ \"errors\":\"You did not provide a products id, or order id\" }";
				break;
			endif;

			/* set autocommit to off */
			mysqli_autocommit( $connection, false );

			######################################################
			# update core tb with new DUR and restock date
			######################################################

			##  WARNING I think this is nonsense, 28 Oct 2023, we do nothing with DUR, just update restock date

			// $restockData = getRestockData( $_REQUEST['coreID'] );
			// $currentDUR = $restockData['dailyUsageRate'];
			// $currentRestockDate = $restockData['restockDate'];
			// $lastCorePurchase = getLastCorePurchase( $_REQUEST['coreID'] );
			// $lastPurchaseDate = $lastCorePurchase['purchaseDate'];	//y-m-d h:i:s
			// $newRestockDateUNIX = strtotime( $currentRestockDate ) + ( 7 * 24 * 60 * 60 ); //unix time
			// $newRestockDate = date( "Y-m-d", $newRestockDateUNIX );
			// $D1 = calculateDateInterval( $lastPurchaseDate, $currentRestockDate );
			// $D2 = calculateDateInterval( $lastPurchaseDate, $newRestockDate );
			// $newDUR = $currentDUR * ($D2 / $D1 );
			$restockUnixTS = time() + ( 86400 * 7 );
			$formattedRestockDate = date( "Y-m-d", $restockUnixTS);
			$sql = "
			UPDATE `core` SET `restockDate`=? WHERE `coreID`=? ";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "si", $formattedRestockDate, $_REQUEST['coreID'] );
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				$dbError = mysqli_error( $connection );
				$json ="{ \"errors\":\"could not set restock date to next week\",\"dbError\":\"$dbError\" }"; 
				break;
			endif;

			######################################################
			# 2 delete item from purchases table
			######################################################
			$sql = "DELETE FROM `purchases`	WHERE `purchaseID`=? ";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['purchaseID']);
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				$dbError = mysqli_error( $connection );
				$json ="{ \"errors\":\"could not delete from purchases, resetting all.\",\"dbError\":\"$dbError\" }"; 
				mysqli_rollback( $connection );
				break;
			endif;

			/* try to commit transaction */
			if ( !mysqli_commit( $connection ) ):
				$json ="{ \"errors\":\"could not commit\" }";
			endif;	
			break;
		case "never-again":
			//delete instances of the item in the unconfirmed group
			$sql ="DELETE FROM purchases WHERE itemID=? AND confirmed=0";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['itemID']);
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				$dbError = mysqli_error( $connection );
				$json ="{ \"errors\":\"could not flag item as never again\",\"dbError\":\"$dbError\" }"; 
				break; //don't go on
			endif;
			//if ok, update items tb
			$sql = "UPDATE `items` SET `neverAgain`=1 WHERE `itemID`=? ";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['itemID']);
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				$dbError = mysqli_error( $connection );
				$json ="{ \"errors\":\"could not flag item as never again\",\"dbError\":\"$dbError\" }"; 
			endif;
			break;
		case "set-rating":
			//user can rate an item as yum,meh,yuk 
			//core tb has an coreRating col TINYINT we will use values 1 -10, default 5
			//items tb has itemRating TINYINT 
			//CHECK which tb the user wants to update
			if( $_REQUEST['itemID'] == 0 ):
				//we have a core item
				$sql ="UPDATE `core` SET `coreRating`=? WHERE `coreID`=?";
				$id = $_REQUEST['coreID'];
			else:
				//we have an items item
				$sql ="UPDATE `items` SET `itemRating`=? WHERE `itemID`=?";
				$id = $_REQUEST['itemID'];
			endif;
			$rating = $_REQUEST['rating'];
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "ii", $rating, $id );
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				$dbError = mysqli_error( $connection );
				$json ="{ \"errors\":\"could not change rating for item\",\"dbError\":\"$dbError\" }"; 
			endif;	

			break;
		case "confirm-basket":

			// set autocommit to off 
			mysqli_autocommit( $connection, false );

			$items = json_decode( $_REQUEST['itemsArray'], true ); 
			//eg [ [xx,xx],[yy,yy]... ], purchaseID,coreID, they are pairs of integers not key:val pairs

			// #update purchases, nb purchaseDate defaults to curr timestamp
			$sql ="
				UPDATE `purchases` 
				SET `confirmed`=?, `purchaseDate`=?,`accountID`=?
				WHERE `purchaseID`=? ";

			$stmt = mysqli_prepare( $connection, $sql );

			//same values for each item in purchase tb
			$confirmed = 1;
			$time = date("H:i:s");
			$purchaseDate = "{$_REQUEST['transactionDate']} $time";
			//set account id, it will be supplied if useAccounts =1, else use null
			$accountID = NULL;
			if( $_REQUEST['useAccounts']):
				$accountID = $_REQUEST['accountID'];
			endif;

			foreach( $items as $item ):
				
				mysqli_stmt_bind_param( $stmt, "isii", $confirmed, $purchaseDate, $accountID, $item[0] );
				$execute = mysqli_stmt_execute( $stmt );
				if( !$execute ):
					$dbError = mysqli_error($connection);
					$json = "{ \"errors\": \"could not update purchases tb, $dbError\" }";
					mysqli_rollback($connection);
					break 2;
				endif;

				//update the freq col in core
				$tableName = "core";
				incrementFrequency( $tableName, $item[1] ); // lib/groceriesLib.php
				//FIXME update item table if the foodstuff is in the item table

			endforeach;

			// update core tb for new restock date
			foreach( $items as $item ):
				setRestockParams( $item ); //returns bool, FIXME either do something with false, or void the func
			endforeach;

			//if we are inserting to accounts, do this
			if( $_REQUEST['useAccounts']):
				//add the transaction
				$time = date("H:i:s");
				$data = [];
				$data['transactionTime']  = "{$_REQUEST['transactionDate']} $time"; //nb need this form to retain correct format
				$data['debitAccount1ID']  = getGroceryExpenseLine( $_REQUEST['setID'] );// PL grocery expense
				$data['creditAccount1ID'] = $_REQUEST['accountID']; //BS accountID of supermarket
				$data['debitAccount2ID']  = $_REQUEST['accountID']; //BS accountID of supermarket;
				$data['creditAccount2ID'] = $_REQUEST['bankAccountID']; 
				$data['description'] = 'Grocery purchase';
				$data['value'] = $_REQUEST['orderValue']; 
				$data['method'] = 'Debit card';
				//transaction default is TRANSACTION
				//comment default is NULL

				$enter = doubleTransaction($data); //rtns true or error string

				if( $enter !== true ):
					//must have an error string
					$json = "{ \"errors\": \"could not enter grocery order to transactions acc, $enter\" }";
					mysqli_rollback( $connection );
					break;
				endif;
			endif;
			
			# try to commit transaction 
			if ( !mysqli_commit( $connection ) ):
				mysqli_rollback( $connection);
				$json ="{ \"errors\":\"could not commit, rolling back\" }";
			endif;	
			break;
		case "delete-one":
			if( isset($_REQUEST['purchaseID']) ):
				$sql = "DELETE FROM `purchases` WHERE `purchaseID`={$_REQUEST['purchaseID']} "; 
				$query = mysqli_query( $connection, $sql );
				if( !$query ):
					$json = getResponse( $sql, "failed to delete item" );
				endif;
			else:
				$json = "{ \"errors\":\"no row id\" }";
			endif;
			
			break;
		case "delete-all":
			//empty the purchases tb where item is flagged as unconfirmed
			$sql = "DELETE FROM `purchases` WHERE `confirmed`=0 ";
			$query = mysqli_query( $connection, $sql );
			// if( mysqli_affected_rows( $connection ) == 0 || !$query ):
			// 	//$json = getResponse( $sql, "failed to empty purchases table" );
			// 	//TODO can I truncate in the background, and flush reply?
			// endif;			
			break;
		case "capture-image":
			//getUserMedia image capture
			if( isset($_POST['imageData']) ):
				include 
				//the products id will be the filename
				$itemID = $_POST['itemID']; 
				$photoData = base64_decode( substr( $_POST['imageData'], 22 ) ); //trim first 22 charactors (data:image/png;base64,)
				$imageType = substr($_POST['imageData'], 11, 3); //png
				$linkPath = "images/{$itemID}.$imageType";
				$appPath = "/apps/groceries/";
				//resize the image, nb javascript is good at resizing with canvas, BUT does not work in FF for Android
				//see moviesPlayer 
				$new_width = "200px";
				$new_height = "150px";
				list($old_width, $old_height) = getimagesize( $photoData );
				$new_image = imagecreatetruecolor( $new_width, $new_height );			
				if($imageType == "png"):
					$old_image = imagecreatefrompng( $photoData );
					imagecopyresampled( $new_image, $old_image, 0, 0, 0, 0, $new_width, $new_height, $old_width, $old_height );
					$realPath = $_SERVER['DOCUMENT_ROOT'] . $appPath . $linkPath;
					//create thumb
					$imageData = imagepng( $new_image, $realPath );
					if($imageData):
						imagedestroy($old_image);
						imagedestroy($new_image);
					endif;
				else:
					$json = "{ \"errors\": \"the image is not png\" }";
					break;
				endif;
				
				if($imageData):
					$sql="UPDATE `items` SET `imgUrl` = '$linkPath' WHERE `itemID`=$itemID";
					$query = mysqli_query( $connection, $sql );
					if( !$query ):
						//don't bail out, send link back to client, client will update server when it closes or sync
						$json = "{ \"errors\": \"link not added to server\", \"imgurl\": \"images/{$itemID}.png\" }";
					else:
						$json = "{ \"errors\": \"none\", \"imgurl\": \"images/{$itemID}.png\" }";
					endif;
				else:
					$json = "{ \"errors\": \"failed to upload the item image\", \"realPath\": \"$realPath\" }";
				endif;
			else:
				$json = "{ \"errors\": \"no image data\" }";
			endif;
			break;
		case 'sync-order':
			/* 
				client will push sync-order command with its full list, it will do this when reloading,
				or coming online after being offline
				THIS WILL ONLY WORK IF THE CLIENT CAN SEARCH THE INDEX OFFLINE, IE HAS A COPY IN LOCAL STORAGE
				OTHERWISE THERE WILL BE A MESS
			*/
			//put client list in arr
			$clientList = json_decode( $_REQUEST['clientorder'], true ); //true to get arr not obj
			//NB client order may be empty arr []
			//get the earliest unconfirmed purchase
			$sql = "
			SELECT `purchaseID`, COUNT(purchaseID) AS numrows
			FROM `purchases` 
			WHERE `confirmed`='no' 
			ORDER BY `purchaseID` DESC 
			LIMIT 1";
			$getEarliest = mysqli_query( $connection, $sql );
			if( $getEarliest ):
				$e = mysqli_fetch_assoc( $getEarliest );
				if( $e['numrows'] == 0 ):
					//there are no unconfirmed items!
					$serverList =[];
				else:
					//get a list of all confirmed and unconfirmed items since the ealiest unconfirmed item
					$sql = "
					SELECT `p`.`purchaseID` AS purchaseID,`p`.`lastChanged` AS `lastchanged`,`p`.`itemID` AS itemID,
					`q`,`ipp`,`iw`,`pw`,`iv`,`pv`,`ic`,`pc`,`icbw`,`icbv`,
					`i`.`coreID` AS coreID, `i`.`itemStr` AS `itemstr`,`i`.`imgUrl` AS `imgurl`, `i`.`nutritionID` AS `nutritionid`,
					`r`.`celebrationDate`,`r`.`useByDays` AS `useByDays`,`r`.`sellByDays` AS `useByDays`,
					`r`.`section`,`r`.`subs`,`r`.`pm`
					FROM `purchases` `p`
					JOIN `items` `i` USING (`itemID`)
					JOIN `products` `r` USING (`coreID`)
					WHERE `purchaseID` >= '{$e['purchaseID']}' ";
					$query = mysqli_query( $connection, $sql ) ;
					//convert to arr
					if( $query ):
						$serverList = [];
						while( $row = mysqli_fetch_assoc( $query ) ):
							$serverList[] = $row;
						endwhile;
					else:	
						$line = __LINE__;
						$message = "fucked up in ln $line";
						$json = getResponse( $sql, $message );
						mysqli_rollback( $connection );
						break;
					endif;
				endif;
			else:
				$json = "{ \"errors\":\"fucked up\" }";
				break;
			endif; 

			//check there is data in both client and server, else break
			if( count( $clientList ) == 0 && count( $serverList ) == 0 ):
				$json = "{\"errors\":\"no matches\"}";
				break;
			endif;

			//loop client list, we are going to del from client list as we go
			foreach( $clientList as $clientKey => $clientItem ):
				$clientItemOnDb = false;
				foreach( $serverList as $serverKey => $serverItem ):	
					if( $serverItem['purchaseID'] == $clientItem['purchaseID'] ):
						//found client item in server list
						$clientItemOnDb = true;
						//TODO check the confirmed y/n of this purchase, someone may have already bought it
						//check the timestamps
						if( strtotime( $clientItem['lastchanged'] ) > strtotime( $serverItem['lastchanged'] ) ):
							//client is most recent, update order with client data
							$sql = "
							UPDATE `purchases` 
							SET `itemID`={$clientItem['itemID']},`lastChanged`='{$clientItem['lastchanged']}',
							`q`={$clientItem['q']},`ipp`={$clientItem['ipp']},`ic`={$clientItem['ic']},
							`pc`={$clientItem['pc']},`icbw`={$clientItem['icbw']},`icbv`={$clientItem['icbv']},`iw`={$clientItem['iw']},
							`pw`={$clientItem['pw']},`iv`={$clientItem['iv']},`pv`={$clientItem['pv']} 
							WHERE `purchaseID`={$clientItem['purchaseID']}
							AND confirmed ='no' ";
							$query = mysqli_query( $connection, $sql );
							if( !$query ):
								$json ="{ \"errors\":\"fucked up in ln 332\" }";
							 	break 3;
							endif;
							//update index in case of changes ...
							$sql = "UPDATE `items` SET `itemStr` = '{$clientItem['itemstr']}',`imgUrl`='{$clientItem['imgurl']}' 
							WHERE `itemID`={$clientItem['itemID']}";
							$query = mysqli_query( $connection, $sql );
							if( !$query ):
								$json ="{ \"errors\":\"fucked up in ln 340\" }";
								break 3;
							endif;
							//update products in case of changes.
							$sql = "UPDATE `products` SET `pm`={$clientItem['pm']},`subs`='{$clientItem['subs']}',
							`celebrationDate`={$clientItem['celebrationDate']}, `useByDays`={$clientItem['useByDays']},
							`sellByDays`={$clientItem['useByDays']},`section`='{$clientItem['section']}' 
							WHERE `coreID`={$clientItem['coreID']}";
							$query = mysqli_query( $connection, $sql );
							if( !$query ):
								$line = __LINE__;
								$message = "fucked up in ln $line";
								$json = getResponse( $sql, $message );
								break 3;
							endif;

						elseif( strtotime( $clientItem['lastchanged'] ) == strtotime( $serverItem['lastchanged'] )):
							//client and server agree, change nothing
							//this doesn't look right, but we are avoiding the 'else' block
						else:
							//server is most recent, update client data
							//delete the existing item, before resetting it
							unset( $clientList[ $clientKey ] );
							$clientList[] = $serverItem; 
						endif;
						
						//rm item from server list, so we can see if anything is left
						unset( $serverList[ $serverKey ] );

					endif;
				endforeach;
				//something to push to the server
				if( $clientItemOnDb === false ):
					/* set autocommit to off */
					mysqli_autocommit( $connection, false );

					$sql = "INSERT INTO `purchases` 
					(`itemID`,`q`,`ipp`,`ic`,`pc`,`icbw`,`icbv`,`iw`,`pw`,`iv`,`pv`,`lastChanged`)
					VALUES
					('{$clientItem['itemID']}','{$clientItem['q']}','{$clientItem['ipp']}',
					'{$clientItem['ic']}','{$clientItem['pc']}','{$clientItem['icbw']}','{$clientItem['icbv']}','{$clientItem['iw']}',
					'{$clientItem['pw']}','{$clientItem['iv']}','{$clientItem['pv']}','{$clientItem['lastchanged']}' )";
					$query = mysqli_query( $connection, $sql );
					if( !$query ):
						$line = __LINE__;
						$message = "fucked up in ln $line";
						$json = getResponse( $sql, $message );
						mysqli_rollback( $connection );
						break 2;
					endif;
					//update index in case of changes ...
					$sql = "UPDATE `items` SET `itemStr` = '{$clientItem['itemstr']}',`imgUrl`='{$clientItem['imgurl']}' 
					WHERE `itemID`={$clientItem['itemID']}";
					$query = mysqli_query( $connection, $sql );
					if( !$query ):
						$line = __LINE__;
						$message = "fucked up in ln $line";
						$json = getResponse( $sql, $message );
						mysqli_rollback( $connection );
						break 2;
					endif;
					//update products in case of changes.
					$sql = "UPDATE `products` SET `pm`={$clientItem['pm']},`subs`='{$clientItem['subs']}',
					`celebrationDate`={$clientItem['celebrationDate']}, `useByDays`={$clientItem['useByDays']},
					`sellByDays`={$clientItem['useByDays']},`section`='{$clientItem['section']}' 
					WHERE `coreID`={$clientItem['coreID']}";
					$query = mysqli_query( $connection, $sql );
					if( !$query ):
						$line = __LINE__;
						$message = "fucked up in ln $line";
						$json = getResponse( $sql, $message );
						mysqli_rollback( $connection );
						break 2;
					endif;
					//commit the transaction
					mysqli_commit( $connection );

				endif;
			endforeach;

			//are any client list items left over? ie on server, not on client
			foreach( $serverList as $serverItem ):
				//add orderItem to client list
				$clientList[] = $serverItem;
			endforeach;
			//reindex client list before sending
			$clientList = array_values( $clientList );

			//prepare to send to client
			$data = json_encode( $clientList );
			$json ="{ 
				\"errors\":\"none\",  
				\"data\": $data
			}";

			break;
		default:
			//serialse whatever was sent
			$data = json_encode( $_REQUEST );
			$json = "{ \"echo\": $data }";				

endswitch;

if( $stmt ) mysqli_stmt_close( $stmt );

//close the connection
mysqli_close( $connection );

//return the result
echo $json;
