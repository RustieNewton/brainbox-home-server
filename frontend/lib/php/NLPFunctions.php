<?php
/*
	TODO have a look at date extraction again
	the input is a date phrase which we need to capture
	the output is ultimately an SQL query string
		there are 3 SQL query strings we need to arrive at
			A WHERE datecol [<>=] YYYY-MM-DD
			B WHERE datecol BETWEN d1 AND d2
			C WHERE datecol BETWEN d1 AND DATE_ADD(d1, n UNITS )  or DATE_SUB()
		for C we need 5 pieces of info
			datecol, d1, number, units, direction(add/sub)
	~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
	
	function getContentInformation(string)
		returns string without redundancy

	function getPersonFromQuery(arr, query)
		2 arguments
			1 $arr = array of contact names
			2 $query = the user's search string ie $_GET[q]
		returns
			matched name of a person from the people db SESSION[p][name]
			direction (to or from) if found SESSION[p][direction]

	//nb this is still useful for tags, there are no longer tag1 and tag2 but freeform tags still exist
	function getTagsFromQuery(query)
		returns a url-friendly list of matched or close tags, or false

	function getIndexFromQuery(index arr, &query)
		takes 2 args
			index arr = eg book or music genres, inventory categories, list names, calendars, relationships.  any kind of sub category in a table
			query = the query string, passed by reference
		returns matching index from an array if found in query or false

	function sqlDateStringFromQuery ($query)
		returns 1 or 2 dates in sql query form without the colname
		uses
			getObjFromDateStr( &$inputStr )
			getFormattedDates( $string ) 
			sqlDateStringFromQuery ( &$query)
			getPrepositionOperator( $preposition, $d1, &$query )   //pass the query so we can rm the matched preposition
			getYearFromPhrase( $string ) 
			checkYear(&$d1, &$d2) 
			cleanYearString( $yearString ) 
			getFullMonthName( $monthString )

			class getTimeFromString()

	function getValueQuery()
		returns 1 or 2 values in sql query form without the col name
	usage
		$valueString = getValueQuery($_GET['q']);
		$_SESSION[v] = "`valCol`" . $valueString

	TODO work up a geoLocation function
	what would user be asking?
		usergen photos, videos, geotagged
		geofencing?
		show me [some place I want] near to me search engine search


	function getGeoLocation()
		generate a $_SESSION['g']
		search against geoLocation cols
		geoLocation =
*/

##############################
# text => KEYWORD STRING
##############################
/*
	nb I have already stripped out the verbs from the query, and times, values, indexes, tags and people
	I want to clean up what is left

	metaphone()
	levenstein() see tags ln 134
	soundex()
	similar_text()
*/
function getContentInformation( &$string ) {

	require "/var/www/brainbox/lib/php/data/commonWords.php";
	//remove short words
	$string = preg_replace( "/\b[\w]{1,2}\b/", "", $string ); //nb \w = a word char ie alphanumeric and _

	foreach( $commonWords as $word ):
		//using regex because we want to capture short words with boundaries 
		if( preg_match( "/\b$word\b/", $string ) ):
			$string = str_ireplace( $word, " ", $string );
		endif;
	endforeach;

	//$string = trim($string);
	$string = preg_replace("/\s{2,}/", " ", $string );
	$string = trim( $string );
	return $string;

}

##############################
# people name
##############################
function getPersonFromQuery( $peopleArr, &$query ) {
	/*
		people array is
			0 personID
			1 personName
			2 relationshipID
			3 relationshipName
		returns
			$person[direction]
			$person[personName]
			$person[personID]
			$person[relationshipID]
			$person[relationshipName]
		changes query supplied to functions

	*/

	//iterate the contacts list
	foreach( $peopleArr as $name ):

		//the key is always personName
		if( stripos( $query, $name['personName']) !== false ):

			//capture the direction   ie to Alice   from Alice
			if($pos = stripos( $query, "to {$name['personName']}" )): //stripos( haystack, needle )
				$name['direction'] = "to";
			elseif( $pos = stripos($query, "from {$name['personName']}" )):
				$name['direction'] = "from";
			else:
				$name['direction'] = "none";
			endif;

			//rm 's from name  ie Russell's ...
			if($pos = stripos( $query, "{$name['personName']}'s" )):
				$query = str_replace( "'s", "", $query );  //remove 's
			endif;

			//rm name from query
			$query = preg_replace( "/{$name['personName']}/i", "", $query );

			//rtn array
			return $name;

		endif;

	endforeach;

	return false;
}

###################################
# tags
###################################
function getTagsFromQuery( &$query ) {

	/*
		keywords ie
		"show me something tagged with MOT"
		'search something for anything tagged as children AND activities'
		'show me websites tagged with speech recognition'

		get something tagged with  health and wellbeing  [ cat = wellbeing & health ]
		get something tagged with health and classes

		show me photos labelled with holiday
		rtns a url friendly string of matched or near matches found in tag table TODO it doesn't exist yet

	*/

	//look for user command to find tags
	preg_match("/tag(s|ged)?/i", $query, $tagMatch );

	//no request for tags found, exit
	if( !$tagMatch ) return false;

	//else clean query
	$str = str_replace( $tagMatch[0], "", $query );
	//clean query
	$query = $str;

	//create an arr of tokens
	$tokens = explode( " ", trim($str) );
	//get a list of tags from a tb which doesn't exist yet!
	$dbTags = getArrayFromDb("SELECT `tagString` FROM `tags`.`hashtags` WHERE {$_SESSION['groupsQuery']} "); //groupsQuery = "(`serveruserID` = 14 OR `groupID` IN (4,5,6))"
	$dbTags = convertToOneCol( $dbTags, 'tagString' );

	//arr to hold discovered matching tags
	$tags = [];
	//look for spelling mistakes, ie word is near but not the same if found ask the user ...
	foreach( $tokens as $token ):
		//in case $tagWord = 'chilben' instead of 'children'
		$tags[] = correctWithLev( $token, $dbTags ); //testword, target words, function imm below
	endforeach;
	//empty tagString
	$tagString = "";
	//conv arr into a useful str for a url
	$cnt = count( $tags );
	if( $cnt > 1 ):
		return implode( "+", $tags ); //url friendly list
	elseif( $cnt == 1 ):
		return $tags[0];
	else: 
		return false;
	endif;

}

