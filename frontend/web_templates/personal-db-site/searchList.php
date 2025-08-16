<?php
/*
	* this script takes inputs from 3 sources
		1 $_SESSION var prepared by searchProcess.php to generate SQL queries and print the results
		2 $_POST var from a variety of input forms for each app, this script converts the inputs to SESSION var, gen sql and prints results 
		3 the script takes GET[id] and GET[tb] to retrieve 1 row from an individual table 
	* the input pages are 
		1 index search form
		2 navBar search form
		3 an html link from dbProcess.php 
		4 app search FORMS (unfinished)
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
$debug = true;
//debugging
if($debug) {
	$query = 'query was "' . $_SESSION['q'] . '"<br>';
	//this next line is only required while sql is echoed at the end of the file for debugging
	$sql1 =""; $sql2=""; $sql3=""; $sql4 =""; $sql5 =""; $sql6 =""; $sql7 =""; $sql8 =""; $sql9 =""; 
	$sql10 =""; $sql11 =""; $sql12 =""; $sql13 =""; $sql14 =""; $sql15 =""; $sql16 =""; $sql17 =""; 
	$sql18 =""; $sql19 =""; $sql20 =""; $sql21 = "";
}

//the request is GET, but no query sent, check that GET[id] and GET[tb] exist 
if(isset($_GET['id'])||isset($_GET['tb'])):
	if(!isset($_GET['tb']) || !isset($_GET['id'])):
		die("<div class=\"errorMessage\"><p>Your link is faulty</p><p>You must specify an id and a table in the address</p></div>");
	else:
		//unset session var if already set.. NB empty string = false in if() test
		$_SESSION['all']		= false; //default is false, all tables flag
		$_SESSION['t']			= "";  //text string = 
		$_SESSION['i']			= "";  //indexes, subtables
		$_SESSION['tg']			= ""; //tags 
		$_SESSION['v']			= ""; //values
		$_SESSION['p']			= "";  //people
		$_SESSION['d']			= "";  //date
		$_SESSION['specialConditions'] 	= "";  //misc mysql conditions
		$_SESSION['limit']		= ""; // search limit
		$_SESSION['q']			= ""; // debug holder for query

		//set table and id as SESSION var
		$_SESSION['id']	= $_GET['id']; 
		$_SESSION['tb']	= $_GET['tb']; 
	endif;
else:
	//check that there is an actual query, ie we havn't stripped out everything
	if(
		empty($_SESSION['t'])&&
		empty($_SESSION['i'])&&
		empty($_SESSION['tg'])&&
		empty($_SESSION['v'])&&
		empty($_SESSION['p'])&&
		empty($_SESSION['d'])
	):
		$report = "You didn't ask me anything!";
		include $_SERVER['DOCUMENT_ROOT'] . "/inc/report.php";
		exit;
	endif;

endif;

//reset var used to generate sql query
$idQ =""; 
$tQ =""; 
$iQ =""; 
$tgQ =""; 
$pQ=""; 
$vQ =""; 
$dQ =""; 
$d1="";
$d2="";
$startDay="";
$endDay="";
$i = 1; 
$topRow = "";
$output1 = ""; 
$output2 = ""; 
$output3=""; 

//connect to db

if(!$connection = mysqli_connect($s,$u,$p)) 
	die("<div class=\"errorMessage\">Can't connect to db</div>");

//the top row is added to  REVISIT
$topRow = "<tr class='colour4 textcolour5'><th colspan='3'>Found what?</th></tr>";

#######################################
#  office docs, pdf, and txt files)  
###############################################
if($_SESSION['all'] == true || $_SESSION['tb'] == "documents" ) {

	$sql = "";
	$db = "files";
	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['t'] ) $tQ  = "(MATCH(`subject`,`filePath`) AGAINST (\"{$_SESSION['t']}\") OR `subject` LIKE '%{$_SESSION['t']}%' 
		OR `filePath` LIKE '%{$_SESSION['t']}%')";
	if($_SESSION['i'])  $iQ  = $_SESSION['i']; //?? IS THIS DOING ANYTHING ??
	if($_SESSION['tg']) $tgQ = $_SESSION['tg'];
	if($_SESSION['d'])  $dQ  = $_SESSION['d'];
	if($tQ && ($iQ || $tgQ || $dQ)) $tQ = $tQ . ' AND ';
	if($iQ && ($tgQ ||  $dQ)) 	$iQ = $iQ . ' AND ';
	if($tgQ && $dQ)			$Q  = $vQ . ' AND ';
	if( ($idQ||$tQ||$iQ||$tgQ||$dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql = "SELECT * FROM `$db`.`{$_SESSION['tb']}` WHERE $idQ $tQ $iQ $tgQ $dQ $groups {$_SESSION['specialConditions']} {$_SESSION['limit']}";
	$result = mysqli_query($connection, $sql);
	$numOfRows = mysqli_affected_rows($connection);

	switch($numOfRows) {
		case -1:
		//don't bail out if query failed, just print it
		$output3 .= '<tr><td colspan="3">Could not get files data.</td></tr>';
		case 0:
		$output3 .= '<tr><td colspan="3">No files found.</td></tr>';
		default:
		//loop through $result and print out accordingly
		while ($row = mysqli_fetch_assoc($result))  {
			$firstColLine1 = $row['subject'];
			$firstColLine2 = "";
			$secondColLine2 = "";

			#############  ##### write the output1 for each doc type
			$firstColLine1 = $row['subject'];
			$firstColLine2 = "";
			$firstColResultType = $_SESSION['tb'];
			include __DIR__ . "/inc/searchListModalOutput.php"; //needed here for filepath handling
			if($fileType == "pdf"||$fileType == "txt" || $fileType ==""||in_array($fileType,$imageFileTypes)) { 
				// pdf txt txt with no extn or browser supported images
				$secondColLine1 = "<a href=\"{$row['filePath']}\" target=\"_blank\"><button class=\"searchListBtn\" >Open</button></a>";
			}
			elseif(in_array($fileType,$imageFileTypes)) { //where are they? nb array is in hsFunctions.php
				//   docs which are browser supported image files  
				$secondColLine1 = "<a href=\"{$row['filePath']}\" target=\"_blank\"><button class=\"searchListBtn\">Open</button></a>";
			} 
			//all other doc types (not txt or pdf) NOT browser supported, show download link nb array is in hsFunctions.php
			else { 
				$secondColLine1 = "<a href=\"{$row['filePath']}\" download><button class=\"searchListBtn\">Open</button></a>";
			} 
			$secondColLine2 = "";

			include __DIR__ . "/inc/searchListRowOutput.php"; //does this come first, second or either?
			$editTextForm = "";
			$modalBtn4 = "";
			if($fileType == "txt" || $fileType =="") :
				//modal form to edit txt file
				$editTextForm = 
				"<form id='editText$i' action='/displayText.php' method='POST'>
				<input type='hidden' name='id' 		value='{$row['id']}' 	>
				<input type='hidden' name='filePath' 	value='{$row['filePath']}'>
				<input type='hidden' name='subject' 	value='{$row['subject']}'>
				</form>";
				//modal btn to edit txt file
				$modalBtn4 = "<button form='editText$i' class='searchListEditTextBtn'>Edit file</button>";
			endif;

/*			if($_SESSION['serverUser'] == "administrator") {
//IS THIS BEING USED NOW ????
				$adminDelete = 
				"<form action='/filesDelete.php' method='POST'>
				<input type='hidden' name='id' value='{$row['id']}'>
				<button onclick='return confirm('WARNING - do you really want to delete??');' class='modalBtn colour7 textcolour5'>Delete</button>
				</form>";
			}
			else {
				$adminDelete = "Administrator only";
			}
*/

			$output2 .= <<<OUTPUT2
			<div id="$i" class="search-list-modal-container">
			<div class="search-list-modal-content">

			<!-- UI buttons here at the top in a line-->
			<button form='editDocForm$i' class='searchListEditBtn'>Change db</button>
			<button form='deleteDocForm$i' class='searchListDeleteBtn'>Delete</button>
			<button form='emailDocForm$i' class='searchListSendLinkBtn'>Send link</button>
			$modalBtn4
			$modalCloseBtn 

			<form id="editDocForm$i" action="/dbProcess.php" method="POST" >
				<input type="hidden" name="id" value="{$row['id']}">
				<input type="hidden" name="doWhat" value="update">
				<input type="hidden" name="toWhat" value="{$_SESSION['tb']}">
				<input type="hidden" name="db" value="$db">
				<input type="hidden" name="table" value="{$_SESSION['tb']}">
				<legend>Subject:</legend>
					<input type="text" class="w3-input" name="subject" value="{$row['subject']}" /> 
				<legend>Tag 1&2:</legend>
					$tagList 
				<legend>Tag 3:</legend>
					<input type="text" class="w3-input" name="tag3" value="{$row['tag3']}" />
				<legend>Brainbox user:</legend>
					$optionListUsers
				<legend>Share with who?</legend>
					$optionListGroups
				<legend>Last accessed:</legend>
					$lastAccessed 
				<legend>Last modified:</legend>
					$lastModified 
				<legend>File name:</legend>
					$fileName 
				<legend>File size:</legend>
					$fileSize Kb 
				<legend>Time created:</legend>
					$timeCreated 
				<legend>Time updated:</legend>
					$timeUpdated 
			</form>
			$editTextForm

			<form id="deleteDocForm$i" action='/dbProcess.php' method='POST'>
				<input type="hidden" name="id" value="{$row['id']}">
				<input type="hidden" name="filePath" value="{$row['filePath']}">
				<input type="hidden" name="doWhat" value="delete">
				<input type="hidden" name="toWhat" value="{$_SESSION['tb']}">
				<input type="hidden" name="db" value="$db">
				<input type="hidden" name="table" value="{$_SESSION['tb']}">
			</form>

			<form id="emailDocForm$i" action='/downloadRequest-1.php' method='POST'>
				<input type="hidden" name="BBfile" value="{$row['filePath']}">
			</form>
		  </div>
		</div>\n
OUTPUT2;

			$i++;

		 } //close while loop for db1 files query

	} //end switch statement

	if(isset($result)) 
		mysqli_free_result($result);
	unset($numOfRows,$row);

}//close this table query

#######################################################################################################
# search CMS results
#######################################################################################################
if($_SESSION['all'] == true || $_SESSION['tb'] == "documents" ) {
	$db = "files";
	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['t'] ) $tQ  = "(MATCH(`subject`,`message`,`personName`,`tag3`) AGAINST (\"{$_SESSION['t']}\") OR `subject` LIKE '%{$_SESSION['t']}%') ";
	if($_SESSION['i'])  $iQ  = $_SESSION['i']; // ?? letter filenote etc ??
	if($_SESSION['p']) $pQ = $_SESSION['p']['query']; //to someone, from someone, about someone
	if($_SESSION['tg']) $tgQ = $_SESSION['tg'];
	if($_SESSION['d'])  $dQ  = $_SESSION['d'];
	if($tQ && ($iQ || $tgQ || $pQ || $dQ)) 	$tQ = $tQ . ' AND ';
	if($iQ && ($tgQ || $pQ  || $dQ)) 	$iQ = $iQ . ' AND ';
	if($tgQ && ($pQ || $dQ)) 		$tgQ = $tgQ . ' AND ';
	if($pQ && $dQ) 				$pQ = $pQ . ' AND ';
	if($idQ||$tQ||$iQ||$tgQ|| $pQ || $dQ) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql2 = "SELECT * FROM `$db`.`CMS` WHERE $idQ $tQ $iQ $tgQ $pQ $dQ $groups  {$_SESSION['specialConditions']} {$_SESSION['limit']}";
	$result = mysqli_query($connection, $sql2);
	$numOfRows = mysqli_affected_rows($connection);

switch($numOfRows) {
	case -1:
		$output3 .= '<tr><td colspan="3">Could not get CMS data.</td></tr>';
		break;
	case 0:
		$output3 .= '<tr><td colspan="3">No CMS documents found.</td></tr>';
		break;

	default:
		while ($row = mysqli_fetch_assoc($result))  {

			if($row['type'] == "letter" ) { 
				 $editPath = "CMSeditLetter.php";
				 $viewPath = "CMSdisplayLetter.php";
			}
			else {
				 $editPath = "CMSdisplay.php";
				 $viewPath = "CMSdisplay.php";
			}
			$firstColLine1 = $row['subject'];
			$firstColLine2 = "";
			$firstColResultType = $row['type']; //website, news ...
			$secondColLine1 ="<form action=\"/$viewPath\" method=\"GET\">
			<input type=\"hidden\" name=\"id\" value=\"{$row['id']}\">			
			<button class=\"searchListBtn\">Open</button>
			</form>";
			$secondColLine2 = "";
			//include the row html to hold the var above
			include __DIR__ . "/inc/searchListRowOutput.php"; 

			include __DIR__ . "/inc/searchListModalOutput.php";
			$output2 .= <<<OUTPUT2
			<div id="$i" class="search-list-modal-container">
			    <div class="search-list-modal-content">
				
				<button class="searchListEditBtn" form="CMSeditDb$i"  >Change</button>
				<button class="searchListEditFileBtn" form="CMSedit$i" >Edit file</button>
				<button class="searchListDeleteBtn" form="CMSdelete$i" >Delete</button>
				$modalCloseBtn
				

				<form id="CMSeditDb$i" action="/dbProcess.php" method="POST" >
				<input type="hidden" name="id" value="{$row['id']}">
				<input type="hidden" name="doWhat" value="update">
				<input type="hidden" name="toWhat" value="CMS document">
				<input type="hidden" name="db" value="$db">
				<input type="hidden" name="table" value="CMS">
					<legend>Subject:</legend>
				<input type="text" class="w3-input" name="subject" value="{$row['subject']}" />
				<legend>Note:</legend>
				<pre><div  name="message">{$row['message']}</pre>
				<legend>Labels:</legend>$tagList 
				
					<legend>Freeform tags:</legend>
					<input type="text" class="w3-input" name="tag3" value="{$row['tag3']}" />
				
				<legend>Brainbox user:</legend>$optionListUsers
				<legend>Share with who?</legend>$optionListGroups
				<legend>Time created:</legend>$timeCreated 
				<legend>Time updated:</legend>$timeUpdated 
				<legend>CMS type:</legend>{$row['type']} 
				</form>

				<form id="CMSedit$i" action="/$editPath" method="POST">
					<input type="hidden" name="id" value="{$row['id']}">
				</form>

				<form id="CMSdelete$i" action="/dbProcess.php" method="POST">
					<input type="hidden" name="id" value="{$row['id']}">			
					<input type="hidden" name="doWhat" value="delete">			
					<input type="hidden" name="toWhat" value="CMS document">
	 				<input type="hidden" name="db" value="$db">
					<input type="hidden" name="table" value="CMS">
				</form>
			    </div>
			</div>\n
OUTPUT2;
			$i++;

			} //end while
	} //end switch

	if(isset($result)) mysqli_free_result($result);
	unset($numOfRows,$row);

}//close this table query

