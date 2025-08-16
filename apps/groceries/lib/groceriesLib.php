<?php
/*
	##################################################
	# Functions
	##################################################
	getFoodDescriptors( itemStr ) rtns descriptor array, -1 can't find k1, can't make new one, -2 made new k1 cant save
	getMatchingFoodItem( descriptorArray ) rtns itemID, -1 db error, 0 no index found , -2 found 2 indexes
	addToFoodIndex( $descriptorArr ) 	returns insert id or 0 on error
	parseGroceryLine( &$line )
	getRestockDate( $itemArr, $purchaseDate ) rtns date 

	location  /apps/groceries/lib/parse_groceries.php

	much of what I have done here was trying to solve the problem of
	how to extract foodstuff core item, from all the variations, ie brand, and marketing words
	much was NLP and string parsing, to get to the foodstuff and the weights and measures
	from a text list in an email sent after shopping
	it works but now I am doing it a better way, from an app
	
	dependancies
		/var/www/bb/lib/php/data/marketingFluff.php
		/var/www/bb/lib/php/NLPFunctions.php
		/var/www/bb/lib/php/data/commonWords.php";    used by getContentInformation( $string )
 		/var/www/brainbox/lib/php/homeserverFunctions.php

	used by 
		/apps/groceries/groceries-ep.php  [endpoint for app & browser add-on ]
		/apps/groceries/upload.php  [manual upload from online shopping email confirmation or user-typed list ]

	*/

require "/var/www/brainbox/lib/php/NLPFunctions.php";  //need full path
require_once "/var/www/brainbox/lib/php/homeserverFunctions.php"; //use require_once because it may be included already


#################################
# global db and tables
#################################
$groceryDb 		= "groceries";
$purchasesTb 	= "purchases"; // test tb, orig is $groceryPurchases
$itemsTb 		= "items";  // test orig is groceryIndex
$coreTb			= "core";

#################################
# parse a grocery full item string
#################################
function parseGroceryLine( &$line ) {
	/*
		rtns $data arr or false if it is skipping a line

	input 	1 line of grocery item text containing item,quantity,weight,vol,items per pack
	output 	array of parsed grocery data
		item
		q , ipp
		iw , pw
		iv , pv
		ic, pc, tc

	helper functions to parse grocery text data, and calc restockDate
		/*
		Sainsbury format is
		Quantity	qty
		Product  	item
		Price		£/per item
		Total		Price x qty


		TESCO format is
		header "Quantity	Product		Price	Total
			Quantity	qty of packs
			Product  	item incl items per pack
			Weight
			Vol
			Item price	£/per item
			Total		£ for Price x qty

		//remove TESCO header THIS CONFLICTS WITH SAINSBURYS WHICH HAS Total Price in every line
		//	if(preg_match("/(Total)|(Price)/i",$line, $match)) continue;

		ASDA format is
		headers Chilled, Frozen and Others, so remove them
		item
		weight or qtyxweight ie 4x15g or qty ie 6pk mutlipack
		quantity ie 4 bags of multipack
		price

		Morrisons format is
		Item
		Price  !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!

		Waitrose format is
			....?
	*/

	//data arr to receive structured data
	$data = [];

	############################
	# reset var
	############################
	(float) $data['tc'] 	= 0; // fl 0.00 in £
	(float) $data['pc'] 	= 0; // fl 0.00 in £
	(float) $data['ic'] 	= 0; // fl 0.00 in £
	(float) $data['icbw'] 	= 0; // fl 0.00 in £
	(float) $data['icbv'] 	= 0; // fl 0.00 in £

	(float) $data['q'] 	= 0; //integer
	(float) $data['ipp'] 	= 0; //integer

	(float) $data['iw'] 	= 0; // int (=grams)
	(float) $data['pw'] 	= 0; // int (=grams)
	(float) $data['iv'] 	= 0; // int  (=ml)
	(float) $data['pv'] 	= 0; // int  (=ml)
	(string) $data['item'] 	= ""; //string description of item

	############################
	# skip lines
	############################
	//sainsbury adds these lines unhelpfully to their email
	$t = stripos( $line, "If any of the items below are unavailable" ); //haystack, needle, can return 0 for positive match
	if( $t !== false ) return false;

	//skip blank lines, nb there is no \n 
	if( empty( $line ) ) return false; 

	//skip ASDA headers
	if($line == 'Chilled'|| $line == 'Frozen'|| $line == 'Others') return false;

	//ASDA, bless them, has 2 lines per item sep by \n\t
	$line = preg_replace("/\n\t/", " ", $line);

	#####################################
	# quantity
	#####################################
	$data['q'] = getGroceryItemQuantity( $line, $data );

	#####################################
	# ipp
	#####################################
	$data['ipp'] = getGroceryItemIpp( $line );

	#####################################
	# item weight
	#####################################
	$data['iw'] = getGroceryItemWeight( $line );

	#####################################
	# pack weight
	#####################################
	//$data['pw'] = getGroceryPackWeight( $data );

	#####################################
	# item vol
	#####################################
	$data['iv'] = getGroceryItemVolume( $data );

	#####################################
	# pack vol
	#####################################
	//$data['pv'] = getGroceryPacketVolume( $data );

	#####################################
	# lengths TODO
	#####################################
	//cling film, tin foil, etc
	//look for 10m 20m 

	####################################
	//tc
	####################################
	$data['tc'] = getGroceryItemTotalCost( $line, $data );

	####################################
	//pc
	####################################
	//TODO $data['pc'] = getGroceryItemPackCost( $data );

	####################################
	//ic
	####################################
	//TODO $data['ic'] = getGroceryItemItemCost( $data );

	#####################################
	# clean str of mkting words, (), punc etc
	#####################################
	$line = cleanItemStr( $line );

	############################################
	//item description should be the remaining str
	############################################
	$data['item'] = $line;

	############################################
	# get matching itemID or create new one
	############################################

	return $data;
}

