<?php
/*
	home device control functions
*/

function setOverride( $mins, $actuatorID ) {

	global $connection;

	//update db device table
	
	$sql = "UPDATE `homeAuto`.`actuators` SET `overrideUntil`= DATE_ADD( NOW(), INTERVAL $mins MINUTE ) WHERE `actuatorID`=$actuatorID ";
	$result = mysqli_query($connection, $sql );

	if(!$result):
		return false;
	else:
		return true; 	
	endif;

}

function toggleDevice ( $command, $ip ) {

	//send off command as GET request
	$url = "http://" . $ip ."/?command=$command";
	$opts = array(
	  'http'=>array(
	    'method'=>"GET"
	  )
	);
	$context = stream_context_create($opts);

	return file_get_contents($url,false,$context); // a string '1' or '0' or 'ACK'

}

//change db to show actuator is on
function toggleDbOnStatus ( $command, $id ) {

	global $connection;

	//update db device table
	$sql = "UPDATE `homeAuto`.`actuators` SET `onStatus`='$command' WHERE `actuatorID`= $id";
	$result = mysqli_query($connection, $sql);
	if(!$result):
		return false;
	else:
		return true;
	endif;
}

#######################################
#  activate PHY actuator     
#######################################
function activateHardActuator( $arg1, $arg2, $arg3, $ip ) {

	# parse the GET request data depending on the number of args
	# TODO is there a chance that all 3 args are empty??

	$getString = "";
	if( empty($arg2) && empty($arg3) ):
		$getString = "command1=$arg1";
	elseif( !empty($arg2) && empty($arg3) ):
		$getString = "command1=$arg1&command2=$arg2";
	else:
		$getString = "command1=$arg1&command2=$arg2&command3=$arg3";	
	endif;

	//send on command as GET request
	$opts = array(
	  'http'=>array(
	    'method'=>"GET"
	  )
	);
	$context = stream_context_create($opts);
	$url = "http://" . $ip ."/?$getString";

	return file_get_contents($url,false,$context); // Ardunino returns a string '1' or '0'

}


#######################################
#  get house mode             
#######################################
function getHouseMode() {

	global $connection;
	if(!$connection)
 	    $connection = connectToDb();

	$mode = "";
	$sql = "SELECT `mode` FROM `house`.`modes` WHERE `active`='true'"; 
	$result = mysqli_query($connection, $sql);
	$num = mysqli_affected_rows($connection);

	switch($num):
		case -1:
			//write to home auto log  NOT YET SET UP 
			writeToErrorLog('Could not get house mode from database: <br/>' . mysqli_error($connection));
			$mode = 0; 
		break;
		case 0:
			//there is no active house mode, nothing will happen
			$mode = 999;
		break;
		case 1:
			$row = mysqli_fetch_assoc($result);
			$mode = $row['mode'];
		break;
	endswitch;

	mysqli_free_result($result);
	return $mode;

}