#########################
# index
#########################
function getIndexFromQuery( $indexArr, &$query ) {

	# keywords ie "show me inventory tableware"  or "show me my inventory tablewear " misspelling
	# may contain a spelling mistake ie " show me my haliday [calendar]" instead of holiday calendar

	//look for user command to find tags
	if( preg_match("/genre|index(es|ed)?|categor(y|ies|ised)|label(s|led)?/i", $query, $match ) ):
		$query = str_replace( $match[0], "", $query );
	endif;

	//split the clean query into tokens
	$query = trim($query);
	$tokens = explode( " ", $query );

	//loop the tokens if there are any
	if( count($tokens) == 0 ):
		return false;
	endif;

	//loop the tokens, change the value if a near or exact match found in the arr of index labels
	foreach( $tokens as $token ):

		$correctedToken = correctWithLev( $token, $indexArr );

		if( $correctedToken === false ) continue; //no exact or close match  in the arr of index labels

		//rm the token from the query str, nb don't need ireplace, the token is taken from the query so must match!
		$query = str_replace( $token, "", $query );
		
		//loop the index words we are looking for
		foreach( $indexArr as $index ):
			if( strtolower($index) == strtolower($correctedToken) ) return strtolower( $correctedToken );
		endforeach;

	endforeach;

	return false;

}

//use levenstein to correct a misspelling
//it takes a word to test, an array of words to check against
//it returns a matched word with Levenshtein number less than 3 or false
function correctWithLev( $testWord, $targetWords ) {

	$smallestVal = -1; //smallest lev num found
	$closestWord = "";  // closest targetWord found
	$levNum = -1;

	foreach( $targetWords as $targetWord ):

		// calculate the distance between the input word and the current word
		$levNum = levenshtein( $testWord, $targetWord ); //healtg vs health will rtn 1, ie 1 diff
		if( $levNum == 0 ):
			//got an exact match
			return $targetWord;

		elseif( $levNum < $smallestVal || $smallestVal == -1):
			//the curr lev number is smaller than the saved one, must be closer to testword
			$closestWord  = $targetWord;
			$smallestVal = $levNum; //save this closest val
		endif;

	endforeach;

	//if its close
	//shorter words need fewer diffs (ie 2 diffs in a 3-5 char word, 3 diffs in a 6+ word )
	$len = strlen( $testWord );
	if( $len > 2 && $len <= 5 ):
		//token between 3-5 char
		if( $smallestVal <= 2 ):
			return $closestWord; 
		endif;
	elseif( $len >= 6 ):
		if( $smallestVal <= 3):
			return $closestWord; 
		endif;
	endif;

	return false;

}

##########################################
# DATE1 AND DATE2
##########################################
	/*
		try to determine what logic to apply to the date col isolated

		broadly 5 types

		1) on some date / at some hour

		2) before some datetime
			dateCol  < yyyy-mm-dd
		3) after some datetime
			dateCol  >  yyyy-mm-dd
		4) between 2 dates
			dateCol BETWEEN   yyyy-mm-dd AND yyyy-mm-dd
			OR
			dateCol BETWEEN yyyy-mm-dd AND DATE_ADD('yyyy-mm-dd', INTERVAL +/-n UNIT)  UNIT = YEAR/MONTH/WEEK/DAY/HOUR ....SEC
		5) around / about  .... TODO
			dateCol BETWEEN DATE_ADD('yyyy-mm-dd', INTERVAL -1 UNIT) AND DATE_ADD('yyyy-mm-dd', INTERVAL +1 UNIT)


TODO parse
	in the n days after/following/before  easter this year/my birthday/ summer term / easter holidays this year /  etc

 	the sunday before 14 jan 2020
	date('w', strtotime(formatted date) ) = Su=0 Sat=6
		calc the day from 'before' and 'after' 

	year
	a year ago 

	tax year commencing [5] [april] year
	tax year ending  [5] [april] year
	this/next/last tax year

	next/this/last term
	autumn/spring/summer halfterm/term
	first weekend of next half term

	michalmas/hilary/trinity

	what about times
	how to handle time zones ???

*/

$dayPattern = "0?[1-9]|[1-2][0-9]|3[0-1]";
$monthNumber = "0?[1-9]|1[0-2]"; 
$yearPattern =  "(19|20|`|')?[0-9]{2}";
$dividerPattern = "[\.\/\-\s]";
$mnthNamesLng ="January|February|March|April|May|June|July|August|September|October|November|December";
$mnthNamesSht = "\bJan\b|\bFeb\b|\bMar\b|\bApr\b|\bJun\b|\bJul\b|\bAug\b|\bSep\b|\bSept\b|\bOct\b|\bNov\b|\bDec\b";
$dayNamesLng = "Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Sunday";
$dayNamesSht = "\bMon\b|\bTue\b|\bWed\b|\bThu\b|\bThurs\b|\bFri\b|\bSat\b|\bSun\b";
//TODO this will be in ini on nextlogin
if(!isset($calendarFormat)) $calendarFormat = "UK";

/*
	user can elect a default for reading calendar dates in US or UK format 
	ie  10/05/2011 is either 10 May or 5 Oct
	the pref is stored in brainbox.ini => calendarFormat = "US" / "UK" 

	usage 
		$dateString = "some text with a date like 12/04/2014"; 
		$obj = getObjFromDateStr($dateString);
		$formattedDate = date_format( $obj, format_str ) // eg "Y-m-d"
	formats accepted
		3 numbers, leading zeros or none, any dividers ( space, ., /, -) 2 or 4 digit year
			2/8/19 
			08/08/19 
			08/11/2014
			12-05-19 etc
		day month in words year,  abbr month name, abbr year with ` or '
			2 Jan `19
			03 August '18
			4 Jul 2016 
*/