function cleanItemStr( &$line ) {

	/*
	
	//rm redundant common words  TODO see NLQ functions
		/lib/php/data/commonWords  is a 1dim array $commonWords..

	limit number of words in item, there are some v long ones
		explode(" ", item str ), while(count > 5) pop(array) implode( " ", arr )

	capture remainder ... ?

	*/
	//all l/c
	$line = strtolower( $line );

	//HTML Dec, Hex char codes
	//sainsbury email ( = single quote )
	$line = str_replace( "&#39;", "", $line );
	$line = preg_replace("/&amp;/","and", $line );

	//foreign lang char
	$line = preg_replace("/é/","e", $line );
	$line = preg_replace("/è/","e", $line );
	$line = preg_replace("/î/","i", $line );

	//Sainsburys use this
	if(preg_match("/(- Total Price)/i", $line, $match)) {
		$line = str_ireplace($match[0],"",$line); //remove the match
	}
	//tesco uses "minumum 5 pack", 5 pack removed above, now remove 'minimum'
	if(preg_match("/\bminimum\b|\beach\b/i", $line, $match)) {
		$line = str_ireplace($match[0],"",$line); //remove the match
	}

	//ASDA incl the word sub for some reason ???
	$line = preg_replace("/\bsub\b/i", "", $line );
	$line = preg_replace("/<br>/i", "", $line );
	//remove tabs, esp tesco
	$line = preg_replace("/\t/", "\s", $line ); 

	//remove consecutive spaces of 2 or more
	$line = preg_replace("/\s{2+}/", "\s", $line );

	//rm dodgy char
	$line = preg_replace("/[\'\/\,\.\:\;\?\[\]\{\}\(\)\"\|\&]/", "", $line );
	$line = preg_replace("/-/","\sto\s", $line ); //eg "3-5" => "3 to 5"

	//WORD PAIRS to one word 
	$line = str_ireplace( "whole wheat", "wholewheat", $line );
	$line = str_ireplace( "whole meal", "wholemeal", $line );
	$line = str_ireplace( "whole nut", "wholenut", $line );
	$line = str_ireplace( "whole grain", "wholegrain", $line );
	$line = str_ireplace( "multi grain", "multigrain", $line );
	$line = str_ireplace( "hand wash", "handwash", $line );
	$line = str_ireplace( "sun dried", "sundried", $line );
	$line = str_ireplace( "anti bacterial", "antibacterial", $line );

	$line = str_ireplace( "oat cakes", "oatcakes", $line );
	$line = str_ireplace( "multi vitamin", "multivitamin", $line );
	$line = str_ireplace( "cling film", "cling film", $line );
	$line = str_ireplace( "bread sticks", "breadsticks", $line );
	$line = str_ireplace( "fire lighters", "firelighters", $line );
	$line = str_ireplace( "yogurt", "yoghurt", $line );
	//nb preg replace to pick up word boundary
	$line = preg_replace("/\bkellogg\b/i","kelloggs", $line );
	//nb preg replace to pick up word boundary NECTARINES FFS
	$line = preg_replace("/\bnectarine punnet\b/i","nectarines punnet", $line );
	//nb preg replace to pick up word boundary PINK LADY APPLES 
	$line = preg_replace("/\bpink lady apple\b/i","pink lady apples", $line );
	//nb preg replace to pick up word boundary
	$line = preg_replace("/\bseedless grape\b/i","seedless grapes", $line );
	//nb preg replace to pick up word boundary FFS
	$line = preg_replace("/\bLindt\b/i","Lindt chocolate bar", $line );

	//random cleaning of shit grocery strings, omfg
	$line = str_ireplace( "for cafetiere", "for cafetiere ground coffee", $line );
	//calpol appears without calpol suspension, fuck knows why
	if( stripos($line, "calpol") !== false ):
		$line = str_replace("calpol", "calpol infant suspension", $line );
	endif;

	//marketing fluff
	$line = preg_replace("/Tesco Finest/i","Premium", $line );
	$line = preg_replace("/Taste The Difference/i","Premium", $line );
	$line = preg_replace("/essential Waitrose/i","Basics", $line );
	$line = preg_replace("/Be good to yourself/i","Healthy Option", $line );

	//sprmkt name to Own Brand,  single quotes already removed
	$line = str_ireplace( "Sainsburys", "Own Brand", $line );
	$line = str_ireplace( "Tescos", "Own Brand", $line );
	$line = str_ireplace( "ASDA", "Own Brand", $line );
	$line = str_ireplace( "Morrisons", "Own Brand", $line );
	$line = str_ireplace( "Waitrose", "Own Brand", $line );


	//  list of marketing fluff to remove	
	//  /lib/php/data/supermarketFluff.php
	$fluffyBits = file("/var/www/brainbox/lib/php/data/supermarketFluff.php", FILE_IGNORE_NEW_LINES);
	foreach( $fluffyBits as $fluff ):
		$line = preg_replace("/\b$fluff\b/i","", $line ); //D0NT USE str_ireplace, it will match real  in cereal ...
	endforeach;

	//leading, trailing whitespace
	$line = trim( $line );

	return $line;

}

