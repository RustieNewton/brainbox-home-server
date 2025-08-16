<?php
##############################################################################################
# DB functions
##############################################################################################
//conn to db
//nb $s,$u,$p are var in config.php
function connectToDb() {

	global $ini;

	if( !$connection = mysqli_connect( $ini['s'], $ini['u'], $ini['p'] ) ):
		 return false;
	endif;		
	return $connection;
}

#################### conn to db  as ROOT   when creating new table etc      ############################
//nb $s,$rootU,$rootP are var in config.php
function connectAsBBUserToDb() {

	global $ini;

	if( !$connection = mysqli_connect( $ini['s'], $ini['bbU'], $ini['bbP'] ) ):
		 return false;
	endif;

	return $connection;
}

//how to use - $dataIWant = $a[0]['colName'] see convertToOneCol() to get one dim array
function getArrayFromDb($query) {

	global $connection;
	if(!$connection) {
		$connection = connectToDb();
	}
	$result = mysqli_query($connection,$query);

	if( !$result ) return mysqli_error($connection);

	$num = mysqli_affected_rows($connection);

	switch($num) {
		case -1:
			$a = false;
		break;
		case 0:
			$a = 0;
		break;
		default:
			$a = [];
			//mysqli_fetch_assoc fetches one row at a time, moving the pointer to next, when the last row is fetched it returns false
			while( $row = mysqli_fetch_assoc($result) ) {
				$a[] = $row;
			}
			mysqli_free_result($result);
	}

	return $a;

}

//convert 2 dim array to one if there is only one col result in getArrayFromDb()
//how to use   $arr = convertToOneCol($_SESSION['calendarNames'],"name");
function convertToOneCol($arr,$colName) {

	foreach($arr as &$val) {
		$val = $val["$colName"];
	}
	return $arr;
}



######   clean up functions    CONSIDER PHP FILTER FUNCTIONS  mysql_real_escape_str()   ############################
function validateForDb($data) {

	if(is_array($data)) {
	    foreach($data as &$element) {
		$element = str_replace("'","''", $element); //single quotes
	    }

	}
	else {

		$data = str_replace("'","''", $data);

	}
	return $data;
}
//this version is used in calendarDisplay
function cleanForDb($arr) {
	foreach($arr as $key => &$value) {
		//remove unwanted items
		$unwanted = array('doWhat','toWhat','d1','d2','t1','t2','endChoice','newTag1','newTag2','db','tb');
		if(in_array($key, $unwanted)) { //needle, haystack array
			unset($arr[$key]);
			continue;
		}
		if(empty($value)) {
			unset($arr[$key]);
			continue;
		}

		if(preg_match("/'/",$value))
			$value = str_replace("'","''",$value);
	}

	return $arr;
}

##### insert (create) to db              ###############################################
// arg1 and arg2 = db and table
//arg3  = $data an array including db and tb and all cols with key=colname and value=value
//if handling a 1 dim array ie $_GET or $_POST do this first
//$data = array($_POST);
function insertToDb($db,$tb,$data) {

	global $connection;

	if(!$connection)  $connection = connectToDb();

	//extract col names from keys
	$cols = "";
	foreach($data[0] as $key => $colname) {
		$cols .= "`$key`,";
	}
	$cols = substr($cols, 0, -1);
	//loop thro rows and extract values
	//('val1','val2','val3'),('val1','val2','val3'),('val1','val2','val3'),
	$values = "";
	$duplicates = array();
	$added = array();
	foreach($data as $row) {

		//write the values into a comma list
		$vals = "";
		foreach($row as $key =>$item) {
			if(empty($item) && $key != 'id') continue;
			if($key == 'db' ||$key == 'tb') continue;
			validateForDb($item);
			$vals .= "'$item',";
		}
		$vals = substr($vals, 0, -1); //remove last comma
		$values .= "($vals),"; //enclose row values in ()
		$added[] = $row; //add to succesful list
	}

	//remove the last comma
	$values = substr($values, 0, -1);
	$query = "INSERT INTO `$db`.`$tb` ($cols) VALUES $values";
	$result = mysqli_query($connection,$query);

	$insert = array();
	if($result):
		$insert[0] = true;
		$insert[1] = $added;
		$insert[2] = $duplicates;
	else:
		$insert[0] = mysqli_error($connection);
		$insert[1] = "";
		$insert[2] = "";
	endif;

	//NOTE dont close the connection in case last id is required by script
	return  $insert;
}

##### update (edit) a db   ###########################################
/*
function updateDb($db,$table,$col,$condition) {

	global $connection;

	if(!$connection) $connection = connectToDb();

	$query = "UPDATE `$db`.`$table` set $col WHERE $condition";
 	$result = mysqli_query($connection,$query);
	$count = mysqli_affected_rows($connection);

	if(!$result)  {
	   $update = "Could not update record: " . mysqli_error($connection) . "<br>$query";
	}
	if($count == 0) {
	   $update = "No matching record to update was found.";
	}
	if($count > 0) {
	   $update = "Database record was updated.<br>$query";
 	}
	mysqli_close($connection);

 	return $update ;

}
*/
##### delete from db ###########################################
function deleteFromDb($db,$table,$condition) {

	global $connection;

	if(!$connection) {
	  $connection = connectToDb();
  	}

	$query = "DELETE FROM `$db`.`$table` WHERE $condition";
	$result = mysqli_query($connection,$query);
	if(!$result) {
	  $message = "Delete failed " . mysqli_error($connection);
	}
	else {
	  $message = "Record deleted.";
	}
	mysqli_close($connection);
	return $message;
}


function getArrayFromSelectResult( $stmt ) {

	$result = mysqli_stmt_get_result($stmt);
	$rows = [];
	//add results to the arr
	while ( $row = mysqli_fetch_assoc( $result ) ):
		$rows[] = $row;
	endwhile;
	return $rows;
}
