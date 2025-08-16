<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

/*

		$db = "pwd";
		$tb = "userDefaults";

		foreach($_POST as $key => $value)  {
			$edit .= "`$key`='$value',";
		}
		$sql = "UPDATE `$db`.`$tb` SET $edit WHERE `serverUser`='{$_SESSION['serverUser']}' ";
		$result = mysqli_query($connection,$sql);

		if($result) {
			$message .= "<p>Default sharing was updated</p>";
			//add the new group to SESSION
			foreach($_POST as $key => $val):
				$_SESSION['userDefaults'][$key] = $val;
			endforeach;
		}

//show the UI
$docGroups 		= getOptionListWithID( $_SESSION['groupNames'], $_SESSION['userDefaults']['docGroupID'], false);
$mediaGroups 	= getOptionListWithID( $_SESSION['groupNames'], $_SESSION['userDefaults']['mediaGroupID'], false);
$dataGroups 	= getOptionListWithID( $_SESSION['groupNames'], $_SESSION['userDefaults']['dataGroupID'], false);
$emailGroups 	= getOptionListWithID( $_SESSION['groupNames'], $_SESSION['userDefaults']['emailGroupID'], false);
$calendarGroups = getOptionListWithID( $_SESSION['groupNames'], $_SESSION['userDefaults']['calendarGroupID'], false);
$contactsGroups = getOptionListWithID( $_SESSION['groupNames'], $_SESSION['userDefaults']['contactsGroupID'], false);
*/

?>
<section >
	<div class="titleHeader">
		<i class="fa fa-users fa-fw" ></i> Who do you automatically share with?
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a></span>
	</div>

	<main id="main" class="inputForm" >

		<input type="hidden" name="submit" value="yes" />

		<legend>documents with ...</legend>
		<select name="docGroup" class="w3-select"></select>

		<legend>media with ...</legend>
		<select name="mediaGroup" class="w3-select"></select>

		<legend>data with ...</legend>
		<select name="dataGroup" class="w3-select"></select>

		<legend>emails with ...</legend>
		<select name="emailGroup" class="w3-select"></select>

		<legend>addressbook with ...</legend>
		<select name="contactsGroup" class="w3-select"></select>

		<legend>my calendar with ...</legend>
		<select name="calendarGroup" class="w3-select"></select>

		<button class="inputBtn colour2 textcolour5 w3-xlarge" >&#10004;</button>

	</main>


<?php
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
</section>