##########################################
# weight
##########################################
function getGroceryItemWeight( &$line ) {

	//default
	$w = 0;	

	// look for numerals ie 1.25 1  and 'kg' 'kg x'  or 'KG' 2.6 Kilograms
	if(preg_match("/(\d+(\.\d{1,3})?)\s?(kg x|kg|kilograms)/i", $line, $match)) {
		//returns [0]=> "1kg" [1]=> "1" [2]=> "" [3]=> "kg"
		$w = (float) $match[1] * 1000;
		$line = str_ireplace($match[0], "", $line); //remove the match
	}
	//look for grams ie nnng or nnG or nnn g etc   and disregard '10 G[arlic]' and 4x15g
	if(preg_match("/\b(\d{1,3})\s?g\s/i", $line, $match)) {
		//[0]=> "450G" [1]=>  "450"
		$w = (float) trim($match[1]);
		$line = str_ireplace($match[0], "", $line); //remove the match
	}

	return $w;
}

############################################
# VOLUME
############################################
function getGroceryItemVolume( &$line ) {

	//default
	$v = 0;

	//pick out any obvious litres cld be 2.272L
	if( preg_match( "/(\d+(\.\d+)?)L/i", $line, $match ) ) {
		//returns [0]=> string(6) "2.272L" [1]=> string(5) "2.272"
		//1L returns [0]=> "1L" [1]=> "1"
		$v = (float) $match[1] * 1000;
		$line = str_ireplace( $match[0], "", $line ); //remove the match
	}
	//pick out any obvious ml, 
	//nb \b to exclude 12x440ml beer expression 
	// need to capture 1995Ml
	if( preg_match("/(\b\d{1,4})\s?ml/i", $line, $match )) {
		//returns [0]=> string(5) "200ml" [1]=> string(3) "200"
		$v = (float) $match[1];
		$line = str_ireplace($match[0],"",$line); //remove the match
	}
	//VOLUME pick out any obvious cl, max 99cl
	if(preg_match("/(\d{1,2})\s?cl/i", $line, $match)) {
		$v = (float) $match[1] * 10; // capture vol in ml
		$line = str_ireplace($match[0],"",$line); //remove the match
	}
	//VOLUME pick out pints (ASDA use '4 pint')
	if(preg_match("/(\d{1,2})(\s?pint)(s)?/i", $line, $match)) {
		$v = (float) $match[1] * 568.26 ; // convert pints to ml
		$line = str_ireplace($match[0],"",$line); //remove the match
	}

	return $v;

}