//rtns 1 date obj $obj, and removes matched date string from $dateString
function getObjFromDateStr( &$inputStr ) {

	$dStr = "";
	global $dayPattern, $monthNumber, $yearPattern, $dividerPattern, $mnthNamesLng, $mnthNamesSht, $calendarFormat;

	//TODO check for misspelling of months first
	//$monthsLong = array('January','February','March','April','May','June','July','August','September','October','November','December');

	//A look for date with all numbers d/m/y
	if($calendarFormat == 'UK'):
		$datePattern_dmy1 = "($dayPattern)$dividerPattern($monthNumber)$dividerPattern($yearPattern)";
		if( preg_match("/$datePattern_dmy1/i", $inputStr, $match ) ) {
		    
		    if(strlen($match[1]) == 1) $match[1] = "0". $match[1]; //add leading zero if missing
		    if(strlen($match[2]) == 1) $match[2] = "0". $match[2];  //add leading zero if missing
		    if(strlen($match[3]) == 2) $match[3] = "20". $match[3];  //make year to 4 digit

		    //rm match from input str
		    $inputStr = str_replace($match[0], "", $inputStr );

		    //put captured date var into a std str
		    $dStr = "00:00:00 {$match[1]}/{$match[2]}/{$match[3]}";   //   d/m/Y format for next step

		    //create date obj from std format, and rtn it
		    //nb strtotime() interprets nn/nn/nn as  mm/dd/yy per US std
		    return date_create_from_format('H:i:s d/m/Y', $dStr);
		    
		} 
	endif;

	//A2 look for date with all numbers US style m/d/y
	if($calendarFormat == 'US'):
		$datePattern = "($monthNumber)$dividerPattern($dayPattern)$dividerPattern($yearPattern)";
		if( preg_match("/$datePattern/i", $inputStr, $match ) ) {
		    
		    if(strlen($match[1]) == 1) $match[1] = "0". $match[1]; //add leading zero if missing
		    if(strlen($match[2]) == 1) $match[2] = "0". $match[2];  //add leading zero if missing
		    if(strlen($match[3]) == 2) $match[3] = "20". $match[3];  //make year to 4 digit

		    //rm match from input str
		    $inputStr = str_replace($match[0], "", $inputStr );

		    //put captured date var into a std str
		    $dStr = "00:00:00 {$match[2]}/{$match[1]}/{$match[3]}";   //   d/m/Y format for next step

		    //create date obj from std format, and rtn it
		    //nb strtotime() interprets nn/nn/nn as  mm/dd/yy per US std
		    return date_create_from_format('H:i:s d/m/Y', $dStr);
		    
		} 
	endif;

	//B month names d m y 
	$datePattern_dmy2 = "($dayPattern)\s($mnthNamesLng|$mnthNamesSht)\s($yearPattern)";
	if( preg_match("/$datePattern_dmy2/i", $inputStr, $match ) ) {
	    
		if(strlen($match[1]) == 1) $match[1] = "0". $match[1]; //add leading zero if missing
		$match[2] = getFullMonthName($match[2]); //Jan -> January
		$match[3] = cleanYearString($match[3]);  //rm ` or ' if found
		if(strlen($match[3]) == 2) $match[3] = "20". $match[3];  //make year to 4 digit
		//put captured date var into a s
		$dStr = "00:00:00 {$match[1]} {$match[2]} {$match[3]}";   //   d F Y format for next step

		//rm match from input str
		$inputStr = str_replace($match[0], "", $inputStr );
		    
		//nb strtotime() interprets nn/nn/nn as  mm/dd/yy per US std
		return date_create_from_format('H:i:s d F Y', $dStr);
	    
	} 

	//C month names m d y 
	$datePattern_mdy = "($mnthNamesLng|$mnthNamesSht)\s($dayPattern),?\s($yearPattern)";
	if( preg_match("/$datePattern_mdy/i", $inputStr, $match ) ) {
	    
		if(strlen($match[2]) == 1) $match[2] = "0". $match[2]; //add leading zero if missing
	        $match[1] = getFullMonthName($match[1]); //Jan -> January
	        $match[3] = cleanYearString($match[3]);  //rm ` or ' if found
		if(strlen($match[3]) == 2) $match[3] = "20". $match[3];  //make year to 4 digit
		//put captured date var into a s
		$dStr = "00:00:00 {$match[2]} {$match[1]} {$match[3]}";   //   d F Y format for next step

		//rm match from input str
		$inputStr = str_replace($match[0], "", $inputStr );
	    
		//nb strtotime() interprets nn/nn/nn as  mm/dd/yy per US std
		return date_create_from_format('H:i:s d F Y', $dStr);
	    
	} 
	//look for d m or m d but no year
	$datePattern_dm = "($dayPattern)\s($mnthNamesLng|$mnthNamesSht)"; //assume we won't get 05 11  ... but 5 November
	if( preg_match("/$datePattern_dm/i", $inputStr, $match ) ) {

		if(strlen($match[1]) == 1) $match[1] = "0". $match[1]; //add leading zero if missing
	        $match[2] = getFullMonthName($match[2]); //Jan -> January
		//guestimate the year
		$yr = getYearFromPhrase( $inputStr ); //rtn 4 digit year, default to curr yr

		//put captured date var into a str
		$dStr = "00:00:00 {$match[1]} {$match[2]} $yr";   //   d F Y format for next step

		//rm match from input str
		$inputStr = str_replace($match[0], "", $inputStr );
	    
		//nb strtotime() interprets nn/nn/nn as  mm/dd/yy per US std
		return date_create_from_format('H:i:s d F Y', $dStr);

	}

	//look for d m or m d but no year
	$datePattern_md = "($mnthNamesLng|$mnthNamesSht)\s($dayPattern)(st|nd|rd|th)?"; // Nov 5th
	if( preg_match("/$datePattern_md/i", $inputStr, $match ) ) {

		if(strlen($match[2]) == 1) $match[2] = "0". $match[2]; //add leading zero if missing
	        $match[1] = getFullMonthName($match[1]); //Jan -> January
		//guestimate the year
		$yr = getYearFromPhrase( $inputStr ); //rtn 4 digit year, default to curr yr

		//put captured date var into a str
		$dStr = "00:00:00 {$match[2]} {$match[1]} $yr";   //   d F Y format for next step

		//rm match from input str
		$inputStr = str_replace($match[0], "", $inputStr );
	    
		//nb strtotime() interprets nn/nn/nn as  mm/dd/yy per US std
		return date_create_from_format('H:i:s d F Y', $dStr);

	}

	//TODO is this nec ?? look for m y and no date, assume 1st
	//$datePattern_my = "($mnthNamesLng|$mnthNamesSht)\s($yearPattern)"; // November `19 


	return false; //we didn't find a formatted date string
}

//rtn an arr or 1 or 2 date objects, or false (empty array)
function getFormattedDates( &$string ) {

	$dates = [];	
	//test for 1 date
	if( $a = getObjFromDateStr( $string ) ) {
		$dates[] = $a;
		//if date found test for a second date
		if( $b = getObjFromDateStr( $string ) ) {
			$dates[] = $b;
			//check integrity of years
			checkYear($dates[0], $dates[1]);
		} 
	}

	return $dates; 

} 