###########################################################################################################
# bookmarks results 
###########################################################################################################
if($_SESSION['all'] == true || $_SESSION['tb'] == "bookmarks" ) {

	$db = "files";
	$sql = ""; //reset if prev used
	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['t']) $tQ = "( MATCH(`subject`) AGAINST (\"{$_SESSION['t']}\") OR `url` LIKE '%{$_SESSION['t']}%' )";
	if($_SESSION['tg']) $tgQ = $_SESSION['tg'];
	if($_SESSION['d']) $dQ = $_SESSION['d'] ;
	if($tQ && ($tgQ||$dQ)) $tQ = $tQ . ' AND ';
	if($tgQ && $dQ) 	  $tgQ = $tgQ . ' AND ';
	if( ($idQ || $tQ || $tgQ || $dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql = "SELECT * FROM `$db`.`{$_SESSION['tb']}` WHERE $idQ $tQ $tgQ $dQ $groups {$_SESSION['specialConditions']} {$_SESSION['limit']}";
	$result = mysqli_query($connection, $sql);
	if(!$result) 
		$error = mysqli_error($connection);
	$numOfRows = mysqli_affected_rows($connection);
	if($debug)
		echo $sql . '<br>';

	switch($numOfRows) {
		case -1:
			$output3 .= "<tr><td colspan=\"3\">Could not get bookmarks data.<br>$error</td></tr>";
			break;
		case 0:
			$output3 .= '<tr><td colspan="3">No bookmarks found.</td></tr>';
			break;

		default:
		while ($row = mysqli_fetch_assoc($result)) {

			$firstColLine1 = $row['subject'];
			$firstColLine2 = "";
			$firstColResultType = $row['type']; //website, news ...
			//modal btn style = w3-btn w3-round-large colour4 textcolour5
			$secondColLine1 = "<a href='{$row['url']}' target='_blank'><button class=\"searchListBtn\" >Show</button></a>";
			$secondColLine2 = "";
			//include the row html to hold the var above
			include __DIR__ . "/inc/searchListRowOutput.php"; 

			$bookmarkTypes = getArrayFromDb("SELECT `wwwType` FROM `files`.`wwwType`");
			$bookmarkOptionList = getOptionList($bookmarkTypes,$row['type'],false);
	
			//bring in std modal select lists etc
			include __DIR__ . "/inc/searchListModalOutput.php"; 
			$output2 .= <<<OUTPUT2
			<div id="$i" class="search-list-modal-container">
			    <div class="search-list-modal-content">
									<!-- THIS IS A GOOD EXAMPLE OF A MODAL -->
					<button class="searchListEditBtn" form="bookmarkEdit$i"  >Change details</button>
					<button class="searchListGetPwdBtn" form="bookmarkPwd$i" >Get password</button>
					<button class="searchListDeleteBtn" form="bookmarkDel$i" >Delete</button>
					<button class="searchListSharePwdBtn" form="bookmarkPwd$i"  >Share password</button>	
					$modalCloseBtn

				<form id="bookmarkEdit$i" action="/dbProcess.php" method="POST" >
					<input type="hidden" name="id" value="{$row['id']}">
					<input type="hidden" name="doWhat" value="update">
					<input type="hidden" name="toWhat" value="Bookmark">
					<input type="hidden" name="db" value="files">
					<input type="hidden" name="table" value="bookmarks">
					<legend>Subject:</legend>
						<input type="text" class="w3-input" name="subject" value="{$row['subject']}" /> 
					<legend>Internet link:</legend>
						<input type="text" class="w3-input" name="url" value="{$row['url']}" />
					<legend>Type of bookmark:</legend>
						<select class="w3-select" name="type">$bookmarkOptionList</select>
					<legend>Tags:</legend>
						$tagList
					<legend>Freeform tags:</legend>
						<input type="text" class="w3-input" name="tag3" value="{$row['tag3']}" />
					<legend>Brainbox user:</legend>
						$optionListUsers
					<legend>Share with who?</legend>
						$optionListGroups
					<legend>When created:</legend>
						$timeCreated
					<legend>When updated:</legend>
						$timeUpdated
				</form>

				<form id="bookmarkPwd$i" action="/passwordRecord.php" method="POST">
					<input type="hidden" name="id" value="{$row['id']}">
				</form>

				<form id="bookmarkDel$i" action="/dbProcess.php" method="POST">
					<input type="hidden" name="id" value="{$row['id']}">
					<input type="hidden" name="doWhat" value="delete">
					<input type="hidden" name="toWhat" value="Bookmark">
					<input type="hidden" name="db" value="files">
					<input type="hidden" name="table" value="bookmarks">
				</form>

			    </div>
			</div>\n
OUTPUT2;
			$i++;
		} //end while 
	} //end switch

	if(isset($result)) 
		mysqli_free_result($result);
	unset($numOfRows,$row);

}

##############################################
# EMAILS 
##############################################
if($_SESSION['all'] == true || $_SESSION['tb'] == "email" ) {
	$db = "files";
	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['t'] ) $tQ = " MATCH(`subject`,`textMessage`,`htmlMessage`) AGAINST (\"{$_SESSION['t']}\") ";
	if($_SESSION['p'] ) $pQ = $_SESSION['p']['query'];
	if($_SESSION['tg']) $tgQ = $_SESSION['tg'];
	if($_SESSION['d'])  $dQ = $_SESSION['d'];
	if($tQ && ($iQ || $tgQ || $pQ || $vQ || $dQ)) 	$tQ = $tQ . ' AND ';
	if($iQ && ($tgQ || $pQ || $vQ || $dQ)) 		$iQ = $iQ . ' AND ';
	if($tgQ && ($pQ || $vQ || $dQ)) 		$tgQ = $tgQ . ' AND ';
	if($pQ && ($vQ || $dQ)) 			$pQ = $pQ . ' AND ';
	if($vQ && $dQ)					$vQ = $vQ . ' AND ';
	if( ($idQ||$tQ||$tgQ|| $pQ || $dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql = "SELECT * FROM `$db`.`{$_SESSION['tb']}` WHERE $idQ $tQ $pQ $tgQ $dQ $groups {$_SESSION['specialConditions']} {$_SESSION['limit']}";
	$result = mysqli_query($connection, $sql);
	$numOfRows = mysqli_affected_rows($connection);
	if($debug)
		echo $sql . '<br>';

	switch($numOfRows) {
		case -1:
			$output3 .= '<tr><td colspan="3">Could not get email data</td></tr>';
			break;
		case 0:
			$output3 .= '<tr><td colspan="3">No emails found.</td></tr>';
			break;

		default:
		while ($row = mysqli_fetch_assoc($result)) {

			$firstColLine1 = $row['subject'];
			$firstColLine2 = "";
			$firstColResultType = $_SESSION['tb'];
			$secondColLine1 = "From:{$row['fromName']} ({$row['fromEmail']}) ";
			$secondColLine2 = "To: {$row['toName']}  ({$row['toEmail']})";
			include __DIR__ . "/inc/searchListRowOutput.php"; 


			//print the modal
			$message = wordwrap($row['htmlMessage'], 100, "<br />\n");
			($row['cc']) ?  
				$cc = "<legend>cc:</legend>{$row['cc']}</div>": 
				$cc="";
			($row['bcc']) ? 
				$bcc = "<legend>bcc:</legend>{$row['bcc']}": 
				$bcc="";

			include __DIR__ . "/inc/searchListModalOutput.php"; 

			$output2 .= <<<OUTPUT2
			<div id="$i" class="search-list-modal-container">
			<div class="search-list-modal-content">
				
			<!-- UI buttons here at the top in a line-->
			<button  class='searchListEditBtn' form="emailEditDb$i" >Change db</button>
			<button  class='searchListDeleteBtn' form="emailDelete$i" >Delete</button>
			<a href="/emailAddnew.php?subject={$row['subject']}&to={$row['fromEmail']}" ><button class="searchListSendEmailBtn">Reply</button></a>
			<button form="emailDismissed$i" class="searchListDismissEmailBtn">Mark as read</button>
			$modalCloseBtn 
				
				<form id="emailEditDb$i" action="/dbProcess.php" method="POST" >
				<input type="hidden" name="id" value="{$row['id']}">
				<input type="hidden" name="doWhat" value="update">
				<input type="hidden" name="toWhat" value="{$_SESSION['tb']}" />
				<input type="hidden" name="db" value="$db">
				<input type="hidden" name="table" value="{$_SESSION['tb']}">

				<legend>Message:</legend>
					<pre>$message</pre>
				<legend>From:</legend>
					{$row['fromName']} ({$row['fromEmail']})
				<legend>To:</legend>
					{$row['toName']}  ({$row['toEmail']})
				$cc
				$bcc
				<legend>Tags:</legend>
					$tagList
				<legend>Brainbox user:</legend>
					$optionListUsers
				<legend>Share with who?</legend>
					$optionListGroups
				<legend>Dismissed?</legend>
					{$row['readFlag']}
				<legend>Sent when:</legend>
					$timeSent
				</form>

				<form id="emailDismissed$i" action='/dbProcess.php' method="POST">
				<input type="hidden" name="id" value="{$row['id']}">
				<input type="hidden" name="doWhat" value="emailRead" />
				<input type="hidden" name="toWhat" value="{$_SESSION['tb']}" />
				<input type="hidden" name="db" value="$db" />
				<input type="hidden" name="table" value="{$_SESSION['tb']}" />
				</form>

				<form id="emailDelete$i" action='/dbProcess.php' method="POST">
				<input type="hidden" name="id" value="{$row['id']}">
				<input type="hidden" name="doWhat" value="delete" />
				<input type="hidden" name="toWhat" value="{$_SESSION['tb']}" />
				<input type="hidden" name="db" value="$db" />
				<input type="hidden" name="table" value="{$_SESSION['tb']}" />
				</form>
			  </div>
			</div>\n
OUTPUT2;
			$i++; 
		} //end while 
	} //end switch

	if(isset($result)) mysqli_free_result($result);
	unset($numOfRows,$row);

}//close email table

####################################################################
#journal search
###################################################################
if($_SESSION['all'] == true || $_SESSION['tb'] == "journal" ) {

	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['t'] ) $tQ = " MATCH(`subject`,`message`) AGAINST (\"{$_SESSION['t']}\") ";
	if($_SESSION['tg']) $tgQ = $_SESSION['tg'];
	if($_SESSION['d']) $dQ = $_SESSION['d'];
	if($tQ && ($iQ || $tgQ || $pQ || $vQ || $dQ)) 	$tQ = $tQ . ' AND ';
	if($iQ && ($tgQ || $pQ || $vQ || $dQ)) 		$iQ = $iQ . ' AND ';
	if($tgQ && ($pQ || $vQ || $dQ)) 		$tgQ = $tgQ . ' AND ';
	if($pQ && ($vQ || $dQ)) 			$pQ = $pQ . ' AND ';
	if($vQ && $dQ)					$vQ = $vQ . ' AND ';
	if( ($idQ||$tQ||$tgQ|| $dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql7 = "SELECT * FROM `files`.`journal` WHERE $idQ $tQ $tgQ $dQ $groups {$_SESSION['specialConditions']} {$_SESSION['limit']}";
	$result = mysqli_query($connection, $sql7);
	$numOfRows = mysqli_affected_rows($connection);

	switch($numOfRows) {
		case -1:
			$output3 .= '<tr><td colspan="3">Could not get journal data</td></tr>';
			break;
		case 0:
			$output3 .= '<tr><td colspan="3">No journal entries found.</td></tr>';
			break;

		default:
		while ($row = mysqli_fetch_assoc($result)) {

			$timeCreated = getDateForDisplay($row['timeCreated']);
			$message = wordwrap($row['message'], 100, "<br />\n");
			//see notes on CASCADE ON DELETE when deleting tag1-tag2Combo 13 Mar 2019
			if($row['tag2'] === NULL):
				$row['tag1'] = "None";
				$row['tag2'] = "None";
			endif;

			$tagList = getTagList("{$row['tag1']}-{$row['tag2']}");
			$optionListGroups = modalGroupSelectList($row['group'],$row['serverUser'],"");
			$optionListUsers = modalServerUserSelectList($row['serverUser'],"");

			$output1 .= <<<OUTPUT
			<tr>
			<td>
			   {$row['subject']}
			   <br/>
			   <span class="resultListType">Journal</span>
			</td>
			<td></td>
			<td >
			   <button class="w3-btn w3-round-large colour3" onclick="toggleModal($i)" >...</button>
			</td>
			</tr>
OUTPUT;

			//print the modal
			$output2 .= <<<OUTPUT2
			<div id="$i" class="search-list-modal-container">
			  <div class="search-list-modal-content">
				
				<button form=journalEd$i onclick="return confirm('WARNING - do you really want to change the database??');" 
				class='w3-btn w3-round-large colour4 textcolour5'><i class="fas fa-database"></i></button>
				<button form=journalDel$i onclick="return confirm('Move this to the dustbin?');" 
				class="w3-btn w3-round-large colour7 textcolour5" ><i class="fa fa-trash" ></i></button>
				<span onclick="toggleModal($i)" class="w3-right modalBtn">&times;</span>
				

				<form id=journalEd$i action="/dbProcess.php" method="POST" >
				<input type="hidden" name="id" value="{$row['id']}">
				<input type="hidden" name="doWhat" value="update">
				<input type="hidden" name="toWhat" value="Journal">
				<input type="hidden" name="db" value="files">
				<input type="hidden" name="table" value="journal">
				<legend>Subject:</legend><input type="text" class="w3-input" name="subject" value="{$row['subject']}" /> 
				<legend>Journal entry:</legend>
				<div class="colour7"><pre>{$row['message']}</pre> 
				<legend>Tag 1&2:</legend>$tagList 
				<legend>Tag 3:</legend><input type="text" class="w3-input" name="tag3" value="{$row['tag3']}" />
				<legend>Brainbox user:</legend>$optionListUsers
				<legend>Share with who?</legend>$optionListGroups
				<legend>Time created:</legend>$timeCreated 
				</form>

				<form id=journalDel$i action="/dbProcess.php" method="POST">
				<input type="hidden" name="id" value="{$row['id']}">
				<input type="hidden" name="doWhat" value="delete">
				<input type="hidden" name="toWhat" value="Journal">
				<input type="hidden" name="db" value="files">
				<input type="hidden" name="table" value="journal">
				</form>
			  </div>
			</div>
OUTPUT2;
			$i++; 
		} //end while 
	} //end switch

	if(isset($result)) mysqli_free_result($result);
	unset($numOfRows,$row);

}//close this table query

############################################################
# people result (addressbook, contacts) search 
############################################################
if( $_SESSION['tb'] == "people") : //nb no 'all' option here

	if($_SESSION['id']) $idQ = "`personID` = '{$_SESSION['id']}'";
	if($_SESSION['t'])  $tQ = "( MATCH(`personList`.`personName`) AGAINST (\"{$_SESSION['t']}\") 
				OR MATCH(`addressData`.`addressValue`) AGAINST (\"{$_SESSION['t']}\") 
				OR `addressData`.`addressValue` LIKE '%{$_SESSION['t']}%')";
	if($_SESSION['p'])  	$pQ = $_SESSION['p']; 
	if($_SESSION['i'])  	$iQ = $_SESSION['i'] ; //relationship
	if($tQ && ($pQ || $iQ))	$tQ = $tQ . ' OR ';
	if($pQ && $iQ)		$pQ = $pQ . ' AND ';
	if( ($idQ||$tQ||$pQ||$iQ|| $dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql = "SELECT *
	FROM `people`.`personList`
	LEFT JOIN `people`.`addressData` 
	USING (`personID`) 
	WHERE $idQ $tQ $pQ $iQ $groups"; 
	$result = mysqli_query($connection, $sql);
if(!$result) mysqli_error($connection);
	$numOfRows = mysqli_affected_rows($connection);
	if($debug):
		echo "query:" . $sql . '<br>';
		echo "errors?" . mysqli_error($connection);
	endif;

	switch($numOfRows) :

	case -1:
		$output3 .= "<tr><td colspan=\"3\">Could not get contact names</td></tr>";
		break;
	case 0:
		$output3 .= "<tr><td colspan=\"3\">No contact names found.</td></tr>";
		break;
	default:

	//loop thro results and put into an array $rows
	$rows = [];
	while($a = mysqli_fetch_assoc($result)) :
		$rows[] = $a;
	endwhile;
	if(isset($result)) 
		mysqli_free_result($result);

	//create array to hold person info
	$contactList = [];
	$n=0;
	$contactList[0]['personID'] = $rows[0]['personID']; //set up the first id
	//get vertical col data into horizontal col data
	//loop through, save personID, personName, relationship,serverUser,group if first time or if personid has changed
	foreach($rows as $row) :

		if($row['personID'] !== $contactList[$n]['personID'] || $n==0) :

			if($row['personID'] !== $contactList[$n]['personID']) 
				$n++;
			$contactList[$n]['personID'] = $row['personID'];
			$contactList[$n]['personName'] = $row['personName']; 
			$contactList[$n]['relationship'] = $row['relationship']; 
			$contactList[$n]['serverUser'] = $row['serverUser']; 
			$contactList[$n]['group'] = $row['group']; 
		endif;

		$contactList[$n][$row['addressLabel']] = $row['addressValue'];
	endforeach;

	//get address labels and values into the modal html
	$n=1;	

	$secondColLine1 = "";
	foreach($contactList as $individual):

		//loop thro results each row ($individual) is one person 
		$personID = $individual['personID']; 
		$personName = $individual['personName'];
		$serverUser = $individual['serverUser'];
		$group = $individual['group'];
		//when a relationship is deleted in parent table relationshipNames related child cols are set NULL not None
		if($individual['relationship'] === NULL) 
			$individual['relationship'] = "None";
		$relationship = $individual['relationship'];
		$relationshipOptions = getOptionList($_SESSION['contactRelationships'],$relationship,true);
		$addressLabelSelectList = getOptionList($_SESSION['addressLabels'],false,false);


		//loop through cols, to find address data, we don't know how many there are
		//write address output to $divOut
		$divOut = "";
		foreach($individual as $key => $item):
			if($key == "personID") continue;
			if($key == "personName") continue;
			if($key == "relationship") continue;
			if($key == "serverUser") continue;
			if($key == "group") continue;

			if(stripos($key, "email") !== false ):
				$divOut .= "\n
				<div id=\"address-$n\">
				<strong><input type=\"text\" class=\"w3-input\" name=\"addrArray[]\" value=\"$key\" /></strong>
				<input type=\"email\" class=\"w3-input\" name=\"addrArray[]\" value=\"$item\" />
				<button class=\"searchListDeleteBtn\" onclick=\"deleteRecord('address-$n','$personID','$item');\">Remove</button>
				<a href=\"/emailAddnew.php?to=$item\" class=\"w3-btn w3-round-large colour2 textcolour5\" 
					onclick=\"return confirm('Do you want to send an email??');\" >Write email</a>
				</div>";
				//if user spec wants email, save it
				if($_SESSION['addressDetail'] == "email"):
					$secondColLine1 .= "<i class=\"fa fa-envelope\"></i>
					<a href=\"/emailAddnew.php?to=$personName\" target=\"blank\">$item</a><br>";
				endif;
			
			elseif(stripos($key, "address") !== false ):

				$personNameUrl = urlencode($personName);
				//search for postcode pattern with regex
				$postcodeRegex = "/[a-zA-Z]{1,2}\d{1,2}\s*\d{1}([a-zA-Z]){2}/";
				$postcodeButton = "";
				if(preg_match($postcodeRegex, $item, $match) > 0) :
					$postcode = urlencode($match[0]);
					$postcodeButton = "<a href=\"https://openstreetmap.org/search?query=$postcode\" target=\"blank\" 
					class=\"w3-btn w3-round-large colour1 textcolour5\">Show on map</a>";
				endif;
				$divOut .= "\n
				<div id=\"address-$n\" >
				<strong><input type=\"text\" class=\"w3-input\" name=\"addrArray[]\" value=\"$key\" /></strong>
				<input type=\"text\" class=\"w3-input\" name=\"addrArray[]\" value=\"$item\" />
				<button class=\"searchListDeleteBtn\" onclick=\"deleteRecord('address-$n','$personID','$item');\" >Remove</button>
				<a href=\"/CMSAddnew.php?name=$personNameUrl\" class=\"w3-btn w3-round-large colour2 textcolour5\">Write a letter</a>
				$postcodeButton
				</div>";
				//if user spec wants address, save it
				if($_SESSION['addressDetail'] == "address"):
					$secondColLine1 .= "<i class=\"fa fa-home\"></i>
					<a href=\"/CMSaddnew.php?to=$personName&address=$item\" target=\"blank\">$item</a><br>";
				endif;

			elseif(stripos($key, "social media") !== false ) :
				$divOut .= "\n
				<div id=\"address-$n\" >
				<strong><input type=\"text\" class=\"w3-input\" name=\"addrArray[]\" value=\"$key\" /></strong>
				<input type=\"text\" class=\"w3-input\" name=\"addrArray[]\" value=\"$item\" />
				<button type=button class=\"searchListDeleteBtn\" onclick=\"deleteRecord('address-$n','$personID','$item');\" >Remove</button>
				<a href=\"$item\" target=\"blank\" class=\"w3-btn w3-round-large colour2 textcolour5\"><i class=\"fa fa-globe\" ></i></a>
				</div>"; 

				//if user spec wants twitter etc, save it
				if($_SESSION['addressDetail'] == "social media"):
					$secondColLine1 .= "<i class=\"fa fa-globe\" ></i>
					<a href=\"$item\" target=\"blank\">$key</a><br>";
				endif;

			elseif(stripos($key, "telephone") !== false || stripos($key, "mobile") !== false ) :
				$divOut .= "\n
				<div id=\"address-$n\">
				<strong><input type=\"text\" class=\"w3-input\" name=\"addrArray[]\" value=\"$key\" /></strong>
				<input type=\"text\" class=\"w3-input\" name=\"addrArray[]\" value=\"$item\" />
				<button type=button class=\"searchListDeleteBtn\" onclick=\"deleteRecord('address-$n','$personID','$item');\" >Remove</button>
				<a href=\"/voip.php?person=$personName&destination=$item\" class=\"w3-btn w3-round-large colour4 textcolour5\">Call</a>
				</div>
				"; 
				//if user spec wants tel, save it
				if($_SESSION['addressDetail'] == "telephone"):
					$secondColLine1 .= "<i class=\"fa fa-telephone\"></i>
					<a href=\"/voip.php?person=$personName&destination=$item\" target=\"blank\">$item</a><br>";
				endif;
			
			elseif(stripos($item, "http") !== false ) :
				$divOut .= "\n
				<div id=\"address-$n\">
				<strong><input type=\"text\" class=\"w3-input\" name=\"addrArray[]\" value=\"$key\" /></strong>
				<input type=\"text\" class=\"w3-input\" name=\"addrArray[]\" value=\"$item\" />
				<button class=\"searchListDeleteBtn\" onclick=\"deleteRecord('address-$n','$personID','$item');\" >Remove</button>
				<a href=\"$item\"  target=\"blank\" class=\"w3-btn w3-round-large colour2 textcolour5\">Website</a>			
				</div>"; 
				//if user spec wants web address, save it
				if($_SESSION['addressDetail'] == "website"):
					$secondColLine1 .= "<i class=\"fa fa-globe\"></i>
					<a href=\"$item\" target=\"blank\">$key</a><br>";
				endif;
			
			elseif(stripos($key, "birthday") !== false ) :
				$divOut .= "\n
				<div id=\"address-$n\">
				<strong><input type=\"text\" class=\"w3-input\" name=\"addrArray[]\" value=\"$key\" /></strong>
				<input type=\"date\" class=\"w3-input\" name=\"addrArray[]\" value=\"$item\" />
				<button class=\"searchListDeleteBtn\" onclick=\"deleteRecord('address-$n','$personID','$item');\" >Remove</button>
				</div>"; 
				$birthday = getDateForDisplay($item); //capture birthday value
				if($_SESSION['addressDetail'] == "birthday"):
					$secondColLine1 .= "<i class=\"fa fa-birthday-cake\"></i>$personName's birthday is $birthday<br>";
					$e = getAgeNextBirthday($item);
					$secondColLine1 .= "Age next birthday is $e";
				endif;
			
			elseif(stripos($key, "comment") !== false ) :
				$divOut .= "\n
				<div id=\"address-$n\">
				<strong><input type=\"text\" class=\"w3-input\" name=\"addrArray[]\" value=\"$key\" /></strong>
				<textarea name=\"addrArray[]\" style=\"width:100%\" rows=2>$item</textarea>
				<button class=\"searchListDeleteBtn\" onclick=\"deleteRecord('address-$n','$personID','$item');\" >Remove</button>
				</div>"; 
			
			else:
				$divOut .= "\n
				<div id=\"address-$n\">
				<strong><input type=\"text\" class=\"w3-input\" name=\"addrArray[]\" value=\"$key\" /></strong>
				<input type=\"text\" class=\"w3-input\" name=\"addrArray[]\" value=\"$item\" />
				<button class=\"searchListDeleteBtn\" onclick=\"deleteRecord('address-$n','$personID','$item');\" >Remove</button>
				</div>"; 
			endif;
			//div id counter to make each row of modal form unique
			$n++;

		endforeach; //loop addr cols in each name
//die("detail is ".$_SESSION['addressDetail']);

		$firstColLine1 = "$personName";
		$firstColLine2 = "($relationship)";
		$firstColResultType = $_SESSION['tb'];
		$secondColLine2 = "";

		include __DIR__ . "/inc/searchListRowOutput.php"; //does this come first, second or either?

		include __DIR__ . "/inc/searchListModalOutput.php"; //needed here for filepath handling

		$output2 .= <<<OUTPUT2
		<div id="$i" class="search-list-modal-container">
		    <div class="search-list-modal-content">
		
			<!-- UI buttons here at the top in a line-->
			<button form="addressForm$i"  class='searchListEditBtn' form="emailEditDb$i" >Change db</button>
			<button form="deleteContact$i"  class='searchListDeleteBtn' form="emailDelete$i" >Delete</button>
			<button form="addMeetingWithContact$i" onclick="return confirm('NOT WORKING add this contact to your diary??');" 
			class='w3-btn w3-round-large colour3 textcolour5'>New meeting</button>
			<button form="findContactInCal$i" onclick="return confirm('NOT WORKING find this person in your diary??');" 
			class='w3-btn w3-round-large colour1 textcolour5'>Search calendar</button>

			<!--  ################## user adds input fields to div=collette ##################-->
		  	<button class="addContactDataBtn " >Add detail</button>
			<select class="addContactSelectList" onchange="addInput('collette$i',this.value)" id="newAddressData" >
			   $addressLabelSelectList
			</select>		
			$modalCloseBtn 

			<form id="addressForm$i" action="/dbProcess.php" method="POST" >
			<input type="hidden" name="personID" value="$personID">
			<input type="hidden" name="doWhat" value="update">
			<input type="hidden" name="toWhat" value="Address book">
			<input type="hidden" name="db" value="people">
			<input type="hidden" name="table" value="personList">

			<legend>Name</legend>
			<input type="text" class="w3-input" name="personName" value="$personName" />

			<legend>Relationship</legend>
			<select name="relationship" onchange="revealNewDiv(this,'new')"  class="w3-select">
			$relationshipOptions
			</select>
			<!-- input hidden unless user selects  new list option above -->
			<div id="new" class="w3-input" style="display:none">
				<input type="text" class="w3-input" name="newRelationship" placeholder="type your new relationship here"/> 
			</div>

			<legend>Group:</legend>
			$optionListGroups

			$divOut

			<div id="collette$i" ></div>
			</form>

			<form id="deleteContact$i" action='/dbProcess.php' method="POST">
			<input type="hidden" name="personID" value="$personID">
			<input type="hidden" name="doWhat" value="delete">
			<input type="hidden" name="toWhat" value="Address book">
			<input type="hidden" name="db" value="people">
			<input type="hidden" name="table" value="personList">
			</form>

			<form id="addMeetingWithContact$i" action='/dbProcess.php' method="POST">
			<input type="hidden" name="personID" value="$personID">
			<input type="hidden" name="doWhat" value="addMeeting">
			<input type="hidden" name="toWhat" value="Calendar">
			<input type="hidden" name="db" value="calendar">
			<input type="hidden" name="table" value="calendar">
			</form>

			<form id="findContactInCal$i" action='/searchProcess.php' method="GET">
			<input type="hidden" name="q" value="calendar for $personName" />
			</form>

	    </div>
	</div>
OUTPUT2;

			$i++;

		endforeach;  //each contact name loop

	endswitch; //end switch

	unset($numOfRows,$row);

endif; //close this table query

####################################################################################
#get lists result
#####################################################################################
if($_SESSION['all'] == true || $_SESSION['tb'] == "lists" ) {

	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['t'] ) $tQ = "MATCH (`item`,`comment`) AGAINST (\"{$_SESSION['t']}\") ";
	if($_SESSION['i'] ) $iQ = "`listName` = '{$_SESSION['i']}'"; // list names 
	if($_SESSION['tg']) $tgQ = $_SESSION['tg']; //written by searchProcess
	if($_SESSION['p'] ) $pQ = "`personName` = '{$_SESSION['p']}'";
	if($_SESSION['d'])  $dQ = $_SESSION['d'];
	if($tQ && ($iQ || $tgQ || $pQ || $dQ)) 	$tQ  = $tQ . ' AND ';
	if($iQ && ($tgQ || $pQ || $dQ)) 	$iQ  = $iQ . ' AND ';
	if($tgQ && ($pQ || $dQ)) 		$tgQ = $tgQ. ' AND ';
	if($pQ && $dQ) 				$pQ  = $pQ . ' AND ';
	(!empty($tQ)||!empty($iQ)||!empty($tgQ)||!empty($pQ)||!empty($dQ)) ?
		$groups = 'AND ' . $_SESSION['groupsQuery']:
		$groups = $_SESSION['groupsQuery'];

//nb session limit may or may not have AND appended
	$sql9 = "SELECT * FROM `data`.`lists` WHERE $idQ $tQ $iQ $tgQ $pQ $dQ $groups
	 AND `doneFlag` = 'false' {$_SESSION['specialConditions']} {$_SESSION['limit']}";

	$result = mysqli_query($connection, $sql9);
	$numOfRows = mysqli_affected_rows($connection);

//print a row to add an item to this list
$listName = preg_replace("''","'",$_SESSION['i']); //removed escaped single quotes used for db query
$listName = urlencode($listName);
$listNavigation = "
<tr>
	<td><div class=\"resultListText\">Add an item to this list</div></td>
	<td><a href=\"/listsAddnew.php?listName=$listName\" ><button class=\"w3-btn w3-round-large colour4 textcolour5\" >+</button></a></td>
	<td></td>
</tr>
<tr>
	<td><div class=\"resultListText\">Edit my lists</div> </td>
	<td><a href=\"/listNames.php\" ><button class=\"w3-btn w3-round-large colour2 textcolour5\" >&#9999;</button></a></td>
	<td><td>
</tr>";

switch($numOfRows) {
case -1:
	$output3 .= "<tr><td colspan=\"3\">Could not get lists data.<br>$sql9<br>" . mysqli_error($connection).'</td></tr>';
	break;
case 0:
	$output3 .= "<tr><td colspan=\"3\">Nothing in list, or found &#9785;</td></tr> $listNavigation";
	break;

default:

	$output1 .= $listNavigation;

	while ($row = mysqli_fetch_assoc($result)) {
		//process according to file type

		$displayDate = "";
		$modalDate = "";
		$startTime = "";
		$endTime = "";
		if($row['startDTG'] != '0000-00-00 00:00:00') {
			$displayDate = getDateForDisplay($row['startDTG']);
			$modalDate = getDateForModal($row['startDTG']);

			$startTime = getTime($row['startDTG']);
			$endTime = getTime($row['endDTG']);
		}
		$timeCreated = getDateTimeForDisplay($row['timeCreated']);
		$timeUpdated = getDateTimeForDisplay($row['timeUpdated']);
		//generate select lists
		$optionListLists = getOptionList($_SESSION['listNames'],$row['listName'],true);
		$optionListGroups = modalGroupSelectList($row['group'],$row['serverUser'],"");
		$optionListUsers = modalServerUserSelectList($row['serverUser'],"");
		//see notes on CASCADE ON DELETE when deleting tag1-tag2Combo 13 Mar 2019
		if($row['tag2'] === NULL):
			$row['tag1'] = "None";
			$row['tag2'] = "None";
		endif;
		$tagList = getTagList("{$row['tag1']}-{$row['tag2']}");


		$output1 .= <<<OUTPUT
		<tr>
		<td>
			<div class="resultListText">{$row['item']}</div> 
			<div class="resultListType">List</div> 
			<div class="resultListBrackets"> ({$row['listName']})</div>
		</td>
		<td>
		   <strong>$displayDate</strong>
		   <br/>
		   $startTime $endTime
		</td>
		<td>
		   <button class="w3-btn w3-round-large colour3" onclick="toggleModal($i)" >...</button>
		</td>
		</tr>
OUTPUT;

		//print the modal
		$output2 .= <<<OUTPUT2
		<div id="$i" class="search-list-modal-container">
		<div class="search-list-modal-content">
			
				<button form="listsEdit$i" onclick="return confirm('WARNING - do you really want to change the database??');" 
				class='w3-btn w3-round-large colour4 textcolour5'><i class="fas fa-database"></i> Edit?</button>
				<button form="listsDone$i" onclick="return confirm('WARNING - mark as completed??')" 
				class="w3-btn w3-round-large colour2 textcolour5" ><i class="fa fa-check" ></i> Done?</button>
				<button form="listsDel$i" onclick="return confirm(Move the list item to the dustbin?')" 
				class="w3-btn w3-round-large colour7 textcolour5" ><i class="fa fa-trash" ></i> Delete?</button>
				<span onclick="toggleModal($i)" class="w3-right modalBtn">&times;</span>
			

			<form id="listsEdit$i" action="/dbProcess.php" method="POST" >
			<input type="hidden" name="id" value="{$row['id']}">
			<input type="hidden" name="doWhat" value="update">
			<input type="hidden" name="toWhat" value="Lists">
			<input type="hidden" name="db" value="data">
			<input type="hidden" name="table" value="lists">
			<legend>Item:</legend><input type="text" class="w3-input" name="item" value="{$row['item']}" /> 
			<legend>Comment:</legend><textarea name="comment" style="width:100%" rows=2>{$row['comment']}</textarea> 
			<legend>Which list?</legend><select name="listName" class="w3-select">$optionListLists</select> 
			<legend>Web link:</legend><a href="http://{$row['url']}" target="_blank">{$row['url']}</a>
			<input type="text" class="w3-input" name="url" value="{$row['url']}" />
			<legend>Date:</legend><input type="date" class="w3-input" name="d1" value="$modalDate" />
			<legend>Time:</legend><input type="time" name="t1" value="$startTime" /><input type="time" name="t2" value="$endTime" />
			<legend>Tag 1&2:</legend>$tagList 
			<legend>Location:</legend><input type="text" class="w3-input" name="geoLocation" value="{$row['geoLocation']}" /> 
			<legend>Brainbox user:</legend>$optionListUsers
			<legend>Share with who?</legend>$optionListGroups
			<legend>When created:</legend>$timeCreated 
			<legend>When updated:</legend>$timeUpdated 
			</form>

			<form id="listsDone$i" action="/dbProcess.php" method="POST">
			<input type="hidden" name="id" value="{$row['id']}" />
			<input type="hidden" name="doWhat" value="done" />
			<input type="hidden" name="toWhat" value="Lists" />
			<input type="hidden" name="db" value="data">
			<input type="hidden" name="table" value="lists">
			</form>

			<form id="listsDel$i" action="/dbProcess.php" method="POST">
			<input type="hidden" name="id" value="{$row['id']}">
			<input type="hidden" name="doWhat" value="delete">
			<input type="hidden" name="toWhat" value="Lists">
			<input type="hidden" name="db" value="data">
			<input type="hidden" name="table" value="lists">
			</form>
		  </div>
		</div>
OUTPUT2;


		$i++; 
		} //end while 

	} //end switch

	if($result) mysqli_free_result($result);
	unset($numOfRows,$row);

}//close this table query

####################################################################################
#get calendar results TEXT OR INDEX SEARCH 
####################################################################################

if($_SESSION['all'] == true || ($_SESSION['tb'] == "calendar" && (!empty($_SESSION['t'])||!empty($_SESSION['i'])))) {

	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['t']) $tQ = "MATCH (`subject`,`comment`,`action`) AGAINST (\"{$_SESSION['t']}\")";
	if($_SESSION['i']) $iQ = $_SESSION['i']; // calendar names ?
	if($_SESSION['tg']) $tgQ = $_SESSION['tg'];
	if($_SESSION['p']) $pQ = "`personName` = '%{$_SESSION['p']}%'";
	if($_SESSION['d']) $dQ = $_SESSION['d'];
	if($tQ && ($iQ || $tgQ || $pQ || $dQ)) 	$tQ = $tQ . ' AND ';
	if($iQ && ($tgQ || $pQ || $dQ)) 	$iQ = $iQ . ' AND ';
	if($tgQ && ($pQ || $dQ)) 		$tgQ = $tgQ . ' AND ';
	if($pQ && $dQ) 				$pQ = $pQ . ' AND ';
	if( ($idQ|| $tQ || $iQ || $tgQ || $pQ || $dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql10 = "SELECT * FROM `calendar`.`calendar` WHERE $idQ $tQ $iQ $tgQ $pQ $dQ $groups {$_SESSION['specialConditions']} ORDER BY `startDTG`";
	$result = mysqli_query($connection, $sql10);
	$numOfRows = mysqli_affected_rows($connection);

switch($numOfRows) {
case -1:
	$output3 .= '<tr><td colspan="3">Could not get calendar data</td></tr>';
	break;
case 0:
	$output3 .= '<tr><td colspan="3">No calendar items found.</td></tr>';
	break;

default:
while ($row = mysqli_fetch_assoc($result)) {

$personName = validateForDb($row['personName']); // may contain nuts
$personID = getArrayFromDb("SELECT `personID` FROM `people`.`personList` WHERE `personName`='$personName'");
//$personID = $personID[0] MAY NEED TO EXTRACT FROM ARRAY
$d1 = date("Y-m-d", strtotime($row['startDTG']));
$d2 = date("Y-m-d", strtotime($row['endDTG']));
$t1 = getTime($row['startDTG']); //if this is not done, seconds will display in modal
$t2 = getTime($row['endDTG']);
$displayDate = getDateForDisplay($row['startDTG']);
$freq = getFreqOptionList($row['freq']);
$class = getClassOptionList($row['class']);
$status = getStatusOptionList($row['status']);
$calName = getOptionList($_SESSION['calendarNames'],$row['calendarName'],false); 
//see notes on CASCADE ON DELETE when deleting tag1-tag2Combo 13 Mar 2019
if($row['tag2'] === NULL):
	$row['tag1'] = "None";
	$row['tag2'] = "None";
endif;

$tagList = getTagList("{$row['tag1']}-{$row['tag2']}");
$optionListGroups = modalGroupSelectList($row['group'],$row['serverUser'],"calendarEdit$i");
$optionListUsers = modalServerUserSelectList($row['serverUser'],"calendarEdit$i");

$output1 .= <<<OUTPUT
<tr>
	<td>
	  {$row['subject']}<br><span class="resultListType">Calendar</span>
	</td>
	<td><strong>$displayDate</strong><br/>$t1 - $t2</td>
	<td>
	  <button class="w3-btn w3-round-large colour3" onclick="toggleModal($i)" >...</button>
	</td>
</tr>
OUTPUT;

//print the modal
$output2 .= <<<OUTPUT2
<div id="$i" class="search-list-modal-container">
<div class="search-list-modal-content">
	
		<button form="calendarEdit$i" onclick="return confirm('Do you want to change the database?');" 
		class="w3-btn w3-round-large colour4 textcolour5">Edit</button>
		<button form="deleteCalendar$i" onclick="return confirm('Do you really want to delete the event?');" 
		class="w3-btn w3-round-large colour7 textcolour5">Delete</button>
		<a href="/searchList.php?id={$personID[0]['personID']}&tb=people" class="w3-btn w3-round-large colour3 textcolour5">Get person</a>
		<span onclick="toggleModal($i)" class="w3-right modalBtn">&times;</span>
	

	<form id="calendarEdit$i" action="/calendarDisplay.php" method="POST" >
	<input type="hidden" name="id" value="{$row['id']}"/>
	<input type="hidden" name="doWhat" value="update"/>

	
		<legend>Event:</legend>
		<input type="text" class="w3-input" name="subject" value="{$row['subject']}" />
	
	
		<legend>Date:</legend>
		<input name="d1" type="date" value="$d1" /><input name="t1" type="time"  value="$t1" /> 
		<input name="d2" type="date" value="$d2" /><input name="t2" type="time"  value="$t2" />
	
	
		<legend>It repeats</legend>
		<select name="freq" >$freq</select>
	
	
		<legend>Comment:</legend> 
		<input type="text" class="w3-input" name="comment" value="{$row['comment']}" /> 
	
	
		<legend>Action:</legend>
		<input type="text" class="w3-input" name="action" value="{$row['action']}" />
	
	
		<legend>Location:</legend> 
		<input type="text" class="w3-input" name="geoLocation" value="{$row['geoLocation']}" />
	
	
		<legend>Other people:</legend> 
		<input type="text" class="w3-input" list="peopleList" name="personName" value="{$row['personName']}" />
	
	
		<legend>Tags:</legend>
		$tagList
	
	
		<legend>Calendar name:</legend>
		<select name="calendarName" class="w3-select">$calName</select>
	
		
		<legend>Class</legend> 
		<select name="class" class="w3-select"> $class</select>
	
		
		<legend>Status</legend> 
		<select name="status" class="w3-select"> $status</select>
	
	
		<legend>Brainbox user:</legend>
		<!--list populated at head of script -->
		$optionListUsers
	
	
		<legend>Share with who?</legend>
		$optionListGroups
	
	</form>	

	<form id="deleteCalendar$i" action="/dbProcess.php" method="POST">
	<input type="hidden" name="id" value="{$row['id']}">
	<input type="hidden" name="doWhat" value="delete">
	<input type="hidden" name="toWhat" value="Calendar"/>
	<input type="hidden" name="db" value="calendar">
	<input type="hidden" name="table" value="calendar">
	</form>
  </div>
</div>
OUTPUT2;
$i++; 
  } //end while 
} //end switch

if(isset($result)) mysqli_free_result($result);
unset($numOfRows,$row);

}//close this table query

####################################################################
# music results search
#################################################################
if($_SESSION['all'] == true || $_SESSION['tb'] == "music" ) {

	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['t'] ) $tQ  = "MATCH (`album`,`artist`,`title`) AGAINST (\"{$_SESSION['t']}\") "; //nb cols in that order
	if($_SESSION['i']) $iQ   = "`genre` = '{$_SESSION['i']}'";
	if($tQ && $iQ) 	  $tQ = $tQ . ' AND ';
	if( ($idQ||$tQ||$iQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql11 = "SELECT * FROM `media`.`music` WHERE $idQ $tQ $iQ $groups {$_SESSION['specialConditions']} GROUP BY `album`"; 
	$result  = mysqli_query($connection, $sql11);
	$numOfRows = mysqli_affected_rows($connection);

switch($numOfRows) {
case -1:
	$output3 .= '<tr><td colspan="3">Could not get music data.</td></tr>';
	break;
case 0:
	$output3 .= '<tr><td colspan="3">No music found.</td></tr>';
	break;

default:

while ($row = mysqli_fetch_assoc($result)) {
//convert album name into url friendly format, it is included in the link
$album = urlencode($row['album']);

//music links are in 2 forms 1) an album name for a Brainbox file 2) a url. if url is empty the link must be a Brainbox music title
if(empty($row['url'])):
   $musicLink = "
	<a href=\"/displayMusic.php?album=$album\" target=\"blank\"  class=\"w3-btn w3-round-large colour4 textcolour5\" >
	<i class=\"fa fa-play\"></i>
	</a>";
else:
   $musicLink = "
	<a href=\"{$row['url']}\" target=\"blank\" class=\"w3-btn w3-round-large colour4 textcolour5\">
	<i class=\"fa fa-play\"></i>
	</a>";
endif;

//get album cover if poss, else youtube thumb else default image choose from sddefault.jpg, mqdefault.jpg, hqdefault.jpg
$pos = strpos($row['url'], "youtube.com");
if($pos !== false ): 
	$url = parse_url($row['url']);
	parse_str( $url['query'], $my_array_of_vars );
	$youtubeVideoID = $my_array_of_vars['v'];    
	$thumb = "<img src=\"https://i3.ytimg.com/vi/$youtubeVideoID/hqdefault.jpg\" width=\"80\" height=\"60\">" ;
else:
	$thumb = "<img src=\"{$row['frontCoverPath']}\" width=\"80\" height=\"60\">";
endif;

//if no particular search was requested leave title blank
if(empty($_SESSION['t'])):
	$title = "";
	$modalTitle = "";
else:
	$title = "({$row['title']})";
	$modalTitle = "<legend>Title:</legend><input type=\"text\" class=\"w3-input\" name=\"title\" value=\"{$row['title']}\" />";
endif;

if(empty($row['artist'])):
	$artist = "No artist name found";
else:
	$artist = $row['artist'];
endif;

if(empty($row['album'])):
	$album = "No album title found";
else:
	$album = " : {$row['album']}";
endif;

$optionListGroups = modalGroupSelectList($row['group'],$row['serverUser'],"");
$optionListUsers = modalServerUserSelectList($row['serverUser'],"");

$output1 .= <<<OUTPUT
<tr>
	<td>
	    $thumb \n
		<br/> 
	    $artist $album $title \n
		<br/>
	    <span class="resultListType textcolour2">Music</span>
	</td>
	<td> 
	    $musicLink
	</td>
	<td>
	  <button class="w3-btn w3-round-large colour3" onclick="toggleModal($i)">...</button>
	</td>
</tr>
OUTPUT;

$output2 .= <<<OUTPUT2
<div id="$i" class="search-list-modal-container">
<div class="search-list-modal-content">

	
		<button form="editMusic$i" onclick="return confirm('WARNING - do you really want to change the database??');" 
		class='w3-btn w3-round-large colour4 textcolour5'>Change</button>
		<button form="deleteMusic$i" onclick="return confirm('WARNING - do you really want to delete the album ??');" 
		class="w3-btn w3-round-large colour7 textcolour5">Delete</button>
		<span onclick="toggleModal($i)" class="w3-right modalBtn">&times;</span>
	

	<form id="editMusic$i" action="dbProcess.php" method="POST">
	<input type="hidden" name="id" value="{$row['id']}">
	<input type="hidden" name="doWhat" value="update">
	<input type="hidden" name="toWhat" value="Music albums"/>
	<input type="hidden" name="db" value="media">
	<input type="hidden" name="table" value="music">
	<legend>Genre:</legend><input type="text" class="w3-input" name="genre" value="{$row['genre']}" /> 
	<legend>Artist:</legend><input type="text" class="w3-input" name="artist" value="{$row['artist']}" /> 
	<legend>Album:</legend><input type="text" class="w3-input" name="album" value="{$row['album']}" /> 
	$modalTitle 
	<legend>Brainbox user:</legend>$optionListUsers
	<legend>Share with who?</legend>$optionListGroups
	</form>

	<form id="deleteMusic$i" action="/dbProcess.php" method="POST">
	<input type="hidden" name="id" value="{$row['id']}">
	<input type="hidden" name="filePath" value="{$row['filePath']}">
	<input type="hidden" name="doWhat" value="delete">
	<input type="hidden" name="toWhat" value="Music"/>
	<input type="hidden" name="db" value="media">
	<input type="hidden" name="table" value="music">
	</form>
  </div>
</div>
OUTPUT2;

		$i++; 
	}  //end while 
} //end switch 

unset($numOfRows,$row);

}//close this table query

#####################    VIDEO files    ###########################################
if($_SESSION['all'] == true || $_SESSION['tb'] == "videos" ) {

	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['t'] ) $tQ = "MATCH (`subject`,`album`) AGAINST (\"{$_SESSION['t']}\") ";
	if($_SESSION['i']) $iQ   = "`genre` LIKE '%{$_SESSION['tg']}%'";
	if($_SESSION['tg']) $tgQ = $_SESSION['tg']; // this isn't going to work
	if($_SESSION['d'])  $dQ = $_SESSION['d'];
	if($tQ && ($iQ || $tgQ || $dQ)) $tQ = $tQ . ' AND ';
	if($iQ && ($tgQ || $dQ)) 	$iQ = $iQ . ' AND ';
	if($tgQ && $dQ) 	  	$tgQ = $tgQ . ' AND ';
	if( ($idQ|| $tQ || $iQ || $tgQ || $dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
//GROUP BY `album` removed because it gives one result for uploads
	$sql13 = "SELECT * FROM `media`.`videos` WHERE $idQ $tQ $iQ $tgQ $dQ $groups {$_SESSION['specialConditions']}";
	$result = mysqli_query($connection, $sql13);
	$numOfRows = mysqli_affected_rows($connection);

switch($numOfRows) {
case -1:
	$output3 .= '<tr><td colspan="3">Could not get video albums data</td></tr>';
	break;
case 0:
	$output3 .= '<tr><td colspan="3">No video albums found.</td></tr>';
	break;

default:
while ($row = mysqli_fetch_assoc($result)) {

$filePath = "/displayVideo.php?v={$row['filePath']}";
$timeCreated = getDateTimeForDisplay($row['timeCreated']);
$timeUploaded = getDateTimeForDisplay($row['timeUploaded']);

//treat server filepath and remote filepath the same way
(empty($row['url'])) ?
	$videoLink = "<a href=\"$filePath\" target=\"blank\" class=\"w3-btn w3-round-large colour4 textcolour5\"><i class=\"fa fa-play\"></i></a>":	
	$videoLink = "<a href=\"{$row['url']}\" target=\"blank\" class=\"w3-btn w3-round-large colour4 textcolour5\"><i class=\"fa fa-play\"></i></a>";	

(empty($row['album'])) ?
	$album = "No album":
	$album = " ({$row['album']})";

//get video thumb if poss, else youtube thumb else default image choose from sddefault.jpg, mqdefault.jpg, hqdefault.jpg
$youTube = strpos($row['url'], "youtube.com");
if($youTube !== false ): 
	$url = parse_url($row['url']);
	parse_str( $url['query'], $my_array_of_vars );
	$youtubeVideoID = $my_array_of_vars['v'];    
	$thumb = "https://i3.ytimg.com/vi/$youtubeVideoID/hqdefault.jpg";
else:
	$thumb = $row['thumbPath'];
endif;

$optionListGroups = modalGroupSelectList($row['group'],$row['serverUser'],"");
$optionListUsers = modalServerUserSelectList($row['serverUser'],"");

$output1 .= <<<OUTPUT
<tr>
  <td>
	<div class="resultListText"> <img src="$thumb" > {$row['subject']} $album</div>
	<div class="resultListType">Video</div> 
  </td>
  <td>
	$videoLink	
  </td>
  <td>
	<button class="w3-btn w3-round-large colour3" onclick="document.getElementById('$i').style.display='block'">...</button>
  </td>	
</tr>
OUTPUT;

$output2 .= <<<OUTPUT2
<div id="$i" class="search-list-modal-container">
  <div class="search-list-modal-content">
	
		<button form="editVid$i" onclick="return confirm('WARNING - do you really want to change the database??');" 
		class='w3-btn w3-round-large colour4 textcolour5'>Change</button>
		<button form="deleteVid$i" onclick="return confirm('WARNING - do you really want to delete the video ??');" 
		class="w3-btn w3-round-large colour7 textcolour5">Delete</button>
		<button form="" class="w3-btn w3-round-large colour3 textcolour5">Send a link</button>
		<span onclick="toggleModal($i)" class="w3-right modalBtn">&times;</span>
	

	<form id=editVid$i action="/dbProcess.php" method="POST" >
	<input type="hidden" name="id" value="{$row['id']}">
	<input type="hidden" name="doWhat" value="update">
	<input type="hidden" name="toWhat" value="Video">
	<input type="hidden" name="db" value="media">
	<input type="hidden" name="table" value="videos">
	<legend>Subject:</legend>
		<input name="subject" value="{$row['subject']}" type="text" class="w3-input" />
	<legend>Album:</legend>
		{$row['album']}
	<legend>Genre:</legend>
		<input name="genre" type="text" class="w3-input" value="{$row['genre']}"  />
	<legend>Brainbox user:</legend>
		$optionListUsers
	<legend>Share with who?</legend>
		$optionListGroups
	<legend>Time created:</legend>$timeCreated
	<legend>Time uploaded:</legend>$timeUploaded
	</form>

	<form id=deleteVid$i action="/dbProcess.php" method="POST">
	<input type="hidden" name="id" value="{$row['id']}">
	<input type="hidden" name="filePath" value="{$row['filePath']}">
	<input type="hidden" name="doWhat" value="delete">
	<input type="hidden" name="toWhat" value="Video">
	<input type="hidden" name="db" value="media">
	<input type="hidden" name="table" value="videos">
	</form>
  </div>
</div>
OUTPUT2;
$i++; 
  } //end while 
} //end switch

if(isset($result)) mysqli_free_result($result);
unset($numOfRows,$row);

}//close video files

##############################################################################
# photo album  
if($_SESSION['all'] == true || $_SESSION['tb'] == "photos" ) {

	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['t'] ) $tQ = "( MATCH (`subject`,`album`) AGAINST (\"{$_SESSION['t']}\") OR `filePath` LIKE '%{$_SESSION['t']}%')";
	if($_SESSION['tg']) $tgQ = "{$_SESSION['tg']}";
	if($_SESSION['d']) $dQ = $_SESSION['d'];
	if($tQ && ($tgQ || $dQ)) $tQ = $tQ . ' AND ';
	if($tgQ && $dQ)  	 $tgQ = $tgQ . ' AND ';
	if(($idQ|| $tQ || $tgQ || $dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql14  = "SELECT * FROM `media`.`photos` WHERE $idQ $tQ $tgQ $dQ $groups {$_SESSION['specialConditions']} GROUP BY `album` ";
	$result = mysqli_query($connection, $sql14);
	$numOfRows = mysqli_affected_rows($connection);

switch($numOfRows) {
case -1:
	$output3 .= '<tr><td colspan="3">Could not get photo album data</td></tr>';
	break;
case 0:
	$output3 .= '<tr><td colspan="3">No photos found found.</td></tr>';
	break;

default:

while ($row = mysqli_fetch_assoc($result)) {

$optionListGroups = modalGroupSelectList($row['group'],$row['serverUser'],"");
$optionListUsers = modalServerUserSelectList($row['serverUser'],"");

($_SESSION['insideLAN']) ?
	$thumbPath = "http://" . $_SERVER['SERVER_NAME'] . $row['thumbPath'] :
	$thumbPath = "https://" . $_SERVER['SERVER_NAME'] . $row['thumbPath'] ;

$output1 .= <<<OUTPUT
<tr>
    <td>
	<div class="resultListText">{$row['subject']}</div> 
	<div class="resultListBrackets">Album: {$row['album']}</div>
	<img class="resultListImage"  src="$thumbPath" />
	<div class="resultListType">Photo</div>
    </td>
    <td>
	<form action="/displayImage.php" method="GET" target="blank">
		<input type="hidden" name="filePath" 	value="{$row['filePath']}"/>
		<input type="hidden" name="album" 	value="{$row['album']}"/>
		<input type="hidden" name="subject" 	value="{$row['subject']}"/>
		<button class="w3-btn w3-round-large colour4 textcolour5" type="submit"><i class="fa fa-play"></i></button>
	</form> 
    </td>
    <td>
	<button class="w3-btn w3-round-large colour3" onclick="document.getElementById('$i').style.display='block'">...</button>
    </td>
</tr>
OUTPUT;

$timeCreated = getDateForDisplay($row['timeCreated']);

$output2 .= <<<OUTPUT2
<div id="$i" class="search-list-modal-container">
  <div class="search-list-modal-content">
	
		<button form="editPhot$i" onclick="return confirm('WARNING - do you really want to change the database??');" 
		class='w3-btn w3-round-large colour4 textcolour5'>Change</button>
		<button form="deletePhot$i" onclick="return confirm('WARNING - do you really want to delete the photo ??');" 
		class="w3-btn w3-round-large colour7 textcolour5">Delete</button>
		<span onclick="toggleModal($i)" class="w3-right modalBtn">&times;</span>
	

	<form id=editPhot$i action="/dbProcess.php" method="POST" >
		<input type="hidden" name="id" value="{$row['id']}">
		<input type="hidden" name="doWhat" value="update">
		<input type="hidden" name="toWhat" value="Photo">
		<input type="hidden" name="db" value="media">
		<input type="hidden" name="table" value="photos">
		<legend>Subject:</legend><input type="text" class="w3-input" name="subject" value="{$row['subject']}" />
		<legend>Album:</legend><input type="text" class="w3-input" name="album" value="{$row['album']}" readonly />
		<legend>Location:</legend><input type="text" class="w3-input" name="geoLocation" value="{$row['geoLocation']}" />
		<legend>Brainbox user:</legend>$optionListUsers
		<legend>Share with who?</legend>$optionListGroups
		<legend>Time created:</legend><input type="text" class="w3-input" name="timeCreated" value="$timeCreated" readonly />
	</form>

	<form id=deletePhot$i action="/dbProcess.php" method="POST">
		<input type="hidden" name="id" value="{$row['id']}">
		<input type="hidden" name="filePath" value="{$row['filePath']}">
		<input type="hidden" name="doWhat" value="delete">
		<input type="hidden" name="toWhat" value="Photo">
		<input type="hidden" name="db" value="media">
		<input type="hidden" name="table" value="photos">
	</form>
  </div>
</div>
OUTPUT2;
$i++; 
  } //end while 

} //end switch
if(isset($result)) mysqli_free_result($result);
unset($numOfRows,$row);

}//close this table query
###################################  BOOKS ################################ 
if($_SESSION['all'] == true || $_SESSION['tb'] == "books" ) {

	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['t']) $tQ = "MATCH (`bookAuthor`,`bookTitle`,`comment`) AGAINST (\"{$_SESSION['t']}\") ";
	if($_SESSION['i']) $iQ   = "`genre` LIKE '%{$_SESSION['tg']}%'";
	if($_SESSION['tg']) $tgQ = $_SESSION['tg'];
	if($_SESSION['d']) $dQ = $_SESSION['d'];
	if($tQ && ($iQ || $tgQ || $dQ)) $tQ = $tQ . ' AND ';
	if($iQ && ($tgQ || $dQ)) 	$iQ = $iQ . ' AND ';
	if($tgQ && $dQ) 	  	$tgQ = $tgQ . ' AND ';
	if( ($idQ|| $tQ || $iQ || $tgQ || $dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql12 = "SELECT * FROM `media`.`books` WHERE $tQ $iQ $tgQ $dQ $groups {$_SESSION['specialConditions']}";
	$result = mysqli_query($connection, $sql12);

$numOfRows = mysqli_affected_rows($connection);
switch($numOfRows) {
case -1:
	$output3 .= '<tr><td colspan="3">Could not get books data</td></tr>';
	break;
case 0:
	$output3 .= '<tr><td colspan="3">No books found.</td></tr>';
	break;

default:
while ($row = mysqli_fetch_assoc($result)) {

$timeCreated = getDateForDisplay($row['timeCreated']);
if(!empty($row['url'])) $url = $row['url'];
if(!empty($row['filePath'])) $url = $row['filePath'];
	$optionListGroups = modalGroupSelectList($row['group'],$row['serverUser'],"");
$optionListUsers = modalServerUserSelectList($row['serverUser'],"");

$output1 .= <<<OUTPUT
<tr>
	<td>
	   {$row['bookAuthor']} {$row['bookTitle']} 
	   <br> 
	   {$row['genre']} 
	   <br>
	   <span class="resultListType">Book</span>
	</td>
	<td>
	  <a href="$url" target="_blank" class="w3-btn w3-round-large colour4 textcolour5"><i class="fa fa-check"></i></a>
	</td>
	<td>
	  <button class="w3-btn w3-round-large colour3" onclick="toggleModal($i)">...</button>
	</td>	
</tr>
OUTPUT;

$output2 .= <<<OUTPUT2
<div id="$i" class="search-list-modal-container">
  <div class="search-list-modal-content">
	
		<button form="editBook$i" onclick="return confirm('WARNING - do you really want to change the database??');" 
		class='w3-btn w3-round-large colour4 textcolour5'>Change</button>
		<button form="deleteBook$i" onclick="return confirm('WARNING - do you really want to delete the book ??');" 
		class="w3-btn w3-round-large colour7 textcolour5">Delete</button>
		<span onclick="toggleModal($i)" class="w3-right modalBtn">&times;</span>
	

	<form id=editBook$i action="/dbProcess.php" method="POST" >
	<input type="hidden" name="id" value="{$row['id']}">
	<input type="hidden" name="doWhat" value="update">
	<input type="hidden" name="toWhat" value="Book">
	<input type="hidden" name="db" value="media">
	<input type="hidden" name="table" value="books">
	<legend>serverUser:</legend><input type="text" class="w3-input" name="bookAuthor" value="{$row['bookAuthor']}" /> 
	<legend>Title:</legend><input type="text" class="w3-input" name="bookTitle" value="{$row['bookTitle']}" /> 
	<legend>Comment:</legend><pre><input type="text" class="w3-input" name="comment" value="{$row['comment']}" /></pre> 
	<legend>Genre:</legend><input type="text" class="w3-input" name="genre" value="{$row['genre']}" /> 
	<legend>Brainbox user:</legend>$optionListUsers
	<legend>Share with who?</legend>$optionListGroups
	<legend>Time created:</legend>$timeCreated 
	</form>

	<form id=deleteBook$i action="/dbProcess.php" method="POST">
	<input type="hidden" name="id" value="{$row['id']}">
	<input type="hidden" name="filePath" value="{$row['filePath']}">
	<input type="hidden" name="doWhat" value="delete">
	<input type="hidden" name="toWhat" value="Book"/>
	<input type="hidden" name="db" value="media">
	<input type="hidden" name="table" value="books">
	</form>
  </div>
</div>
OUTPUT2;
$i++; 
 } //end while
} //end switch
if(isset($result)) mysqli_free_result($result);
unset($numOfRows,$row);

}
########################################### radio ###################################
if($_SESSION['all'] == true || $_SESSION['tb'] == "radioStations" ) {

	if($_SESSION['id']) $idQ = " `id` = '{$_SESSION['id']}'";
	if($_SESSION['t'] ) $tQ  = " MATCH(`description`) AGAINST (\"{$_SESSION['t']}\") OR `description` LIKE '%{$_SESSION['t']}%'";
	if($_SESSION['i'])  $iQ  = " MATCH(`genre`) AGAINST (\"{$_SESSION['i']}\") OR `genre` = '{$_SESSION['i']}'";
	if($tQ && ($iQ || $groups)) 	$tQ = $tQ . ' AND ';
	if($iQ && $groups) 		$iQ = $iQ . ' AND ';

	$sql3 = "SELECT * FROM `media`.`radioStations` WHERE $idQ $tQ $iQ $groups ";
	$result = mysqli_query($connection, $sql3);
	$numOfRows = mysqli_affected_rows($connection);

	switch($numOfRows) {
	case -1:
		$output3 .= '<tr><td colspan="3">Could not get radio station data.</td></tr>';
		break;
	case 0:
		$output3 .= '<tr><td colspan="3">No radio stations found.</td></tr>';
		break;

	default:

	while ($row = mysqli_fetch_assoc($result)) {

	$output1 .= <<<OUTPUT
	<tr>
	<td>
	  {$row['description']}: Genre:{$row['genre']} <br>
	  <span class="resultListType">Radio</span>
	</td>
	<td>
	    <a class="w3-btn w3-round-large w3-pink" href="/displayRadio.php?stationUrl={$row['url']}&stationId={$row['description']}" target="_blank"><i class="fa fa-play" ></i></a>
	</td>
	<td>
	   <button class="w3-btn w3-round-large colour3" onclick="toggleModal($i)" >...</button>
	</td>
	</tr>\n
OUTPUT;

	$output2 .= <<<OUTPUT2
	<div id="$i" class="search-list-modal-container">
	<div class="search-list-modal-content">
		
			<button form="radioEdit" onclick="return confirm('WARNING - do you really want to edit the record??');" 
			class="w3-btn w3-round-large colour4 textcolour5"><i class="fas fa-database" ></i></button>
			<button form="radioDelete" onclick="return confirm('WARNING - do you really want to delete the record??');" 
			class="w3-btn w3-round-large  colour7 textcolour5"><i class="fa fa-trash" ></i></button>
			<span onclick="toggleModal($i)" class="w3-right modalBtn">&times;</span>
		
			<form id="radioEdit" action="/dbProcess.php" method="POST">
			<input type="hidden" name="id" value="{$row['id']}">
			<input type="hidden" name="doWhat" value="update">
			<input type="hidden" name="toWhat" value="Radio station">
			<input type="hidden" name="db" value="media">
			<input type="hidden" name="table" value="radioStations">
			 <legend>Description:</legend><input type="text" class="w3-input" name="description" value="{$row['description']}" /></div> 
			 <legend>Genre:</legend><input type="text" class="w3-input" name="genre" value="{$row['genre']}" /></div> 
			</form>

			<form id="radioDelete" action="/dbProcess.php" method="POST">
			<input type="hidden" name="id" value="{$row['id']}">
			<input type="hidden" name="doWhat" value="delete">
			<input type="hidden" name="toWhat" value="Radio station">
			<input type="hidden" name="db" value="media">
			<input type="hidden" name="table" value="radioStations">
			</form>
	  </div>
	</div>\n
OUTPUT2;
	$i++;
  } //end while 
} //end switch

if($result) mysqli_free_result($result);
unset($numOfRows,$row);

}//close this table query

####################################################################################
#get inventory results
#####################################################################################
if($_SESSION['all'] == true || $_SESSION['tb'] == "inventory" ) {
	$db = "data";
	$sql = "";
	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['t'] ) $tQ  = "MATCH(`description`) AGAINST (\"{$_SESSION['t']}\") ";
	if($_SESSION['i']) $iQ   = $_SESSION['i'];
	if($_SESSION['v']) $vQ   = " (ABS(`cost`) {$_SESSION['v']} OR ABS(`value`) {$_SESSION['v']})";
	if($_SESSION['d']) $dQ   = $_SESSION['d']; 
	if($tQ && ($iQ || $vQ || $dQ)) 	$tQ = $tQ . ' AND ';
	if($iQ && ($vQ || $dQ)) 	$iQ = $iQ . ' AND ';
	if($vQ && $dQ)			$vQ = $vQ . ' AND ';
	if( ($idQ||$tQ || $iQ || $vQ || $dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql = "SELECT * FROM `$db`.`{$_SESSION['tb']}` WHERE $idQ $tQ $iQ $vQ $dQ $groups {$_SESSION['specialConditions']}";
	$result = mysqli_query($connection, $sql);
	$numOfRows = mysqli_affected_rows($connection);

	switch($numOfRows) {
	case -1:
		$output3 .= "<tr><td colspan=\"3\">Could not get {$_SESSION['tb']} data</td></tr>";
		break;
	case 0:
		$output3 .= "<tr><td colspan=\"3\">No {$_SESSION['tb']} items found.</td></tr>";
		break;

	default:
	while ($row = mysqli_fetch_assoc($result)) {

		//format dates for display
		$row['dateAcquired'] = getDateForModal($row['dateAcquired']);
		($row['dateDisposed']=='0000-00-00 00:00:00') ? 
			$row['dateDisposed'] = "":
			$row['dateDisposed'] = getDateForModal($row['dateDisposed']); 
		($row['warrantyExpiry']=='0000-00-00 00:00:00') ? 
			$row['warrantyExpiry'] = "":
			$row['warrantyExpiry'] = getDateForModal($row['warrantyExpiry']); 
		$invTypesList = getOptionList($_SESSION['inventoryTypes'], $row['type'],true); //no select tags
		$invTypesList = "<select name=\"type\" class=\"w3-select\">" . $invTypesList . "</select>";

		$output1 .= <<<OUTPUT
		<tr>
			<td>
			    {$row['description']} 
			    <br/><span class="resultListType">Inventory ({$row['type']})</span>
			</td>
			<td></td>
			<td>
			    <button class="w3-btn w3-round-large colour3" onclick="toggleModal($i)" >...</button>
			</td>
		</tr>
OUTPUT;

		//bring in std modal select lists etc
		include __DIR__ . "/inc/searchListModalOutput.php"; 

		// NB INVENTORY HAS NO SERVERUSER NOR GROUP COLS YET, PROB WILL ADD
		$output2 .= <<<OUTPUT2
		<div id="$i" class="search-list-modal-container">
			<div class="search-list-modal-content">
			<!-- THIS IS A GOOD EXAMPLE OF A MODAL -->
			<button class="searchListEditBtn" form="editInv$i"   >Change details</button>
			<button class="searchListDeleteBtn" form="deleteInv$i" >Delete</button>
			<button class="w3-btn w3-round-large colour3 textcolour5" form="cfInv$i" >Purchase details</button>
			$modalCloseBtn	

			<form id="editInv$i" action="/dbProcess.php" method="POST" >
			<input type="hidden" name="id" value="{$row['id']}">
			<input type="hidden" name="doWhat" value="update">
			<input type="hidden" name="toWhat" value="Inventory">
			<input type="hidden" name="db" value="data">
			<input type="hidden" name="table" value="inventory">

			<legend>Description:</legend>
				<input type="text" class="w3-input" name="description" value="{$row['description']}" />
			<legend>Inventory category:</legend>
				$invTypesList
			 
			<legend>Model:</legend>
				<input type="text" class="w3-input" name="model" value="{$row['model']}" />
			
			<legend>Digital ID:</legend>
				<input type="text" class="w3-input" name="digitalID" value="{$row['digitalID']}" />
			
			<legend>Cost:</legend>
				<input type="text" class="w3-input" name="cost" value="{$row['cost']}" />
			
			<legend>Value:</legend>
				<input type="text" class="w3-input" name="value" value="{$row['value']}" />
			
			<legend>Date acquired:</legend>
				<input type="date" class="w3-input" name="dateAcquired" value="{$row['dateAcquired']}" />
			 
			<legend>Date disposed:</legend>
				<input type="date" class="w3-input" name="dateDisposed" value="{$row['dateDisposed']}" />
			 
			<legend>Warranty/guarantee expiry:</legend>
				<input type="date" class="w3-input" name="warrantyExpiry" value="{$row['warrantyExpiry']}" />
			
			<legend>Invoice:</legend>
				<input type="text" class="w3-input" name="docPath" value="{$row['docPath']}" maxlength="500"/>
				<a href="{$row['docPath']}" target="_blank">View document</a>
			
			<legend>Seller's website:</legend>
				<input type="text" class="w3-input" name="vendorLink" value="{$row['vendorLink']}" />
				<a href="{$row['vendorLink']}" target="_blank">Link</a>
			
			<legend>Manual:</legend>
				<input type="text" class="w3-input" name="manualLink" value="{$row['manualLink']}" />
				<a href="{$row['manualLink']}" target="_blank">Link</a>
			
			<legend>Brainbox user:</legend>
				$optionListUsers
			
			<legend>Share with who?</legend>
				$optionListGroups
			
			<legend>Photograph link:</legend>
				<input type="text" class="w3-input" name="imagePath" value="{$row['imagePath']}" />
				<image src="{$row['imagePath']}" height=150 />
			
			</form>

			<form id="deleteInv$i" action="/dbProcess.php" method="POST">
			<input type="hidden" name="id" value="{$row['id']}">
			<input type="hidden" name="doWhat" value="delete">
			<input type="hidden" name="toWhat" value="Inventory">
			<input type="hidden" name="db" value="data">
			<input type="hidden" name="table" value="inventory">
			</form>

			<form id="cfInv$i" action="/searchList.php" method="GET">
			<input type="hidden" name="id" value="{$row['cashflowID']}">
			<input type="hidden" name="db" value="data">
			<input type="hidden" name="table" value="cashflow">
			</form>
		  </div>
		</div>
OUTPUT2;
		$i++; 
	  } //end while 
	} //end switch

	if(isset($result)) mysqli_free_result($result);
	unset($numOfRows,$row);

}//close this table query

########################################################################################
#telephone call data output
########################################################################################
if($_SESSION['all'] == true || $_SESSION['tb'] == "telephoneCalls" ) {

	$db = "data";
	$sql = "";
	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['p'] ) $pQ  = $_SESSION['p']['query'];
	if($_SESSION['v'] ) $vQ  = $_SESSION['v'];
	if($_SESSION['d']) $dQ   = $_SESSION['d'];
	if($pQ && ($vQ || $dQ)) 	$pQ = $pQ . ' AND ';
	if($vQ && $dQ)			$vQ = $vQ . ' AND ';
	if(($idQ|| $pQ || $vQ || $dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql = " SELECT TIME(`startDTG`) AS `time`, DATE(`startDTG`) AS `date`, `provider`,`accountNum`,`callType`, `fromNumber`, `fromName`, 
		`answeredBy`, `toNumber`, `toName`, `duration_Sec`, `cost`, `hasRecording`, `tag1`,`tag2`, `serverUser`,`group`
		FROM `$db`.`{$_SESSION['tb']}` WHERE $idQ $pQ $vQ $dQ $groups ORDER BY `startDTG` DESC";
	$result = mysqli_query($connection, $sql);
	$numOfRows = mysqli_affected_rows($connection);
	if($debug):
		echo $sql . '<br>';
		echo mysqli_error($connection);
	endif;
	switch($numOfRows) {
		case -1:
			$output3 .= '<tr><td colspan="3">Could not get telephone call data</td></tr>';
			break;
		case 0:
			$output3 .= '<tr><td colspan="3">No telephone call items found.</td></tr>';
			break;

		default:
		//get the results into an array first
		while($a = mysqli_fetch_assoc($result)) 
		{
		   $rows[] = $a;
		}

		$costSum = array_sum(array_column($rows, 'cost')); // in £
		$numInArray = count($rows);
		$costAvg = round( $costSum/$numInArray, 2); //£ and p
		$durationSum = array_sum(array_column($rows, 'duration_Sec')); //in seconds 
		$durationSum = $durationSum /60; //in minutes
		$sumHours = round($durationSum/60);
		$sumMins = $durationSum % 60; 
		$durationAvg = round($durationSum/$numInArray);


		//write the SUMMARY results 
		$output1 .= <<<OUTPUT
		<tr>
			<td>
			    <br/>
			    Total cost: £ $costSum 
			    <br/>
			    Average cost: £ $costAvg
			    <span class="resultListType">Telephone call summary</span>
			</td>
			<td>
			    Number of calls: $numInArray
			    <br/>
			    Total duration: $sumHours hours: $sumMins min
			    <br/>
			    Average duration: $durationAvg minutes
			</td>
			<td></td>
		</tr>
OUTPUT;

		//loop thro array and print html
		foreach($rows as $row ) {
			$time = getTime($row['time']);
			$date = getDateForDisplay($row['date']);
			$firstColLine1 = "$time $date";
			$firstColLine2 = "";
			$firstColResultType = "Telephone calls"; 
			$secondColLine1 = "From: {$row['fromNumber']}";
			$secondColLine2 = "To: {$row['toNumber']}";

			include __DIR__ . "/inc/searchListRowOutput.php";

			$min = floor($row['duration_Sec'] / 60);
			$sec = $row['duration_Sec'] % 60;

			include __DIR__ . "/inc/searchListModalOutput.php";
			//print the modal
			$output2 .= <<<OUTPUT2
			<div id="$i" class="search-list-modal-container">
			  <div class="search-list-modal-content">
				$modalCloseBtn

				<legend>Provider</legend>{$row['provider']}
				<legend>Telephone number</legend>{$row['accountNum']}
				<legend>Tag 1&2:</legend>$tagList 
				<legend>Which way?</legend>{$row['callType']}
				<legend>Who answered?</legend>{$row['answeredBy']}
				<legend>Duration:</legend>$min min: $sec sec
				<legend>Cost:</legend>£ {$row['cost']} 
				<legend>Recorded?</legend>{$row['hasRecording']}
				<legend>Listen to recording:</legend>
					<a href="https://bookmarks.yay.com/account/voip/mailbox-messages/" target="_blank">Link</a>
				<legend>Brainbox user:</legend>$optionListUsers
				<legend>Share with whom?</legend>$optionListGroups
			  </div>
			</div>
OUTPUT2;
			$i++; 
		} //end foreach
	} //end switch

	if(isset($result)) 
		mysqli_free_result($result);
	unset($numOfRows,$row);

}//close this table query

####################################################################################
#get search CASHFLOW results
###################################################################################
if($_SESSION['all'] == true || $_SESSION['tb'] == "cashflow" ) :

	$db = "data";
	if($_SESSION['id']) 	$idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['t'] ) 	$tQ  = "MATCH (`description`,`comment`) AGAINST (\"{$_SESSION['t']}\")";
	if($_SESSION['i']) 	$iQ  = $_SESSION['i'];
	if($_SESSION['tg'] ) 	$tgQ = $_SESSION['tg'];
	if($_SESSION['v'] ) 	$vQ  = "ABS(`value`) {$_SESSION['v']}";
	if($_SESSION['d']) 	$dQ  = $_SESSION['d'];
	if($tQ && ($iQ || $tgQ || $vQ || $dQ)) 	$tQ = $tQ . ' AND ';
	if($iQ && ($tgQ || $vQ || $dQ)) 	$iQ = $iQ . ' AND ';
	if($tgQ && ($vQ || $dQ)) 		$tgQ = $tgQ . ' AND ';
	if($vQ && $dQ)				$vQ = $vQ . ' AND ';
	if(($idQ||$tQ || $iQ || $tgQ || $vQ || $dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql = "SELECT * FROM `$db`.`{$_SESSION['tb']}` WHERE $idQ $tQ $vQ $tgQ $iQ $dQ $groups ORDER BY `startDTG` DESC {$_SESSION['limit']} ";
	$result = mysqli_query($connection, $sql);
	$numOfRows = mysqli_affected_rows($connection);
	if($debug)
		echo $sql . '<br>';

	switch($numOfRows) :
		case -1:
			$output3 .= '<tr><td colspan="3">Could not get cashflow data</td></tr>';
			break;
		case 0:
			$output3 .= '<tr><td colspan="3">No cashflow transactions found.</td></tr>';
			break;

		default:
		//get the results into an array first
		$rows=[];
		while($a = mysqli_fetch_assoc($result)) {
		   $rows[] = $a;
		}

		$valueSum = array_sum(array_column($rows, 'value')); // in £
		$numInArray = count($rows);
		$valueAvg = round( $valueSum/$numInArray, 2); //£ and p

		//write the summary results 
		$output1 .= <<<OUTPUT
		<tr>
		<td>
		    <span class="resultListType">Money transactions summary</span>
		    <br/>
		    Total cost: £ $valueSum 
		</td>
		<td>
		    Number of transactions: $numInArray
		    <br/>
		    Average cost: £ $valueAvg
		</td>
		<td><a href="/cashflowList.php" class="w3-btn colour2 textcolour5">Search form</a></td>
		</tr>
OUTPUT;


		//loop thro array and print html
		foreach($rows as $row ):
			$firstColLine1 = $row['startDTG'];
			$firstColLine2 = "";
			$firstColResultType = $_SESSION['tb'];
			$secondColLine1 = $row['description'].'<br>';
			$secondColLine2 = "£{$row['value']}";
			include __DIR__ . "/inc/searchListRowOutput.php"; 

			//print the modal
			include __DIR__ . "/inc/searchListModalOutput.php"; 

			$output2 .= <<<OUTPUT2
			<div id="$i" class="search-list-modal-container">
			<div class="search-list-modal-content">
			<!-- UI buttons here at the top in a line-->
			<button  form="cfEdit$i" class='searchListEditBtn'>Change db</button>
			<button form="cfInv$i" onclick="return confirm('Add the item to your inventory??');" 
				class="w3-btn w3-round-large colour3 textcolour5">Add to inventory</button>
			<button form="" onclick="alert('this is not yet functional');return false;" 
				class="w3-btn w3-round-large colour2 textcolour5">Add to budget</button>
			<button form="" onclick="alert('this is not yet functional');return false;" 
				class="w3-btn w3-round-large colour7 textcolour5">Add to reminders</button>
			<button form="" onclick="alert('this is not yet functional');return false;" 
				class="w3-btn w3-round-large colour1 textcolour5">Auto label</button>
			$modalCloseBtn 

					<form id="cfEdit$i" action="/dbProcess.php" method="POST" >
					<input type="hidden" name="id" value="$id">
					<input type="hidden" name="doWhat" value="update">
					<input type="hidden" name="toWhat" value="{$_SESSION['tb']}">
					<input type="hidden" name="db" value="$db">
					<input type="hidden" name="table" value="{$_SESSION['tb']}">
					
					<legend>Description:</legend>
						<input type="text" class="w3-input" name="description" value="$description" />			
					
					<legend>Value:</legend>
						<input type="text" class="w3-input" value="$value" readonly />
					
					<legend>Comment:</legend>
						<input type="text" class="w3-input" name="comment" value="$comment" />
					
					<legend>Transaction date:</legend>
						$startDTG
					
					<legend>Labels:</legend>
						$tagList
					
					<legend>Transaction type:</legend>
						$transType
					 
			<!-- EXPERIMENTAL FIELDS  -->
					
					<legend>Link to website:</legend>
					<input type="text" class="w3-input" placeholder="to be completed" />
					 					
					<legend>Link to document:</legend>
					<input type="text" class="w3-input" placeholder="to be completed" />
					 
					<legend>Person mentioned:</legend>
					<input type="text" class="w3-input" placeholder="to be completed" />
					 
			<!-- / -->
					<legend>Account:</legend>
					<input type="text" class="w3-input" value="$accountName" readonly />
						
					<legend>Balance after transaction:</legend>			
					<input type="text" class="w3-input" value="£$balance" readonly />
					
					</form>

					<form id="cfInv$i" action="/inventoryAddnew.php" method="GET">
					<input type="hidden" name="acquired" value="$startDTG" />
					<input type="hidden" name="cost" value="$value" />
					<input type="hidden" name="cashflowID" value="$id" />
					<input type="hidden" name="description" value="$description $comment" />
					</form>

					<form id="cfBudget$i" action="/#" method="GET">
					<input type="hidden" name="cashflowID" value="$id" />
					<input type="hidden" name="description" value="$description $comment" />
					</form>

				</div> <!-- end modal content -->
			</div><!-- end modal container -->

OUTPUT2;
			$i++; 
		endforeach; //end foreach
	endswitch; //end switch

	if(isset($result)) mysqli_free_result($result);
	unset($numOfRows,$row);

endif;//close this table query

####################################################################################
#get GROCERIES results
if($_SESSION['all'] == true || $_SESSION['tb'] == "groceries" ):

	$db = "data";
	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['t'] ) $tQ  = "MATCH(`item`) AGAINST (\"{$_SESSION['t']}\")";
	if($_SESSION['v'] ) $vQ  = $_SESSION['v'];
	if($_SESSION['d']) $dQ   = $_SESSION['d'];
	if($tQ && ($vQ || $dQ)) $tQ = $tQ . ' AND ';
	if($vQ && $dQ)		$vQ = $vQ . ' AND ';
	if(($idQ||$tQ || $vQ || $dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql = "SELECT * FROM `$db`.`{$_SESSION['tb']}` WHERE $idQ $tQ $vQ $dQ $groups ORDER BY `startDTG` DESC"; 
	$result = mysqli_query($connection, $sql);
	$numOfRows = mysqli_affected_rows($connection);
	if($debug)
		echo $sql . '<br>';

	switch($numOfRows):
		case -1:
			$output3 .= '<tr><td colspan="3">Could not get groceries data</td></tr>';
			break;
		case 0:
			$output3 .= '<tr><td colspan="3">No grocery transactions found.</td></tr>';
			break;

		default:
		while ($row = mysqli_fetch_assoc($result)) :

			$weight = $row['weight']/1000;
			$volume = $row['volume']/1000;
			if($row['quantity'] > 0) $perItem = $row['cost']/$row['quantity'];
			$firstColLine1 = "{$row['item']} <br>";
			$firstColLine2 = $row['startDTG'];
			$firstColResultType = $_SESSION['tb'];

			$secondColLine1 = "£{$row['cost']} £/item: $perItem";
			$secondColLine2 = "<br>Qty:{$row['quantity']} l:$volume kg:$weight";

			include __DIR__ . "/inc/searchListRowOutput.php"; 

			include __DIR__ . "/inc/searchListModalOutput.php"; 


		$output2 .= <<<OUTPUT2
		<div id="$i" class="search-list-modal-container">
		  <div class="search-list-modal-content">
			<!-- UI buttons here at the top in a line-->
			<button form="editGroc$i"  class='searchListEditBtn'>Change db</button>
			$modalCloseBtn 
			
			<form id=editGroc$i action="/dbProcess.php" method="POST" >
			<input type="hidden" name="id" value="{$row['id']}">
			<input type="hidden" name="doWhat" value="update">
			<input type="hidden" name="toWhat" value="{$_SESSION['tb']}">
			<input type="hidden" name="db" value="$db">
			<input type="hidden" name="table" value="{$_SESSION['tb']}">
			<legend>Description:</legend>
				<input type="text" class="w3-input" name="item" value="{$row['item']}" />
			<legend>Value:</legend>
				{$row['cost']}
			<legend>Transaction date:</legend>
				{$row['startDTG']} 
			</form>
		  </div>
		</div>
OUTPUT2;
 			$i++; 
		  endwhile; //end while 
	endswitch; //end switch

	if(isset($result)) mysqli_free_result($result);
	unset($numOfRows,$row);

endif;//close this table query

/*########################################################################################
//electricty data output
if($_SESSION['all'] == true || $_SESSION['tb'] == "electricity" ) {

	//nb I have omitted id, can't see an application at present
	if($_SESSION['t'] ) $tQ = " `seller` LIKE '%{$_SESSION['t']}%' ";
	if($_SESSION['v'] ) $vQ = " `quantity` {$_SESSION['v']}";
	if($_SESSION['d']) $dQ = $_SESSION['d'];
	if($tQ && ($vQ || $dQ)) $tQ = $tQ . ' AND ';
	if(($vQ && $dQ)) 	$vQ = $vQ . ' AND ';
	if(($idQ||$tQ || $vQ || $dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql19 = "SELECT * from `data`.`electricity` WHERE $tQ $vQ $dQ $groups ORDER BY `startDTG` ASC";
	$result = mysqli_query($connection, $sql19);
	$numOfRows = mysqli_affected_rows($connection);

switch($numOfRows) {
case -1:
	$output3 .= '<tr><td colspan="3">Could not get electricity data</td></tr>';
	break;
case 0:
	$output3 .= '<tr><td colspan="3">No electricty data matched your query.</td></tr>';
	break;

default:
//get the results into an array first
while($a = mysqli_fetch_assoc($result)) 
{
   $rows[] = $a;
}

$y = count($rows)-1;
$totalkWh = $rows[$y]['quantity'] - $rows[0]['quantity']; // last cum total less the first cum total (in kwh)
$date1 = new DateTime($rows[0]['startDTG']);
$date2 = new DateTime($rows[$y]['startDTG']);
$interval = $date1->diff($date2);
$numOfDays = $interval->days;
$avgkWhPerDay = 0;
if($numOfDays > 0) $avgkWhPerDay = $totalkWh / $numOfDays;
$avgkWhPerDay = number_format($avgkWhPerDay,2);
$annualised = $avgkWhPerDay * 365;
	$optionListGroups = modalGroupSelectList($row['group'],$row['serverUser'],"");
$optionListUsers = modalServerUserSelectList($row['serverUser'],"");

//write the summary results 
$output1 .= <<<OUTPUT
<tr>
<td>
	<span class="resultListType">Electricity usage summary</span>
	<br/>
	Total usage in the period: $totalkWh kWh
	<br/>
	Average daily usage: $avgkWhPerDay kWh
</td>
<td>
	Number of days in the period: $numOfDays
	<br/>
	Annualised usage: $annualised kWh
</td>
<td></td>
</tr>
OUTPUT;

//write the individual readings, loop thro array and print html
$y=0;
foreach($rows as $row ) {

	$x=$y-1;

	$time = getTime($row['startDTG']);
	$date = getDateForDisplay($row['startDTG']);
	if($y > 0) { 
		$samplekWh = $rows[$y]['quantity'] - $rows[$x]['quantity']; // last cum total less the first cum total (in kwh)
		$date1 = new DateTime($rows[$x]['startDTG']);
		$date2 = new DateTime($rows[$y]['startDTG']);
		$interval = $date1->diff($date2);
		$numOfDays = $interval->days;
		$avgkWhPerDay = $samplekWh / $numOfDays;
		$avgkWhPerDay =	number_format($avgkWhPerDay,2);
		//$startDate = getDateForDisplay($row[$x]['startDTG']);
		//$endDate = getDateForDisplay($row[$y]['startDTG']);
	}
	if($y == 0) {
		$time = '';
		$date = '';
		$avgkWhPerDay = 'Can\'t calculate';

	}
	$time = getTime($rows[$y]['startDTG']);
	$date = getDateForDisplay($rows[$y]['startDTG']);

	$output1 .= <<<OUTPUT
	<tr>
	<td>
		$time $date
		<br/>
		<span class="resultListType">ELECTRIC</span>
	</td>
	<td>
		Reading: {$row['quantity']} 
		<br/>
		Daily usage since last reading: $avgkWhPerDay
	</td>
	<td>
	    <button class="w3-btn w3-round-large colour3" onclick="toggleModal($i)" >...</button>
	</td>
	</tr>
OUTPUT;
	$y++;

//print the modal
$output2 .= <<<OUTPUT2
<div id="$i" class="search-list-modal-container">
  <div class="search-list-modal-content">
<div><span onclick="toggleModal($i)" class="w3-right modalBtn">&times;</span></div>

<div class="search-list-modal" >
<div><legend>[row]</legend>{$row['']}</div>
<div><legend>[row]</legend>{$row['']}</div>
    </div>
  </div>
</div>
OUTPUT2;
$i++; 

  } //end foreach
} //end switch

if(isset($result)) mysqli_free_result($result);
unset($numOfRows,$row);

}//close this table query

########################################################################################
//HEATING OIL data output

if($_SESSION['all'] == true || $_SESSION['tb'] == "oil" ) {

	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['v'] ) $vQ  = " `quantity` {$_SESSION['v']}";
	if($_SESSION['d']) $dQ   = $_SESSION['d'];
	if($tQ && ($vQ || $dQ)) $tQ = $tQ . ' AND ';
	if(($vQ && $dQ)) 	$vQ = $vQ . ' AND ';
	if(($idQ||$tQ || $vQ || $dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql20 = "SELECT * FROM `data`.`heatingOil` WHERE $idQ $tQ $vQ $dQ $groups ORDER BY `startDTG`";
	$result = mysqli_query($connection, $sql20);
	$numOfRows = mysqli_affected_rows($connection);

switch($numOfRows) {
case -1:
	$output3 .= '<tr><td colspan="3">Could not get heating oil data</td></tr>';
	break;
case 0:
	$output3 .= '<tr><td colspan="3">No heating oil data matched your query.</td></tr>';
	break;

default:
//get the results into an array first
while($a = mysqli_fetch_assoc($result)) 
{
   $rows[] = $a;
}

$costSum = array_sum(array_column($rows, 'cost')); // in £
$numInArray = count($rows);
$costAvg = round( $costSum/$numInArray, 2); //£ and p

//write the summary results 
$output1 .= <<<OUTPUT
<tr>
	<td>
	    <span class="resultListType">Heating oil usage</span>
	    <br/>
	    Total cost: £ $costSum 
	    <br/>
	    Average cost: £ $costAvg
	</td>
	<td>
	    Number of litres: $numInArray
	    <br/>
	    Total kWh: $sumHours hours: $sumMins min
	    <br/>
	    Average daily litres: $durationAvg
	</td>
	<td></td>
</tr>
OUTPUT;

//loop thro array and print html
foreach($rows as $row ) {
$time = getTime($row['time']);
$date = getDateForDisplay($row['date']);
	$optionListGroups = modalGroupSelectList($row['group'],$row['serverUser'],"");
$optionListUsers = modalServerUserSelectList($row['serverUser'],"");

$output1 .= <<<OUTPUT
<tr>
<td>
    $time $date
    <br/><span class="resultListType">OIL</span>
</td>
<td>
    {$row['']}
</td>
<td>
    <button class="w3-btn w3-round-large colour3" onclick="toggleModal($i)" >...</button>
</td>
</tr>
OUTPUT;
$min = floor($row['duration_Sec'] / 60);
$sec = $row['duration_Sec'] % 60;

//print the modal
$output2 .= <<<OUTPUT2
<div id="$i" class="search-list-modal-container">
  <div class="search-list-modal-content">
	
		<span onclick="toggleModal($i)" class="w3-right modalBtn">&times;</span>
	

	<legend>[row]</legend>{$row['']}
	<legend>[row]</legend>{$row['']}
	DRAW A GRAPH??
  </div>
</div>
OUTPUT2;
$i++; 
  } //end foreach
} //end switch

if(isset($result)) mysqli_free_result($result);
unset($numOfRows,$row);

}//close this table query
*/
####################################################################################
#get plant db results
#####################################################################################
if($_SESSION['all'] == true || $_SESSION['tb'] == "plant" ) {

	$db = "garden";
	if($_SESSION['id']) $idQ = "`id` = '{$_SESSION['id']}'";
	if($_SESSION['t'] ) $tQ  = " MATCH(`plant`,`comment`) AGAINST (\"{$_SESSION['t']}\") ";
	if($_SESSION['v'])  $vQ  = " ABS(`price`) {$_SESSION['v']} ";
	if($_SESSION['d'])  $dQ  = $_SESSION['d'];
	if($tQ && ($vQ || $dQ)) $tQ = $tQ . ' AND ';
	if(($vQ && $dQ)) 	$vQ = $vQ . ' AND ';
	if(($idQ||$tQ || $vQ || $dQ) && $_SESSION['groupsQuery']) $groups = ' AND ' . $_SESSION['groupsQuery'];
	$sql = "SELECT * FROM `$db`.`{$_SESSION['tb']}` WHERE $idQ $tQ $vQ $dQ $groups {$_SESSION['specialConditions']}";
	$result = mysqli_query($connection, $sql);
	$numOfRows = mysqli_affected_rows($connection);
	if($debug)
		echo $sql . '<br>';

	switch($numOfRows) {
		case -1:
			$output3 .= '<tr><td colspan="3">Could not get plants data</td></tr>';
			break;
		case 0:
			$output3 .= '<tr><td colspan="3">No plants found.</td></tr>';
			break;

		default:
		while ($row = mysqli_fetch_assoc($result)) {

			$firstColLine1 = "{$row['plant']} ({$row['fullName']})";
			$firstColLine2 = "";
			$firstColResultType = $_SESSION['tb'];

			$secondColLine1 = "<img class=\"searchListImg\" src=\"{$row['imageUrl']}\" />";
			$secondColLine2 = "";

			include __DIR__ . "/inc/searchListRowOutput.php"; 

			include __DIR__ . "/inc/searchListModalOutput.php"; 

			$output2 .= <<<OUTPUT2
			<div id="$i" class="search-list-modal-container">
			  <div class="search-list-modal-content">
				
				<!-- UI buttons here at the top in a line-->
				<button form="editPlant$i"    class='searchListEditBtn'>Change db</button>
				<button form="deletePlant$i"  class='searchListDeleteBtn'>Delete</button>
				<button form="recordPlant$i"  class='searchListSendEmailBtn'>Full record</button>
				$modalCloseBtn 
				
				<form id=editPlant$i action="/dbProcess.php" method="POST" >
				<input type="hidden" name="id" value="{$row['id']}">
				<input type="hidden" name="doWhat" value="update">
				<input type="hidden" name="toWhat" value="{$_SESSION['tb']}">
				<input type="hidden" name="db" value="$db">
				<input type="hidden" name="table" value="{$_SESSION['tb']}">
					<legend>Plant:</legend>
						<input type="text" class="w3-input" name="plant" value="{$row['plant']}" />
					<legend>Full name:</legend>
						<input type="text" class="w3-input" name="fullName" value="{$row['fullName']}" />
					<legend>Price:</legend>
						<input type="text" class="w3-input" name="price" value="{$row['price']}" />
					<legend>Date purchased:</legend>
						<input type="date" class="w3-input" name="datePurchased" value="{$row['datePurchased']}" /> 
				</form>

				<form id=deletePlant$i action="/dbProcess.php" method="POST">
				<input type="hidden" name="id" value="{$row['id']}">
				<input type="hidden" name="doWhat" value="delete">
				<input type="hidden" name="toWhat" value="Plants">
				<input type="hidden" name="db" value="garden">
				<input type="hidden" name="table" value="plant">
				</form>

				<form id=recordPlant$i action="/plantRecord.php" method="GET">
				<input type="hidden" name="id" value="{$row['id']}">
				</form>
			  </div>
			</div>
OUTPUT2;
		$i++; 
		  } //end while 
	} //end switch

		if(isset($result)) mysqli_free_result($result);
		unset($numOfRows,$row);

}//close this table query

####################################################################################
# get nutrition db results
#####################################################################################
if($_SESSION['all'] == true || $_SESSION['tb'] == "nutrition" ):

	$db = "data";
	$sql = "SELECT * FROM `$db`.`{$_SESSION['tb']}` WHERE `Food-name` LIKE '%{$_SESSION['t']}%' ";
	$result = mysqli_query($connection, $sql);
	$numOfRows = mysqli_affected_rows($connection);
	if($debug)
		echo $sql . '<br>';

	switch($numOfRows) :
		case -1:
			$output3 .= '<tr><td colspan="3">Could not get nutrition data</td></tr>' . $sql22 ;
			break;
		case 0:
			$output3 .= '<tr><td colspan="3">No food to match your search was found.</td></tr>';
			break;

		default:
		while ($row = mysqli_fetch_assoc($result)) :
			//convert fat to Fat 
			$_SESSION['i'] = ucfirst($_SESSION['i']);
			$firstColLine1 =$row['Food-name'];
			$firstColLine2 = "";
			$firstColResultType = $_SESSION['tb'];
			$secondColLine1 = "{$row[$_SESSION['i']]} of {$_SESSION['i']} [food group]";
			$secondColLine2 ="";

			include __DIR__ . "/inc/searchListRowOutput.php";
			include __DIR__ . "/inc/searchListModalOutput.php";
			//write 57 rows to a modal!
			$modalString = "";
			foreach($row as $key => $val):
				$modalString .= "<legend>$key:</legend>$val"; 

			endforeach;
			$output2 .= <<<OUTPUT2
			<div id="$i" class="search-list-modal-container">
			     <div class="search-list-modal-content">

				$modalCloseBtn
		
				$modalString
			     </div>
			</div>\n
OUTPUT2;
			$i++; 
		  endwhile;  
	endswitch; 

	if(isset($result)&&$result) 
		mysqli_free_result($result);
	unset($numOfRows,$row);

endif;//close this table query

#######################################################################################
# print out of results starts here
#######################################################################################
result:

//get datalist of people in addressbook, for populating the modal
$peopleOptionList = getOptionList($_SESSION['people'],false,false);
$peopleList = "<datalist id='peopleList'>" . $peopleOptionList . "</datalist>";
//close db conn
mysqli_close($connection);

?>

<div > 
<table class="w3-table w3-border w3-striped">
<?= $topRow ?>
<?= $output1; ?>
<?= $output3; ?>
</table>
</div>

<?php
	//print modal html
	echo $output2;
?>


<!-- script for nicEdit editor, see CMS for use -->
<script src="/lib/nicEdit.js"></script>

<script>
  // listen for and act on clicks /lib/hs/pageFunctions.js 
  listenForClicks();

//this may break the js above  bkLib.onDomLoaded(function() { nicEditors.allTextAreas(); });

</script>


<?php  

if($debug && (isset($_SESSION['q'])||isset($_GET['id'])) ):

	echo '<strong>' .$query .'</strong><br/>';
	echo "id = {$_SESSION['id']}" .'<br/>'; 
	echo "all = {$_SESSION['all']}".'<br/>';
	echo "table = {$_SESSION['tb']}" .'<br/>';
	echo "text = {$_SESSION['t']}".'<br/>';
	echo "index = {$_SESSION['i']}" .'<br/>';
	echo "tag = {$_SESSION['tg']}".'<br/>';
	echo "value = {$_SESSION['v']}" .'<br/>';
	if(isset($_SESSION['p']['name'])):
		echo "person name= {$_SESSION['p']['name']}" .'<br/>';
	elseif(isset($_SESSION['p']['direction'])): 
		echo "comm direction = {$_SESSION['p']['direction']}" .'<br/>';
	else:
		echo "person = {$_SESSION['p']}" .'<br/>';
	endif;
	echo "date = {$_SESSION['d']}" .'<br/>';

endif;
if($_SESSION['p'])
	echo $peopleList;

include './footer.php'; 
?>
