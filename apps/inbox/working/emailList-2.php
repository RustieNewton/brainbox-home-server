<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
//conn to db whether UI is posted or not
$connection = mysqli_connect($servername, $u, $p);
	if (mysqli_connect_errno()) {
	 printf("Connect failed: %s\n", mysqli_connect_error());
   	 exit();
	}

//if(($_SERVER['REQUEST_METHOD'] !== "POST" && !isset($_SESSION['sql'])) || isset($_POST['new']) ) {//no post no session = print form
//unset($_SESSION['sql']);
//}
//if($_SERVER['REQUEST_METHOD']=="POST") {//if UI is posted get data from db

$condition = " `readFlag` = 'TRUE' "; //set up the sql query
if($_POST['allTrans']) {
	$condition .= ""; //add no more conditions if print all selected
} 
else {
	if($_POST['startDate'] !== "") {
	$DoYstart = date('z', strtotime($_POST['startDate']))+1; // ie 0-365 nb 366 days, adding 1 to get SQL equiv (1-366)
	$DoYend   = date('z', strtotime($_POST['endDate']  ))+1; // ie 0-365 nb 366 days, adding 1 to get SQL equiv (1-366)
	$condition .= " AND DAYOFYEAR(`timeSent`) BETWEEN '$DoYstart' AND '$DoYend' ";	
	}
	//need to deal with period of 1 day, 2 days etc
	if($_POST['period'] !== "") {
	$DoYend = date('z', time())+1; // ie today adding 1 to get SQL equiv (1-366)
	$DoYstart   = $DoYend - $_POST['period'] ; // ie 0-365 nb 366 days, adding 1 to get SQL equiv (1-366)
	$condition .= " AND DAYOFYEAR(`timeSent`) BETWEEN '$DoYstart' AND '$DoYend' ";	
	}
	if($_POST['tag1'] !== "") {
		$condition .= "AND `tag1` LIKE '%{$_POST['tag1']}%' ";	
	}
	if($_POST['tag2'] !== "") {
		$condition .= "AND `tag2` LIKE '%{$_POST['tag2']}%' ";	
	}
	if($_POST['fromEmail'] !== "") {
		$condition .= "AND `fromEmail` = '{$_POST['fromEmail']}' ";
	}
	if($_POST['searchString'] !== "") {
	    $condition .= "AND (`description` LIKE '%{$_POST['searchString']}%' OR `message` LIKE '%{$_POST['searchString']}%') ";
	}
} //end else 

$sql = " SELECT * FROM `files`.`email` WHERE $condition ORDER BY `timeSent` DESC";
$_SESSION['sql'] = $sql; //save to session variable

//if($_SERVER['REQUEST_METHOD'] == "POST" || isset($_SESSION['sql'])) {//if UI posted or session set, print the list

$result = mysqli_query($connection, $_SESSION['sql']);
$output  = ""; //set up printed output
$output2 = ""; //set up modal output
if(!$result) { //don't bail out if query failed, just print it
	$output .= "<tr><td colspan=\"3\">Could not get email data.</td></tr>";
} 
if(mysqli_num_rows($result) == 0) {
	$output .= "<tr><td colspan=\"3\">You have no saved and read emails.</td></tr>";
}  
//print the results
$i= 1;
while ($row = mysqli_fetch_assoc($result))  {
//set up buttons
$editDb = <<<EDITDB
<form action="/filesDbRecord.php" method="POST">
<input type="hidden" name="id" value="{$row['id']}">
<input type="hidden" name="dbTable" value="files.email">
<button class="w3-btn w3-round-large w3-blue-grey">Edit db&raquo;</button>
</form>
EDITDB;
$deleteEmail = <<<DELETEMAIL
<form action='/emailEditrecord.php' method='POST'>
<input type="hidden" name="doWhat" value="delete">
<input type="hidden" name="id" value="{$row['id']}">
<button onclick="return confirm('WARNING - do you really want to delete??');" class='w3-btn w3-round-large w3-blue-grey'>Delete&raquo;</button>
</form>
DELETEMAIL;

$output .= <<<OUTPUT
<tr> <!--  3 cols of joy -->
  <td>{$row['timeSent']}</td>
  <td>{$row['description']}</br>
  {$row['fromEmail']}</td>
  <td><button class="w3-btn w3-round-large w3-blue-grey" onclick="document.getElementById('$i').style.display='block'" >+ &raquo;</button></td>
</tr>
OUTPUT;

//print the modal
$output2 .= <<<OUTPUT2
<div id="$i" class="w3-modal">
  <div class="w3-modal-content">
    <div class="w3-container w3-padding-16">
      <span onclick="document.getElementById('$i').style.display='none'" class="w3-button w3-display-topright">&times;</span>
<table>
	<tr><td>Message:</td><td><br>{$row['message']}</td></tr>
	<tr><td>From:</td><td> {$row['fromEmail']}</td></tr>
  	<tr><td>Sent:</td><td>$timeSent</td></tr>
  	<tr><td>Recd:</td><td>$timeRecd</td></tr>
  	<tr><td></td><td>$dismiss</td></tr>
  	<tr><td></td><td>$editDb</td></tr>
	<tr><td></td><td>$deleteEmail</td></tr>
	<tr><td></td><td><a href="/emailAddnew.php?to={$row['fromEmail']}&description={$row['description']}" >
		<button class="w3-btn w3-round-large w3-blue-grey">Reply</button></a></td></tr>
</table>
    </div>
  </div>
</div>
<!-- end the modal -->
OUTPUT2;
$i++; //increment counter for modal id
} //end while

// Free result set and close connection
mysqli_free_result($result);
//print the results
?>

<div class="w3-container w3-margin"> 
<h3>Email outbox <a href="/emailInbox.php" class="one">Inbox</a></h3>
<table class="w3-table w3-border w3-striped">
<tr class="colour4 textcolour1" ><th>Date</th><th>Subject</th><th>More</th></tr>
<?php echo $output; ?>
</table>
<div class="w3-center w3-padding-32">
  <a href="/emailList-1.php" id="model-btn2">Start again</a>
</div>

<?php  
echo $output2; //print modals

include './footer.php'; 
?>
