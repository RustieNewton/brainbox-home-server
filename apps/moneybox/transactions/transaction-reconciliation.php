<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";


//conn to db
$connection = connectToDb();
if(!$connection) die('I could not connect to the database.');

if($_SERVER['REQUEST_METHOD']=="POST") {

	//tag1 is an array of 1 ["tag1"]=> array(1) { [0]=> string(22) "FoodAndDrink-groceries" }
	if(isset($_POST['tag1'])) { 
		$bits = explode("-", $_POST['tag1'][0]);
		$tag1 = $bits[0];
		$tag2 = $bits[1];
	}
	unset($sql);
	if(isset($_POST['delete'])) {
		$sql = "DELETE FROM `accounts`.`cashflowSubs` WHERE `id` = '{$_POST['id']}' ";	

	} 
	elseif(isset($_POST['add'])) {
 
		$sql = " INSERT INTO `accounts`.`cashflowSubs` (`haystackCol`,`needle`,`substitution`,`tag1`,`tag2`,`skip`) 
		VALUES ('{$_POST['haystackCol']}','{$_POST['needle']}','{$_POST['substitution']}','$tag1',
		'$tag2','{$_POST['skip']}' ) ";
	} 
	else {
		$sql = "UPDATE `accounts`.`cashflowSubs` SET `haystackCol`='{$_POST['haystackCol']}',
		`needle`='{$_POST['needle']}',`substitution`='{$_POST['substitution']}',`tag1`='$tag1',
		`tag2`='$tag2',`skip`='{$_POST['skip']}' WHERE `id` = '{$_POST['id']}' ";

	} //end else

	$result = mysqli_query($connection,$sql);
	if(!$result) {
		die("<h1>Could not update database: </h1><p>$sql</p>" . mysqli_error($connection));
	}
	mysqli_close($connection);

	//do it again button
	echo "	<div class=\"w3-container w3-padding-32 w3-center\">
		<a href=\"{$_SERVER['PHP_SELF']}\" class=\"w3-btn w3-round-large colour2 textcolour5\">Repeat</a>
		</div>";

	exit;

} //end if form posted

//print the table
//get GET[description] if the src is cashflowList, and user is adding a cashflow entry to this upload autofill instruction page 
$description = NULL;
$column = "
<select class=\"w3-select\" name=\"haystackCol\">
  <option value=\"\" selected>None</option>
  <option value=\"Description\">Description</option>
  <option value=\"Type\">Type</option>
  <option value=\"Date\">Date</option>
  <option value=\"Value\">Value</option>
</select>
";
if(isset($_GET['description'])):
	$description = $_GET['description'];
	$column = "<input type=\"text\" name=\"haystackCol\" value=\"Description\" readonly />";
endif; 

//get tag1+tag2 index lists, unselected for add line
$tagList = getTagList('None-None');
$sql = "SELECT * FROM `accounts`.`cashflowSubs` ORDER BY `haystackCol`,`needle` ";
$result = mysqli_query($connection,$sql);
	
$skip = "	
<select class=\"w3-select\" name=\"skip\">
<option value=\"yes\">Yes</option>
<option value=\"no\" selected>No</option>
</select>
";
//print it out with delete checkbox, and text UI to change db
echo "<div class=\"titleHeader\">Auto-labelling your money transactions </div>";
echo "<table class=\"w3-table w3-border w3-striped colour6 textcolour1\">";
//print the headers
echo " 
    <tr>
	<th>Which column?</th>
	<th>Look for?</th>
	<th>Replace with?</th>
	<th>Category?</th>
	<th>Skip?</th>
	<th>Delete?</th>
	<th>Edit?</th>
    </tr>";
//form for NEW AUTOFILL RULE 
echo "
<form action=\"{$_SERVER['PHP_SELF']}\" method=\"POST\">
<input type=\"hidden\" name=\"add\" value=\"add\">
<tr><td>$column</td>
<td><input type=\"text\" name=\"needle\" value=\"$description\" size=\"15\"></td>
<td><input type=\"text\" name=\"substitution\" size=\"15\"></td>
<td>$tagList</td>
<td>$skip</td>
<td></td>
<td><button type=\"submit\" class=\"w3-btn w3-round-large w3-blue\" ><i class=\"fa fa-plus\"></i></button>
</td></form></tr> ";

//print the existing db cols ######################################################################
while($row = mysqli_fetch_assoc($result)) { // cashflowSubs table results
   echo "<form action=\"\" method=\"POST\"><input type=\"hidden\" name=\"id\" value=\"{$row['id']}\"><tr>";
	foreach($row as $key => $value) {
	if($key == 'id') {
		continue;
	} 

	if($key == 'haystackCol') {
	  echo "<td><input type=\"text\" name=\"$key\" value=\"$value\" size=\"15\"></td>";
	} 

 	if($key == 'needle') {
	  echo "<td><input type=\"text\" name=\"$key\" value=\"$value\" size=\"15\"></td>";
	} 

	if($key == 'substitution') {
	  echo "<td><input type=\"text\" name=\"$key\" value=\"$value\" size=\"15\"></td>";
	} 

	if($key=='tag1') {
	   $alist = "";	   
	   if(!empty($value))  $alist = getTagList("{$row['tag1']}-{$row['tag2']}");
	   echo "<td>$alist</td>";
	} 

	if($key=='skip') {
	  if($value == 'Yes') {
		$skip = "<select class=\"w3-select\" name=\"skip\">
		<option value=\"Yes\" selected>Yes</option>
		<option value=\"No\">No</option>
		</select>";
	  } 
	  else {
		$skip = "<select class=\"w3-select\" name=\"skip\">
		<option value=\"No\" selected>No</option>
		<option value=\"Yes\">Yes</option>
		</select>";

	     }

		echo "<td>$skip</td>";
	} //end key=skip
	
} //end foreach col

   echo "<td><input type=\"checkbox\" name=\"delete\"></td> ";
   echo "<td><button type=\"submit\" class=\"w3-btn w3-round-large colour4 textcolour5\"><i class=\"fa fa-check\"></i></button>";
   echo "</tr></form>"; //end row
} //end while

echo "</table></div></div>";

mysqli_free_result($result);
mysqli_close($connection);

include './footer.php';
?>
