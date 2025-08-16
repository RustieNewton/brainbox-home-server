<?php
/*
	* os Coop csv order, Barlclays?
	* api description to send to nwb, put it on github?
	* see brainbox/working/ dir for api examples
	* 

	relevant table cols are 
	+-------------+---------------+------+-----+---------+----------------+
	| Field       | Type          | Null | Key | Default | Extra          |
	+-------------+---------------+------+-----+---------+----------------+
	| id          | int(5)        | NO   | PRI | NULL    | auto_increment |
	| date        | datetime      | NO   |     | NULL    |                |
	| serverUser  | varchar(50)   | NO   |     | NULL    |                |
	| group       | varchar(100)  | NO   |     | NULL    |                |
	| accountID   | varchar(50)   | NO   | MUL | NULL    |                |
	| transType   | varchar(50)   | NO   | MUL | NULL    |                |
	| tag1        | varchar(50)   | NO   | MUL | NULL    |                |
	| tag2        | varchar(50)   | NO   | MUL | NULL    |                |
	| description | varchar(50)   | NO   | MUL | NULL    |                |
	| comment     | varchar(500)  | NO   | MUL | NULL    |                |
	| value       | decimal(10,2) | NO   |     | NULL    |                |
	| balance     | decimal(10,2) | NO   |     | NULL    |                |
	+-------------+---------------+------+-----+---------+----------------+
	
	//get bank statement search needles for expense, nb need to handle sep from regular income
	SELECT accountID,expenseAccountID,needle FROM accounts_payable


*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

//error reporting
if (strtolower(pathinfo($_FILES['bankCsv']['name'], PATHINFO_EXTENSION)) !== "csv") 
	die('The file is not in a csv format. Cannot continue!'); 
if(!$connection = connectToDb())
 	die("I couldn't connect to the database");

//set up var
$i = 1;
$values = "";
$rows = "";
$message = ""; 
$error = "";
$duplicates = "";
$output = "";


//get the default group for data and this user
$groupID = $_SESSION['userDefaults']['dataGroupID'];

//get the csv file
$tempFile = $_FILES['bankCsv']['tmp_name']; //ie ["tmp_name"]=> string(14) "/tmp/phprDHfoY 

//get rules for interpreting lines of bank statment csv files from db into an array
$sql = "SELECT * FROM `accounts`.`cashflowSubs` ";
$result = mysqli_query($connection,$sql);
if(!$result)   
	die('could not get substitutions data. <br>' . mysqli_error($connection));

while($a = mysqli_fetch_assoc($result)) {
	$rules[] = $a;
}

##################################################################################
# PROCESS CSV FILE
##################################################################################
if($handle = fopen($tempFile, "r")):
	while($data = fgetcsv($handle, 750, ",")):

		//set tag var, the db defaults to 'None' if these are empty
		$tag1 = 'None'; 
		$tag2 = 'None'; 
		//a flag in the rules loop to skip csv row after foreach has finished
		$skipFound = false;
		if(isset($_POST['changeSign']) && $_POST['changeSign']=='yes'):
			$data[3] = -1*$data[3];  $data[4] = -1*$data[4];
		endif;

		/**
		BEFORE APPLYING SUBS RULES reorder values into my proforma cols so that
		date 		= col 1 data[0]
		type 		= col 2 data[1]
		descr (3P) 	= col 3 data[2]
		value   	= col 4 data[3]
		balance 	= col 5 data[4]
		NWB csv is already in this order, no need to shuffle
		
		**/

		//always skip these lines
		if( $data[0] == "" || $data[3] == "" ) continue;  // skip if date or value col are empty
		if( $data[1] == "" ):
			 $transType = "";  //sometimes God bless them NatWest leave trans type empty, go figure...
		else:
			$transType = $data[1];
		endif;
		//skip header row
		if(preg_match("/date/i",$data[0])) continue;

		//shuffle and filter the paypal cols to fit the brainbox cols
		if($_POST['accountID'] == 9) {
		/*
			paypal csv cols are 
			date 		data[0]
			time 		data[1]
			timezone 	data[2]
			Name 		data[3]
			Type 		data[4]
			Status 		data[5]
			Currency 	data[6]
			Amount 		data[7]
			receipt ID 	data[8]
			Balance 	data[9]
		*/
			$data[1] = $data[4]; 
			$data[2] = $data[3];
			$data[3] = $data[7];
			$data[4] = $data[9];
			if($data[5]== "Pending") continue; 
		}

		//apply the user auto tagging rules
		foreach($rules as $rule):

			//skip some lines ie 'statement', in visa statments
			if($rule['skip'] == 'Yes' ):
		 		if($rule['haystackCol'] == 'Type' && stripos($data[1], $rule['needle']) !== false) 
					$skipFound = true;
				if($rule['haystackCol']=='Description' && stripos($data[2], $rule['needle']) !== false) 
					$skipFound = true;	
			endif;	

			//if substitution of type but not tag1 	
			if(!empty($rule['substitution'])):	
				$data[1] = str_replace($rule['needle'], $rule['substitution'], $data[1]);
			endif;
	
			//substitn of type + category		
			if(!empty($rule['substitution']) && !empty($rule['tag1']) && stripos($data[2], $rule['needle']) !== false):
				$data[1] = str_replace($rule['needle'], $rule['substitution'], $data[1]);
				$tag1 = $rule['tag1'];	
				$tag2 = $rule['tag2'];
			endif;
			//sub category only
			if(stripos($data[2], $rule['needle']) !== false):
				$tag1 = $rule['tag1'];
				$tag2 = $rule['tag2'];
			endif;

		endforeach;

		//if rules say the csv line should be skipped (above) skip it!
		if($skipFound == true) continue;
		//manually set paypal type in 1 instance
		if($data[1] == "General Withdrawal"):
			$tag1 = 'Finance'; 
			$tag2 = "Transfers"; 
			$data[1] = "Electronic transfer";
		endif;

		//process all strings
		$data[0] = str_replace("/" , "-" , $data[0] ); //replace slashes with hyphen for strtotime		
		$data[0] = date('Y-m-d', strtotime($data[0])); //dates to SQL YYYY-MM-DD
		//shorten description to 100char
		if(strlen($data[2]) > 100)
			$data[2] = substr($data[2], 0 , 97).'..';

		$data[2] = strtolower($data[2]); //convert to lc
		$data[2] = str_replace("'" , "" , $data[2] ); //remove single quotes
		$data[2] = str_replace("," , " " , $data[2] ); //remove commas
		$data[2] = str_replace("/" , "-" , $data[2] ); //remove slashes
		$data[2] = str_replace("." , " " , $data[2] ); //remove periods

		// insert to db  
		/*
			NOT REALLY GOOD ENOUGH - WONT WORK FOR 
			1)PAYPAL AND 
			2) FOR IE 2 RENT PAYMENTS ON SAME DAY BOTH EFT WOULD FAIL THIS TEST
			// a full timestamp for each trans would be unique
		*/
		$checkDb = "SELECT `id` FROM `accounts`.`cashflow` WHERE `startDTG`='{$data[0]}' AND `transType`='{$data[1]}' AND `value`='{$data[3]}'";	
		$result = mysqli_query($connection, $checkDb);

		//if ok insert to db	
		$insert = mysqli_affected_rows($connection);
		switch($insert):
			case -1:
			$error .= "<p>Error checking for duplicates! Date {$data[0]}, Item  {$data[2]}, Value {$data[3]}</p>";
			break;

			case 0:
				//no duplicates
				$date = getDateForDisplay($data[0]);
				$tag1 = validateForDb($tag1);
				$tag2 = validateForDb($tag2);
				$_POST = validateForDb($_POST);
				$data = validateForDb($data);
				
				$sql = "INSERT INTO `accounts`.`cashflow` 
				(`startDTG`, `accountID`, `transType`, `tag1`, `tag2`, `description`, `value`, `balance`,`serveruserID`, `groupID`) 	
				VALUES ('{$data[0]}','{$_POST['accountID']}','$transType','$tag1','$tag2','{$data[2]}','{$data[3]}','{$data[4]}',
				'{$_SESSION['serveruserID']}','$groupID')" ;