############################################
# QUANTITY
############################################
function getGroceryItemQuantity( &$line, &$data ) {

	//set default
	$q = 1;
	//Sainsburys use  "2 x " at start of str
	if( preg_match("/^(\d{1,2})(\s)?x\s/i", $line, $match ) ) {
		$q = (float) $match[1];
		$line = str_replace($match[0],"", $line); //remove matched pattern
	}
	//if x3 ...
	if( preg_match("/x(\d{1,2})\s/i", $line, $match ) ) {
		$q = (float) $match[1];
		$line 	= str_replace($match[0],"", $line); //remove matched pattern
	}
	//sainsbury's use 1.00 ea x   for loose items of veg  4.00 ea x
	if(preg_match("/(\d{1,2}.00)\sea\sx/i", $line, $match)) {
		$q = (float) $match[1];
		$line 	= str_replace($match[0],"", $line); //remove matched pattern
	}

	// TESCO put it at the start ie ^\d+\s
	//ie 1 (qty)	Nestle Shredded Wheat Cereal  	 675G (w)	£2.00 (price)	£2.00 (total, price x qty)
	if(preg_match("/^\d+\s\(qty\)/", $line, $match1)) {
		$q = (float) $match1[0];
		$line 	= preg_replace("/^\d+\s/", "", $line); //remove EXACT matched pattern ie beginning of string, otherwise removes all 1s say
		if( preg_match("/\s\d+\s/", $line, $match) ) {
			//found a number of items per pack ie 24 weetabix, don't remove it
			$data['ipp'] = (float) trim($match[0]);
		}
	}

	//ASDA put the quantity near the end without any identification ie \s\d\s, and AFTER the desc with # of items ie '12 fish fingers'
	if(preg_match_all("/\s\d+\s/", $line, $match, PREG_SET_ORDER)) {

		//if there is more than 1 result, the first is number of fish fingers, the second is number of packets
		//returns [0][0]=> " 28 " [1][0]=> " 1 " nb incl spaces
		if(isset($match[1])) {
			//exclude '7 month' or '2 month' ie Organix or nappies
			if(preg_match("/\s\d+\smonth/i", $line, $match2) === true) {
				$q = (float) trim($match[1][0]);
				$line = str_ireplace($match[1][0], "", $line); //remove packets, ' n ' leave number of items
			}
			else {
				$data['ipp'] = (float) trim($match[0][0]);
				$q = (float) trim($match[1][0]);
				$line = str_ireplace($match[1][0], "", $line); //remove number of packets, ' n ' leave number of items
			}
		}
		else {
			$q = (float) trim($match[0][0]);
			$line = str_ireplace($match[0][0], "", $line); //remove number of packets, ' n ' leave number of items
		}
	}

	return $q;
}

