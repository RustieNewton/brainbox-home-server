<?php
########### indexing function for office documents   #################################

function makeIndex($url) {
	global $months;	
	include 'commonWords.php';
	$days = array("Monday","tuesday","wednesday","thursday","friday","saturday","sunday");
	$index = "";
	$commonWord="";
	foreach($commonWords as $a) {
		$commonWord .= "$a|";
	}
	$commondWord = substr($commonWord, 0,-1); //remove last |
	$handle = fopen("$url", "r");
	if($handle) {
		while(($line = fgets()) != false) { //nb is $line=fgets() ok?
			// process $line
			//days and months in arrays (above)
			//$string = str_ireplace($days,   'z', $string); 
			//$string = str_ireplace($months, 'x', $string); 
			//remove country names, see /lib/countriesArray.php
	
			//common words naturalWordList
			$line = preg_replace("/$commonWords/i", ' ', $line);  //can add ,$count param to get the number removed 
			//remove multiple spaces
			$string = preg_replace("/\s{2}/"," ", $string);
			//strip out punctuation and special characters 
			//$string = preg_replace('/[.,<>{}[]]/', "", $string); // some need to be escaped 

			//remove repeated words
				
		}

	fclose($handle);

	} 
	else {
		$index = "error reading file $url";
	}

	return $index;

}

?>
