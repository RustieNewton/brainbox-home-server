#!/usr/bin/php
<?php

/*
	* incoming mail parser is PhpMimeMailParser
		library is https://github.com/php-mime-mail-parser/php-mime-mail-parser
	* outgoing mail code is PHPMailer
		https://github.com/PHPMailer/PHPMailer
*/

//get the config var from ini file
$PATH = '/etc/brainbox/brainbox.ini';
$ini = parse_ini_file($PATH);
$debugging = true;

#PhpMimeMailParser for incoming mail parsing
require_once '/usr/local/bin/vendor/autoload.php';

//outgoing email lib
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require $ini['webUIRoot'] . $ini['libPath'] . 'PHPMailer/src/Exception.php';
require $ini['webUIRoot'] . $ini['libPath'] . 'PHPMailer/src/PHPMailer.php';

#databases and tables required
#emails
$emailsDb = "mailserver";
$emailsTb = "emails";
#contacts
$peopleDb = "people";
$peopleTb = "people";

#FIXME 
# index the text get hash of text and insert index to indexing tb and insert hash to emails tb

//log => leave the log in the web root, many log events are triggered by webui use, not this postfix hook
$LOG = $ini['webUIRoot'] . $ini['logPath'] . $ini['emailLog'];

//start log for new email
file_put_contents( $LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~\n", FILE_APPEND );
file_put_contents( $LOG, "Email received - processing now\n", FILE_APPEND );

$connection = mysqli_connect( $ini['s'], $ini['u'], $ini['p'] );
if(!$connection):
	$err =mysqli_connect_error();
	file_put_contents( $LOG, "email handler could not connect to db, $err\n", FILE_APPEND );
	exit;
endif;

#init parser obj
$Parser = new PhpMimeMailParser\Parser();
// read from stdin
$Parser->setStream(fopen("php://stdin", "r"));

//get recipient
$t = $Parser->getAddresses('to'); //Return an array : [["display"=>"name", "address"=>"test@example.com", false]
$toEmail = $t[0]['address'];
#$toName = $t[0]['display']; we dont use this we look up in our own tables, they will set their own display name for us

//get sender
$f = $Parser->getAddresses('from'); //Return an array : [["display"=>"name", "address"=>"test@example.com", "is_group"=>false]]
$fromName = $f[0]['display'];
$fromEmail = $f[0]['address'];

//nb  $arrayHeaders = $Parser->getHeaders();

//get the message
$date = $Parser->getHeader('date');
$timeSent = date("Y-m-d H:i:s", strtotime($date));
$timeReceived = date("Y-m-d H:i:s", time());
$subject = $Parser->getHeader('subject');
# 3 types of body
#FIXME decide which html to keep
$emailText = $Parser->getMessageBody('text');
// return the html body
$html = $Parser->getMessageBody('html');
// return the html version of the body with the embedded contents like images
$htmlEmbedded = $Parser->getMessageBody('htmlEmbedded'); 

#################
# identify the serveruser from db
################
/*
	match email address with brainbox user or alias
	else bail out
	nb second part of select is more complicated because serveruserID is not in aliases table
	ASSUME THERE IS A MATCH otherwise postfix wouldn't be running this hook
*/
//select db
mysqli_select_db( $connection, $emailsDb );
$sql = "
SELECT `displayName`,`serveruserID` 
	FROM `virtual_users` 
	WHERE `email`='$toEmail'
UNION
SELECT `b`.`displayName`,`a`.`serveruserID` 
	FROM `virtual_aliases` `b` 
	LEFT JOIN `virtual_users` `a` USING(`user_id`) 
	WHERE `b`.`source`='$toEmail'";
$result = mysqli_query($connection, $sql);
if( !$result ):
	file_put_contents( $LOG, "could not find recipient as a brainbox user or alias - unknown email destination\n", FILE_APPEND );
	echo "could not find recipient as a brainbox user or alias - unknown email destination";
	exit;
endif;
$count = mysqli_affected_rows($connection);
if($count == 0):
	//this should never run?
	file_put_contents( $LOG, "No such user and email found on this BrainBox, bailing out\n", FILE_APPEND );
	die('Brainbox says: No such user and email found on this BrainBox');
else:
	$row = mysqli_fetch_assoc($result);
	$serveruserID = $row['serveruserID'];
	$toName = $row['displayName'];
	mysqli_free_result($result);

endif;

###########################################
#blocked senders 
###########################################
try {
	mysqli_select_db( $connection, $emailsDb );
	$sql = "SELECT `email` FROM `blocked`";
	$stmt = mysqli_prepare( $connection, $sql );
	$execute = mysqli_stmt_execute( $stmt );
	$res = mysqli_stmt_get_result( $stmt );
	#iter results
	while( $row = mysqli_fetch_assoc( $res ) ):
		file_put_contents( $LOG, "checking if sender is this blocked sender {$row['email']}\n", FILE_APPEND );
		if( $row['email'] == $fromEmail ):
			//sender is blocked
			file_put_contents( $LOG, "sender $fromEmail is blocked. Quitting\n", FILE_APPEND );
			mysqli_stmt_close( $stmt );
			#close db connx
			mysqli_close($connection);
			exit;
		endif;
	endwhile;
	mysqli_stmt_close( $stmt );
} catch (Exception $err) {
	file_put_contents( $LOG, "blocked sender failed $err, continuing without \n", FILE_APPEND );
}

###########################################
# OUT OF OFFICE handling   
###########################################
try {
	$sql = "SELECT `out_of_office`, `expires`, `message` 
	FROM `out_of_office` 
	WHERE serveruserID=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, "i", $serveruserID );
	$execute = mysqli_stmt_execute( $stmt );
	if( $execute ):
		$res = mysqli_stmt_get_result( $stmt );
		$row = mysqli_fetch_assoc( $res );
		$outOfOffice = $row['out_of_office']; //bool 1 or 0
		$unix = strtotime( $row['expires'] ); // data = datetime YYYY-MM-DD HH:MM:SS
		$message = $row['message']; // html formatted str

		if( $outOfOffice && $unix > time() ):
			#send reply
			try {
				file_put_contents( $LOG, "user IS out of office, expires {$row['expires']}, message is $message \n", FILE_APPEND );
				$mail = new PHPMailer(true); // Passing `true` enables exceptions
				#from
				$mail->setFrom( $t[0]['address'], $t[0]['display'] ); //from email , from name, from their recipient
				#to
				$mail->addAddress( $fromEmail, $fromName ); //to email to name we are returnin a reply
				$mail->Subject = "Out of office";
				$mail->isHTML(true);
				$mail->Body = $message;
				$mail->AltBody = $message;  //'This is the body in plain text for non-HTML mail clients';
				$mail->send();
				file_put_contents( $LOG, "out of office email SUCCESS \n", FILE_APPEND );
			} catch( Exception $err) {
				$report = "OOO Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
				file_put_contents( $LOG, $report);
			}
				
		else:
			file_put_contents( $LOG, "user is NOT out of office \n", FILE_APPEND );
		endif;
	else:
		file_put_contents( $LOG, "ooo failed to get settings, continuing without \n", FILE_APPEND );
	endif;
	mysqli_stmt_close( $stmt );
} catch (Exception $err) {
	file_put_contents( $LOG, "ooo failed $err, continuing without \n", FILE_APPEND );
}