###############################
# ITEMS PER PACK 
###############################
function getGroceryItemIpp( &$line ) {

	//default
	$ipp = 1;

	//look for  => 4x15g, OR 6 X 15G  extract items per pack and derive total pack weight
	if(preg_match("/(\d{1,2})\s?x\s?(\d{1,3})g/i", $line, $match)) {
		//returns array(3) { [0]=> string(5) "6x15g" [1]=> string(1) "6" [2]=> string(2) "15" }
		$ipp = (float) $match[1];
		$data['iw'] = (float) $match[2] * (float) $match[1]; //multiply to get the packet weight
		$line 	= str_ireplace($match[0],"", $line); //remove nxnng from string
	}
	//look for 12X440ml ie packs of ale
	if(preg_match("/(\d{1,2})\s?x\s?\d{1,4}ml/i", $line, $match)) {
		//returns [0]=> "12X440ml" [1]=> "12" 
		$ipp = (float) $match[1];
		$line 	= str_ireplace( $match[1],"", $line ); //remove nnX or nnx from string
	}
	//asda use 6pk for pack of 6 apples
	if(preg_match("/(\d{1,2})pk/i", $line, $match)) {
		//returns just the number as $match[0]
		$ipp = (float) $match[0];
		$line 	= str_ireplace($match[0],"", $line); //remove matched pattern
	}
	//find x16 = number of items in a packet ie weetabix or teabags NEED TO MULTIPLY UP packets by items in a packet
	if(preg_match("/x(\d{1,2})/", $line, $match)) {
		//returns just the number as $match[0]
		$ipp = (float) $match[0];
		$line = str_ireplace($match[0], "", $line); //remove the match
	}
	//(40 Washes) dishwasher tablets and laundry capsules
	if(preg_match("/(\d{1,2})\s?washes/i", $line, $match)) {
		//returns just the number as $match[0]
		$ipp  = (float) $match[0];
		$line = str_ireplace($match[0], "", $line); //remove the match
	}
	//look for 5 pack (apples) in tesco
	if( preg_match( "/(\d{1,2})\spack/i", $line, $match )) {
		$ipp  = (float) $match[1];
		$line = str_ireplace( $match[0],"", $line ); //remove matched pattern
	}
	//look for "pack of n"
	if( preg_match( "/pack of (\d{1,3})/i", $line, $match )) {
		$ipp  = (float) $match[1];
		$line = str_ireplace( $match[0],"", $line ); //remove matched pattern
	}

	//if asda and toilet rolls, there are 3 numbers, ie "400 sheets, 4 roll (items/pack), then 1 (qty of packs)"
	if(preg_match("/\d{1,4}\s?(sheets|baby wipes|nappies|capsules|\bwipes\b|cosmetic pads|\broll\b)/i", $line, $match1)) {
		//remove 400 sheets
		$line = str_ireplace($match1[0],"", $line);
	}
	if( preg_match("/twin pack/i", $line ) ) {
		$ipp = 2;
	}

	return $ipp;
}

function getGroceryItemTotalCost( &$line, $data ) {

	//default
	$tc = 0;

	//look for £n.nn => 1 or 2 occurences
	if(preg_match_all("/£(\d+\.\d{2})/", $line, $match, PREG_SET_ORDER)):
		// ie 2x milk at 1.49 = 2.98, [0][0]=> "£1.49" [0][1]=> "1.49" [1][0]=> "£2.98" [1][1]=> "2.98"
		//Tesco has £n.nn per item first, then £n.nn total second
		if(isset($match[1])):
			//Tesco bless them use first price for £/kg for loose items, so take 2nd price,
			if(preg_match("/(\bLoose\b)/", $line, $match2)):
				$tc = (float) $match[1][1]; //second of 2 prices
				$tc = $data['tc'] / $data['q']; //ie 3 onions tc 48p, 75p/kg, 1 onion = 16p
			else:
				$tc = (float) $match[0][1]; //first of 2 prices
			endif;

			$line = str_ireplace($match[0][0],"",$line); //remove both prices
			$line = str_ireplace($match[1][0],"",$line); //remove both prices
		else:
			//only 1 price mentioned
			//price must be a total for all items, therefore divide by $data['q'] of packets to get packet price
			$tc = (float) $match[0][1] / (float) $data['q'];
			$line = str_ireplace($match[0][0],"",$line); //remove the total price matches
		endif;
	endif;

	//round cost to 2 dec places
	$tc = round($tc, 2);

	return $tc;
}