//returns the value part of a SQL query , or false  ie without the colname
function sqlDateStringFromQuery ( &$query ) { 

	//$query passed by reference so we can edit is as we go thro

	global $dayPattern,$monthNumber,$yearPattern,$dividerPattern,$mnthNamesLng,$mnthNamesSht,$dayNamesLng,$dayNamesSht;
	$d1 = "";
	$d2 = "";
	$periods = "\bday|weekend|week|fortnight|month|quarter|tax year|fiscal year|calendar year|year|term";
	$indicative = "\bthis\b|previous|\bnext\b|\blast\b|following|prior";
	$before_prep = "before|\bprior\b";
	$after_prep = "\bsince\b|\bfrom\b|\bafter\b|following";
	######################################################
	# 1 look for events 'between 18 June 2018 and 21 June 2018', also captures "...after [date] and before [date] ..."
	######################################################
	$dates = getFormattedDates( $query ); //rtns arr of date strings or false

	if( $dates ):
		//format the date objects rtnd by getFormattedDates()
		$d1 = date_format($dates[0], "Y-m-d"); 

		//we found some formatted date strings
		if(count($dates) == 2):
			//we found 2 formatted date strings
			$d2 = date_format($dates[1], "Y-m-d");  
			return " BETWEEN '$d1' AND '$d2'";
		else:
			//must have found 1 date
			//look for a preposition
			preg_match( "/$before_prep|$after_prep/", $query, $match );
			
			return getPrepositionOperator( $match[0], $d1, $query );

		endif;
	endif;

	

	######################################################
	#  3  'second day of May'   'first weekend of July'     'second week in August'
	######################################################	
	$ordinals = "first|second|third|fourth|fifth|sixth|seventh|eighth|ninth|tenth|eleventh|twelveth|thirteenth|fourteenth|fifteenth|sixteenth|seventeenth|eighteenth|ninteenth|twentieth|twenty first|twenty second|twenty third|twenty fourth|twenty fifth|twenty sixth|twenty seventh|twenty eighth|twenty ninth|thirtieth|last|penultimate|last but one";
	if(preg_match("/($ordinals)\s($periods)\s(in|of)\s($mnthNamesLng|$mnthNamesSht)/i", $query, $match)) {
//TODO add other ordinarls and 
//1st, 2nd 

		//$match1 = first $match2 = weekend $match3 = in $match3 = june
		if(isset($query))
			$query = str_replace($match[0], "", $query); //remove date phrase

		if(strtolower($match[2]) == 'weekend'):

			$d = strtotime("{$match[1]} Saturday of {$match[4]}");
			$d1 = date("Y-m-d", $d );

			//look for 'before/ prior 
			if( preg_match( "/$before_prep/", $query, $match2 ) ) {
				return getPrepositionOperator( $match2[0], $d1, $query );

			} 
			elseif( preg_match( "/$after_prep/", $query, $match2 )) {
				//add2 days
				$d += 2* 86400;
				$d1 = date("Y-m-d", $d );
				return getPrepositionOperator( $match2[0], $d1, $query );

			} else {

				return "BETWEEN '$d1' AND DATE_ADD($d1, INTERVAL 2 DAY)";
			}
	
		elseif(strtolower($match[2]) == 'week'):

			$d = strtotime("{$match[1]} Monday of {$match[4]}");
			//look for a preposition
			if( preg_match( "/$before_prep|$after_prep/", $query, $match ) ) {
				
				return getPrepositionOperator( $match[0], $d1, $query );

			} else {
				$d1 = date( "Y-m-d", $d );
				return "BETWEEN '$d1' AND DATE_ADD($d1, INTERVAL 7 DAY)";
			}	

		elseif(strtolower($match[2]) == 'day'):
			if( $match[1] == 'last' || $match[1] == 'first' ):
				//strtotime() can cope with this
				$d1 = date("Y-m-d", strtotime("{$match[1]} day of {$match[4]}"));  // NB ONLY 1 DAY
			else:
				//get the ordinal day as a numeral
				$DoM = getNumericFromOrdinal( $match[1] );
				$MoY = getFullMonthName( $match[4] ); //jan => january 
				$y = date("Y");
				$dObj = date_create_from_format("d F Y", "$DoM $MoY $y");
				$d1 = date_format($dObj, "Y-m-d" );
			endif;
			//look for a preposition
			if( preg_match( "/$before_prep|$after_prep/", $query, $match2 ) ) {
				
				return getPrepositionOperator( $match2[0], $d1, $query );

			} else {
				
				return "BETWEEN '$d1 00:00:00' AND DATE_ADD($d1, INTERVAL 1 DAY)";
			}	

		else:
			return $match; //debugging

		endif;
	}


	######################################################
	# 4 "since the first Tues of June'
	######################################################
	if(preg_match("/($ordinals)\s($dayNamesLng|$dayNamesSht).+($mnthNamesLng|$mnthNamesSht)/i", $query, $match)) {

		if(isset($query)) 
			$query = str_replace($match[0], "", $query); //remove date phrase

		$d1 = date("Y-m-d", strtotime("{$match[1]} {$match[2]} of {$match[3]}")); //nb  'in' June does not work, therefore hard code 'of'
		//look for a preposition
		if( preg_match( "/$before_prep|$after_prep/", $query, $match2 ) ) {
				
			return getPrepositionOperator( $match2[0], $d1, $query );
		} else {
			
			return "BETWEEN '$d1 00:00:00' AND DATE_ADD($d1, INTERVAL 1 DAY)";
		}	

	}

	######################################################
	# 5 look for 'May's' 'in May', 'in the month of May, 'for the month of May' 'for May'
	######################################################
	$phrase = "/(in\s+|for\s+|the month of\s+)($mnthNamesLng|$mnthNamesSht)(')?(s)?/i";
	if(preg_match($phrase, $query, $match)) {

		if(isset($query)) 
			$query = str_replace($match[0], "", $query); //remove date phrase
		$d1 = date("Y-m-d", strtotime("first day of {$match[2]}")); //first day of may
		$d2 = date("Y-m-d", strtotime("last day of {$match[2]}")); //last day of may

		//look for a preposition
		if( preg_match( "/$before_prep/", $query, $match2 ) ) {
				
			return getPrepositionOperator( $match2[0], $d1, $query );
		} 
		elseif( preg_match( "/$after_prep/", $query, $match2 ) ) {

			return getPrepositionOperator( $match2[0], $d2, $query );

		} else {
			
			return "BETWEEN '$d1 00:00:00' AND '$d2 00:00:00' ";
		}	

	}
/*
	######################################################
	# 6 look for 'weekends in May' 'weekends in the month of May', nb sql function DAYOFWEEK(date) sat = 7 sun =1
	######################################################
	$phrase = "/(weekends in\s)(the month of\s)?($mnthNamesLng|$mnthNamesSht)/i";
	if(preg_match($phrase, $query, $match)) {

		if(isset($query)) 
			$query = str_replace($match[0], "", $query); //remove date phrase
		$d1 = $match[3];
		$_SESSION['d'] = "DAYOFWEEK({$_SESSION['dateColToUse']}) IN (1,7) AND MONTHNAME({$_SESSION['dateColToUse']}) = '$d1'";

	}
	######################################################
	# 7 look for 'weekdays in September' 'weekdays in the month of August'
	######################################################
	$phrase = "/weekdays\sin\s(the month of\s)?($mnthNamesLng|$mnthNamesSht)/i";
	if(preg_match($phrase, $query, $match)) {

		if(isset($query)) 
			$query = str_replace($match[0], "", $query); //remove date phrase
		$_SESSION['d'] = "DAYOFWEEK({$_SESSION['dateColToUse']}) NOT IN (1,7) AND MONTHNAME({$_SESSION['dateColToUse']}) = '{$match[3]}'";

	}

	######################################################
	# 8 look for 'Fridays in August and September'
	######################################################
	$phrase = "/($dayNamesLng|$dayNamesSht)s\sin($mnthNamesLng|$mnthNamesSht)\sand\s($mnthNamesLng|$mnthNamesSht)/i";
	if(preg_match($phrase, $query, $match)) {

		if(isset($query)) 
			$query = str_replace($match[0], "", $query); //remove date phrase
		return "DAYNAME({$_SESSION['dateColToUse']})='{$match[1]}' AND MONTHNAME({$_SESSION['dateColToUse']}) IN ('{$match[2]}','{$match[3]}')";

	}

	######################################################
	# 9 look for 'Saturdays between February and May'
	######################################################
	$phrase = "/($dayNamesLng|$dayNamesSht)s\sbetween\s($mnthNamesLng|$mnthNamesSht)\sand\s($mnthNamesLng|$mnthNamesSht)/i";
	if(preg_match($phrase, $query, $match)) {

		if(isset($query)) 
			$query = str_replace($match[0], "", $query); //remove date phrase
		$d1 = date('Y-m-d', strtotime("first day of {$match[3]}"));
		$d2 = date('Y-m-d', strtotime("last day of {$match[4]}"));
		return  "BETWEEN '$d1' AND '$d2' ";

	}

*/

	######################################################
	#  10 since/after/before + today/tomorrow/yesterday/ the day before yesterday'/'the day after tomorrow'
	######################################################
	if(preg_match("/(today|tomorrow|yesterday|day after tomorrow|day before yesterday)/", $query, $match)) {

		if(isset($query)) 
			$query = str_replace($match[0], "", $query); //remove date phrase
		$d = time();
		switch($match[0]):
			case 'day after tomorrow':
			$d1 = date("Y-m-d", $d + (2*86400) ) ;
			break;
			case 'tomorrow':
			$d1 = date("Y-m-d", $d + 86400 );
			break;
			case 'today':
			$d1 = date("Y-m-d");
			break;
			case 'yesterday':
			$d1 = date("Y-m-d", $d - 86400 );
			break;
			case 'day before yesterday':
			$d1 = date("Y-m-d", $d - (2*86400) );
			break;

		endswitch;

		//look for a time preposition
		if(preg_match("/$before_prep|$after_prep/", $query, $match2 )): 
			return getPrepositionOperator( $match2[0], $d1, $query ); 
		else:
			return " BETWEEN '$d1 00:00:00' AND '$d1 23:59:59' ";
		endif;

	}

	######################################################
	# 11c "saturday next/last/this week"
	######################################################
	//'on Saturday ... ' does not work with strtotime() 
	// strtotime() handles the whole phrase properly
	//nb don't really need the (on)? part of the phrase 
	if(preg_match("/(on\s)?($dayNamesLng|$dayNamesSht)\s($indicative)\sweek/i", $query, $match)) {
		
		$d1 = date("Y-m-d", strtotime( "{$match[2]} {$match[3]} week" ) ); 
		//look for a time preposition
		if(preg_match("/$before_prep|$after_prep/", $query, $match2 )): 
			return getPrepositionOperator( $match2[0], $d1, $query ); 
		else:
			return " BETWEEN '$d1 00:00:00' AND '$d1 23:59:59' ";
		endif;

	}

	######################################################
	# 11b 'next Friday', 'last Thursday' 
	######################################################
	if(preg_match("/($indicative)\s($dayNamesLng|$dayNamesSht)/i", $query, $match)) {

		//last means literally the last weekday from curr day and is
		//"on Wed" => rtns wed in the next week if curr dow is Thurs,
		/*
			calc curr mon-sun, get user pref for week start mon or sun
			THE PREPOSITIONS ARE HIGHLY AMBIGUOUS AND STRTOTIME MAY NOT WORK THE WAY WE WANT,
			SHOULD RETURN A QUESTION TO USER, WHICH DAY DID YOU MEAN?
		*/

		$query = str_replace($match[0], "", $query); //remove date phrase
		//pass whole phrase to strtotime()
		$d1 = date("Y-m-d", strtotime( "{$match[0]}" ) );
		//look for a time preposition
		if(preg_match("/$before_prep|$after_prep/", $query, $match2 )): 
			return getPrepositionOperator( $match2[0], $d1, $query ); 
		else:
			return " BETWEEN '$d1 00:00:00' AND '$d1 23:59:59' ";
		endif;

	}
	######################################################
	# 11d  a week on Saturday,  Saturday week 
	######################################################
	if(preg_match("/(week on\s)?($dayNamesLng|$dayNamesSht)(\sweek)?/i", $query, $match)) {

		//nb does not work with strtotime(), "weekday name + 1 week " does work

		$query = str_replace($match[0], "", $query); //remove date phrase

		//get date of the next weekday given by user 
		$d1 = date("Y-m-d", strtotime( "{$match[2]} + 1 week" ) );
		
		//look for a time preposition
		if(preg_match("/$before_prep|$after_prep/", $query, $match2 )): 
			return getPrepositionOperator( $match2[0], $d1, $query ); 
		else:
			return " BETWEEN '$d1 00:00:00' AND '$d1 23:59:59' ";
		endif;

	}
	//nb must follow 'a week on Saturday' above
	######################################################
	# 11a 'on Saturday'  'Saturday'   
	######################################################
	//'on Saturday' does not work with strtotime() 
	// 'Saturday'  rtns the next Saturday
	if(preg_match("/(on)\s($dayNamesLng|$dayNamesSht)/i", $query, $match)) {
		
		$d1 = date("Y-m-d", strtotime($match[2]) ); 
		//look for a time preposition
		if(preg_match("/$before_prep|$after_prep/", $query, $match2 )): 
			return getPrepositionOperator( $match2[0], $d1, $query ); 
		else:
			return " BETWEEN '$d1 00:00:00' AND '$d1 23:59:59' ";
		endif;

	}

	//put this here to disambig 'Saturday next week'.. which is also matched by this 
	######################################################
	#  2 look for last/this/next/following .. [n] .. week(s)/month(s)/quarter(s)/weekend/calendar year/fiscal year/tax year/year/term
	######################################################	
	
	if(preg_match("/($indicative)\s(\d{1,}\s)?($periods)/i", $query, $match)) {
		//array(5) { [0]=> string(17) "previous 25 weeks" [1]=> string(8) "previous" [2]=> string(3) "25 " [3]=> string(4) "week" [4]=> string(1) "s" }


		$query = str_replace($match[0], "", $query); //remove whole date phrase

		if(!empty($match[2])):
			//next
			if(strtolower($match[1]) == 'next'||strtolower($match[1]) == 'following'):
				return "BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL {$match[2]} {$match[3]})";

			//previous or last
			elseif(strtolower($match[1]) == 'previous' || $match[1] == 'last'):
				return "BETWEEN DATE_SUB( NOW(), INTERVAL {$match[2]} {$match[3]}) AND NOW()";

			endif;
		endif;

		if(strtolower($match[3]) == 'weekend') {
			$d1 = date("Y-m-d", strtotime("saturday {$match[1]} week"));
			$d2 = date("Y-m-d", strtotime("sunday {$match[1]} week"));
		}
		if(strtolower($match[3]) == 'week') {
			$d1 = date("Y-m-d", strtotime("monday {$match[1]} {$match[3]}"));
			$d2 = date("Y-m-d", strtotime("sunday {$match[1]} {$match[3]}"));
		}
		if(strtolower($match[3]) == 'fortnight') {
			$d1 = date("Y-m-d", strtotime("monday {$match[1]} {$match[3]}"));
			return "BETWEEN DATE_SUB( '$d1', INTERVAL 14 DAY) AND NOW()";
		}
		if(strtolower($match[3]) == 'month') {
			$d1 = date("Y-m-d", strtotime("first day of {$match[1]} {$match[3]}"));
			$d2 = date("Y-m-d", strtotime("last day of {$match[1]} {$match[3]}"));
		}

		if(strtolower($match[3]) == 'quarter') {

			$dayOfYear = date('z'); //curr day of the year
			$year = date("Y"); //curr year

			//get curr quarter
			if($dayOfYear <= 91):
				 $qtr = 1;
			elseif($dayOfYear > 91 && $dayOfYear <= 182):
				 $qtr = 2;
			elseif($dayOfYear > 182 && $dayOfYear <= 273):
				 $qtr = 3;
			else:
				$qtr = 4;
			endif;
			//get reqd quarter
			if($match[1] == 'last'):
				//adj the year
				if($qtr == 1) $year = date("Y") - 1;
				$qtr = ($qtr -1) % 4;
			endif;
	 		if($match[1] == 'next'):
				//adj the year
				if($qtr == 4) $year = date("Y") + 1;
				$qtr = ($qtr +1) % 4;
			endif;
			switch($qtr):
				case 1:
					$d1 = "$year-01-01";
					$d2 = "$year-03-31";
				break;
				case 2:
					$d1 = "$year-04-01";
					$d2 = "$year-06-30";
				break;
				case 3:
					$d1 = "$year-07-01";
					$d2 = "$year-09-30";
				break;
				default;
					$d1 = "$year-10-01";
					$d2 = "$year-12-31";

			endswitch;
		} //end if quarter
				
		//look for a time preposition
		if(preg_match("/$before_prep|$after_prep/", $query, $match2 )): 
			return getPrepositionOperator( $match2[0], $d1, $query ); 
		else:
			return " BETWEEN '$d1 00:00:00' AND '$d1 23:59:59' ";
		endif;

	}

//look for fiscal and tax year first

	######################################################
	#  13 look for last/this/next/following .. [n] .. calendar year/fiscal year/tax year/year/term
	######################################################	
	if(preg_match("/($indicative)\s(\d{1,}\s)?(fiscal year|tax year|calendar year|year)/i", $query, $match)) {

		$query = str_replace($match[0], "", $query); //remove whole date phrase
		if(count($match) == 3):
			//we have a number a multiplier
			$n = $match[2];
			$yPhrase = $match[3];
		else:
			$n = 1;
			$yPhrase = $match[2];
		endif;

		if( $yPhrase == 'fiscal year' || $yPhrase == 'tax year' ):
			//day 94 of the year is 5 April
			if(date('z') > 94):
				//current day is between 1 jan and 5 apr, end of the tax year, start of curr tax yr is last year
				$dStr = "6 April " . date('Y') - 1;
			else:
				$dStr = "6 April " . date('Y');
			endif;
			$dObj1 = date_create_from_format("d F Y", $dStr);

		else:
			$dStr = "1 January " . date('Y');
			$dObj1 = date_create_from_format("d F Y", $dStr);

		endif;
		//get a date int obj using
		$intStr = "P" . $n . "Y"; //P2Y  or P1Y
		$interval = new DateInterval($intStr);
		//apply the indicative adjective, last, this next following
		if( $match[1] == 'last' ||$match[1] == 'previous' ||$match[1] == 'prior'  ):
			$dObj1 = date_sub( $dObj1, $interval );
			
		elseif( $match[1] == 'next' ||$match[1] == 'following' ):
			$dObj1 = date_add( $dObj1, $interval );
		endif;
		//in all cases we also need the year after $d1, when ever that is
		$dObj2 = date_add($dObj1, "P1Y");
		$d1 = date_format( $dObj1, "Y-m-d");
		$d2 = date_format( $dObj2, "Y-m-d");

		return " BETWEEN '$d1 00:00:00' AND '$d1 23:59:59' ";
	}

	//found no date
	return false;
}