###########################################
# other handling handling   
###########################################

###########################################
# match sender to people table if poss    
###########################################
#fixme handle sender= me
try {
	mysqli_select_db( $connection, $peopleDb );
	$query =  "
	   SELECT `personID`,`personName`
	   FROM `people`
	   LEFT JOIN `data` 
	   USING (`personID`)
	   WHERE `addressValue` = '$fromEmail' ";
	$result = mysqli_query($connection, $query);
	if( $result ):
		$count = mysqli_affected_rows($connection);
		# WE HAVE  a match
		if( $count == 1 ):
			$row = mysqli_fetch_assoc($result);
			$personID = $row['personID'];
			$fromName = $row['personName']; //use our saved name for this email, may be diff to email display name
		elseif( strtolower( $fromName ) == "russell newton" ):
			file_put_contents( $LOG, "i am sending an email to myself \n", FILE_APPEND );
			$personID = null;
		else:
			//add the bastard to our people records, we want it all and we want it now
			$sql = "INSERT INTO `$peopleTb` (`personName`) VALUES (?)";//tested and ok
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "s", $fromName );
			$execute = mysqli_stmt_execute( $stmt );
			$insertID = mysqli_insert_id( $connection );
			mysqli_stmt_close( $stmt );
			#add data to address data tb
			$label = "Email"; //from labels table
			$sql = "INSERT INTO `data` ( `personID`, `addressLabel`, `addressValue`) 
			VALUES (?,?,?)";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "iss", $insertID, $label, $fromEmail );
			$execute = mysqli_stmt_execute( $stmt );
			mysqli_stmt_close( $stmt );
			$personID = $insertID;
			// $fromName  is the email display name, nothing to set here
			file_put_contents( $LOG, "added new contact to people after receiving new email \n", FILE_APPEND );
		endif;
		mysqli_free_result($result);
	else: 
		$personID = null;
		file_put_contents( $LOG, "finding sender i peoplple table failed using null for person id \n", FILE_APPEND );
	endif;
} catch ( Exception $err) {
	file_put_contents( $LOG, "matching sender failed $err\n", FILE_APPEND );
	#close connx
	mysqli_close($connection);
	exit;
}

