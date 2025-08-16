<?php
/*
	* the input pages are a search input in index.php and navBar.php 
	* this script parses the query [q] and 
		1 forwards user to a command page or status page 
		2 extracts data and forwards user to with extracted data or command as GET var in uri
		3 extracts user's intent as MYSQL search terms, save to SESSION, forwards user to searchList.php page
			text [t], 
			person [p], 
			date [d], 
			value [v], 
			table [tb], 
			subtable [i], 
			tags [tg], 
			specialConditions

	* to determine the required action it
		looks in q for a noun 
		looks for query verb 'add' 'watch' 'search' 'show' 'set' 'turn on' 'how much' 'how many' etc, save it to var and rm from q
		isolate a table or all tables
		isolate data to add if present
		strip out hf words/redundancy
				
	* redirect is to an a
		* addnew page
		* upload page
		* help page
		* user functions
		* server functions
		* internet search engine
		* other commands such as
		* other utilities, stopwatch, kitchen timer, dice, binary choice, coin toss


*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . $libPath . "NLPFunctions.php";

/*
	include 3P server apps 
	TODO write some documentation for developers, put it on datakey, there is a library for docs
*/
$includesIndex = $webUIRoot . $includePath . $includeIndex;
$includeFiles = file($includesIndex);
foreach($includeFiles as $includeFile):
	//nb file() leaves a white space after filename, hence use of trim()
	$include = $webUIRoot . $includePath . trim( $includeFile ); 

	if(is_file("$include")):
		include "$include";
	else:
		//write to ERROR FILE
	endif;
endforeach;

if(!isset($_GET['q'])): 
	//don't need if empty(get[q]) js on index pages requires text box to be filled
	die("<div class=\"errorMessage\">I'm sorry {$_SESSION['familiarName']}, I don't understand, you didn't ask me a question.</div>");
endif;

	//if script is handling UI (either url string or seach box) then reset session variables

	//(RE)SET ALL VAR TO NULL OR EMPTY
	$_SESSION['id']			= ""; //table id col
	$_SESSION['all']		= false; //default is false, all tables flag
	$_SESSION['tb']			= ""; //table
	$_SESSION['t']			= "";  //text string
	$_SESSION['i']			= "";  //indexes, subtables
	$_SESSION['tg']			= ""; //tags 
	$_SESSION['v']			= ""; //values
	$_SESSION['v1'] 		= "";
	$_SESSION['v2'] 		= "";
	$_SESSION['p']			= "";  //people
	$_SESSION['d']			= "";  //date
	$_SESSION['d1'] 		= "";
	$_SESSION['d2'] 		= "";
	$_SESSION['specialConditions'] 	= " AND `isDeleted` = 'false'";   //misc mysql conditions
	$_SESSION['groups'] 		= ""; //user groups
	$_SESSION['limit']		= ""; // search limit
	$_SESSION['q']			= $_GET['q']; // debug holder for query

//connect to db
if(!$connection = connectToDb()): 
	$report = "Can't connect to your BrainBox home server";
	include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
	exit;
endif;

## CRUD verbs to look for
//add new, start, create etc

$create = "start(ed)?|beg(i|a)n|initiate(d)?|commence(d)?|\bopen(ed)?|\benter(ed)?|insert(ed)?|\bnote(d)?\b|film(ed)?|photograph(ed)?|\bcreate(d)?|write|written|\btake(n)?\b|\bma(k|d)e\b|record(ed)?|schedule(d)?|\badd(ed)?\b";
$upload = "enter|upload(ed)?|import(ed)?|download(ed)?";
$search = "\bwant\b|\bneed\b|\blike\b|\bsearch\b|\bfind\b|\bshow\b|\bsee\b|detail|\bwhat\b|what's|whats|\bget\b|\bgive\b|\bview\b|\blook\b|\blist\b|\bcheck\b|\bdisplay\b";
$play   = "\bplay\b|tune to|\btune\b|\bput on\b|watch|listen|turn on|\bsee\b|\bhear\b";
$update = "\bedit(ed)?|\bchange(ed)?|update(d)?|\balter(ed)?\b";
$delete = "remove|destroy|delete|erase|get rid|dump|dustbin|trash|\bbin\b";
$send 	= "\bsen(d|t)\b|\bpost(ed)?\b";
$help 	= "how do i|\bhelp\b|show me how";
$manage = "manage|overview|organise|control|dashboard";
//how many how much  when ... 
$endList = "/\bended\b|\bends\b|\bexpired\b|\bexpires\b|finished|finishes|terminated|terminates/i";

#####################################################################
# ADDRESS BOOK PEOPLE 
#####################################################################
$addressBkWds = "someone|contact(s)?|address(\s)?book|address(es)?|people|names" ;
if(preg_match("/$addressBkWds/i", $_GET['q'], $match1)) :

	//add a new name
	if(preg_match("/$create/i", $_GET['q'], $match2)):
		$newPerson = "";
		$newPerson = str_replace($match1[0], "", $_GET['q']); 	//remove noun ie 'addressbook' 
		$newPerson = str_replace($match2[0], "", $newPerson);		// remove verb ie add ..
		$newPerson = getContentInformation($newPerson);  	//REMOVE REDUNDANCY
		$newPerson = urlencode($newPerson);
		header("location: /addressbookAddnew.php?personName=$newPerson");
		exit;

	//upload
	elseif(preg_match("/($upload)/i", $_GET['q'])) :
		header("location: /addressbookUpload-1.php");
		exit;
	
	//help
	elseif(preg_match("/($help)/i", $_GET['q'])) :
		header("location: /help/help-addressbook.php");
		exit;
	
	//landing page
	elseif(preg_match("/^($addressBkWds)$/i", $_GET['q'])) :
		header("location: /addressbookLanding.php");
		exit;

	//list of contact relationships 
	elseif(preg_match("/relationships/i", $_GET['q'])) :
		header("location: /relationshipNames.php"); //nb name
		exit;

	//search address book
	elseif(preg_match("/($search)/i", $_GET['q'], $match3)) :

		//tidy query
		$_GET['q'] = str_replace($match1[0], "", $_GET['q']); //remove noun 'addressbook'
		$_GET['q'] = str_replace($match3[0], "", $_GET['q']); //remove 'search' etc ...

		$_SESSION['tb'] = "people";
		//look for a name
		if(getPersonFromQuery($_SESSION['people'],$_GET['q'])): //rtns true or false, and updates q and p, don't bail out if no match found
			//set the query
			$_SESSION['p'] = "`personList`.`personName` = '{$_SESSION['p']['name']}'";

			$_SESSION['addressDetail'] = "";
			//look for website
			if(preg_match("/(internet|web address|website)/i", $_GET['q'])) :
				$_SESSION['addressDetail'] = "website"; //we will fetch all tel numbers
			endif;

			//look for telephone,voip,mobile
			if(preg_match("/(telephone|phone|mobile|landline|voip).+number?/i", $_GET['q'])) :
				$_SESSION['addressDetail'] = "telephone"; //we will fetch all tel numbers
			endif;

			//look for address
			if(preg_match("/(home|work|postal|street)?.+address/i", $_GET['q'])) :
				$_SESSION['addressDetail'] = "address";
			endif;
	
			//look for email
			if(preg_match("/(email|email address)/i", $_GET['q'])) :
				$_SESSION['addressDetail'] = "email";
			endif;
			//look for social media
			if(preg_match("/(twitter|instagram|facebook)/i", $_GET['q'])) :
				$_SESSION['addressDetail'] = "social media";
			endif;
			//look for birthday
			if(preg_match("/(birthday)/i", $_GET['q'])) :
				$_SESSION['addressDetail'] = "birthday";
			endif;

			$_GET['q'] = ""; //don't need tg i or t

		endif;

		$relationship = getIndexFromQuery($_SESSION['contactRelationships'],$_GET['q']); //returns index or false
		if($relationship) 
			$_SESSION['i'] = "`personList`.`relationship` = '$relationship'";
		$_SESSION['t'] = getContentInformation($_GET['q']);
		header("location: /searchList.php");
		exit;

	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "You didn't ask me anything about your contacts!";
		//include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";  //don't bail out if we are asking for address .. might be bitcoin
		//exit;
	endif;


endif;

