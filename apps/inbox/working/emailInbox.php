<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

if ( !$connection = connectToDb() ):
	printf("Connect failed: %s\n", mysqli_connect_error());
	exit;
endif;

$db = "mailserver";
$tb = "emails";
$report = ""; //tell the user something

/*
	IF THE USER HAS SUBMITTED EDIT OR DELETE INSTRUCTION, HANDLE IT
*/
if( $_SERVER['REQUEST_METHOD'] == 'POST' ):

	switch($_POST['doWhat']):
		case "update":
			$list = "";
			foreach($_POST as $key =>$value):
				if($key == 'id') continue;
				if($key == 'doWhat') continue;
				$list .= "`$key`='$value',";
			endforeach;
			$list = substr($list, 0, -1); //remove last ,
			$sql = " UPDATE `$db`.`$tb` SET $list WHERE `id`='{$_POST['id']}' ";
			$result = mysqli_query($connection, $sql);
			if($result) {
				$report = "<p>Email updated. $sql</p>";
				$again = "<p><a href=\"/emailInbox.php\" class=\"w3-btn w3-round-large colour2  textcolour5\" >Again?</a></p>";
			}
			if(!$result) $report = "<p>". mysqli_error($connection) . "</p>";
		break;

		case "delete":
			$sql = " DELETE FROM `$db`.`$tb` WHERE `id` = '{$_POST['id']}' ";
			$result = mysqli_query($connection, $sql);
			if($result):
				$report = "<p>Email deleted.</p>";
			else:
				$report = "<p>". mysqli_error($connection) . "</p>";
			endif;
		break;

		case "emailRead":
			//process email status from not read to read ########################
			$sql = " UPDATE `$db`.`$tb` SET `readFlag` = 'yes' WHERE `id` = '{$_POST['id']}' ";
			$result = mysqli_query($connection, $sql);
			if($result):
				$report = "<p>Email flagged as read.</p>";
			else:
				$report = "<p>". mysqli_error($connection) . "</p>";
			endif;

		break;
	
	endswitch;
endif;

/*
	get undeleted and unread emails and print them in a nice list
*/
$sql = " SELECT `$tb`.*, `personName` FROM `$db`.`$tb` 
LEFT JOIN `people`.`people` 
USING (`personID`)
WHERE `readFlag` = 'no' AND `$tb`.`isDeleted` = 'false' 
ORDER BY `timeReceived` DESC";
$result = mysqli_query($connection, $sql);

$output  = "";
$output2 = "";
$i= 1;

//don't bail out if query failed, just print it
if(!$result) {
	$output .= '<tr><td colspan=\"3\">Could not get email data.</tr>';
	$output .= mysqli_error($connection);
}
if(mysqli_affected_rows($connection) == 0) {
	$output .= '<tr><td colspan="3">All emails read</tr>';
}

//print the results###########################################################
while ($row = mysqli_fetch_assoc($result)):

	//set up buttons
	$editDb = "";
	$deleteEmail = "";
	$dismiss = "";
	$reply = "";

	//decide which message to show, don't show both html and text
	( empty($row['html']) ) ?
		$message = $row['emailText']:
		$message = $row['html'];
	$optionListGroups = modalGroupSelectList( $row['groupID'], $row['serveruserID'], "editEmailForm$i" ); //last arg = form name
	$optionListUsers = modalServerUserSelectList($row['serveruserID'], "editEmailForm$i" ); //ditto
	//TODO tags 
	//$tagList = getTagList("{$row['tag1']}-{$row['tag2']}");
	$timeReceived = getDateTimeForDisplay($row['timeReceived']);
	$timeSent = getDateTimeForDisplay($row['timeSent']);

	$output .= "
	<tr>
	  <td>{$row['subject']}</td>
	  <td>{$row['fromName']} ({$row['fromEmail']})</td>
	  <td>$timeReceived</td>
	  <td><button class=\"w3-btn w3-round-large colour3 textcolour1\" onclick=\"toggleModal($i)\" >...</button></td>
	</tr>";

	//print the modal
/*
	$output2 .= "
	<div id=\"$i\" class=\"modal-container\" style=\"display:none\">

	  <div class=\"search-list-modal-content\">
			<button form=\"editEmailForm$i\" onclick=\"return confirm('change the database?');\"	class='searchListEditBtn'>Change</button>
			<button form=\"deleteEmailForm$i\"  onclick=\"return confirm('delete?');\" class=\"searchListDeleteBtn\">Delete</button>
			<button  form=\"dismissEmailForm$i\"  class=\"w3-btn colour2\">Dismiss</button>
			<button form=\"replyEmailForm$i\" type=\"submit\" class=\"w3-btn colour4\">Reply</button>
			<button class='w3-btn w3-round-large colour1 textcolour5 calendarBtn'>Add to calendar</button>
			<span class=\"closeModalBtn\" data-id=$i >&times;</span>

		<!-- edit form -->
		<form id=\"editEmailForm$i\" action=\"{$_SERVER['PHP_SELF']}\" method=\"POST\">
			<input type=\"hidden\" name=\"id\" value=\"{$row['id']}\">
			<input type=\"hidden\" name=\"doWhat\" value=\"update\">
			<legend>To:</legend>
			  {$row['toEmail']}
			<legend>From:</legend>
			  {$row['fromName']} ({$row['fromEmail']})

			<legend>Your contact name</legend>
			{$row['personName']}

			<pre>$message</pre>

			<!--<legend>Tags:</legend> $ tagList -->

			<legend>Owner?</legend>
			$optionListUsers
			<legend>Share with whom?</legend>
			$optionListGroups
			<legend>Received:</legend>
			$timeReceived
			<legend>Time sent:</legend>
			$timeSent
		</form>

		<!-- delete form -->
		<form  id=\"deleteEmailForm$i\" action=\"{$_SERVER['PHP_SELF']}\" method=\"POST\">
			<input type=\"hidden\" name=\"id\" 	value=\"{$row['id']}\">
			<input type=\"hidden\" name=\"doWhat\" 	value=\"delete\">
		</form>

		<!-- dismiss form -->
		<form  id=\"dismissEmailForm$i\" action=\"{$_SERVER['PHP_SELF']}\" method=\"POST\">
			<input type=\"hidden\" name=\"id\" value=\"{$row['id']}\" />
			<input type=\"hidden\" name=\"doWhat\" value=\"emailRead\">
		</form>

		<!-- reply form -->
		<form  id=\"replyEmailForm$i\" action=\"/emailAddnew.php\" method=\"GET\">
			<input type=\"hidden\" name=\"personName\" value=\"{$row['fromName']}\" />
			<input type=\"hidden\" name=\"subject\" value=\"{$row['subject']}\" />
		</form>
	  </div>
	</div>
	<!-- end the modal -->";
*/
	$i++; //increment counter for modal id

endwhile;

// Free result set and close connection
mysqli_free_result($result);
//print the results

?>
<div class="titleHeader">
	Email inbox
</div>
<div class="w3-padding">
	<a href="/emailLanding.php" >Return to emails</a>
</div>


<table class="bb-table" >
	<?= $output; ?>
</table>
<!-- report from db -->
<?= $report ?>


<script>
//listen for clicks
document.addEventListener('click', e => {

		if(e.target.classList.contains('calendarBtn')) {
				alert('you want to add a date to the calendar, well dream on')

		}
		if(e.target.classList.contains('closeModalBtn')) {
				var id = e.target.getAttribute('data-id')
				toggleModal(id)
		}

})
</script>

<?php
	echo $output2; //print modals
?>