############################################
# save attached files to fs
###########################################
// false = exclude inline attachments aka images etc
// return all attachments saved in the directory (INCLUDING inline attachments)
#$parser->saveAttachments('/path/to/save/attachments/');
# there are other saving policies see https://github.com/php-mime-mail-parser/php-mime-mail-parser
$homeDirectory = false;
$groupID = false;
			//get user dir and sharing
			try {

				//fetch user dir and sharing fm db
				mysqli_select_db( $connection, "pwd" );
				$sql = "
					SELECT `homeDirectory`, `groupID`
					FROM `pwd`.`users` 
					JOIN  `mailserver`.`sharing` USING (`serveruserID`)
					WHERE `serveruserID` = $serveruserID ";
				$result = mysqli_query($connection, $sql);
				if( $result ):
					$count = mysqli_affected_rows($connection);
					if($count == 0):
						file_put_contents( $LOG, "no matches for default email sharing group and server user name for user\n", FILE_APPEND );
					else:
						$row = mysqli_fetch_assoc($result);
						$groupID = $row['groupID'];
						$homeDirectory = $row['homeDirectory'];
						mysqli_free_result($result);
					endif;
				endif;
				
			} catch( Exception $err ) {
					file_put_contents( $LOG, "handlng attached files failed $err, continue without\n", FILE_APPEND );
			}
if($homeDirectory) {
	$saveDir = $ini['uploadPath'] . $homeDirectory . DIRECTORY_SEPARATOR . $ini['emailAttDir'] ;
	$dbPath =  $ini['aliasPath'] .  $homeDirectory . DIRECTORY_SEPARATOR . $ini['emailAttDir'] ; //has trailing /
	if($debugging) file_put_contents( $LOG, "using this dir to save email attachment $saveDir \n", FILE_APPEND );
	$Parser->saveAttachments( $saveDir, false );
} else {
	if($debugging) file_put_contents( $LOG, "could not get user homme dir, cannot save attachments \n", FILE_APPEND );
}