###########################################################################
# events CALENDAR DIARY SCHEDULE
############################################################################
$eventWds = "agenda|appointment(s)?|\bdate(s)?\b|\bevent(s)?\b|schedule|calendar|diary"; //used twice
if(preg_match("/($eventWds)/i", $_GET['q'], $match)) :

	//add new
	if(preg_match("/($create)/i", $_GET['q'], $match2)):
		$URI = "";

	/*
		$_GET['q'] = str_replace($match[0], "", $_GET['q']); //remove calendar word
		$_GET['q'] = str_replace($match2[0], "", $_GET['q']); //remove create word
		//look for date pattern
		if(preg_match($datePattern, $leftOver, $match2)) {
			$date = $match2[0];
			$leftOver = str_replace($match2[0], "", $leftOver); //remove date
		}

		//look for time pattern THE RECOGNISE TIME FUNCTION NEEDS TO RETURN THE SEARCH STRING WITH THE TIME PHRASE REMOVED
		$time = new recogniseTime;
		$time object will have 2 properties 
			1. the string after removing the time phrase 
			2. the formatted time equiv to the time phrase

		if($timeFound = $time->getTime($_GET['q'])) {
			$string = $time->shorterStringProp;  //the as yet unwritten property of $time obj
			$leftOver = str_replace($string, "", $leftOver); //remove time phrase
		}

		if(!empty($_GET['q'])) {
			$_GET['q'] = getContentInformation($_GET['q']);
			$subject = urlencode($_GET['q']);
			$URI = "?subject=$subject&date=$date&time=$time";

		}
	*/
		header("location: /calendarDisplay.php");
		exit;

	//upload
	elseif(preg_match("/($upload)/i", $_GET['q'])):
		header("location: /calendarUpload-1.php");
		exit;

	//get help
	elseif(preg_match("/($help)/i", $_GET['q'])):
		header("location: /help/help-calendar.php");
		exit;

	//manage calendar
	elseif(preg_match("/(manage|control|landing page)/i", $_GET['q'])):
		header("location: /calendarLanding.php");
		exit;

	//just the app 
	elseif(preg_match("/^($eventWds)$/i", $_GET['q'])):
		header("location: /calendarDisplay.php");
		exit;
	
	//edit cal names
	elseif(preg_match("/($search).+names/i", $_GET['q'])) :
		header("location: /indexUI.php?index=calendarName");
		exit;
	
	//search calendar db table
	elseif(preg_match("/($search)/i", $_GET['q'], $match2)) :
		$_GET['q'] = str_replace($match[0], "", $_GET['q']); //remove 'calendar'
		$_GET['q'] = str_replace($match2[0], "", $_GET['q']); //remove 'find' etc ...
		$_SESSION['tb'] = "calendar";
		$_SESSION['tg'] = getTagsFromQuery($_GET['q']); //returns query string or false
		$_SESSION['p'] = getPersonFromQuery($_SESSION['people'],$_GET['q']); //rtns contact name or false
		$_SESSION['i'] = getIndexFromQuery($_SESSION['calendarNames'],$_GET['q']);
		$_SESSION['t'] = getContentInformation($_GET['q']);		
	//use date function
		header("location: /searchList.php");
		exit;

	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "You didn't ask me anything!";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;
	endif;
endif;

########################################################################
#inventory item
########################################################################
$inv = "(inventory|catalogue|register|household stuff|household things|household items)";
if(preg_match("/$inv/i", $_GET['q'], $match)) :

	//add new
	if(preg_match("/($create)/i", $_GET['q'], $match3)) :
	//PROCESS ANY ITEM MENTIONED IN QUERY ie add blue armchair to inventory ?????????????????????
		$category = false;
		foreach($_SESSION['inventoryTypes'] as $item) {
			$found = stripos($_GET['q'], $item);
			if($found) {
				$category = $item; // haystack needle
				break;
			}
		}

		($category) ?
			header("location: /inventoryAddnew.php?category=$item") :
			header("location: /inventoryAddnew.php") ;
		exit;
	//upload
	elseif(preg_match("/($upload)/i", $_GET['q'])) :
		header("location: /inventoryUpload-1.php");
		exit;
	
	//help
	elseif(preg_match("/($help)/i", $_GET['q'])) :
		header("location: /help/help-inventory.php");
		exit;
	
	//edit inventory types
	elseif(preg_match("/($search).+categor(y|ies)|type(s)?/i", $_GET['q'])) :
		header("location: /indexUI.php?index=inventoryTypes");
		exit;
	
	//search inventory table
	elseif(preg_match("/$search/i", $_GET['q'], $match2)) :
		//table
		$_SESSION['tb'] = "inventory";
		$_GET['q'] = str_replace($match[0], "", $_GET['q']); //remove 'inventory'
		$_GET['q'] = str_replace($match2[0], "", $_GET['q']); //remove 'find' etc ...
		//tags
		$_SESSION['tg'] = getTagsFromQuery($_GET['q']); //returns query string or false
		//index
		$_SESSION['i'] = getIndexFromQuery($_SESSION['inventoryTypes'],$_GET['q']); //rtns index or false
		if($_SESSION['i'])  
			$_SESSION['i'] = "`inventoryType`='{$_SESSION['i']}' "; 

		//date
		$datePart = sqlDateStringFromQuery( $_GET['q'] );
		if($datePart):
			//find the db col to use
			if(preg_match("/purchased|acquired|bought/i", $_GET['q'], $match)) {
				$_SESSION['d'] = "`dateAcquired` $datePart";
			}
			if(preg_match("/\bpaid\b|received|transferred|\bdue\b|\bcalled\b|\bevent\b|diary|schedule|\bmade\b|\bused\b/i", $_GET['q'], $match)) {
				$_SESSION['d'] = "`warrantyExpiry` $datePart";
			}
			if(preg_match("/\bdispose(d)?\b|\bsold\b|\bsale|got rid\b/i", $_GET['q'], $match)) {
				$_SESSION['d'] = "`dateDisposed` $datePart";
			}
			if(preg_match("/\badded\b/i", $_GET['q'], $match)) {
				$_SESSION['d'] = "`timeCreated` $datePart";
			}
			if(preg_match("/\bchanged|\bedited\b/i", $_GET['q'], $match)) {
				$_SESSION['d'] = "`timeUpdated` $datePart";
			}

			$_GET['q'] = str_replace($match[0], "", $_GET['q']); //remove whole date phrase
		endif;
					
		//run value function with spec val col
		$valPart = getValueQuery($_GET['q']); //rtns value portion of rqd sql query or false
		if($valPart) 
			$_SESSION['v'] = "ABS(`cost`) $valPart"; 
		//text
		$_SESSION['t'] = getContentInformation($_GET['q']);

		header("location: /searchList.php");
		exit;
	
	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "You didn't ask me anything about inventory! <br/>
			{$_GET['q']} is not really a question";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;
	endif;
endif;


###############################################################################################
#get all birthdays for a given month $pregMonths is in hsFunctions
###############################################################################################
/*	'birthPhrases' => array("birthday","birth day","birth ","dob","date of birth","born in","born "),

if($_SESSION['p']): 
	$_SESSION['specialConditions'] = " AND `addressData`.`addressLabel` LIKE '%email%'";
	$particularAddressDetailRequired = "email"; 
endif;
if($_SESSION['p']) 
	$_SESSION['specialConditions'] = " AND `addressData`.`addressLabel` LIKE '%birthday%'";
	$particularAddressDetailRequired = "birthday"; 

if(preg_match("/birthday.+($pregMonths)/i", $_GET['q'], $match)) {
	$m = $match[1];
	header("location: /addressbookBirthdays.php?month=$m");
	exit;
}
*/
###############################################################################################
# lists 
###############################################################################################
//COLLISION ALERT 1 - can't use 'list' as a catchall, it is ambiguous and used for all searches
//COLLISION ALERT 2 the query "show me my grocery list" may conflict with grocery data request
if(preg_match("/list(s)?/i", $_GET['q'], $match1)):

	//nb test the redirects first 
	//add new
	if(preg_match("/($create)/i", $_GET['q'])) :
		header("location: /listsAddnew.php");	
		exit;
	
	//ONE WORD SEARCH => to landing page
	elseif(preg_match("/^lists$/i", $_GET['q'])):
		header("location: /listsLanding.php");
		exit;

	//manage keywords
	elseif(preg_match("/($manage)/i", $_GET['q'])):
		header("location: /listsLanding.php");
		exit;

	//show ALL lists => PLURAL keyword
	elseif(preg_match("/(lists)/i", $_GET['q'])):
		header("location: /listNames.php");
		exit;

	//help
	elseif(preg_match("/($help)/i", $_GET['q'])):
		header("location: /help/help-lists.php");
		exit;

	endif;

	$_SESSION['i'] = getIndexFromQuery($_SESSION['listNames'], $_GET['q']);
	//add TO a named or unnamed list
	if(preg_match("/($create).+(\bto\b)/i", $_GET['q'], $match2)):
	
		$listName = "";
		
		$_GET['q'] = str_replace($match2[1], "", $_GET['q']); //remove 'add etc '
		$_GET['q'] = str_replace($match2[2], "", $_GET['q']); //remove ' to '

		$item = urlencode(getContentInformation($_GET['q']));

		if($_SESSION['i']) 
			$listName = urlencode($_SESSION['i']);

		header("location: /listsAddnew.php?listName=$listName&item=$item");
		exit;

	//search lists, 
	elseif(preg_match("/($search)/i", $_GET['q'], $match4)):
		$_GET['q'] = str_replace($match4[0], "", $_GET['q']); //remove 'find' etc ...
		$_SESSION['tb'] = "lists";
		$_SESSION['p'] = getPersonFromQuery($_SESSION['people'],$_GET['q']); //rtns contact name or false
		$_SESSION['tg'] = getTagsFromQuery($_GET['q']); //returns query string or false
		//run date function with spec date col(s) dateAcquired, dateUploaded, dateChanged etc
		$_SESSION['t'] = getContentInformation($_GET['q']);
		header("location: /searchList.php");		
		exit;
	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "You didn't ask me anything about lists! <br/>
			{$_GET['q']} is not really a question";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;
	endif;
endif;