function guessRestockStr( &$itemStr ) {

	global $connection, $groceryDb, $coreTb, $cli;

	//itemStr has already been trimmed at each stage above, so should not contain any other keywords
	$tokens = explode( " ", $itemStr );
	if( count($tokens ) > 0 && count( $tokens ) < 4 ): //we have between 1 and 3 tokens left
		$descriptorArr['k1'] = $itemStr;
		//add to k1 table, section has default 'Unknown'
		$sql = "INSERT INTO `$groceryDb`.`$coreTb` (`k1`) VALUES ('{$descriptorArr['k1']}')"; 
		mysqli_query( $connection, $sql );
		if( mysqli_affected_rows( $connection ) ===0 ):
			return -2 ;
		endif;
	else:
		return -1;
	endif;
	return $descriptorArr['k1'];
}

/*
	find matching itemID for the descriptor combination we found from the food item
	rtns
		matched itemID if found
		-1 for query error
		 0 if no matches found
		-2 if more than 1 match, should not happen		
*/
function getMatchingFoodItem( $descriptorArr ) {

	global $connection, $groceryDb, $itemsTb, $cli;
	//write all arr element to a query str
	$conditions = "";
	foreach( $descriptorArr as $key => $val ):
		if( !$val ):
			$conditions .= "`$key` IS NULL AND "; //continue; //write empty vals = null
		else:
			$conditions .= "`$key`='$val' AND ";
		endif;
	endforeach;
	$sql = "";
	$conditions = substr($conditions, 0, -4); //rm trailing "AND "
	$sql = "SELECT `itemID`,`itemStr` FROM `$groceryDb`.`$itemsTb` WHERE $conditions";  //`k1`='val' AND `d2`='val'

	if( $cli==2 ) echo __LINE__ . " query conditions are $conditions \n";

	$query = mysqli_query( $connection, $sql );
	$affected = mysqli_affected_rows( $connection );
	switch( $affected ):
		case -1;
			//error
			if($cli ==2 ):
				echo __LINE__ . " error looking for index match" . PHP_EOL;
				echo __LINE__ . mysqli_error( $connection ) . PHP_EOL;
			endif;
			return -1;
			break;
		case 0:
			//no matches
			if($cli ==2) echo __LINE__ . " no matching itemID for this purchase item" . PHP_EOL;
			return 0;
			break;
		case 1:
			$r = mysqli_fetch_assoc( $query );
			mysqli_free_result( $query );
			if( $cli==2 ) echo __LINE__ . " found matching index {$r['itemID']}: {$r['itemStr']} " . PHP_EOL;
			//return matched index
			return $r['itemID']; 
			break;
		default:
			//error code -2 for more than 1 match THIS SHOULD NEVER HAPPEN
			if($cli==2)	echo __LINE__ . " more than 1 matches found " . PHP_EOL;
			return -2;		
	endswitch;
}

/*
	function to add new food item to index
	takes descriptor arr arg
	returns insert id or 0 on error
*/
function addToFoodIndex( $itemStr, $descriptorArr, $coreID ) {

	global $connection, $groceryDb, $itemsTb, $cli;

	$cols = "";
	$vals = "";
	foreach( $descriptorArr as $key => $val ):
		if( !$val ):
			//add key=null for empty vals
			$cols .= "`$key`,";
			$vals .= " NULL,"; 	
		else:
			$cols .= "`$key`,";
			$vals .= "'$val',"; 
		endif;
	endforeach;
	//add in coreID
	$cols .= "`coreID`,`itemStr`"; 
	$vals .= "$coreID, '$itemStr'"; 
	$sql = "INSERT INTO `$groceryDb`.`$itemsTb` ($cols) VALUES ($vals)";
	$query = mysqli_query( $connection, $sql );

	if( $query ):
		$newIndex = mysqli_insert_id( $connection );
		if($cli == 2) 
			echo __LINE__ . " added purchase item to index. with this itemID $newIndex " . PHP_EOL;
		return $newIndex;
	else:
		if($cli == 2):
			 echo __LINE__ . "error adding to food index " . mysqli_error( $connection ) . PHP_EOL;
			echo "query was $sql" . PHP_EOL;
		endif;
		return 0;
	endif;

}