#############################################
#INSERT new email
#############################################
try {
	mysqli_select_db( $connection, $emailsDb );

	//FIXME no fromName, just personID
	//nb altered emails tb to accept emojies in Oct 2022

	#set direction flag LAST PIECE OF DATA
	$direction= "in";
	$sql = "INSERT INTO `$emailsTb`
	( `serveruserID`,`groupID`,`personID`,`timeSent`,`timeReceived`,`fromName`,`fromEmail`,`toName`,`toEmail`,
	`subject`,`html`,`emailText`,`direction` ) VALUES 
	 (?,?,?,?,?,?,?,?,?,?,?,?,?)";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt,'iiissssssssss', $serveruserID, $groupID, $personID, $timeSent, $timeReceived, $fromName, $fromEmail,
	$toName, $toEmail, $subject, $htmlEmbedded, $emailText, $direction );
	$execute = mysqli_stmt_execute( $stmt );

	#save attachments if ok
	if( $execute ):
		//get last insert id
		$emailID = mysqli_insert_id( $connection );
		if( $debugging ) file_put_contents( $LOG, "got an insert id for email $emailID\n", FILE_APPEND );
	
		//close the last stmt
		mysqli_stmt_close( $stmt );
	
		################################################
		# INSERT attachment paths && save files to fs
		################################################
		$attachments = $Parser->getAttachments();
		if( count( $attachments ) > 0 ) {

			//insert
			try {
				if( $debugging ) file_put_contents( $LOG, "saving attatchments\n", FILE_APPEND );

				// Get an array of Attachment file names from $Parser and loop thro create dest paths
				$saveDir = $ini['uploadPath'] . $homeDirectory . DIRECTORY_SEPARATOR . $ini['emailAttDir'] ;
				$dbPath =  $ini['aliasPath'] .  $homeDirectory . DIRECTORY_SEPARATOR . $ini['emailAttDir'] ; //has trailing /

				//prepare to insert attachment paths to  fs.fs
				if( $debugging ) file_put_contents( $LOG, "inserting attatchments to fs tb and mailserver attachments tb\n", FILE_APPEND );
				$sql1 = "INSERT INTO `fs`.`fs` (`filePath`,`serveruserID`,`groupID`, `filesize`,`contentType`) VALUES (?,?,?,?,?)";
				$stmt1 = mysqli_prepare( $connection, $sql1 );
				//prepare to insert to attachments table query
				$sql2 = "INSERT INTO `mailserver`.`attachments` (`emailID`,`fsID`) VALUES (?,?)";
				$stmt2 = mysqli_prepare($connection, $sql2);

				#iter attached files
				foreach ( $attachments as $attachment ):
			
					$filename = $attachment->getFilename();
					$path = $dbPath . $filename;		
					$contentType = $attachment->getContentType();// return image/jpeg
					$filesize = filesize($path); //php native func
					#nb can save 1 by 1
					//$attachment->save('/path/to/save/myattachment/', Parser::ATTACHMENT_DUPLICATE_SUFFIX);

					if( $debugging ) file_put_contents( $LOG, "link to file for attachment is $path \n", FILE_APPEND );
					#commit off because we need both tb to insert ok
					mysqli_autocommit( $connection, false );
					mysqli_stmt_bind_param( $stmt1,'siiis', $path, $serveruserID, $groupID, $filesize, $contentType  );
					$execute = mysqli_stmt_execute( $stmt1 );
					if( $execute == false ):
						//log it
						file_put_contents( $LOG, "could not add attachment to fs.fs  \n", FILE_APPEND );
						continue;
					endif;
					//get fs insert id
					$fsID = mysqli_insert_id( $connection );
			
					//add to attachments table
					mysqli_stmt_bind_param( $stmt2, "ii", $emailID, $fsID );
					$execute = mysqli_stmt_execute( $stmt2 );
					if( $execute ):
						//log it
						file_put_contents( $LOG, "added attachment to fs.fs  \n", FILE_APPEND );
						mysqli_commit($connection);
					else:
						//log it
						file_put_contents( $LOG, "could not add attachment to attachments tb, rolling back  \n", FILE_APPEND );
						mysqli_rollback($connection);
					endif;
				endforeach;
			
				//close any open statements
				if($stmt1):
					mysqli_stmt_close( $stmt1 );
				endif;
				if($stmt2):
					mysqli_stmt_close( $stmt2 );
				endif;
			} catch (Exception $err) {
				if( $debugging ) file_put_contents( $LOG, "saving attatchments failed $err\n", FILE_APPEND );
			}
		} 
		else {
			if( $debugging ) file_put_contents( $LOG, "no  attatchments to save\n", FILE_APPEND );
		}
		
	else:
		//log it
		file_put_contents( $LOG, "Brainbox says: could not add email to database\n", FILE_APPEND );
	endif;
} catch (Exception $err ) {
	file_put_contents( $LOG, "email insert failed $err\n", FILE_APPEND );
	#close connx
	mysqli_close($connection);
	exit;
}

//log it
file_put_contents( $LOG, "email processed\n", FILE_APPEND );
#close statement if we left it open
//if( $stmt ) mysqli_stmt_close( $stmt );
#close connx
mysqli_close($connection);

?>