######################################################################################################
#bookmarks AND passwords
######################################################################################################
$bookmarkWds = "bookmark(s)?|favourite(s)?|password(s)?";
if(preg_match("/$bookmarkWds/i", $_GET['q'], $match)) :

	//add ... bookmark (in this order) = create a new one
	if(preg_match("/($create).+($bookmarkWds)/i", $_GET['q'])) :
		header("location: /bookmarkAddnew.php");	
		exit;
	
	//upload
	elseif(preg_match("/($upload)/i", $_GET['q'])) :
		if(preg_match("/password/i", $_GET['q'])) :
			header("location: /passwordUpload-1.php"); //THIS MAY NOT BE NEC, THERE ARE PROG WAYS 
			exit;
		else:
			header("location: /bookmarkUpload-1.php");
			exit;
		endif;
	
	//get help
	elseif(preg_match("/($help)/i", $_GET['q'])) :
		if(preg_match("/password/i", $_GET['q'])) :
			header("location: /help/help-passwords.php");
			exit;
		else:
			header("location: /help/help-bookmarks.php");
			exit;
		endif;

	
	//ONE WORD SEARCH => to landing page
	elseif(preg_match("/^($bookmarkWds)$/i", $_GET['q'])):
		header("location: /listsLanding.php");
		exit;

	//manage
	elseif(preg_match("/manage|organise/i", $_GET['q'])) :
		header("location: /listsLanding.php");
		exit;
	
	//search
	elseif(preg_match("/($search)/i", $_GET['q'], $match2)) :
		//set table
		$_SESSION['tb'] = "bookmarks";
		$_GET['q'] = str_replace($match[0], "", $_GET['q']); //remove 'bookmarks'
		$_GET['q'] = str_replace($match2[0], "", $_GET['q']); //remove 'find' etc ...

		//parse for date
		$dateQueryPart = sqlDateStringFromQuery($_GET['q']);
		if(preg_match("/added/i",$_GET['q'],$match10)):
			$_SESSION['d'] = "`timeCreated` " . $dateQueryPart;
			$_GET['q'] = str_replace($match10[0], "", $_GET['q']);
		endif;

		//parse for index  ie news , data 
			
		//parse for tags
		$_SESSION['tg'] = getTagsFromQuery($_GET['q']); 
		//text
		$_SESSION['t'] = getContentInformation($_GET['q']);
		header("Location: /searchList.php");
		exit;
	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "What do you want with bookmarks? <br/>
			{$_GET['q']} is not really a question";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;
	endif;

endif;

################################################################################################################
#office documents
################################################################################################################
if(preg_match("/document(s)?|file(s)?|spreadsheet(s)?|slides|slide deck|presentation(s)?|correspondence|letter(s)?|\bnote(s)?\b/i", $_GET['q'], $match)) :

	//browser
	if(preg_match("/browse/i", $_GET['q'])) :
		header("location: /browser.php");
		exit;
	
	//add new
	elseif(preg_match("/$create/i", $_GET['q'])) :

		//parse to get type ie spreadsheet, document, pres, text doc, drawing
		$type=$match[0]; //THIS WONT WORD NEED SWITCH OR SIMILAR
		header("location: /filesAddnew.php?type=$type");
		exit;
	
	//upload
	elseif(preg_match("/($upload)/i", $_GET['q'])) :
		header("location: /filesUpload-1.php");
		exit;
	
	//get help
	elseif(preg_match("/($help)/i", $_GET['q'])) :
		header("location: /help/helpPage-files.php");
		exit;
	
	//manage
	elseif(preg_match("/($manage)/i", $_GET['q'])) :
		header("location: /documentsLanding.php");
		exit;
	
	//search
	elseif(preg_match("/$search/i", $_GET['q'], $match2)) :  
		//parse for correspondence or letter 'from' or 'to' as well 		????????????????
		$_SESSION['tb'] = "documents";
		$_GET['q'] = str_replace($match[0], "", $_GET['q']); //remove 'office documents '
		$_SESSION['t'] = str_replace($match2[0], "", $_GET['q']); //remove 'find' etc ...
		$_SESSION['t'] = getContentInformation($_SESSION['t']);
		//look for date 
		//look for people
		header("location: /searchList.php");
		exit;
	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "What do you want with documents? <br/>
			{$_GET['q']} is not really a question";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;
	endif;
endif;

#######################################################################################
#cms 
#######################################################################################
if(preg_match("/\bletter\b|file note|telephone note|meeting note|attendance note/i", $_GET['q'], $match)) :

	//add new
	if(preg_match("/$create/i", $_GET['q'], $subMatch)) :
		$item = "";
		if(preg_match("/telephone note/i", $_GET['q'])) $item = "telNote";
		if(preg_match("/file note/i", $_GET['q'])) $item = "fileNote";
		if(preg_match("/meeting note/i", $_GET['q'])) $item = "meetingNote";
		if(preg_match("/attendance note/i", $_GET['q'])) $item = "meetingNote";
		//NB CMSAddnew also takes name and address var inputs  how to deal with it ????????????????????????????????
		header("location: /CMSAddnew.php?type=$item");
		exit;
	//upload
	elseif(preg_match("/$upload/i", $_GET['q'])) :
		$report = "File notes, meeting notes, attendance notes and letters in CMS can't be uploaded";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;

	//get help
	elseif(preg_match("/$help/i", $_GET['q'])) :
		header("location: /help/helpPage-CMS.php");
		exit;

	//search db
	elseif(preg_match("/$search/i", $_GET['q'], $match1)) :  
		$_SESSION['tb'] = "CMS";
		$_GET['q'] = str_replace($match[0], "", $_GET['q']); //remove 'correspondence '
		$_GET['q'] = str_replace($match1[0], "", $_GET['q']); //remove 'find' etc ...
//parse for correspondence or letter 'from' or 'to' as well 		i don't have toName or fromName MAKES SENSE ????????????????
		if(getPersonFromQuery($_SESSION['people'], $_GET['q'])): //rtns contact name or false
			if($_SESSION['p']['direction']=="to"):
				$_SESSION['p']['query'] = "`personName`='{$_SESSION['p']['name']}'"; 
			elseif($_SESSION['p']['direction']=="from"):
				$_SESSION['p']['query'] = "`personName`='{$_SESSION['p']['name']}'";
			//else:
			//	$_SESSION['p']['query'] = "`fromName`='{$_SESSION['p']['name']}' OR `toName`='{$_SESSION['p']['name']}'";
			endif;
		endif;
//parse date or time
//parse location
		header("location: /searchList.php");
		exit;

	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "What do you want with Content Management System? <br/>
			{$_GET['q']} is not really a question";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;
	endif;
endif;

#########################################################################################
#journal entry
#########################################################################################
//COLLISION ALERT search journal for documents ... searches docs and not journal 
if(preg_match("/(journal)/i", $_GET['q'], $match)) {

	//add new
	if(preg_match("/($create)/i", $_GET['q'])) {
		header("location: /journalAddnew.php");
		exit;
	}
	//upload
	if(preg_match("/($upload)/i", $_GET['q'])) {
		$report = "There is no facility to upload journal items. Oh dear.";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;
	}
	//help
	if(preg_match("/($help)/i", $_GET['q'])) {
		header("location: /help/help-journal.php");
		exit;
	}
	//landing page
	if(preg_match("/^journal$|manage.+journal/i", $_GET['q'])) {
		header("location: /journalLanding.php");
		exit;
	}

	//search journal
	if(preg_match("/($search)/i", $_GET['q'], $match2)) {
		//set table
		$_SESSION['tb'] = "journal";

		$_GET['q'] = str_replace($match[0], "", $_GET['q']); //remove 'JOURNAL'
		$_GET['q'] = str_replace($match2[0], "", $_GET['q']); //remove 'find' etc ...

		//parse for date
		$dateQueryPart = sqlDateStringFromQuery($_GET['q']);
		if(preg_match("/added/i",$_GET['q'],$match10)):
			$_SESSION['d'] = "`timeCreated` " . $dateQueryPart;
			$_GET['q'] = str_replace($match10[0], "", $_GET['q']);
		endif;
			
		//parse for tags
		$_SESSION['tg'] = getTagsFromQuery($_GET['q']); 
		//text
		$_SESSION['t'] = getContentInformation($_GET['q']);
		header("Location: /searchList.php");
		exit;

	}
}

###############################################################################################
# plants 
###############################################################################################
if(preg_match("/flower(s)?|tree(s)?|plant(s)?|shrub(s)?/i", $_GET['q'], $match1)) { // (flower|tree|plant|shrub)(s)? is this neater?

	if(preg_match("/$create/i", $_GET['q'])) :
		header("location: /plantAddnew.php");
		exit;
	

	elseif(preg_match("/$upload/i", $_GET['q'])) :
		die("Plants can't be uploaded.");
		exit;
	

	elseif(preg_match("/$help/i", $_GET['q'])) :
		header("location: /help/helpPage-plants.php");
		exit;
	
	//landing page
	elseif(preg_match("/(^(plants)$)|($manage)/i", $_GET['q'])) :
		header("location: /plantsLanding.php");
		exit;
	
	//search plants db
	elseif(preg_match("/($search)/i", $_GET['q'], $match2)) :
		$_SESSION['tb'] = "plant";

		//date
		$boughtList = "/\bpurchased\b|\bacquired\b|\bbought\b/i";
		if(preg_match($boughtList, $query, $match)) {
			$query = str_replace($match[0], "", $query); //remove whole date verb
			$_SESSION['dateColToUse'] = "`datePurchased`";
		}

		$_SESSION['t'] = str_replace($match1[0], "", $_GET['q']); //remove 'plant'
		$_SESSION['t'] = str_replace($match2[0], "", $_SESSION['t']); //remove 'find' etc ...
		$_SESSION['t'] = getContentInformation($_SESSION['t']);
		header("location:/searchList.php");
		exit;
	
	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "What do you want with plants? <br/>
			{$_GET['q']} is not really a question";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;
	endif;
}