function getNumericFromOrdinal( $ordinal ) {

	switch($ordinal):
		case "first";
			return "01";
		break;
		case "second";
			return "02";
		break;
		case "third";
			return "03";
		break;
		case "fourth";
			return "04";
		break;
		case "fifth";
			return "05";
		break;
		case "sixth";
			return "06";
		break;
		case "seventh";
			return "07";
		break;
		case "eighth";
			return "08";
		break;
		case "ninth";
			return "09";
		break;
		case "tenth";
			return "10";
		break;
		case "eleventh";
			return "11";
		break;
		case "twelveth";
			return "12";
		break;
		case "thirteenth";
			return "13";
		break;
		case "fourteenth";
			return "14";
		break;
		case "fifthteenth";
			return "15";
		break;
		case "sixteenth";
			return "16";
		break;
		case "seventeenth";
			return "17";
		break;
		case "eighteenth";
			return "18";
		break;
		case "nineteenth";
			return "19";
		break;
		case "twentieth";
			return "20";
		break;
		case "twenty-first";
			return "21";
		break;
		case "twenty-second";
			return "22";
		break;
		case "twenty-third";
			return "23";
		break;
		case "twenty-fourth";
			return "24";
		break;
		case "twenty-fifth";
			return "25";
		break;
		case "twenty-sixth";
			return "26";
		break;
		case "twenty-seventh";
			return "27";
		break;
		case "twenty-eighth";
			return "28";
		break;
		case "twenty-ninth";
			return "29";
		break;
		case "thirtieth";
			return "31";
		break;

		default:
			return false;

	endswitch;

}
//nb there is a getTime() in hsFunctions for modal output
function getTimeFromString( &$string) {
	/*
		takes a string containing a time in numbers, words and with relative time
		returns HH:ii:ss string
		edits time string
	*/
	//look for quarter to six ... five past eleven  .. in the morning/afternoon
	$pattern1 = "half past|quarter past|quarter to|five to|five past|ten to|ten past|twenty to|twenty past|twenty five to|twenty five past";
	$hours = "one|two|three|four|five|six|seven|eight|nine|ten|eleven|twelve|midnight|noon|midday";
	if(preg_match("/($pattern1)\s($hours)/", $string, $match)):

		//convert 24 words to 12 hr clock, and rm word from string
		$hour = getHour($match[2] );
		$string = str_replace( $match[2], "", $string );

		switch($match[1]):
			case "five past":
			$minute = 5;
			break;
			case "ten past":
			$minute = 10;
			break;
			case "quarter past":
			$minute = 15;
			break;
			case "twenty past":
			$minute = 20;
			break;
			case "twenty five past":
			$minute = 25;
			break;
			case "half past":
			$minute = 30;
			break;
			case "twenty five to":
			$minute = 35;
			$hour = ($hour-1) % 12;
			break;
			case "twenty to":
			$minute = 40;
			$hour = ($hour-1) % 12;
			break;
			case "quarter to":
			$minute = 45;
			$hour = ($hour-1) % 12;
			break;
			case "ten to":
			$minute = 50;
			$hour = ($hour-1) % 12;
			break;
			case "five to":
			$minute = 55;
			$hour = ($hour-1) % 12;
			break;
		endswitch;

		$string = str_replace( $match[1], "", $string );
	endif;

	//look for "ten thirty"   "eleven fifty five"
	$minutes = "\bten\b|fifteen|twenty five|\btwenty\b|thirty five|\bthirty\b|forty five|\bforty\b|fifty five|\bfifty\b";
	$hours = "one|two|three|four|five|six|seven|eight|nine|ten|eleven|twelve|midnight|thirteen|fourteen|fifteen|sixteen|seventeen|eighteen|nineteen|twenty one|
		twenty two|twenty three|twenty";
	if(preg_match("/($hours)\s($minutes)/", $string, $match)) {

		$hour = getHour($match[1] );

		if($match[2]=="ten")	 	$minute = 10;
		if($match[2]=="fifteen") 	$minute = 15;
		if($match[2]=="twenty") 	$minute = 20;
		if($match[2]=="twenty five") 	$minute = 25;
		if($match[2]=="thirty") 	$minute = 30;
		if($match[2]=="thirty five") 	$minute = 35;
		if($match[2]=="forty") 		$minute = 40;
		if($match[2]=="forty five") 	$minute = 45;
		if($match[2]=="fifty") 		$minute = 50;
		if($match[2]=="fifty five") 	$minute = 55;
		//rm match minutes
		$string = str_replace( $match[2], "", $string );

	}
	//12 hr clock morning or afternnon 9am 9 am 9.35 am this morning 10.25 tonight
	$pattern4 = "(0?[0-9]|1[0-1])((:|.)[0-5][0-9])?.+(am|a.m.|morning|pm|p.m.|evening|tonight|afternoon)";
	if(preg_match("/$pattern4/i", $string, $match)) {
		//get hour
		$hour = $match[1];
		//get minute
		($match[2]) ? $minute = str_replace(":","",$match[2]) : $minute = "00";

		//look for relataive time phrases
		if(preg_match("/afternoon|evening|tonight|pm|p.m./", $string, $match) && $hour < 12 ):
			$hour = $hour + 12 ;
		endif;

		//rm match
		$string = str_replace( $match[0], "", $string );
	}

	//24 hr clock 00.00 - 23.59
	$twentyFourhour = "([0-2][0-3])(:|.)([0-5][0-9])";
	if(preg_match("/$twentyFourhour/", $string, $match)) {
		$hour = $match[1];
		$minute = $match[3];
		//rm match		
		$string = str_replace( $match[0], "", $string );

	}
	//add leading zeros
	if($hour):

		if($hour <10 ) 
			$hour = "0" . $hour; //add a leading zero for 0-9
		$time = $hour . ':' . $minute . ':' . '00';
	endif;

	return $time;

}
function getHour( $hour ) {

	$num = false;

	switch($hour):
		case "one":
		$num = 1;
		break;
		case "two":
		$num = 2;
		break;
		case "three":
		$num = 3;
		break;
		case "four":
		$num = 4;
		break;
		case "five":
		$num = 5;
		break;
		case "six":
		$num = 6;
		break;
		case "seven":
		$num = 7;
		break;
		case "eight":
		$num = 8;
		break;
		case "nine":
		$num = 9;
		break;
		case "ten":
		$num = 10;
		break;
		case "eleven":
		$num = 11;
		break;
		case "twelve":
		$num = 12;
		break;
		case "thirteen":
		$num = 12;
		break;
		case "fourteen":
		$num = 12;
		break;
		case "fifteen":
		$num = 12;
		break;
		case "sixteen":
		$num = 12;
		break;
		case "seventeen":
		$num = 12;
		break;
		case "eighteen":
		$num = 12;
		break;
		case "nineteen":
		$num = 12;
		break;
		case "twenty":
		$num = 12;
		break;
		case "twenty one":
		$num = 12;
		break;
		case "twenty two":
		$num = 12;
		break;
		case "twenty three":
		$num = 12;
		break;
		case "midnight":
		$num = 00;
		break;
		case "noon":
		$num = 12;
		break;
		case "midday":
		$num = 12;
		break;

	endswitch;

	return $num;
}


