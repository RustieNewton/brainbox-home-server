<?php 
/*
	input from the form on this page or
	input from searchProcess with GET [month] set
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

if(isset($_REQUEST['month'])) {
//process db request
	
	$connection = connectToDb();
	if(!$connection) die("I could not connect to the database");
	$output = '';
	$query = "
		SELECT `personID`,`personName`,`addressValue`,YEAR(`addressValue`) AS birthyear, DAYOFYEAR(`addressValue`) AS day
		FROM `people`.`personList` `a`
		JOIN `people`.`addressData` `b`
		USING (`personID`)
		WHERE MONTHNAME(`b`.`addressValue`) = '{$_REQUEST['month']}' 
		ORDER BY DAY(`b`.`addressValue`)";

	$result = mysqli_query($connection, $query);
	if(! $result ) { 
		die('<div class="w3-container w3-center"><h2>Could not get data: </h2></div>' . mysqli_error($connection));
	}
	if ( mysqli_num_rows($result) == 0 ) {
		die ('<div class="w3-container w3-center"><h2>Sorry, no results for that search.</h2></div>');
	}  

	while ($row = mysqli_fetch_assoc($result)) {

	//readable date format
	$birthday = getDateForDisplay($row['addressValue']);

	//calc age next birthday
	$a = date("Y", time() ); //present year
	$b = $row['birthyear'];
	$c = date('z', time()); //day of the year now
	$d = $row['day'];
	if ( $c < $d  ) { $e = $a - $b; } else { $e = ($a - $b) + 1; } 

	//write the birthday output
	$output .= "
	<tr>
	  <td><a href=\"/searchList.php?id={$row['personID']}&tb=people\" >{$row['personName']}</a>
	  <td>$birthday  <a href=\"https://birthchart.online\">Birth chart</a></td>
	  <td>Age next birthday is $e.</td>
	</tr>";
	} //end while

	//print the results
	?>
	<div class="w3-container colour6 textcolour1">
	<table>
	<?= $output ?>
	</table>
	<a href="<?= $_SERVER['PHP_SELF']?>" class="w3-btn colour2 textcolour5">Again</a>
	</div>
<?php
exit;
} 
?>
<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-address-card-o "></i> Upload addressbook
	</div> 

	<div class="subTitleHeader" > 
			<a href="landing.php" >Go back</a>
	</div>

<div class="inputForm">

	<form action="<?= $_SERVER['PHP_SELF']?>" method="POST" >

		<label>Get birthdays in this month:</label>
		<select class="bb-select" name="month">
			<option value="" disabled selected>Choose</option>
			<option  value="January"> Jan</option>
			<option  value="February">Feb</option>
			<option  value="March">Mar</option>
			<option  value="April">Apr</option>
			<option  value="May">May</option>
			<option  value="June">Jun</option>
			<option  value="July">Jul</option>
			<option  value="August">Aug</option>
			<option  value="September">Sep</option>
			<option  value="October">Oct</option>
			<option  value="November">Nov</option>
			<option  value="December">Dec</option>
		</select>

		<button class="bb-btn colour2 textcolour5" type="submit" >Search</button>

	</form>
</div>
</section>
<?php 
include './footer.php';
?>