##################################################################################
#email
##################################################################################
//COLLISION ALERT email inbox, clashes with address book
if(preg_match("/\bemail(s)?\b/i", $_GET['q'], $match1)) {

	//email inbox
	if(preg_match("/inbox/i", $_GET['q'])) :
		header("location: /emailInbox.php");
		exit;
	
	//add new
	elseif(preg_match("/($send)|($create)/i", $_GET['q'])) :
		if(!$person = getPersonFromQuery($_SESSION['people'], $_GET['q'])):
			$person = "";
		endif;
		if(preg_match("/about|subject|title|concerning|\bre\b\s(.+)/",$_GET['q'],$match2)):
			$subject = $match2[1];
		else:
			$subject = "";
		endif;

		header("location: /emailAddnew.php?subject=$subject&person=$person");  //subject={$row['subject']}&to={$row['fromEmail']}
		exit;
	
	//upload
	elseif(preg_match("/$upload/i", $_GET['q'])) :
		die("Emails can't be uploaded.");
		exit;
	
	//get help
	elseif(preg_match("/$help/i", $_GET['q'])) :
		header("location: /help/helpPage-email.php");
		exit;
	
	//landing page
	elseif(preg_match("/(^(email)$)|($manage)/i", $_GET['q'])) :
		header("location: /emailLanding.php");
		exit;
	
	//search emails
	elseif(preg_match("/($search)/i", $_GET['q'], $match3)) :
		$_SESSION['tb'] = "email";
		if(getPersonFromQuery($_SESSION['people'], $_GET['q'])): //rtns contact name or false
			if($_SESSION['p']['direction']=="to"):
				$_SESSION['p']['query'] = "`toName`='{$_SESSION['p']['name']}'";
			elseif($_SESSION['p']['direction']=="from"):
				$_SESSION['p']['query'] = "`fromName`='{$_SESSION['p']['name']}'";
			else:
				$_SESSION['p']['query'] = "`fromName`='{$_SESSION['p']['name']}' OR `toName`='{$_SESSION['p']['name']}'";
			endif;
		endif;
		$_SESSION['tg'] = getTagsFromQuery($_GET['q']);
		//inbox 
		$_SESSION['specialConditions']  = " AND `readFlag` = 'no'";
//date
		//col to read 
		//$_SESSION['dateColToUse'] = "DATE(`timeSent`)";			
		//$_SESSION['dateColToUse'] = "DATE(`timeRecd`)";
		//dismissed/read
		$_SESSION['t'] = str_replace($match1[0], "", $_GET['q']); //remove 'email'
		$_SESSION['t'] = str_replace($match3[0], "", $_SESSION['t']); //remove 'find' etc ...
		$_SESSION['t'] = getContentInformation($_SESSION['t']);
		header("location: /searchList.php");
		exit;
	
	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "What do you want with emails? <br/>
			{$_GET['q']} is not really a question";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;
	endif;

}

##################################################################################
# telephone call data and make a call
##################################################################################
//COLLISION ALERT ! telephone data with make a telephone call 
if(preg_match("/(\bcall\b|cellphone|mobile|mobile phone|mobile telphone|\bphone\b|telephone|landline)/i", $_GET['q'], $match)) {

	# make a telephone call
	if(preg_match("/make|speak/i", $_GET['q'])):
			//assume telephone if user doesn't specify
			if($match[0] == "call") {
				$route = "telephone"; 
			} else {

				$route = $match[0];
			}
			//send the name and call method to VOIP script 
			//nb person could be empty, let voip.php work it out
			//location: /voip.php?person={$_SESSION[p]}&route={$match[2]} 
			if($_SESSION['p'] =getPersonFromQuery($_GET['q'])){
				$person =$_SESSION['p'];
			} else {
				$person="";

			}
			header("location: /voip.php?person=$person&route=$route");
			exit;
	endif;

	$_GET['q'] = str_replace($match[0], "", $_GET['q']); //remove 'telephone calls'

	//add new
	if(preg_match("/$upload/i", $_GET['q'])) :
		header("location: /telephoneCallsUpload-1.php");
		exit;
	
	//get help
	elseif(preg_match("/$help/i", $_GET['q'])):
		header("location: /help/helpPage-telephoneData.php");
		exit;
	
	//landing page
	elseif(preg_match("/$manage/i", $_GET['q'])):
		header("location: /telephoneCallLanding.php");
		exit;
	
	//search telephone call data
	elseif(preg_match("/$search/i", $_GET['q'], $match2)):

		$_GET['q'] = str_replace($match2[0], "", $_GET['q']); //remove 'find' etc ...
		$_SESSION['tb'] = "telephoneCalls";
		if(getPersonFromQuery($_SESSION['people'], $_GET['q'])): //rtns contact name or false
			if($_SESSION['p']['direction']=="to"):
				$_SESSION['p']['query'] = "`toName`='{$_SESSION['p']['name']}'";
			elseif($_SESSION['p']['direction']=="from"):
				$_SESSION['p']['query'] = "`fromName`='{$_SESSION['p']['name']}'";
			else:
				$_SESSION['p']['query'] = "`fromName`='{$_SESSION['p']['name']}' OR `toName`='{$_SESSION['p']['name']}'";
			endif;
		endif;

		//date query
		//INDEX might be telephone account...
		//$_SESSION['i']  = getIndexFromQuery(arr of tel account, $_GET['q']);
		if($_SESSION['v']  = getValuesFromQuery($_GET['q'])):

			$times = ["how long","how much time"];
			$costs = ["how much","costing","cost","priced","price","spending","spend","spent"];
			$found = false;
			foreach($times as $time):
				if($pos = stripos($time, $_GET['q'])): 
					$_SESSION['v']  = "`duration_Sec`" . $_SESSION['v'];
					$found = true;
					break;
				endif;
			endforeach;
			if(!$found):
				//not found a time phrase, try costs
				foreach($costs as $cost):
					if($pos = stripos($cost, $_GET['q']))
						$_SESSION['v']  = "`cost` " . $_SESSION['v'];
				endforeach;
			endif;
		endif;
		//nb there is no SESSION t
		header("location: /searchList.php");
		exit;
	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "What do you want with telephone call data? <br/>
			{$_GET['q']} is not really a question";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;
	endif;
}

###############################################################################################
# grocery data groceries
###############################################################################################
if(preg_match("/groceries|grocery|supermarket/i", $_GET['q'], $match1)) {

	if(preg_match("/($upload)|($create)/i", $_GET['q'])) :
		header("location: /groceriesUpload-1.php");
		exit;
	
	//get help
	elseif(preg_match("/$help/i", $_GET['q'])) :
		header("location: /help/helpPage-groceries.php");
		exit;
	
	//landing page
	elseif(preg_match("/^{$match1[0]}$|$manage/i", $_GET['q'])) :
		header("location: /groceriesLanding.php");
		exit;
	
	//search
	elseif(preg_match("/$search/i", $_GET['q'], $match2)) :

		$_SESSION['tb'] = "groceries";
		$_SESSION['t'] = str_replace($match1[0], "", $_GET['q']); //remove 'groceries'
		$_SESSION['t'] = str_replace($match2[0], "", $_SESSION['t']); //remove 'find' etc ...
		$_SESSION['t'] = getContentInformation($_SESSION['t']);
		header("location:/searchList.php");
		exit;
	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "What do you want with groceries? <br/>
			{$_GET['q']} is not really a question";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;
	endif;
}

###############################################################################################
# nutrition data
###############################################################################################
//isolate a nutrient
if(preg_match("/carbohydrate|carbohydrates|\bcarbs\b|\bfat\b|protein|calories/i", $_GET['q'], $match1)): //list all cols
	//1 which nutrient or all
	//2 partic foodstuff or recipe or foodgroup or items on a plate
	//3 how much
//OS deal with differnt weights 
	//looking for a value