function getPrepositionOperator( $preposition, $d1, &$query ) {

	switch( $preposition ):
		case "since":
			$operator = ">='$d1'";
		break;
		case "from":
			$operator = ">='$d1'";
		break;
		case "after":
			$operator = ">'$d1'";
		break;
		case "before":
			$operator = "<'$d1'";
		break;
		case "on":
			$operator = " BETWEEN '$d1 00:00:00' AND '$d1 23:59:59' ";
		break;
		case "for":
			$operator = " BETWEEN '$d1 00:00:00' AND '$d1 23:59:59' ";
		break;
		default:
			$operator = " BETWEEN '$d1 00:00:00' AND '$d1 23:59:59' ";
	endswitch;

	$query = str_replace($preposition, "", $query); //remove preposition

	return $operator;
}
//rtns a 4 digit year
function getYearFromPhrase( $string ) {
	//nb switch statement with preg_match(a|b|c) is poss, but not really neater

	if( stripos( $string, "this year" ) ): //haystack,needle won't rtn 0 as the match won't be at the start of the string
		return date("Y");

	elseif( stripos( $string, "last year" ) ):
		return date("Y") - 1;

	elseif( stripos( $string, "previous year" ) ):
		return date("Y") - 1;

	elseif( stripos( $string, "next year" ) ):
		return date("Y") + 1;

	else:
		return date("Y");
	endif;

}

