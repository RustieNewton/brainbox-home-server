<?php
/*
	* 3rd UI page for first time setup
	* no nav bar and no header
*/

include $_SERVER["DOCUMENT_ROOT"] . '/htmlHeader.php';
use Defuse\Crypto\Key;
use Defuse\Crypto\Crypto;
use Defuse\Crypto\KeyProtectedByPassword;
require_once $_SERVER['DOCUMENT_ROOT'] ."/lib/defuse/defuse-crypto.phar";

//update the config file with the new data
//the the config file into an array, change the constant 'FIRST_TIME' to true, create a string and write the string back to the config file
$contents = file('config.php');
foreach($contents as &$line) {

	if(preg_match("/FIRST_TIME/",$line,$match)) {
		$line = "define('FIRST_TIME',false);\n"; //nb need to include ; in the line
	}
	if(preg_match("/serverLatLong/",$line,$match)) {
		$line = "{$serverLatLong}=\"{$_POST['latLong']}\"";
	}
	if(preg_match("/serverPostcode/",$line,$match)) {
		$line = "{$serverPostcode}=\"{$_POST['serverPostcode']}\"";
	}
	if(preg_match("/serverLocation/",$line,$match)) {
		$line = "{$serverLocation}=\"{$_POST['serverLocation']}\"";
	}
	if(preg_match("/localTime/",$line,$match)) {
		$line = "{$localTime}=\"{$_POST['localTime']}\"";
	}
	if(preg_match("/defaultSearchEngine/",$line,$match)) {
		$line = "{$defaultSearchEngine}=\"https://{$_POST['searchEngine']}\"";
	}
	if(preg_match("/voipServer/",$line,$match)) {
		$line = "{$voipServer}=\"{$_POST['voipServer']}\"";
	}
	if(preg_match("/voipUser/",$line,$match)) {
		$line = "{$voipUser}=\"{$_POST['voipUser']}\"";
	}
	if(preg_match("/voipPwd/",$line,$match)) {
		$line = "{$voipPwd}=\"{$_POST['voipPwd']}\"";
	}
	if(preg_match("/serverIP/",$line,$match)) {
		$line = "{$serverIP}=\"{$_POST['serverIP']}\"";
	}
	if(preg_match("/serverDomain/",$line,$match)) {
		$line = "{$serverDomain}=\"{$_POST['serverDomain']}\"";
	}
}

$string = implode($contents);
$path = $_SERVER['DOCUMENT_ROOT'] . '/config.php';
if(file_put_contents($path,$string)) {
	$message = "Configuration file updated";
} else {
	$message = "Unable to update the configuration file";
}

//handle inputs from new user
include $_SERVER["DOCUMENT_ROOT"] . '/config.php';
include $_SERVER["DOCUMENT_ROOT"] . '/lib/homeserverFunctions.php';
$connection = connectToDb();
if(!$connection) die("Oh dear, I cannot connect to the database.");

$options = ['cost' => 12,];
$hash = password_hash("password", PASSWORD_DEFAULT, $options);

foreach($_POST['username'] as $serverUser) {
	$serverUser = validateForDb($serverUser);

	#create random key, and encrypt it
	$key = KeyProtectedByPassword::createRandomPasswordProtectedKey("password"); //can't be printed
	#convert it to ascii to save in db
	$dbKey = $key->saveToAsciiSafeString(); //512 char beginning with def10000def50200
	$sql = "INSERT INTO `pwd`.`users` (`serverUser`,`hash`,`protectedKey`) VALUES ('$serverUser','$hash','$dbKey')";
	$result = mysqli_query($connection,$sql);
	if(mysqli_affected_rows($connection) == 1) 
		$message .= "<p>New user $serverUser was created</p>";
	if(mysqli_affected_rows($connection) == 0) 
		$message .= "<p>New user was not saved.  Sign in as administrator and try again</p>";

	# add email to virtual users
#	$sql = "INSERT INTO `mailserver`.`virtual_users` (`serverUser`,`domain_id`,`email`,`displayName`) 
#		VALUES ('$serverUser','$domain_id','$Email','$emailDisplayName') ";
#	$result = mysqli_query($connection,$sql);
#	if(!$result) die('Could not add email to virtual users database.');
#	if(mysqli_affected_rows($connection) == 0) $message .= "<p>New virtual user email address was not saved. $sql";
#	if(mysqli_affected_rows($connection) == 1) $message .= "<p>New virtual user email address was added.</p>";

#NEED TO ADD NEW DOMAIN TO mailserver

	#add calendar to calendarNames
	$sql = "INSERT INTO `calendar`.`calendarName` (`name`)	VALUES ('$serverUser') ";
	$result = mysqli_query($connection,$sql);
	if(!$result) die("Could not add the calendar to calendar names database.<br>$sql<br>". mysqli_error($connection));
	if(mysqli_affected_rows($connection) == 0) $message .= "<p>New default calendar name was not saved. $sql";
	if(mysqli_affected_rows($connection) == 1) $message .= "<p>New default calendar name was added.</p>";

	#add user to groupNames
	$sql ="INSERT INTO `pwd`.`groupNames` (`group`) VALUES ('$serverUser');";
	$result = mysqli_query($connection,$sql);
	if(!$result) die("Could not add the new user to group names database.<br>$sql<br>". mysqli_error($connection));
	if(mysqli_affected_rows($connection) == 0) $message .= "<p>New user was not added to group names. $sql";
	if(mysqli_affected_rows($connection) == 1) $message .= "<p>New user was added to group names.</p>";

	#add user to userGroups, in their own group, and the everyone group
	$sql = "INSERT INTO `pwd`.`userGroups` (`serverUser`,`group`) VALUES ('$serverUser','$serverUser'),('$serverUser','Everyone')";
	$result = mysqli_query($connection,$sql);
	if(!$result) $message .= "<p>New user was not added to user groups.$sql</p>";
	if(mysqli_affected_rows($connection) == 0) $message .= "<p>New user was not added to user groups.</p>";
	if(mysqli_affected_rows($connection) == 1) $message .= "<p>New user was added to user groups.</p>";

	#add default group,email, and calendar to new user
	$email = $serverUser .'@'. $_POST['serverDomain']; 
	$sql = "INSERT INTO `pwd`.`userDefaults` 
		(`serverUser`, `docGroup`, `dataGroup`, `contactsGroup`, `emailGroup`, `calendarGroup`, `mediaGroup`, `Email`, `calendarName`) 
		VALUES ('$serverUser','$serverUser','$serverUser','$serverUser','$serverUser','$serverUser','$serverUser','$email','$serverUser') ";
	$result = mysqli_query($connection,$sql);
	if(!$result) $message .= "<p>defaults were not saved.$sql</p>";
	if(mysqli_affected_rows($connection) == 1) $message .= "<p>New user's email and calendar defaults were created.</p>";
	if(mysqli_affected_rows($connection) == 0) $message .= "<p>New defaults were not saved to defaults table. $sql";

}

?>

<section class="w3-center colour1 textcolour5">

	<div id="brain-icon" >
		<i class="fas fa-brain"></i>
	</div>

	<div class="w3-center w3-xlarge">
		<?= $message ?>
	<p><a class="w3-btn colour2 textcolour3" href="/index.php">Finish</a></p>
	</div>

</section>



