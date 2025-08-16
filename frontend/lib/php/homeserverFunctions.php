<?php
/*

	BBBBBBBBBBB
	BBB	  		BBB
	BBB	 			  BBB								BBB
	BBB	 		 	 BBB								BBB
	BBB	 			 BBB					BBB			BBB
	BBB				BBB								BBB
	BBBBBBBBBBB	BBB    BBBB    BBBBBBBBBBB	BBB	BBBBBBBBB     	BBBBBBBBB     	   BBBBB	BBB 	BBB
	BBB				  BBB		BBB  BBBB     BBB	BBB	BBB	BBB     BBB     BBB	BBB	BBB	BBB      BBB   BBB
	BBB		 			 BBB	BBBBBB	     BBB	BBB	BBB	BBB	BBB	BBB	 BBB	BBB	BBB	 						 BBB BBB
	BBB		  	 BBB		BBB	    BBB		BBB	BBB	BBB	BBB	BBB	  BBB	BBB	BBB	  								  BBB
	BBB	 			 BBB		BBB	     BBB	BBB	BBB	BBB	BBB	BBB	 BBB	BBB	BBB									  BBB BBB
	BBB		BBB	BBB	      BBB	BBBB	BBB	BBB	BBB	BBB	BBB	BBB														BBB	 BBB   BBB
	BBBBBBBBBB									BBB	       BBBBBBBBBBBBB	BBB	BBB	BBB	BBBBBBBBB	   BBBBB	BBB     BBB

*/

####################################################################################################
# arrays
####################################################################################################
//$monthsLong = array('January','February','March','April','May','June','July','August','September','October','November','December');
//$monthsShort = array('Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Sept','Oct','Nov','Dec');
//$dayNamesLong = array('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday');
//$dayNamesShort = array('Mon','Tue','Wed','Thu','Fri','Sat','Sun');
//regex form
//$pregMonths = "January|February|March|April|May|June|July|August|September|October|November|December|\bJan\b|\bFeb\b|\bMar\b|\bApr\b|\bMay\b|\bJun\b|\bJul\b|\bAug\b|\bSep\b|\bSept\b|\bOct\b|\bNov\b|\bDec\b";
//$pregDays = "Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Sunday|\bMon\b|\bTue\b|\bWed\b|\bThu\b|\bFri\b|\bSat\b|\bSun\b";

//media file types
//nb this may be superceded by /lib/php/data/fileTypesArray
$imageFileTypes 	= ["jpg","jpeg","png", "gif", "tiff"];
$audioFileTypes 	= ['mp3','ogg','wav','flac','aiff','wma','ra','rm','ram','aa','aac','aax','opus','m4a','m4b','m4p'];
$videoFileTypes 	= ["mp4","webm","mpeg","mpg","vob","mpeg-4","avi","evo","aac","qt","mov","m4a","m4b","m4p","m4v"];
$documentFileTypes 	= ['pdf','txt','rtf','odt','ods','odp','doc','docx','ppt','pptx','xls','csv'];

/*
//this is called when user signs in to populate SESSION var with freq-used data
class getParentTables {
	//called if user successfully signs in
	public static function getCalendarNames() {
		$_SESSION['calendarNames'] = getArrayFromDb("SELECT `name` FROM `calendar`.`calendarName`");
	}
	public static function getinventoryTypes() {
		$_SESSION['inventoryTypes'] = getArrayFromDb("SELECT `name` FROM `data`.`inventoryTypes`");
	}
	public static function getE() {
		$_SESSION['listNames'] = getArrayFromDb("SELECT `name` FROM `data`.`listNames`");
	}
	public static function getAccountNames() {
		$_SESSION['accountNames'] = getArrayFromDb("SELECT `accountName` FROM `data`.`cashflowAccName`");
	}
	public static function getA() {
		$_SESSION['transactionTypes'] = getArrayFromDb("SELECT `name` FROM `data`.`cashflowTransTypes`");
	}
	public static function getB() {
		$_SESSION['people'] = getArrayFromDb("SELECT `personName` FROM `people`.`personList`");
	}
	public static function getD() {
		$_SESSION['contactRelationships'] = getArrayFromDb("SELECT `name` FROM `people`.`relationship`");
	}
	public static function getF() {
		$_SESSION['serverUsers'] = getArrayFromDb("SELECT `serverUser` FROM `pwd`.`users`");
	}
	public static function getG() {
		$_SESSION['groupNames'] = getArrayFromDb("SELECT `group` FROM `pwd`.`groupNames`");
	}
	public static function getJ() {
		$defaults = getArrayFromDb("SELECT * FROM `pwd`.`userDefaults` WHERE `serverUser` = '{$_SESSION['serverUser']}'");
		//usage  $_SESSION['userDefaults'][Email]
		$_SESSION['userDefaults'] = $defaults[0];
	}
}
*/