//void function, using passing by reference to alter $d1 and $d2
function checkYear(&$d1, &$d2) {

	/*
		$d1 and $d2 are date obj, can be directly compared 
	*/
	if($d1 > $d2 ):
		//we must have crossed a year, add 1 yr to second date
		$addThis = new DateInterval("P1Y");
		$d2 = date_add( $d2, $addThis );
	endif;

}
function cleanYearString($yearString) {
    
    if( preg_match("/`|\'/", $yearString, $removeThis ) )
		$yearString = str_replace($removeThis[0], "", $yearString );
	
	return $yearString;
    
}
function getFullMonthName($monthString) {
    
    switch($monthString):
        case "Jan":
            return "January";
        break;
        case "Feb":
            return "February";
        break;
        case "Mar":
            return "March";
        break; 
        case "Apr":
            return "April";
        break;
        case "Jun":
            return "June";
        break;
        case "Jul":
            return "July";
        break;
        case "Aug":
            return "August";
        break;
        case "Sep":
            return "September";
        break;
        case "Sept":
            return "September";        
        break;
        case "Oct":
            return "October";
        break;
        case "Nov":
            return "November";
        break;
        case "Dec":
            return "December";
        break;
	default:
	    return $monthString;

    endswitch;   
    
}



########################
# values
########################
/*

	sketch for extracting v from query string
	looking for keywords
		more than
		over
		less than
		equal to
		equivalent to
		same as
		between
		about 		interpret as =/- 10%

	number pattern
		/"\d{1,}(.\d{1,})?"/   //this will match more than one, integer or decimal of n places ie $match[1] =15.5kw and $match[2] = 16.5kw of power

	stuff we have
		inventory
			what things in my inventory are worth more than £250
				WHERE ... `cost` > 250
			what is the total value of my silverware
				SELECT SUM(value) WHERE type=silverware


		groceries
			what coffee costs more than £3
				WHERE ... item LIKE 'coffee' AND cost > 300
			what coffee costs about £4
				WHERE  ... item LIKE 'coffee' AND cost BETWEEN 360 AND 440
			how much did i spend on groceries last week
				SELECT SUM(cost) FROM groceries WHERE date BETWEEN d1 AND d2
				SELECT cost FROM groceries WHERE date BETWEEN d1 AND d2
				array_sum(result[cost]) let PHP do the work


	stuff we have used
		elec, water
			what days did i use more than 10 kw of power/electriciy
			which days did we use between 15.5kw and 16.5kw of power
			which days did i use more than 3 cubic metres of [mains] water
			how many times did we use less than 2 m3 of water
			how many days did we use less than 1.4 kw of elec
			how much did i spend on electricity last month
				SELECT cost FROM electricity WHERE date BETWEEN d1 AND d2
				$sum = array_sum($arr[cost])
				$n = count($arr)
				$avg = $sum/$n;

		telephone calls
			show me/list/search for/display [all] telephones calls over £1
				`cost` > 100

		cashflow/accounts
			search for purchases between £5 and £34.50
			show me all account/bank/money transactions more than £55
			how much did i spend on blah [time phrase]


*/