//echo $sql;
//echo '<br>';

				$result = mysqli_query($connection, $sql);
				$insert2 = mysqli_affected_rows($connection);

				switch($insert2):
					case -1:
					$error .= "<p>Could not add transaction: mysqli errors is ..<br>
						Query was $sql<br>" . mysqli_error($connection) . "</p>";
					$rows .= "<p>Couldn't upload this one! Date {$data[0]}, Item  {$data[2]}, Value {$data[3]}</p>";
					break;

					default:
					//add transaction to output
					$rows .= "<div class=\"cssRow\"><span>$i: $date </span> <span>{$data[1]} </span> 
					<span>$tag1 </span><span>$tag2 </span> <span >{$data[2]} </span> <span>{$data[3]} </span>
					<span>{$data[4]}</span></div>";
					$i++;		
				endswitch;


			break;

			default:
//echo $sql . '<br>';
			$duplicates .= "<div class=\"cssRow\"><span>$i: {$data[0]} </span> <span>{$data[1]} </span> 
			<span>$tag1 </span><span>$tag2 </span> <span >{$data[2]} </span> <span>{$data[3]} </span><span>{$data[4]}</span></div>";

		endswitch;

	endwhile; //close while $data

	fclose($handle);

endif; // close if $handle = fopen
mysqli_close($connection);
$i--;
?>

<div class="w3-container w3-padding-16">
	<div class="cssTable" >
	<div class="cssRow">
		<span>Database updated with <?= $i ?> records</span>
	</div>	
	<div class="cssRow">
		<span>Date </span><span>Type</span><span>Tag1</span><span>Tag2</span> <span>What?</span><span>£</span><span>Balance</span>
		<?= $rows ?>
	</div>
	</div>

	<hr>
	<p>I found the following errors:</p>
	<div class="cssRow">
		<?= $error ?>
	</div>
	<hr>
	<p>I found the following items were already in the database:</p>
	<div class="cssRow">
		 <?= $duplicates ?>
	</div>

</div>