#usage
#recognise a postcode pattern UK only
#$string2 = "229B King Street, London, W9 4HH";
#$day = new recognisePattern;
#$b = $day->getPattern($string,"postcode");
//used for addresses and NLP queries
class recognisePostcode
{
	public $result = false;

	public static function getPostcode($string) {
		if($pattern == "postcode")
			$pattern = "/[a-zA-Z]{1,2}\d{1,2}\s*\d{1}([a-zA-Z]){2}/i";

		if(preg_match($pattern, $string, $match)) $result = $match[0];
		return $result;
	}
}
function findPostcode( $string ) {
	
	$pattern = "[a-zA-Z]{1,2}\d{1,2}\s*\d{1}([a-zA-Z]){2}";

	if( preg_match( "/$pattern/", $string, $match ) )
		//return the matched postcode 
		return $match[0];

	return false;
}


########## make datetimes readable    #######################################################
function getDateTimeForDisplay($datetime) {

    switch($datetime) {
    case '0000-00-00 00:00:00':
    $datetime = "None set";
    break;

    case '1970-01-01 00:00:00':  //does this ever occur?
    $datetime = "None set";
    break;

    default:
    $datetime = date("H:i D, j F Y", strtotime($datetime));

    } //end switch

	return $datetime;
}

########## make dates readable    #######################################################
function getDateForDisplay($date) {

    switch($date) {
    case '0000-00-00':
    $date = "None set";
    break;

    case '1970-01-01':
    $date = "None set";
    break;

    default:
    $date = date("D, j F Y", strtotime($date));

    } //end switch

	return $date;

}

########## format date for input field type=date                     #######################
function getDateForModal($date) {

	$date = date("Y-m-d", strtotime($date));

	return $date;
}

########## format time for modal input type=time attribute    ##############################
function getTime($time) {

	if($time == NULL || $time == '00:00:00'):
	   $time = "";
	else:
	   $time = date("H:i", strtotime($time));
	endif;

	return $time;

}

###################################################################################
# number functions
###################################################################################

//random string generator
//src https://stackoverflow.com/questions/4356289/php-random-string-generator/31107425#31107425
function random_str($length) {
    $keyspace = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $number = '';
    $max = mb_strlen($keyspace, '8bit') - 1;
    for ($i = 0; $i < $length; ++$i) {
        $number .= $keyspace[random_int(0, $max)];
    }

    return $number;
}

#############################################################################################################
# HTML OPTION AND SELECT LISTS
#############################################################################################################
//GENERALISED OPTION LIST FOR A SELECT LIST