/*

	partic foodstuff or recipe partic nutrient
		how much fat is there in tofu
		how many carbs are there in a 8oz fillet steak
		how much fat is there in a big mac?
		how many calories has a big mac got?
			SELECT fat FROM nutrition WHERE `Food-name` LIKE '%big mac%' ;

		what nutrients are in one spoonful of sugar
		how many saturated fats are there in a ready meal lasagne
		what is in 25g of whole flour

	partic foodstuff all nutrients

	recipe
		how many cal are there in a pork chop, 2 potatoes, some string beans and peas
	hi-low
		what is high in magnesium
		what is low in cholesterol
		SELECT id,`Food-name`,`cholesterol` FROM nutrition ORDER BY cholesterol ASC LIMIT 10;
	food grp
		what fruit is low in carbs
		what diary is high in fats
		what vegetable is high in potassium
*/
	if(preg_match("/how much|how many|what/",$_GET['q'])):
		$_SESSION['tb'] = "nutrition";

		//1 capture the requested nutrient (above) then rm it
		//conform equivalents
		if($match1[0] == "carbs"|$match1[0] == "carbohydrates"):
			 $_SESSION['i'] = "Carbohydrate";
		else:
			$_SESSION['i'] = $match1[0];
		endif;
		$foodString = str_ireplace($match1[0], "", $_GET['q']); 
		
		//2 capture the foodstuff and weight, capture everything after 'in ...' or 'has ... got'
		if(preg_match( "/in\s(.+)/", $_GET['q'], $match2 )):
			$foodString = $match2[1];
		elseif(preg_match("/has\s(.+)\sgot/", $_GET['q'], $match3 )):
			$foodString = $match3[1];
		endif;

		//3 generate a value v in grams from user request
		if( preg_match("/(\d{2,})g/", $foodString, $match4 )):
			$_SESSION['v'] = $match4[1]; //eg 100
		elseif( preg_match("/(\d{1,})\s?oz|ounce(es)?/", $foodString, $match4 )):
			$_SESSION['v'] = floor($match4[1]*28.34); //eg 545		
		elseif( preg_match("/(\d{1,})\s?lb(s)?/", $foodString, $match4 )):
			$_SESSION['v'] = floor($match4[1]*453.59); //eg 454		
		endif;

		//the remainder should be the foodstuff, will need more parsing, ie roast beef in red wine sauce
		$foodString = str_ireplace($match4[0], "", $foodString); 
		$foodString = getContentInformation($foodString);
	 	$_SESSION['t'] = $foodString;
		header("location: /searchList.php");
		exit;

	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "What do you want with nutrition? <br/>
			{$_GET['q']} is not really a question";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;
	endif;
endif;

###############################################################################################
# electric meter data
###############################################################################################
if(preg_match("/electric|power|electricity/i", $_GET['q'], $match)) :

	if(preg_match("/($upload)|($create)/i", $_GET['q'])) :
		header("location: /electricityMeterUpload.php");
		exit;
	
	//get help
	elseif(preg_match("/$help/i", $_GET['q'])) :
		header("location: /help/helpPage-utilities.php");
		exit;
	
	//landing page
	elseif(preg_match("/^electric|electricity$|$manage/i", $_GET['q'])) :
		header("location: /utilitiesLanding.php");
		exit;
	
	//search
	elseif(preg_match("/\buse(d)?|graph|chart/i", $_GET['q'], $match2)) :

		//FIND A STARTING DATE ... $date = new recogniseDate; //NLPFunctions class

		$db="homeAuto";
		$tb="electricityMeter";
		$valCol="quantity";
		$title = urlencode("Electric Power History");
		$end = SQLtoICAL(date("Y-m-d")); //now in ical format
		$start = SQLtoICAL("2018-01-01 00:00:00"); //2018
		header("Location: /displayData.php?db=$db&tb=$tb&dateCol=startDTG&xCol=$valCol&title=$title&start=$start&end=$end");

	
	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "What do you want with electric power data? <br/>
			{$_GET['q']} is not really a question";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;
	endif;
endif;

###############################################################################################
# heating oil data
###############################################################################################
if(preg_match("/heating oil|oil tank/i", $_GET['q'], $match)):

	if(preg_match("/($upload)|($create)/i", $_GET['q'])):
		header("location: /heatingOilUpload.php");
		exit;

	//get help
	elseif(preg_match("/$help/i", $_GET['q'])):
		header("location: /help/helpPage-utilities.php");
		exit;

	//landing page
	elseif(preg_match("/(^(heating oil)$)|($manage)/i", $_GET['q'])):
		header("location: /utilitiesLanding.php");
		exit;

	/*
	//get useful data
	1 stock level
		how much ...  got/got left
	2 historic use?
		litres, 
		joules, 
		kwh, 
		£, 
		carbon released
		how much/many ... litres, oil, energy, carbon, money, cash | cost|pay|paid|spend|spent
	
	3 runs out?  
		how long/many days/weeks
		when/what day/date ...  fill up|refill|reorder|order|run out|empty 

	*/ 

	elseif(preg_match("/refill|reorder|order|when.+run out|empty/",$_GET['q'])):

		//redirect to heating oil page and take query with us
		header("Location: /heatingOil-daysToEmpty.php");
		exit;

	//search
	elseif(preg_match("/\buse(d)?|graph|chart/i", $_GET['q'], $match2)) :

		$db="homeAuto";
		$tb="heatingOil";
		$valCol="depth";
		$yLabel = urlencode("Cubic meters of water");
		$title = urlencode("Heating Oil History");
		$end = SQLtoICAL(date("Y-m-d")); //now in ical format
		$start = SQLtoICAL("2019-01-01 00:00:00");
		header("Location: /displayData.php?db=$db&tb=$tb&dateCol=startDTG&xCol=$valCol&title=$title&start=$start&end=$end&yLabel=$yLabel");
	
	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "What do you want with heating oil data? <br/>
			{$_GET['q']} is not really a question";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;
	endif;
endif;

###############################################################################################
# water meter data
###############################################################################################
if(preg_match("/\bwater\b/i", $_GET['q'])) :

	if(preg_match("/($upload)|($create)/i", $_GET['q'])) :
		header("location: /waterMeterUpload.php");
		exit;
	
	//get help
	elseif(preg_match("/$help/i", $_GET['q'])) :
		header("location: /help/helpPage-utilities.php");
		exit;
	
	//landing page
	elseif(preg_match("/(^(water)$)|($manage)/i", $_GET['q'])) :
		header("location: /utilitiesLanding.php");
		exit;
	
	//show data
	elseif(preg_match("/how much/i", $_GET['q'], $match2)) :

	//search
	elseif(preg_match("/\buse(d)?|graph|chart/i", $_GET['q'], $match2)) :

		$db="homeAuto";
		$tb="waterMeter";
		$valCol="quantity";
		$title = urlencode("Mains Water Use");
		$end = SQLtoICAL(date("Y-m-d H:i:s")); //now in ical format
		$start = SQLtoICAL("2018-07-01 00:00:00");
		$yLabel = urlencode("Cubic meters of water");
		header("Location: /displayData.php?db=$db&tb=$tb&dateCol=startDTG&xCol=$valCol&title=$title&start=$start&end=$end&yLabel=$yLabel");
		exit;
	
	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "What do you want with water data? <br/>
			{$_GET['q']} is not really a question";
		//include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";  don't exit, user may want to turn water heater on ....
		//exit;
	endif;
endif;

###############################################################################################
# bank account data
###############################################################################################
$bank = "((bank|money).+(account(s)?|statement(s)?|transactions(s)?))|\bcashflow\b|\bcash\b";
if(preg_match("/$bank/i", $_GET['q'], $match1)) :

	//get me the ... bank account/statement/cashflow substitution/tag(s)/rules
	if(preg_match("/tags|substitutions|rules/i", $_GET['q'])):
		header("location: /cashflowUploadSubsUI.php");
		exit;
	
	elseif(preg_match("/$upload/i", $_GET['q'])) :
		header("location: /cashflowUpload-1.php");
		exit;
	
	elseif(preg_match("/$help/i", $_GET['q'])) :
		header("location: /help/help-cashflow.php");
		exit;
	
	//note of cash purpose
	elseif(preg_match("/(note|memo|transaction|payment|donation)/i", $_GET['q'])) :
		header("location: /cashflowMemo.php");
		exit;
	
	//just the app
	elseif(preg_match("/(^($bank)$)|($manage)/i", $_GET['q'])) :
		header("location: /cashflowLanding.php");
		exit;
	
	//search transactions
	elseif(preg_match("/($search)/i", $_GET['q'],$match2)) :
		//table
		$_SESSION['tb'] = 'cashflow';
		//person
		$_SESSION['p'] = getPersonFromQuery($_SESSION['people'],$_GET['q']);
		//date
		$dateQueryPart = sqlDateStringFromQuery($_GET['q']);
		if(preg_match("/added/i",$_GET['q'],$match)):
			$_SESSION['d'] = "`timeCreated` " . $dateQueryPart;
			$_GET['q'] = str_replace($match[0], "", $_GET['q']);
		endif;
		//value	
		$valQueryPart = getValueQuery($_GET['q']); 
		if($valQueryPart) 
			$_SESSION['v'] = "`cost`= $valQueryPart";
		//tags
		$_SESSION['tg'] = getTagsFromQuery($_GET['q']);
		//indexes ie  `accountName`='$phrase' ";
		$accName =  getIndexFromQuery($_SESSION['accountNames'], $_GET['q']); 
		if($accName) 
			$_SESSION['i'] =  getIndexFromQuery($_SESSION['accountNames'], $_GET['q']);"`accName`='$phrase' ";
		$transType =  getIndexFromQuery($_SESSION['transactionTypes'], $_GET['q']); 
		if($accName) 
			$_SESSION['i'] =  getIndexFromQuery($_SESSION['transactionTypes'], $_GET['q']);"`transType`='$phrase' ";

		//text
		$_SESSION['t'] = str_replace($match2[0],"", $_GET['q']);
		$_SESSION['t'] = str_replace($match1[0],"", $_SESSION['t']);
		$_SESSION['t'] = getContentInformation($_SESSION['t']);
		header("location:/searchList.php");
		exit;
	else:
		//table identified but no action identified, ie no verb, ask for more
		$report = "What do you want with money data? <br/>
			{$_GET['q']} is not really a question";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;

	endif;
endif;