//helper functions
function trimArray( $rates, $trimPercent ) {

	global $cli;

	//print for debug
	if( $cli ==3) {
		echo "befor sorting" . PHP_EOL;
		foreach( $rates as $key =>$rate ):
			echo "rate found is $key: $rate". PHP_EOL;
		endforeach;
	}
	//sort arry
	sort( $rates, SORT_NUMERIC); 
	//print for debug
	if( $cli > 1 ) {
		echo "after sorting" . PHP_EOL;
		foreach( $rates as $rate ):
			echo "rate found is $rate". PHP_EOL;
		endforeach;
	}

	$numToRemove = floor( count( $rates ) * $trimPercent );
	//$numToRemove = $numToRemove - 1; //index includes 0
	if($cli > 0 ) echo "going to remove this many elements from the top and bottom of the list of rates - $numToRemove" . PHP_EOL;

	//rm first n elems
	for( $i=0; $i<$numToRemove; $i++ ):
		array_shift( $rates );
	endfor;
	
	//rm last n elems
	for( $i=0; $i<$numToRemove; $i++ ):
		array_pop( $rates );
	endfor;
	//print for debug
	if( $cli > 2 ) {
		echo "after trimming" . PHP_EOL;
		foreach( $rates as $key =>$rate ):
			echo "rate found is $key: $rate". PHP_EOL;
		endforeach;
	}

	return $rates;
}
function getAverage($arr) {
	$avg = array_sum($arr) / count($arr);
	$avg = round( $avg, 2 );
	return $avg;
}
function getMedian( $arr ) {  // 0 1 2 3 4 5 6   7
	$n = count( $arr );
	$middleIndex = ( $n /2 ) + 1;
	return $arr[ $middleIndex ];
}

function getIndex( $itemStr ) {

	######################################
	# 0  clean str
	######################################
	//assign db val to var
	$itemStr = cleanItemStr( $itemStr );

    ######################################
	# 1  get descriptors
	######################################
	$descriptorArr =[];
	$descriptorArr = getFoodDescriptors( $itemStr );

	//CATCH if k1 is STILL empty
	if( empty( $descriptorArr['k1'] ) ):  
		//$descriptorArr['k1'] = guessproductsStr( $itemStr );
		echo "no matching k1 found, NOT trying to guess one" . PHP_EOL;
		return;
	endif;

	######################################
	# 2  get the coreID
	######################################	
	$coreID = getcoreID( $descriptorArr['k1'] );

	######################################
	# 3  find index match
	######################################
	$matched = getMatchingFoodItem( $descriptorArr ); //rtns matching food itemID, 0 for none, -2 for multiple matches, -1 for query error
	switch( $matched ):
		case -2:
			//more than 1 match
			return 0;
    		break;
		case -1:
			//db error
			return 0;
			break;
		case 0:
			######################################
			# 4  add to index if not matched
			######################################
			$itemID = addToFoodIndex( $itemStr, $descriptorArr, $coreID ); //rtns insert id or 0 for error

			if( $itemID): //rtns insert id or false
				return $itemID;
			else:
				return 0;
			endif;
			break;
		default:
			//found a match
			return $matched;
	endswitch;
}
//add 1 to freq count when food item is purchased
function incrementFrequency( $table, $id ) {
	global $connection;
	if( $table == "core" ):
		$sql = "UPDATE `$table` SET `freq` = `freq` + 1 WHERE `coreID`=$id";
	else:
		$sql = "UPDATE `$table` SET `freq` = `freq` + 1 WHERE `itemID`=$id";
	endif;
	$stmt = mysqli_prepare( $connection, $sql );
	$execute = mysqli_stmt_execute( $stmt );
	if( !$execute ):
		return false;
	endif;
	return true;
}