#	array passed must be an array of single values ie 1 col or 1 row from getArrayFromDb()
#	$col is the col name selected ie tag1, personName etc
#	$existing is any option to be selected
#	$new is bool t/f if true an option will be written to allow user to input a new row to the db
#	can deal with single dim array ie $calendarStatusList
/*
function getOptionList( $array, $existing, $new ) {

	$optionList = "";
	//if no option list item is to be selected, add a selected neutral option
	( $existing===false ) ?
		$optionList .= "<option value=\"\" selected >Choose</option>\n":
		$optionList .= "<option value=\"\" >Choose</option>\n";

	if( $new )
		$optionList .= "<option value=\"new\">New</option>\n";

	//loop thro rows
	foreach( $array as $item ) {
		if( is_array($item) ) {
			foreach( $item as $value ) {
				( strtolower($value) == strtolower($existing) ) ?
					$optionList .= "<option value=\"$value\" selected>$value</option>\n":
					$optionList .= "<option value=\"$value\" >$value</option>\n";
			}
		}
		else {
			( strtolower($item) == strtolower($existing) ) ?
				$optionList .= "<option value=\"$item\" selected>$item</option>\n":
				$optionList .= "<option value=\"$item\" >$item</option>\n";

		}
	}

	return $optionList;
}

//added to write option list with record id as option value, and text as option text display
function getOptionListWithID( $array, $existing, $new ) {

	//arrays will be in the form [key1]=id (int) [key2]=readable name (str)

	$optionList = "";
	//if no option list item is to be selected, add a selected neutral option
	($existing===false) ?
		$optionList .= "<option value=\"\" selected >Choose</option>\n":
		$optionList .= "<option value=\"\" >Choose</option>\n";

	if($new)
		$optionList .= "<option value=\"new\">New</option>\n";

	//loop thro rows
	foreach($array as $item) {
		$keys = array_keys($item);

		(strtolower($item[$keys[0]]) == strtolower($existing)) ?
			$optionList .= "<option value=\"{$item[$keys[0]]}\" selected>{$item[$keys[1]]}</option>\n":
			$optionList .= "<option value=\"{$item[$keys[0]]}\" 	 >{$item[$keys[1]]}</option>\n";
	}

	return $optionList;
}
*/
//option list of months SHOULD BE GENERAL
function getOptionListOfMonths($selected) {
	//arg 1 is the month to be selected (full month name)

	global $monthsLong; // an array of full monthname
	$optionList = "";
	foreach($monthsLong as $month) {
		($selected == $month) ?
			$optionList .= "<option selected value=\"$month\">$month</option>\n" :
			$optionList .= "<option value=\"$month\">$month</option>\n" ;
	}

	return $optionList;
}

//option list of future years
//writes an option list of n years GOING FORWARD starting from year yr
//takes 3 arguments  1) n years 2) starting year yr 3) year to be selected
function getOptionListOfYears($n, $yr,$selected) {

	$optionList = "";
	for($i=1; $i<=$n; $i++) {
		($selected == $yr) ?
			$optionList .= "<option selected value=\"$yr\">$yr</option>\n" :
			$optionList .= "<option	 	 value=\"$yr\">$yr</option>\n" ;
		$yr++;
	}

	return $optionList;
}

//option list of years with a month
class yearSelectList
{
	// used presently in cashflow form
	//APPARENTLY DEFINING VAR PUBLIC OR PRIVATE IS NOT NEC FOR THIS CLASS , it doesn't have any properties!

	public function writeYearSelect ($startYear,$startMonth) {
		$yearSelect = "";
		$endYear = date("Y",time())+1;
		$numOfYears = $endYear - $startYear;
		for($i=$numOfYears; $i>=0; $i--) {
			 $yearSelect .=  "<option value=\"$endYear\">$startMonth $endYear</option>" ;
			 $endYear--;
		}

		return $yearSelect;

	}
}


//SERVER USERS SELECT LIST, write html select list of server users with present user selected if the user is the record owner, or just a plain string
function modalServerUserSelectList( $dbServeruserID, $form ) {

	$optionList = "";

	//write a select list if the user is the record owner
	if($dbServeruserID == $_SESSION['serveruserID']):

		//get a select list of groups with relevant group marked as 'selected'
		foreach($_SESSION['serverUsers'] as $serverUser):

			($_SESSION['serveruserID'] == $serverUser['serveruserID']) ?
				$optionList .= "<option value=\"{$serverUser['serveruserID']}\" selected>{$serverUser['serverUser']}</option>\n":
				$optionList .= "<option value=\"{$serverUser['serveruserID']}\"	        >{$serverUser['serverUser']}</option>\n";
		endforeach;

		//sandwich option list with select tags and some js
		$optionList = "<select name=\"serverUser\" form=\"$form\" class=\"user-select-list w3-select\" >\n" . $optionList . "</select>\n";

	else:
		//user is not the record owner, just print the 
		$optionList = $dbServeruserID;
		foreach( $_SESSION['serverUsers'] as $serverUser ):
			if( $serverUser['serveruserID'] == $dbServeruserID ) 
				$optionList = $serverUser['serverUser'];
		endforeach;
	endif;

	return $optionList;
}
//FS stuff
function getDirectoriesArr( $parentDir ) {
	//$dir is the immediate parent dir
	global $uploadPath;
	$dirPath = $uploadPath . $_SESSION['serverUserHomeDir'] . $parentDir; //ie /srv/usb/firstname_lastname/graphics/ or videos/
	$scanResults = array_slice( scandir($dirPath), 2 );

	//do we have any dir?
	if( count($scanResults) > 0 ):
		//strip out files
		foreach( $scanResults as $key => $scanResult ):
			if( is_file( "$dirPath/$scanResult" ) )
				unset($scanResults[$key]);
		endforeach;
		return $scanResults;
	else:
		return false;
	endif;
}