###############################################################################################
# cashflow forecast
###############################################################################################
if(preg_match("/budget|forecast/i", $_GET['q'])) {

	if(preg_match("/$create/i", $_GET['q'])) {
		header("location: /cashflowForecastUI.php");
		exit;
	}
	if(preg_match("/$search/i", $_GET['q'])) {
		header("location: /cashflowForecast.php");
		exit;
	}
	if(preg_match("/summary/i", $_GET['q'])) {
		header("location: /cashflowSummary.php");
		exit;
	}

}


######################################################################################
# MUSIC 
######################################################################################
$music = "music|recording|audio|track(s)?|tune(s)?|song(s)?|jukebox|playlist(s)?|album(s)?|\bCD(s)?|record\b";
if(preg_match("/($music)/i", $_GET['q'], $match1)) {
	//browser
	if(preg_match("/browse/i", $_GET['q'])) {
		header("location: /browser.php");
		exit;
	}
	//rip a CD
	if(preg_match("/\brip\b|ripper/i", $_GET['q'])) {
		header("location: /musicRipCD.php");
		exit;
	}
	//upload
	if(preg_match("/($upload|$create)/i", $_GET['q'])) {
		header("location: /musicUpload-1.php");
		exit;
	}
	//help
	if(preg_match("/$help/i", $_GET['q'])) {
		header("location: /help/help-music.php");
		exit;
	}
	//just the app
	if(preg_match("/(^($music)$)|($manage)/i", $_GET['q'])) {
		header("location: /musicLanding.php");
		exit;
	}
	//search music
	if(preg_match("/($search|$play)/i", $_GET['q'],$match2)) {
		$_SESSION['tb'] = 'music';

		//look for the word genre
		if(preg_match("/\b(genre)\b/i", $_GET['q'])):
			include $_SERVER['DOCUMENT_ROOT'] . "/lib/musicGenresArray.php"; 
			$_SESSION['i']=getIndexFromQuery($genres,$query);
		endif;
		$_GET['q'] = preg_replace("/\b{$match2[0]}\b/","",$_GET['q']); //remove search play verb
		$_GET['q'] = str_replace($match1[0],"",$_GET['q']); //remove music noun
		$_SESSION['t'] = $_GET['q'];  // strip redundancy ?
		header("location: /searchList.php");
		exit;
	}

	//ALL music albums
	if(preg_match("/(my|all|every).+($music)/i", $_GET['q'])) {
		$_SESSION['tb'] = "music";
		header("location: /searchList.php");
		exit;
	}
}

######################################################################################
# PHOTOS
####################################################################################
$photos = "photo(s)?|photograph(s)?|image(s)|picture(s)?";
if(preg_match("/($photos)/",$_GET['q'],$match1)) {

	//browser
	if(preg_match("/browse/i", $_GET['q'])) {
		header("location: /browser.php");
		exit;
	}
	//initial set up
	if(preg_match("/(set up)/i", $_GET['q'])) {
		header("location: /photosSetup.php");
		exit;
	}
	//upload or add new
	if(preg_match("/($upload|$create)/i", $_GET['q'])) {
		header("location: /photosUpload-1.php");
		exit;
	}
	//help
	if(preg_match("/$help/i", $_GET['q'])) {
		header("location: /help/help-photos.php");
		exit;
	}
	//just the landing page
	if(preg_match("/^($photos)$/i", $_GET['q'])) {
		header("location: /photosLanding.php");
		exit;
	}
	//search
	if(preg_match("/($search)/i", $_GET['q'], $match2)) {
		$_SESSION['tb'] = "photos";
		$_GET['q'] = str_replace($match1[0],"",$_GET['q']);
		$_GET['q'] = str_replace($match2[0],"",$_GET['q']);
	}
	//ALL photo albums
	if(preg_match("/(all|every).+($photos)/i", $_GET['q'])) {
		$_SESSION['tb'] = "photos";
		header("location: /searchList.php");
		exit;
	}
}

######################################################################################
# VIDEO
####################################################################################
$videos = "video(s)?|film(s)?|movie(s)?|DVD(s)?";
if(preg_match("/($videos)/i", $_GET['q'], $match1)) {
	//browser
	if(preg_match("/browse/i", $_GET['q'])) {
		header("location: /browser.php");
		exit;
	}
	//rip a CD
	if(preg_match("/\brip\b|ripper/i", $_GET['q'])) {
		header("location: /videosRipDVD.php");
		exit;
	}
	//upload or add new
	if(preg_match("/($upload)/i", $_GET['q'])) {
		header("location: /videosUpload-1.php");
		exit;
	}
	//help
	if(preg_match("/$help/i", $_GET['q'])) {
		header("location: /help/help-videos.php");
		exit;
	}
	//just the landing page
	if(preg_match("/^($videos)$/i", $_GET['q'])) {
		header("location: /videosLanding.php");
		exit;
	}
	//search
	if(preg_match("/($search|$play)/i", $_GET['q'], $match2)) {
		$_SESSION['tb'] = "videos";

		//capture the word after genre if it is mentioned
		if(preg_match("/(genre)\s(\b.+\b)/i", $_GET['q'], $match3)):
			$_GET['q'] = str_replace($match3[0],"",$_GET['q']);
			$_SESSION['i'] = $match3[2];
		endif;
		$_GET['q'] = str_replace($match1[0],"",$_GET['q']);
		$_GET['q'] = str_replace($match2[0],"",$_GET['q']);
		$_SESSION['t']= getContentInformation($_GET['q']);
		header("Location: /searchList.php");
		exit;
	}

	//ALL video albums
	if(preg_match("/(all|every).+(videos)/i", $_GET['q'])) {
		$_SESSION['tb'] = "videos";
		header("location: /searchList.php");
		exit;
	}

}

######################################################################################
# RADIO
####################################################################################
if(preg_match("/\bradio\b/i",$_GET['q'],$match1)) {
 
	if(preg_match("/$play/i",$_GET['q'], $match2)) { //search includes 'tune'

		//OS parse for genre ie search for pop radio, classical radio

		//remove radio word if NOT bbc
		if(!preg_match("/bbc/i",$_GET['q']))
			$_GET['q'] = str_replace($match1[0],"",$_GET['q']); //remove 'radio'
		$_GET['q'] = str_replace($match2[0],"",$_GET['q']); //remove play or tune into
		$_GET['q'] = getContentInformation($_GET['q']);
		$connection = connectToDb();
		$sql = "SELECT `url`,`description` FROM `media`.`radioStations` WHERE `description` LIKE '%{$_GET['q']}%' LIMIT 1";
		$result = mysqli_query($connection, $sql);
		$answer = mysqli_fetch_assoc($result);
		$stationId = urlencode($answer['description']);
		$url = urlencode($answer['url']);
		header("location: /displayRadio.php?stationUrl=$url&stationId=$stationId");
		exit;
	}
}

//look for 'everything', 'everywhere', 'all things', 'anything', 'all places' ie "search everything for teapot / Michael Spencer "
if(preg_match("/\beverything\b|\beverywhere\b|\ball things\b|\banything\b|\ball places\b/i", $_GET['q'], $match)):
	$_SESSION['all'] = true;
//OS need to set a default key/col in each table in searchList, when all=true
endif;

###############################################
# end of parsing for search list page
###################################################

###############################################
# start of parsing for particular functions
###################################################

##############################
# get directions from the AA
##############################
if(preg_match("/get|directions|drive|route|road(s)?/",$_GET['q'],$match)) {

	$src = $dest = "";
	if(preg_match("/(to|go|get|for)\shome/",$_GET['q'])):
		//from x TO home
		$dest = $serverPostcode; //config.php
		preg_match("/in|from\s(\b.+\b)/", $_GET['q'], $match1); //what about Bognor Regis ?? ie 2 word place
		$src = $match1[1];

	elseif(preg_match("/(from|at)\shome/",$_GET['q'])):
		//FROM home to y
		$src = $serverPostcode; //config.php
		preg_match("/to\s(\b.+\b)/",$_GET['q'],$match2); //does \w work? no
		$dest = $match2[1];

	elseif(preg_match("/(from|between)\s(\b.+\b)(and|to)\s(\b.+\b)/", $_GET['q'], $match3)):
		$src  = $match3[1];
		$dest = $match3[2];

	endif;
	if($src && $dest):
		//we found something
		$src 	.=  ",UK"; 
		$dest 	.=  ",UK";
		// path is    /route?from=Kirstead Green, Norwich, UK&to=Colchester, UK
		header("location: https://www.theaa.com/route-planner/route?from=$src&to=$dest");
		exit;
	endif;
}


################################################################################
# how to use brainbox GUIDE INSTRUCTIONS INSTRUCTION MANUAL
####################################################################################
if(preg_match("/(How do I use|what can I do).+(brainbox|brain box|home server)/i", $_GET['q'])) {
	header("location: /help/help-quick-guide.php");
	exit;	
}

################################################################################
# bitcoin money
####################################################################################
if(preg_match("/bitcoin|\bbit coin\b/",$_GET['q'])):
	if(preg_match("/ticker|price|value|how much|worth/",$_GET['q'])):
		header("location: /working/bitcoin/bitcoin_ticker.php");
		exit;
	endif;
	if(preg_match("/address|paid|generate/",$_GET['q'])):
		header("location: /working/bitcoin/contrib/web.php");
		exit;
	endif;

