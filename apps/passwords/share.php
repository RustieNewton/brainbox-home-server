<?php
/*
	FIXME this needs to go in ep 
	
	this script does 2 things

	1 send email to Bob from Alice with
		link back to this page
	2 process Bob's request after clicking the link in his email

	Alice creates a file with a random filename in /public dir and 
	a link to it for Bob 
	his link has GET data
		doWhat=process
		f=filename 

*/
session_start();
if( empty( $_SESSION['serveruserID']) ) {
	echo"<div style=\"font-size:20px;width:100%;border:2px solid black\"> 
	You are not signed in.<br>
	You must sign in before you can access this program.<br>
	If you have been sent a bookmark to share then Click sign first in then go back to the email and click the link again. <br>
	<a href=\"/signIn.php\" >Sign in</a>
	</div>";
	//save the need for redirect after sign in, and filename to be read to a cookie, it will be used in validate, after sign in
	setcookie("passwordShare", "{$_REQUEST['f']}");
	exit;
}

//get the config var from ini file
$PATH = '/etc/brainbox/brainbox.ini';
$ini = parse_ini_file($PATH);
foreach($ini as $key => $val):
	$$key = $val;  //make the key the var name ie $ini[foo] = var becomes $foo = bar
endforeach;

//include functions, css and js paths
include $webUIRoot . "htmlHeader.php"; //webroot has trailing /
include $webUIRoot . $libPath . "homeserverFunctions.php";
include $webUIRoot . "navBar.php";

//nb the use statements below apparently need to go at the top of the script
	use Defuse\Crypto\Key;
	use Defuse\Crypto\Crypto;

##########################################
# 1 email link to Bob to share the pwd
##########################################

if($_REQUEST['doWhat'] == 'sendToB') {

	//Alice is sending a link to Bob with a textfile name reference and a link back to this script
	(!empty($_REQUEST['userName'])) ? 
		$userName = $_REQUEST['userName'] : 
		die('I need a username for the bookmark');
	(!empty($_REQUEST['pwd'])) ? 
		$pwd = $_REQUEST['pwd'] : 
		die('I need an password for the bookmark');
	(!empty($_REQUEST['bookmarkID'])) ? 
		$id = $_REQUEST['bookmarkID'] : 
		die('I need an id for the bookmark');
	(!empty($_REQUEST['emailName'])) ? 
		$emailName = $_REQUEST['emailName'] : 
		die('I need a name to send the bookmark to');
	(!empty($_REQUEST['emailAddress'])) ? 
		$emailAddress = $_REQUEST['emailAddress'] : 
		die('I need an email to send the bookmark');

	//get dowmain from db
	$domainArr = getArrayFromDb("SELECT `name` FROM `mailserver`.`virtual_domains` WHERE `domainPriority` ='primary'");
	$domain = $domainArr[0]['name'];

	//generate a file name XXXXXX
	$fileName = random_str(15);
	//insert 3 lines 1, user 2-plaintext password 3-bookmark id
	$content = "$userName\n$pwd\n$id";
	$path = $uploadPath . $publicDir . $fileName;  

	if(!file_put_contents($path,$content)) 
		die('I could not save the website and password safely'); 

	//send email with url=this script, querystring is ?name=XXXXXXX&doWhat=process
	// Now create a message
	require $webUIRoot . $libPath . 'PHPMailer/src/Exception.php';
	require $webUIRoot . $libPath . 'PHPMailer/src/PHPMailer.php';
	require $webUIRoot . $libPath . 'PHPMailer/src/SMTP.php';
	$mail = new PHPMailer\PHPMailer\PHPMailer(); //nb for some reason this full path is req here but not in dbProcess
	$msg = "<p>Someone wants to share a Brainbox bookmark with you.</p>
		<p>Click the link to find out more</p>
		<a style=\"font-size:20px\" href=https://$domain/passwordShare.php?f=$fileName&doWhat=process >CLICK HERE</a>";

	$mail->setFrom( $_SESSION['userDefaults']['Email'], $_SESSION['serverUser'] );  
	$mail->addAddress( $emailAddress, $emailName );
	$mail->Subject = "I want to share something on Brainbox";
	$mail->isHTML(true);
  	$mail->Body = $msg;
	//send the email
	if (!$mail->send()) {
	     $message = "<p>" . $mail->ErrorInfo . "</p>";
	} else {
		$message = "<p>An email with a link to share the bookmark has been sent!</p>";
	}

	echo $message;	
	exit;

}
elseif($_REQUEST['doWhat'] == 'process') {

	//if Bob has signed in first and a COOKIE has been set, remove it
	if(isset($_COOKIE['passwordShare'])) {
		setcookie("passwordShare", time()-10);
	}

	//Bob has clicked the link and wants to encrypt the plaintext pwd and create a new bookmark for himself
	(!empty($_REQUEST['f'])) ? 
		$f = $_REQUEST['f'] : 
		die('I need a file reference for the bookmark');

	/*
		nb this is the structure of the file, 3 lines file(filename) rtns ..
		$file[0] = website username 
		$file[1] = plaintext password 
		$file[2] = db id of bookmark
	*/
	//open the tmp file and read into array $file[]
	$path = $uploadPath . $publicDir . $f;
	$file = file($path);
	
	//use Defuse\Crypto\KeyProtectedByPassword;
	require_once ( $webUIRoot. $libPath. "defuse/defuse-crypto.phar" );
	################################
	# encrypt the plaintext password with Bob's key
	################################
	//get Bob's key from the session var
	$userKey = Key::loadFromAsciiSafeString( $_SESSION['serverUserKey'] );
	$encryptedWebPwd = Crypto::encrypt( $file[1], $userKey );	

	#######################
	# COPY the exisitng bookmark
	#######################
	$connection = connectToDb();
	$sql = "SELECT * FROM `files`.`bookmarks` WHERE `bookmarkID` = '{$file[2]}'";
	$query = mysqli_query($connection,$sql);
	$row = mysqli_fetch_assoc($query);
	mysqli_free_result($query);

	//write a query string to INSERT
	$insert = "INSERT INTO `files`.`bookmarks` (`type`,`tag1`,`tag2`,`tag3`,`subject`,`url`,`userName`,`cryptoPass1`,`serveruserID`,`groupID`) 
		VALUES ('{$row['type']}','{$row['tag1']}','{$row['tag2']}','{$row['tag3']}','{$row['subject']}',
		'{$row['url']}','{$file[0]}','$encryptedWebPwd','{$_SESSION['serveruserID']}','{$_SESSION['userDefaults']['dataGroupID']}')";
	$result = mysqli_query($connection,$insert);

	#######################
	# delete the data file
	#######################
	$message = "";
	if( !unlink($path) )
		$message .= "<p>I could not delete the file which contains the password. Please try manually with your file browser.</p>";
		$message .= "<p>Look in the 'Public' folder and delete the file. Then try to share again.</p>";

	if($result) {
		$message .= "<p>I created a new bookmark and password for this website...</p>
		<p>{$row['url']}</p>
		<p>With the user name {$file[0]}</p>
		<p><a class=\"w3-btn w3-round-large colour2 textcolour5\" href=\"/searchList.php?id={$file[2]}&tb=bookmarks\" >View bookmark</a></p>";
	} else {
		$message .= "<p>The new bookmark and password were not saved. You will have to ask the owner to share it again</p>. 
		<p>$insert</p> " . mysqli_error($connection);
	}


	//say thank you if ok
	echo $message;
	exit;
}
else {
	die('You have come here by mistake.');
}