//get option list of directories inside a given dir
function getAlbums( $parentDir ) {

	//$parentDir is the immediate parent dir, returns arr of dir names or false
	$dirs = getDirectoriesArr( $parentDir );
	if( $dirs ):
		$options = "";
		foreach( $dirs as $dir ):
			$options .= "<option value=\"$dir\">$dir</option>";
		endforeach;
		return $options;
	else:
		return false;
	endif;

}


//write some nav boxes for installed apps on landing pages
function getInstalledAppsForLandingPage( $app_category ) {

	$rows = getArrayFromDb("SELECT `icon_path`,`image_path`,`short_name`,`description`,`theme_colour` 
	FROM `apps`.`lifestyleApps` WHERE `app_category`='$app_category' AND {$_SESSION["groupsQuery"]}");

	//start the HTML
	$appBoxes = "";
	foreach($rows as $row):
		//check if we are using an image or an icon
		if( !empty( $row['icon_path'] ) ):
			$image = "<i class=\"{$row['icon_path']}\"></i>";
		else:
			//default, brain box
			$image = "<img src=\"images/box-72.png\" />";
		endif;
		$appBoxes .= "
		<div class=\"nav-box\" style=\"background:{$row['theme_colour']}\">
			<a href=\"/apps/{$row['short_name']}/ \" >
				<h3>{$row['short_name']}</h3>
				$image
				<p>{$row['description']}</p>
			</a>
		</div>";

	endforeach;
	//return the html
	return $appBoxes;

}

#######################################################################################
# STRING FUNCTIONS
#######################################################################################

//get a domain name from a url ###############################
//h/t https://www.codexworld.com/how-to/get-domain-name-from-url-php/
function getDomain($url){

    $pieces = parse_url($url);
    $domain = isset($pieces['host']) ? $pieces['host'] : '';
    if(preg_match('/(?P<domain>[a-z0-9][a-z0-9\-]{1,63}\.[a-z\.]{2,6})$/i', $domain, $regs)){
        return $regs['domain'];
    }
    return false;
}

//remove content inside square brackets, and square brackets, from a string
function stripSquareBracketContent($string) {

	if(preg_match("/\[/",$string)):

		$a = explode("[", $string);
		$b = explode("]", $a[1]);

		return trim($a[0]) . ' ' . trim($b[1]);

	endif;

	//return string unaltered if no brackets found
	return $string;

}

//create a tel # to pass to tel app
function parseTelephoneStr($string) {

	global $serverTelCountryCode; //brainbox.ini

	//rm whitespace
	$string = str_replace(" ", "", $string);

	//string leading 0, rm and add + country code
	if( substr($string, 0, 1) == '0') {
		$code = "+" . $serverTelCountryCode; 
		$remainder = substr($string, 1, strlen($string));
		return $code . $remainder;
	}
	//number starts with +, assume country code 
	if(substr($string, 0 ,1) == '+') {
		//rm (0) if present
		str_replace( "(0)", "", $string );
		return $string;	
	}
}

############ location functions ##########
function gps2Num($coordPart) {

    $parts = explode('/', $coordPart);

    if (count($parts) <= 0)
        return 0;

    if (count($parts) == 1)
        return $parts[0];

    return floatval($parts[0]) / floatval($parts[1]);
}


## get an array of files on the server ##################################
function getFilePaths($dirPath) {

	$paths = new RecursiveIteratorIterator(
	    new RecursiveDirectoryIterator($dirPath, RecursiveDirectoryIterator::SKIP_DOTS),
	    RecursiveIteratorIterator::SELF_FIRST,
	    RecursiveIteratorIterator::CATCH_GET_CHILD // Ignore "Permission denied"
	);

	$pathsArray = array();
	foreach($paths as $path => $dir) {

		if($dir->isFile()) {
	 	       $pathsArray[] = $path;
		}
	}

	if(empty($pathsArray))
		return false;
	foreach( $pathsArray as &$path ):
		$path = str_replace( "//", "/", $path );
	endforeach;

	return $pathsArray;
}
//this is better than the next one
function rrmdir($dir) { 
	if (is_dir($dir)) { 
	  $objects = scandir($dir);
	  foreach ($objects as $object) { 
		if ($object != "." && $object != "..") { 
		  if (is_dir($dir. DIRECTORY_SEPARATOR .$object) && !is_link($dir."/".$object))
			rrmdir($dir. DIRECTORY_SEPARATOR .$object);
		  else
			unlink($dir. DIRECTORY_SEPARATOR .$object); 
		} 
	  }
	  rmdir($dir); 
	} 
}

//delete all dir and files incl hidden dir and files inside a dir, but not the parent (dirToScan)
function delete_nested_dir($path) {
	global $dirToScan;
	
	$items = array_diff(scandir($path), array('.','..'));

	foreach($items as $item):

		if(is_dir("$path/$item")):
			//run this function again on the next level down
			delete_nested_dir("$path/$item");
		else:
			//found a file
			unlink("$path/$item");
		endif;

	endforeach;

	if($path == $dirToScan):
		//echo "finished deleting music dir and unused files .. " . PHP_EOL;
		return true;
	else:
		return rmdir($path);
	endif;

}

function getAgeNextBirthday($date) {
	//calc age next birthday
	$a = date("Y"); //year now
	$b = date("Y", strtotime($date)); //birth year
	$c = date('z'); //day of the year now
	$d = date("z", strtotime($date)); //birthday day of year
	if ( $c < $d  ) {
		return $a - $b;
	}
	else {
		return ($a - $b) + 1;
	} //error if request ON a given birthday

	return false;
}



##########################################
# data transcoding
##########################################

################################################################################
# array to string and string to array functions
###############################################################################
//array to comma sep list
function getCommaSepList($array,$col) {

	$list = "";

	if(is_array($array[0])) {
		$array = convertToOneCol($array,$col);

	}
	$list = implode(",", $array);

	return $list;

}

//array to | sep list
function getPregList($array) {

	$list = implode("|",$array);
 	return $list;
}

##### get csv into an array  ########################################################
function CSVtoArray($file){

	$handle = fopen($file, 'r');
	while (!feof($handle) ) {
		$arr[] = fgetcsv($handle, 1024);
	}
	fclose($handle);

	return $arr;
}

# * Convert a comma separated file into an associated array.
 #* The first row should contain the array keys.
# * Example:
# * 
# * @param string $filename Path to the CSV file
# * @param string $delimiter The separator used in the file
# * @return array
# * @link http://gist.github.com/385876
# * @author Jay Williams <http://myd3.com/>
# * @copyright Copyright (c) 2010, Jay Williams
# * @license http://www.opensource.org/licenses/mit-license.php MIT License

function csv_to_array($filename='', $delimiter=',') {
	if(!file_exists($filename) || !is_readable($filename))
		return FALSE;
	
	$header = NULL;
	$data = array();
	if (($handle = fopen($filename, 'r')) !== FALSE)
	{
		while (($row = fgetcsv($handle, 2000, $delimiter)) !== FALSE)
		{ 
			if(!$header) {
				$header = str_replace("'","", $header); //added to avoid single quotes in outlook csv (!)
				$header = $row; 
				     }
			else {
				$data[] = array_combine($header, $row);
			     }
		}
		fclose($handle);
	}
	return $data;
}
#########################################
# check upload file for errors
#########################################
function checkUploadFileForErrors( $error ) {
	//rtns an error string or false if no error
	$res="";
	switch( $error ):
		case "UPLOAD_ERR_INI_SIZE":
			$res =  "The uploaded file exceeds the upload_max_filesize directive in php.ini.";
			break;
		case "UPLOAD_ERR_FORM_SIZE":
			$res =  "The uploaded file exceeds the MAX_FILE_SIZE directive in the form.";
			break;
		case "UPLOAD_ERR_PARTIAL":
			$res =  "The uploaded file was only partially uploaded.";
			break;
		case "UPLOAD_ERR_NO_FILE":
			$res =  "No image was selected.";
			break;
		case "UPLOAD_ERR_NO_TMP_DIR":
			$res =  "Upload has failed for file. PHP has not created a temporary folder.";
			break;
		case "UPLOAD_ERR_CANT_WRITE":
			$res =  "Failed to write file to disk.";
			break;
		case "UPLOAD_ERR_EXTENSION":
			$res =  "A PHP extension stopped the file upload .";
			break;
		default:
			$res = false;
	endswitch;	
	return $res;
}