endif;

################################################################################
# get the weather
####################################################################################
//dark skies api

//https://api.darksky.net/forecast/911a9cac2c88045d37caa501315dc87a/37.8267,-122.4233
$darkSkiesAPIkey = "911a9cac2c88045d37caa501315dc87a";

###############################################################################################
# credit and debit card details
###############################################################################################
if(preg_match("/credit cards|debit cards/i", $_GET['q'])) {
	header("location: /creditAndDebitCardDetails.php");
	exit;
}

####################################################################
#new alarm or reminder
####################################################################
//verb me [to,of] [at,when]
//create, set a noun to verb
//i want,wish,need,would like,must have  a noun to verb me [at,of,when]
//nb looking for verb and noun, the noun may not be recognisable so look also for to,of,at,when warn me when its 10am, remind me to .... at
//can i have a wake up call ....
if(preg_match("/alarm/",$_GET['q'],$match)):
$alarm = false;
$reminder = false;

$alarmVerb = "wake|get|give"; //let me know|
$alarmPhrase = "set.+(wake up|alarm)\scall|alarm";

$reminderVerb = "\btell\b|advise|inform|remind|notify|\bwarn\b";
$reminderNoun = "notification|reminder|warning";

if(preg_match("/($alarmVerb).+me\s(up)?/i", $_GET['q'])) {
	$alarm = true;
}
if(preg_match("/($alarmPhrase)/i", $_GET['q'])) {
	$alarm = true;
}
if(preg_match("/($reminderNoun)/i", $_GET['q'])) {

	if(preg_match("/($reminderVerb)/i", $_GET['q'])) {
		$reminder = true;
	}
}

if($alarm||$reminder):
	
	$item = "";
	//is request for alarm call?
	if($alarm):
		$item = 'Wake up call for ' . $_SESSION['serverUser'];
	//is request a reminder?
	elseif($reminder):
		$item = 'Reminder for ' . $_SESSION['serverUser'];
	endif;

	$hour = "";
	$minute = "";

	//look for time pattern 10 o'clock, or 10.35
	if(preg_match("/(\d{1,2})(\.\d{2})?/i", $_GET['q'], $match2)):

		(!empty($match2[2])) ? $minute = str_replace(".","",$match2[2]) : $minute = 0;

		//look for a 12 hour relative time phrase
		if(preg_match("/(evening|afternoon|tonight|p.m.|pm)/i", $_GET['q'], $match3)):
			$hour = $match2[1] + 12; //php doesn't care that I'm adding an int to a string!
		
		else:
			$hour = $match2[1];
		endif;
	endif;

	header("location: /alarmAddnew.php?item=$item&hour=$hour&minute=$minute");
	exit;

endif;

endif;


############################################################################################
#do some maths
#############################################################################################
$createTo = "plus|add|added to|increased by";
$subtractFrom = "minus|less|subtract|subtracted by|take away|reduced by";
$timesBy = "times|multiplied by";
$divideInto = "into|divided by";
if(preg_match("/(what is)\s(\d{1,})\s($createTo|$subtractFrom|$timesBy|$divideInto)\s(\d{1,})/i", $_GET['q'], $match)) {
	$num1 = $match[2];
	$num2 = $match[4];
	$phrase = $match[2] .' '. $match[3] .' '. $match[4];

	if(preg_match("/($createTo)/i", $_GET['q'], $match)) {
		$num3 = $num1 + $num2;
	}
	if(preg_match("/($subtractFrom)/i", $_GET['q'], $match)) {
		$num3 = $num1 - $num2;
	}
	if(preg_match("/($timesBy)/i", $_GET['q'], $match)) {
		$num3 = $num1 * $num2;
	}
	if(preg_match("/($divideInto)/i", $_GET['q'], $match)) {
		$num3 = $num1 / $num2;
	}
	echo "<div class=\"w3-center w3-padding\" >
		<div style=\"font-size:50px\">$phrase is " . $num3 . "</div>
		<div><a href=\"/index.php\" class=\"w3-btn colour2 textcolour5\">Finish</a></div>
		</div>";
	exit;
	
}

//select a pin number
if(preg_match("/(\d{1,})\s(digit|number)?.*(number|pin number|\bpin\b)/i", $_GET['q'], $match)) {
	$low = 0;
	$high = pow(10,$match[1])-1; //power function
	$rand = rand($low,$high);
	echo "<div class=\"w3-center w3-padding\" >
		<div style=\"font-size:50px\">The PIN number I chose is " . $rand ."</div>
		<div><a href=\"/index.php\" class=\"w3-btn colour2 textcolour5\">Finish</a></div>
		</div>";
	exit;
}

//pick a random number THE REGEX ON THIS IS V ODD - can't use .* or .+ before (\d{1,}) to capture number, returns part or no number!
if(preg_match("/(pick|choose|select|give me|think).*(number|integer).+(between)\s(\d{1,}).*(\d{1,})/i", $_GET['q'], $match)) {

	$low = $match[4];
	$high = $match[5];
	($high > $low) ? $rand = rand($low,$high) : $rand = "The first number is bigger than the second.<br/> Try again please."; 
	echo "<div class=\"w3-center w3-padding\" >
		<div style=\"font-size:50px\">I chose " . $rand ."</div>
		<div><a href=\"/index.php\" class=\"w3-btn colour2 textcolour5\">Finish</a></div>
		</div>";
	exit;
}
//flip a coin
if(preg_match("/(flip|toss|spin).+(coin)/i", $_GET['q'], $match)) {
	$rand = rand(1,2);
	($rand == 1) ? $face = 'heads' : $face = 'tails';
	echo "<div class=\"w3-center w3-padding\" >
		<div style=\"font-size:50px\">I have selected <span style=color:red>"  . $face . "</span></div>
		<div><a href=\"/index.php\" class=\"w3-btn colour2 textcolour5\">Finish</a></div>
		</div>";
	echo "
		<div class=\"w3-center w3-padding\" >
		<div><a href=\"/searchProcess.php?q=toss+coin\" class=\"w3-btn colour2 textcolour5\">Again</a></div>
		</div>";
	exit;
}
//roll a dice
if(preg_match("/(roll|throw|cast).+(dice|die|lots)/i", $_GET['q'], $match)) {
	$rand = rand(1,6);
	echo "
		<div class=\"w3-center w3-padding\" >
		<div style=\"font-size:50px\">The dice shows " . $rand . "</div>
		<div><a href=\"/index.php\" class=\"w3-btn colour2 textcolour5\">Finish</a></div>
		</div>";
	echo "
		<div class=\"w3-center w3-padding\" >
		<div><a href=\"/searchProcess.php?q=roll+dice\" class=\"w3-btn colour2 textcolour5\">Again</a></div>
		</div>";
	exit;
}

//a function to make a natural language binary choice
// select choose decide 
if(preg_match("/(choose|choice|decide|decision).+(\b\w+\b)\s+(\band\b|\bor\b)\s+(\b\w+\b)/i", $_GET['q'],$match)) {

	(rand(0,1) == 1) ? 
			$choice = $match[1] : 
			$choice = $match[3] ;
				
	echo "
		<div class=\"w3-center w3-padding\" >
		<div style=\"font-size:50px\">I choose " . $choice . "</div>
		<div><a href=\"/index.php\" class=\"w3-btn colour2 textcolour5\">Finish</a></div>
		</div>";
	exit;
}


######################################################################################
# home device control homeAuto
####################################################################################
if(preg_match("/\bhome\b|\bhouse\b|\bflat\b/i", $_GET['q'], $match)):

	if(preg_match("/status|mode|control|device(s)?|sensor(s)?/i",$_GET['q'])):
		header("location: /homeAuto/index.php");
		exit;
	endif;

endif;
//get the intercom
if(preg_match("/doorbell|intercom/i", $_GET['q'], $match)):
	header("Location: /homeAuto/homeauto-door-intercom.php");
	exit;	
	

endif;
######################################################################################
# WATER HEATER
####################################################################################
if(preg_match("/(turn|switch|start|put).+(water heater|immersion heater)/i", $_GET['q'], $match)) {
	$h = "0";
	$m = "0";
	//isolate time in hrs and minutes, see also timer
	if(preg_match("/(\d{1,2})\s?(hour)(s)?/i",$_GET['q'],$match1)) {
		$h = $match1[1];
	}
	if(preg_match("/(\d{1,2})\s?(minute)(s?)/i",$_GET['q'],$match2)) {
		$m = $match2[1];
	}
	
	die("you want to turn the water heater on for $h hours and $m minutes");
}

##########################################################
# social media
##########################################################
//write a tweet
if(preg_match("/\btweet\b/i", $_GET['q'], $match)) {
	$intent = urlencode(str_replace($match[0],"",$_GET['q']));
	header("location: https://twitter.com/intent/tweet?text=$intent");
	exit;	
}

##########################################################
# contents page
##########################################################
if(preg_match("/($search).+contents/i", $_GET['q'])) {
	header("location: /contents.php");
	exit;
}

