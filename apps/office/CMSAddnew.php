<?php
/*
	* user can come from searchList with 'name' and 'address' 
	* script to receive UI to add a file note, meeting note or letter
	* takes input var CMSType 
		name => personName
		address
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";


//write select lists
//people datalist
//$peopleOptionList = getOptionList($_SESSION['people'],false,false);
$peopleList =  ''; //"<datalist id='peopleList'>" . $peopleOptionList . "</datalist>";

//sharing groups
$groups = getOptionListWithID($_SESSION['groupNames'],$_SESSION['userDefaults']['docGroupID'], false);

//sharing group permissions
include $webUIRoot . $includePath . "permissionsArray"; //nb the file has no extension
$optionListPermissions = getOptionListSharingPermissions( $permissionsArray, "r-" );

if(isset($_REQUEST['name'])) {
	$name = urldecode($_REQUEST['name']);
	$addressee = "<input name=\"personName\" form=\"CMSform\" type=\"text\" value=\"$name\" class=\"w3-input\" readonly />";
} 
else {
	  $addressee = "<input name=\"personName\"  form=\"CMSform\" list=\"peopleList\" type=\"text\" placeholder=\"type a name to search ...\"  class=\"w3-input\" />";
}

if(isset($_REQUEST['address'])) {
	$address = urldecode($_REQUEST['address']);
	$addressToSendTo = $address;
} 
else {
	$addressToSendTo = "<input name=\"address\"  form=\"CMSform\" list=\"foundAddresses\" type=\"text\" onkeyup=\"getAddressData(this.value,'address');\" placeholder=\"type a name ...\"  class=\"w3-input\" />";
}

//handle user request for particular type
(isset($_REQUEST['CMSType'])) ?
	$CMStype = $_REQUEST['CMSType'] : //a single word, no gaps, fileNote etc
	$CMStype = "";

$CMSoptions = "";
$typesArr = ['Telephone note','Meeting note','Attendance note','Memo','Letter'];
foreach( $typesArr as $type ):
	($CMStype == $type) ?
		$selected = "selected":
		$selected = "";
	$CMSoptions .= "<option value=\"$type\" $selected >$type</option>";
endforeach;

//print the form
?>

<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-document"></i> Add a new CMS document
	</div>
	<div class="subTitleHeader" > 
		<a href="/documentsLanding.php" >Back to documents</a>
	</div>

	<div class="inputForm" >

		<div>
		    <button type="submit"  form="CMSform" class="inputBtn colour2 textcolour5" onclick="nicEditors.findEditor('area51').saveContent();">+</button>
		</div>

		<div> 
		    <legend>Subject:</legend>
		    <input name="subject"  form="CMSform" type="text" class="w3-input" maxlength="255" />
		</div>
	</div>

	<div class="w3-container colour6" >
		<textarea name="message"  form="CMSform" id="area51" style="width: 100%" rows="5" placeholder="... write your text here"></textarea>
	</div>

	<div class="inputForm " >
		<div>
			<legend>Letter or attendance note?</legend>	
			<select name="CMSType"  form="CMSform" class="w3-select" onchange="displayChoice(this,'meetingNote','telNote','letter');">
			<?= $CMSoptions ?>
			</select>   		
		</div>

		<!-- this section is hidden from view until revealed -->
		<div id="meetingNote" style="display:none"> 
			   <legend>Who to?</legend>
			   <input name="personName"  form="CMSform" list="peopleList" type="text" placeholder="type a name to search ..."  class="w3-input"/>
		</div>

		<div id="telNote" style="display:none"> 
			   <legend>Who to?</legend>
			   <input name="personName"  form="CMSform" list="peopleList" type="text" placeholder="type a name to search ..."  class="w3-input"/>
		</div>

		<div id="letter" style="display:none"> 

			   <legend>Who to?</legend>
				<?= $addressee ?> 

			   <legend>Which address?</legend>
				<?= $addressToSendTo ?>
			  
			  <legend>Greeting?</legend>
			  <input name="salutation"  form="CMSform" type="text" class="w3-input" placeholder="eg Dear Tom" maxlength="50"/>

			  <legend>Enclosures?</legend>
			  <input name="enc"  form="CMSform" type="text" class="w3-input" placeholder="optional list of enclosures" maxlength="500"/>

			   <legend>Copies?</legend>
			   <input name="cc"  form="CMSform" type="text" class="w3-input" placeholder="optional list of copied parties" maxlength="100"/>
		</div>

		<div>
			<legend>Add more detail? <span onclick="toggleViz('extras');"><i class="fa fa-plus-circle moreSmallBtn"></i></a></span></legend>
		</div>
		<div class="extras" style="display:none">

			<?= $tagList ?>

			 <legend>Tag 3:</legend> 
			 <input class="w3-input" type="text" name="tag3"  form="CMSform" placeholder="optional, ie family,holiday,Devon" />

			<legend>Share with?</legend>
			<select class="w3-select" name="group"  form="CMSform" >
				<?= $groups ?>
			</select>

			<legend>Can they change anything?</legend>
			<select name="groupPermissions" form="CMSform" class="w3-select">
			<?= $optionListPermissions ?>
			</select>
		</div>
	</div>

	<!-- the input form is here out of the way  -->
	<form id="CMSform" action="" method="POST" ></form>
	<div id="addressDatalist" ></div>
</section>

<!-- script for rte (nicEdit) -->
<script src="/lib/nicEdit.js">
bkLib.onDomLoaded(
  function() { 
     new nicEditor().panelInstance('area51');
}
);
</script>

<script src="/lib/hs/homeServer.js"></script>

<script>

function displayChoice(obj,id1,id2,id3) {
	txt = obj.options[obj.selectedIndex].value;
	document.getElementById(id1).style.display = 'none';
	document.getElementById(id2).style.display = 'none';
	document.getElementById(id3).style.display = 'none';
	
	if ( txt.match(id1) ) {
	document.getElementById(id1).style.display = 'block';
	}
	if ( txt.match(id2) ) {
	document.getElementById(id2).style.display = 'block';
	}
	if ( txt.match(id3) ) {
	document.getElementById(id3).style.display = 'block';
	}
}

function getAddressData(str1,str2) {
	if (str1 == "") {
		document.getElementById("addressDatalist").innerHTML = "";
		return;
	} 
	else {
		xmlhttp = new XMLHttpRequest();
		xmlhttp.onreadystatechange = function() {
			if (this.readyState == 4 && this.status == 200) {
				 document.getElementById("addressDatalist").innerHTML = this.responseText;
			}
		};
		xmlhttp.open("GET","/getAddressDetail.php?detail="+str2+"&name="+str1,true);
		xmlhttp.send();
	}
}
</script>

<?php
//	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