function getValueQuery($query)
{
	//look for a value phrase
	if(preg_match("/more than|less than|equal to|equivalent to|same as|\bover\b|below|between|\babout\b/",$query, $match1)):

		$v1 = $v2 = 0;

		//find a number string including decimals, look for numbers one by one
		if(preg_match("/\d{1,}(.\d{1,})?/", $query, $match2)):

			$v1 = convertQuantities($match2[0]);
			//look for another number
			if(preg_match("/\d{1,}(.\d{1,})?/", $query, $match3)):
				$v2 = convertQuantities($match3[0]);
			endif;
			//if we have a 'between' statement and first number is bigger than second,
			if(!empty($v2) &&  $v1 > $v2):
				return false; // TELL THE USER
			endif;

//		else if:
			//we have numbers in words TODO does a SST application return digits or words?

		else:
			//we have a value phrase, but no numbers
			return false;
		endif;

		$phrase = getPartValueQuery($valuePhrase,$v1,$v2); // rtns value phrase without col name or false

		return $phrase;

	endif;

	return false; //no value phrase found

}

function convertQuantities(&$num) {

	//adj kg and £ to grams and pence
	if(preg_match("/kg|$|£/",$query,$match2)) {
		//mult the found number by 100 to get grams
		return $num *100;
	}

	return $num;
}

function getPartValueQuery($valuePhrase,$v1,$v2) {
	//nb cant use switch, need 'or' operator

	//determine the correct mysql operator
	if( $valuePhrase=="more than" || $valuePhrase=="over" ):
		return ">'$v1'";

	elseif( $valuePhrase=="less than" || $valuePhrase=="lower than" ):
		return "<'$v1'";

	elseif( $valuePhrase=="equal to" || $valuePhrase=="same as" ):
		return "='$v1'";

	elseif( $valuePhrase == "between" ):
		return "BETWEEN '$v1' AND '$v2'";

	elseif( $valuePhrase == "about" ):
		//take 10% above and below
		$v2 = 1.1 * $v1;
		$v1 = 0.9 * $v1;
		return "BETWEEN '$v1' AND '$v2'";
	else:
		return false;
	endif;

}

#################################
# geoLocation
#################################
/*
	user photos
	user videos
	lists
	calendar
	web search
*/
//TODO there is a js test page for client to get geoLocation
//TODO geoFencing concept
/*
function gps2Num($coordPart) {

    $parts = explode('/', $coordPart);

    if (count($parts) <= 0)
        return 0;

    if (count($parts) == 1)
        return $parts[0];

    return floatval($parts[0]) / floatval($parts[1]);
}
*/