##########################################################
# TIMER
##########################################################
if(preg_match("/(\btimer\b|countdown|count down|counter)/i", $_GET['q'], $match)) {

	$h = "";
	$m = "";

	if(preg_match("/(\d{1,2})\s?(hour)(s)?/i",$_GET['q'],$match1)) {
		$h = $match1[1];
	}
	if(preg_match("/(\d{1,2})\s?(minute)(s?)/i",$_GET['q'],$match2)) {
		$m = $match2[1];
	}
	header("location: /timer-2.php?h=$h&m=$m");
	exit;
}
######################################################################################
# STOPWATCH
####################################################################################
$stopwatch = "/(stop watch|stopwatch)/i";
if(preg_match($stopwatch, $_GET['q'])) {
	header("location: /stopwatch.php");
	exit;
}

##########################################################
# dustbin
##########################################################
if(preg_match("/($search).+(dustbin|garbage|bin)/i", $_GET['q'])) {
	header("location: /dustbin.php");
	exit;
}

##########################################################
# tweak the box
##########################################################
if(preg_match("/brainbox|brain box|server/",$_GET['q'])):
	//manage page
	if(preg_match("/\btweak\b|\btools\b|utilities/i", $_GET['q'])) {
		header("location: /tools.php");
		exit;
	}
	//shutdown, restart server
	if(preg_match("/restart|start|shut|close|turn/i", $_GET['q'])) {
		header("location: /restart.php");
		exit;
	}

endif;

//sign out
if(preg_match("/(sign|log).+(out)/i", $_GET['q'])) {
	header("location: /signOut.php");
	exit;
}

//view system log
if(preg_match("/($search).+log(s)?/i", $_GET['q'])) {
	header("location: /logs");
	exit;
}
//restore a database table
if(preg_match("/(restore|recover|rollback|roll back).+(database|data)/i", $_GET['q'])) {
	header("location: /databaseRecovery.php");
	exit;
}

//edit,view config file
$config = "/($search).+(config*|set up|settings)/i";
if(preg_match($config, $_GET['q'])) {
	header("location: /displayText.php?dbFilePath=config");
	exit;
}
//network page
$network = "/($search).+(network)/i";
if(preg_match($network, $_GET['q'])) {
	header("location: /nmap.php");
	exit;
}
//change backup routine
$backup = "/($search).+(backup|backed up)/i";
if(preg_match($backup, $_GET['q'])) {
	header("location: /backupRoutine.php");
	exit;
}

#############################################
#USERS
#############################################
if(preg_match("/user|server|brainbox|brain box/", $_GET['q'])):
	// add a user
	if(preg_match("/($create)/i", $_GET['q'])) {
		header("location: /userAddNew.php");
		exit;
	}
	// delete a user
	if(preg_match("/($delete)/i", $_GET['q'])) {
		header("location: /userDelete.php");
		exit;	
	}
	//change brainbox password
	$userPwd = "/($update).+(password)/i";
	if(preg_match($userPwd, $_GET['q'])) {
		header("location: /userEditPassword.php");
		exit;
	}
	//reset brainbox password
	$resetPwd = "/(reset).+(password)/i";
	if(preg_match($resetPwd, $_GET['q'])) {
		header("location: /userResetPassword.php");
		exit;
	}
	//change familiar name
	$familiar = "/($search|$update).+(familiar|name|call)/i";
	if(preg_match($familiar, $_GET['q'])) {
		header("location: /userFamiliarName.php");
		exit;
	}

endif;

//view or edit primary email account
$emailAccounts = "/(($search)|($update)).+(primary|main|first).+(email).+(address|account)/i";
if(preg_match($emailAccounts, $_GET['q'])) {
	header("location: /indexUI.php?index=virtual_users");
	exit;
}
//secondary email accounts
$otherEmailAccounts = "/(($search)|($update)).+(other|second*|alias).+(email account*)/i";
if(preg_match($otherEmailAccounts, $_GET['q'])) {
	header("location: /indexUI.php?index=virtual_aliases");
	exit;
}
// edit groups
if(preg_match("/($search|$update).+(sharing|group*)/i", $_GET['q'])) {
	header("location: /userGroupsUI.php");
	exit;
}
//change defaults
$userDefaults = "/(($search)|($update)).+(default(s)?)/i";
if(preg_match($userDefaults, $_GET['q'])) {
	header("location: /userDefaults.php");
	exit;
}

######################################
# DOMAIN NAMES
####################################
if(preg_match("/domain name|website|blog/", $_GET['q'], $match)) {

	//help
		//what is a domain name
		//what is an ip address
		//how do i set up my personal website
		//how do i add my business website
		//watch a dtube video on it
		//phone a friend
		//check out the wiki
		//try online chat
		//give us access to you computer NOOOOOOOOOOOOOOOOOOO!
		//WE WILL NEVER CALL YOU, EMAIL YOU, TXT YOU, MSG YOU OR ANYTHING ELSE YOU


	//set up new website

	//change 

	//get new domain name


	//search domain names

	//renew house domain name

	$search|$update.+


	header("location: /indexUI.php?index=virtual_domains");
	exit;
}
###############################################################################################
# manage website
###############################################################################################
if(preg_match("/($manage|show|see|view).+(website|blog)/i", $_GET['q'])) {
	header("location: /websiteLanding.php");
	exit;
}

######################################
# INDEXES
####################################
//edit tag types
$tags = "/(($search)|($update)).+(labels|tags|categories|tagging|tag 1|tag 2)/i";
if(preg_match($tags, $_GET['q'])) {
	header("location: /tagNamesEdit.php");
	exit;
}

//edit relationship names
$rel = "/(($search)|($update)).+(relationship(s)?)/i";
if(preg_match($rel, $_GET['q'])) {
	header("location: /indexUI.php?index=relationship");
	exit;
}
//edit transaction types
$trans = "/(($search)|($update)).+transaction (types|names|categories)/i";
if(preg_match($trans, $_GET['q'])) {
	header("location: /indexUI.php?index=cashflowTransTypes");
	exit;
}

//edit money account names
$mon = "/(($search)|($update)).+(money|bank)?.?(account).?(type*|name*)/i";
if(preg_match($mon, $_GET['q'])) {
	header("location: /indexUI.php?index=cashflowAccName");
	exit;
}


##############################################################################
# web search 
##############################################################################
//nb see https://duckduckgo.com/bang search other websites
if(preg_match("/(search).+(web|internet)/i", $_GET['q'], $match)) {

	//remove found string
	$_GET['q'] = str_ireplace($match[1], "", $_GET['q']);	
	$_GET['q'] = str_ireplace($match[2], "", $_GET['q']);	

	//ia=images gets images
	if(preg_match("/(images)/i",$_GET['q'], $subMatch)) {
		$_GET['q'] = str_ireplace($subMatch[1], "", $_GET['q']);	
		$_GET['q'] .= "&ia=images";
	}
	// ia=videos get videos 
	if(preg_match("/(videos)/i",$_GET['q'], $subMatch)) {
		$_GET['q'] = str_ireplace($subMatch[1], "", $_GET['q']);	
		$_GET['q'] .= "&ia=videos";
	}
	//ia=answer get an answer
	if(preg_match("/(answer)/i",$_GET['q'], $subMatch)) {
		$_GET['q'] = str_ireplace($subMatch[1], "", $_GET['q']);	
		$_GET['q'] .= "&ia=answer";
	}
	//look for definition request 
	if(preg_match("/(definition)/i",$_GET['q'], $subMatch)) {
		$_GET['q'] = str_ireplace($subMatch[1], "", $_GET['q']);	
		$_GET['q'] .= "&ia=definition";
	}
	//look for meaning request 
	if(preg_match("/(meaning)/i",$_GET['q'], $subMatch)) {
		$_GET['q'] = str_ireplace($subMatch[1], "", $_GET['q']);	
		$_GET['q'] .= "&ia=meanings";
	}

	//NEED TO CLEAN UP qUERY BEFORE SUBMITTING 
	$_GET['q'] = getContentInformation($_GET['q']); 

	echo "
	<script>
	function openWindow() {
	    var url = 'https://$searchEngineURL?q={$_GET['q']}' ; 
	    window.open( url, '_blank');
	}
	window.onload = openWindow;
	</script>";
	echo "you are searching the web";
	exit;



} // end 'search web for' 

//###########################################################
# instant answer, needs more work
#####################################################################
if(preg_match("/($search).+(instant answer|first answer)/i",$_GET['q'], $subMatch)) {
	
	$_GET['q'] = str_ireplace($subMatch[1], "", $_GET['q']);
	$_GET['q'] = str_ireplace($subMatch[2], "", $_GET['q']);
	
	//NEED TO CLEAN UP qUERY BEFORE SUBMITTING 
	$q = getContentInformation($_GET['q']);
	$instantJSON = file_get_contents("https://$instantAnswerURL?q=$q&format=json");
	$instantArr = json_decode($instantJSON,true); //true is assoc arr, else it is an object
	$abstract = $instantArr['AbstractText'];
	echo "<p>$abstract</p>";
//could i echo <script src=/path to voice.js ></script> or something
//cld use ajax function to fetch the json
echo"
	<script>
	function speakTheWords(wordsToSpeak) {

		if ('speechSynthesis' in window) {

			var msg = new SpeechSynthesisUtterance()
			msg.rate = 0.7; 
			msg.pitch = 1.0; //0 to 2
			msg.text = wordsToSpeak;
			window.speechSynthesis.speak(msg);
		} 
	}
	speakTheWords(\"$abstract\");
	</script>
";
	exit;
}	

die("you reached line 1928 without actually choosing anything. I'm sorry Dave, I really am.");


?>
