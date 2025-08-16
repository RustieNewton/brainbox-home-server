<?php
/*
	program location
		/apps/email/email-ep.php

	REQUEST client 
		various UI making  AJAX calls to this process
		call is sent by both POST AND GET, hence the use of REQUEST
	returns
		errors  	default = 'none' else ... what went wrong
		insertID  for an insert
		array of data
	the PHP mail parsing lib readme and src code is here//
	https://github.com/php-mime-mail-parser/php-mime-mail-parser
	includes clear instructions how to configure POSTFIX to call a PHP webhook to run when an email arrives
*/

//set the output format, nb must be here, as functions below may return json and exit
header( 'Content-Type: application/json' );

include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; // starts a session, generates $ini arr from /etc/brainbox/brainbox.ini
include $webUIRoot. $libPath . "epFunctions.php";
include $webUIRoot. $libPath . "dbFunctions.php";
include $webUIRoot. $libPath . "logFunctions.php";
require_once  $ini['webUIRoot'] .  "vendor/autoload.php"; //webUIRoot incl trailing /

//email lib
//read the readme example very clear in PHPMailer src dir, it is very good
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// require $webUIRoot . $libPath . 'PHPMailer/src/Exception.php';
// require $webUIRoot . $libPath . 'PHPMailer/src/PHPMailer.php';
//require $webUIRoot . $libPath . 'PHPMailer/src/SMTP.php';


checkSignIn(); // exits/bails if no session set, no output

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command

//set debug
$debug = false;

//log
$LOG = "./logs/email.log";  
//err reporting
error_reporting(E_ALL);         // Report all types of errors
ini_set('display_errors', 1);   //  errors in output
ini_set('log_errors', 1);       // Log errors
ini_set('error_log', $LOG);     // Send errors to your defined log file

//set default reply
$json ="{ \"errors\":\"none\" }";

//set the db
$peopleDb = "people";
$peopleTb = "people";
$addressTb = "data";
$emailDb = "mailserver";
$stmt = null;
$connection = checkForDbConnection( $ini, $emailDb ); //returns conn, or bails with json

//FIXME THIS IS SHIT
//the groups query seems to have been dropped, so set something true if it is missing
if( !$_SESSION['groupsQuery'] ){
	$_SESSION['groupsQuery'] = "1=1";
}
switch( $_REQUEST['command'] ):

	//get emails
	case "search-email-content":
		$q = "%{$_REQUEST['q']}%";
		$sql = "SELECT emailID,`subject`,fromName,fromEmail,toEmail 
		 FROM `emails` 
		WHERE (
			`subject` LIKE ?
			OR `emailText` LIKE ?
			OR `html` LIKE ?
			OR `tags` LIKE ? 
			)
		AND {$_SESSION['groupsQuery']}
		AND `isDeleted`=0 ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ssss", $q,$q,$q,$q );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();	
		else:
			$res = mysqli_stmt_get_result( $stmt );
			$json = parseData( $res ); 	
		endif;
		break;
	case "fetch-user-email-addresses":
		$sql = "SELECT `virtual_users`.`email` AS `fromEmail`,
		`virtual_aliases`.`source` AS `fromEmail`, 
		`virtual_users`.`displayName` AS `fromName`, 
		`virtual_aliases`.`displayName` AS `fromName` 
		FROM `virtual_users` 
		JOIN `virtual_aliases` USING (`user_id`) 
		WHERE `virtual_users`.`serveruserID`=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();	
		else:
			$res = mysqli_stmt_get_result( $stmt );
			$json = parseData( $res ); 	
		endif;
		break;
	case "fetch-emails-by-label":
		//the None option returns -1 value, but in emails tb are NULL if not 
		if( $_REQUEST['labelID'] == -1 ):
			$idStr 	= " `labelID` IS NULL ";
		else:
			$idStr = " `labelID`=? ";
		endif;
		
		$sql = "SELECT emailID,`subject`,fromName,fromEmail,toEmail
		FROM `emails` 
		LEFT JOIN `labels` USING (`labelID`) 
		WHERE $idStr
		AND isDeleted=0
		AND {$_SESSION['groupsQuery']}";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['labelID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot fetch emails for this label\" }";	
		else:
			$res = mysqli_stmt_get_result( $stmt );
			$json = parseData( $res ); 	
		endif;
		break;
	case "fetch-email-by-id":
		//FIXME need to sort group sharing
		$sql = "SELECT *
		FROM emails
		LEFT JOIN `attachments` USING (`emailID`) 
		LEFT JOIN `fs`.`fs` USING(`fsID`) 
		WHERE emailID=? 
		AND `emails`.`serveruserID` = {$_SESSION['serveruserID']} 
		AND `emails`.`isDeleted`=0
		"; 
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['emailID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$dbErr = mysqli_error($connection);
			$json ="{ \"errors\":\"$dbErr\" }";	
		else:
			$json = parseData( $res ); 	
		endif;
		break;
	case "fetch-unlabelled":
		$sql = "SELECT emailID,`subject`,fromName,fromEmail,toEmail 
		FROM `emails` 
		WHERE isDeleted=0
		AND labelID IS NULL		
		AND {$_SESSION['groupsQuery']}
		ORDER BY timeSent DESC "; //out = email out, NULL = email in
		$stmt = mysqli_prepare( $connection, $sql );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot fetch sent emails\" }";	
		else:
			$json = parseData( $res ); 	
		endif;
		break;
	case "fetch-sent":
		$sql = "SELECT emailID,`subject`,fromName,fromEmail,toEmail 
		FROM `emails` 
		WHERE direction='out' 
		AND isDeleted=0
		AND {$_SESSION['groupsQuery']}
		ORDER BY timeSent DESC "; //out = email out, NULL = email in
		$stmt = mysqli_prepare( $connection, $sql );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot fetch sent emails\" }";	
		else:
			$json = parseData( $res ); 	
		endif;
		break;
	case "fetch-binned":
		$sql = "SELECT emailID,`subject`,fromName,fromEmail,toEmail 
		FROM `emails` 
		WHERE isDeleted=0
		AND {$_SESSION['groupsQuery']}
		ORDER BY timeSent DESC ";
		$stmt = mysqli_prepare( $connection, $sql );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot fetch binned emails\" }";	
		else:
			$json = parseData( $res ); 	
		endif;
		break;
	case "fetch-unread":
		$sql = "SELECT emailID,`subject`,fromName,fromEmail,toEmail 
		FROM `emails` 
		WHERE isRead=0
		AND isDeleted=0
		AND {$_SESSION['groupsQuery']}
		ORDER BY timeSent DESC";
		logIt($LOG, $sql);
		$stmt = mysqli_prepare( $connection, $sql );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot fetch unread emails\" }";	
		else:
			$json = parseData( $res ); 	
		endif;
		break;
	case "fetch-starred":
		$sql = "SELECT emailID,`subject`,fromName,fromEmail,toEmail 
		FROM `emails` 
		WHERE isStarred=1		
		AND isDeleted=0
		AND {$_SESSION['groupsQuery']}
		ORDER BY timeSent DESC ";
		$stmt = mysqli_prepare( $connection, $sql );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot fetch starred emails\" }";	
		else:
			$json = parseData( $res ); 	
		endif;
		break;
	case "fetch-unstarred":
		$sql = "SELECT emailID,`subject`,fromName,fromEmail,toEmail 
		FROM `emails` 
		WHERE isStarred=1		
		AND isDeleted=0
		AND {$_SESSION['groupsQuery']}
		ORDER BY timeSent DESC ";
		$stmt = mysqli_prepare( $connection, $sql );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot fetch starred emails\" }";	
		else:
			$json = parseData( $res ); 	
		endif;
		break;
	case "fetch-read":
		$sql = "SELECT emailID,`subject`,fromName,fromEmail,toEmail 
		FROM `emails` 
		WHERE isRead=1		
		AND isDeleted=0
		AND {$_SESSION['groupsQuery']}
		ORDER BY timeSent DESC ";
		$stmt = mysqli_prepare( $connection, $sql );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot fetch starred emails\" }";	
		else:
			$json = parseData( $res ); 	
		endif;
		break;
	//update email
	case "mark-as-read":
		$sql = "UPDATE `emails` SET `isRead`=1 WHERE emailID=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['emailID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"Cannot mark email as read\"}";				
		endif;
		break;
	case "mark-as-unread":
		$sql = "UPDATE `emails` SET `isRead`=0 WHERE emailID=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['emailID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"Cannot mark email as unread\"}";				
		endif;
		break;
	case "mark-as-starred": //1 arg
		$sql = "UPDATE `emails` SET `isStarred`=1 WHERE emailID=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['emailID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"Cannot add star to email\"}";				
		endif;
		break;
	case "mark-as-unstarred":
		$sql = "UPDATE `emails` SET `isStarred`=0 WHERE emailID=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['emailID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"Cannot unstar the email\"}";				
		endif;
		break;
	case "update-email-for-label":
		$sql = "UPDATE `emails` SET `labelID`=? WHERE `emailID`=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ii", $_REQUEST['labelID'], $_REQUEST['emailID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot change the email label\"}";				
		endif;
		break;
	//send
	case "send-email":
		#validate
		if( empty($_REQUEST['fromEmail']) || empty($_REQUEST['toEmail']) || empty($_REQUEST['subject'])  ):
			$json ="{ \"errors\":\"no emails or subject or body detected, please try harder\" }";
			break;
		endif;
		
		//set timeSent
		$_REQUEST['timeSent'] = date( "Y-m-d H:i:s" );

		//get toName from people db 
		//FIXME THIS IS SO WRONG IT HURTS
		/*
		$sql = "SELECT `personName` FROM `$peopleDb`.`$peopleTb` 
				JOIN `$peopleDb`.`$addressTb` USING (`personID`)
				WHERE `$addressTb`.`addressValue` = '{$_REQUEST['toEmail']}' ";
		$result = mysqli_query($connection, $sql);
		if(!$result) {
			$dbErr =  mysqli_error($connection);
			$json = "{\"errors\":\"$dbErr\"}";
			//log
			$logMessage = "{$_REQUEST['timeSent']} failed to connect to email db, while sending email to {$_REQUEST['toName']}, {$_REQUEST['toEmail']}, err was $dbErr \n";
			file_put_contents( $LOG, $logMessage , FILE_APPEND );
			break;
		}
		$a = mysqli_fetch_assoc($result);
		mysqli_free_result($result);
		if(mysqli_affected_rows($connection) == 0):
				$_REQUEST['toName'] = NULL;
		else:
				$_REQUEST['toName'] = $a['personName'];
		endif;
		*/
		
		//get from name, use the email from user defaults captured above
		/*
		$sql = "SELECT `displayName` FROM `$emailDb`.`virtual_users` WHERE `email` = '{$_REQUEST['fromEmail']}'
				UNION SELECT `displayName` FROM `$emailDb`.`virtual_aliases` WHERE `source` = '{$_REQUEST['fromEmail']}'";
		$result = mysqli_query($connection, $sql);
		$c = mysqli_fetch_assoc($result);
		mysqli_free_result($result);
		if(!$result) {
			$dbErr =  mysqli_error($connection);
			$json = "{\"errors\":\"$dbErr\"}";
			//log
			$logMessage = "{$_REQUEST['timeSent']} failed to connect to email db, while sending email to {$_REQUEST['toName']}, {$_REQUEST['toEmail']}, err was $dbErr \n";
			file_put_contents( $LOG, $logMessage , FILE_APPEND );
			break;
		}
		if(mysqli_affected_rows($connection) == 0):
			die('I could not find your name email. Fundamental problem.');
		else:
			//set new post var to process in foreach loop
			$_REQUEST['fromName'] = $c['displayName'];
		endif;
		*/

		// Now create a message
		try {
			$mail = new PHPMailer(true); // Passing `true` enables exceptions
			$mail->setFrom($_REQUEST['fromEmail'], $_REQUEST['fromName']);
			$mail->addAddress($_REQUEST['toEmail'], $_REQUEST['toName']);
			//copies and blind copies
			if(!empty($_REQUEST['cc']))  $mail->AddCC($_REQUEST['cc']);
			if(!empty($_REQUEST['bcc'])) $mail->AddBCC($_REQUEST['bcc']);
			$mail->Subject = $_REQUEST['subject'];
			$mail->isHTML(true);
			$mail->Body = $_REQUEST['messageHTML'];
			//FIXME allow user to send plaintext, toggle button and extract plaintext, and send flag to server
			//if( flag from user ) { process raw text } else { set null }
			//collect for db
			$emailText = null; //$emailText = 
			//add it to the email
			//$mail->AltBody; 
			//if a file is submitted to attach to email
				// PROVE files exists first elese error
			if (isset($_FILES['email_attach']) && is_array($_FILES['email_attach']['name']) && $_FILES['email_attach']['error'][0] !== UPLOAD_ERR_NO_FILE) {

				//Attach multiple files one by one
				for ($ct = 0; $ct < count($_FILES['email_attach']['tmp_name']); $ct++) {

					// Don't trust provided filename - same goes for MIME types
					// See http://php.net/manual/en/features.file-upload.php#114004 for more thorough upload validation
					//nb THIS NEXT LINE DOES NOT LOOK RIGHT, TEMPNAM ??
					$uploadfile = tempnam(sys_get_temp_dir(), hash('sha256', $_FILES['email_attach']['name'][$ct]));
					$filename = $_FILES['email_attach']['name'][$ct];

					if (move_uploaded_file($_FILES['email_attach']['tmp_name'][$ct], $uploadfile)) {
						$mail->addAttachment($uploadfile, $filename);
					}
					else {
						$message .= 'Failed to move file to ' . $uploadfile;
					}
				}		
			}			

			//if a file has been selected from the Brainbox, handle it
			if(isset($_REQUEST['server_email_attach'])) {
				$realFilePath = str_replace($aliasPath,$uploadPath, $_REQUEST['server_email_attach']);
				$fileName = basename($_REQUEST['server_email_attach']);
				$_REQUEST['filePath'] = $_REQUEST['server_email_attach'];  //for db ie /hdd/documents
				unset($_REQUEST['server_email_attach']);
				if( is_file($realFilePath)) {
					if($fileToAttach = file_get_contents($realFilePath)) {
						$mail->addAttachment($realFilePath, $fileName);  //using real path to /srv/usb/documents
					}
					else {
						//FIXME do something!
					}					
				}

			}
			$SENT = $mail->send();
			logIt($LOG, "email sent to {$_REQUEST['toEmail']}");
		} catch (Exception $e) {
			$report = 'Message could not be sent. Mailer Error: '. $mail->ErrorInfo;
			logIt($LOG, $report );
			$json = "{\"errors\":\"failed to send\"}";
			break;
		}

		//sharing expect group id
		//expect labels id
		//collect serveruser id from session
		//ignore person id for now , need either that or name but not both 
		//FIXME where do we run the indexing and create a hash id ??
		//tags, will be reced

		//direction
		$direction = "out"; //in or out


		// FIXME the labels sysjtem is shit
		####################################################
		# label id 
		####################################################
		if( $_REQUEST['labelID'] == 0 ) {
			$labelID = 999; //NO label, it is listed in the table
		} else {
			$labelID = $_REQUEST['labelID'];
		}

		//send the email
		if( !$SENT ):
			#send json error
			$err =  $mail->ErrorInfo ;
			$json = "{\"errors\":\"$err\"}";
			//log
			$logMessage = "{$_REQUEST['timeSent']} failed to send email to {$_REQUEST['toName']}, {$_REQUEST['toEmail']}, PHPMailer reported this: $err \n";
			file_put_contents( $LOG, $logMessage , FILE_APPEND );
		else:
			//add to db

			//FIXME tie this up with contacts WE EITHER NEED A PERSONID OR ... A TO NAME BUT NOT BOTH   	
			$sql = "INSERT INTO emails 
			( serveruserID, groupID, labelID, timeSent, toName, toEmail, fromName, fromEmail, cc, bcc, tags,  
			`subject`, html, emailText, direction ) 
			VALUES ( ?,?,?,?,?,?,?,?,?,?,?,?,?,?,? )";
			$stmt = mysqli_prepare( $connection ,$sql ); //$_SESSION['serveruserDefaults']['emailDefault']
			mysqli_stmt_bind_param( $stmt, "iiissssssssssss", 
			$_SESSION['serveruserID'], 
			$_REQUEST['groupID'], 
			$labelID, 
			$_REQUEST['timeSent'], 
			$_REQUEST['toName'],
			$_REQUEST['toEmail'], 
			$_REQUEST['fromName'], 
			$_REQUEST['fromEmail'], 
			$_REQUEST['cc'], 
			$_REQUEST['bcc'], 
			$_REQUEST['tags'], 
			$_REQUEST['subject'], 
			$_REQUEST['messageHTML'], 
			$emailText,
			$direction );
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				//report to client
				$dbErr = mysqli_error( $connection );
				$json ="{ \"errors\":\"cannot add email to database, $dbErr\", \"dbErr\":\"$dbErr\" }";
				//log
				file_put_contents( $LOG, "tried and failed to send an email", FILE_APPEND );
			else:
				//get insert id
				$insertID = mysqli_insert_id( $connection );
				//rtn it
				$json ="{ \"errors\":\"none\", \"insertID\": $insertID }";
				//log
				$logMessage = "email to {$_REQUEST['toEmail']} added to db";
				logIt( $LOG, $logMessage);
			endif;

			//TODO check if the person emailed is in people db	eg derek.mcauley@nottingham.ac.uk
			$sql = "SELECT 1 FROM `$peopleDb`.`$addressTb` WHERE `addressValue` = '{$_REQUEST['toEmail']}'";
			$query = mysqli_query($connection,$sql);
			if( mysqli_affected_rows($connection) == 0 ):
				#json errors:none, personToAdd:name....,. 
				//this person is not in our db, ask user to add it
				//$message .= "<p>This person is not in your people database. Do you want to add them?</p>";
				//$message .= "<a href=\"/peopleAddnew.php\"><button class=\"w3-btn w3-round-large colour4 textcolour5\">Yes</button></a>";
			endif;	
		endif;
		break;
	//bin or delete
	case "bin-email":
		$sql = "UPDATE `emails` SET `isDeleted`=1 WHERE emailID=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['emailID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot put the email in the dustbin\"}";				
		endif;
		break;
	case "unbin-email":
		$sql = "UPDATE `emails` SET `isDeleted`=0 WHERE emailID=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['emailID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot restore email from the dustbin\"}";				
		endif;
		break;
	case "delete-email":
		$sql = "DELETE FROM `emails` WHERE emailID = ?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['emailID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot delete email\"}";
		endif;		
		break;
	//blocked emails
	case "get-blocked":
		$sql = "SELECT blockID, email AS blockedEmail 
		FROM `blocked` WHERE serveruserID =? ";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot fetch blocked emails\" }";	
		else:
			$json = parseData( $res ); 	
		endif;
		break;
	case "set-blocked";
		$sql = "INSERT INTO `blocked` (email,serveruserID) VALUES (?,?) ";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "si", $_REQUEST['email'], $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot set database to block this email\" }";		
		endif;
		break;
	case "delete-blocked":
		$sql = "DELETE FROM blocked WHERE blockID = ? ";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['blockID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot delete blocked email\" }";		
		endif;
		break;
	//out of office
	case "get-out-of-office";
		$sql = "SELECT 
		`out_of_office`, DATE(`expires`) AS expires_date, TIME(`expires`) AS expires_time, `message` 
		FROM `out_of_office` 
		WHERE serveruserID=?"; 
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot get out of office details\"}";	
		else:
			$res = mysqli_stmt_get_result( $stmt );
			$json = parseData( $res ); 	
		endif;
		break;
	case "create-out-of-office";
		$sql = "INSERT INTO `out_of_office` ( `serveruserID`, `out_of_office`,`expires`,`message` )
		VALUES ( ?,?,?,? )";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "iiss", $_SESSION['serveruserID'], $_REQUEST['out_of_office'],
		$_REQUEST['expires'], $_REQUEST['message'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot add out of office feature\" }";		
		endif;
		break;
	case "update-out-of-office":
		$sql = "UPDATE `out_of_office` SET `expires`=?,`message`=? WHERE serveruserID=?";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "ssi", $_REQUEST['expires'], $_REQUEST['message'], $_SESSION['serveruserID']);
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot update out of office details\" }";		
		endif;
		break;
	case "set-out-of-office";
		$sql = "UPDATE `out_of_office` SET `out_of_office`=1 WHERE serveruserID=? ";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot turn on out of office feature\" }";		
		endif;
		break;
	case "unset-out-of-office":
		$sql = "UPDATE `out_of_office` SET `out_of_office`=0 WHERE serveruserID=? ";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot turn off out of office feature\" }";		
		endif;
		break;
	//custom footer
	case "create-custom-footer":
		$sql = "INSERT INTO `custom_footer` ( `serveruserID`, `footerContent` )
		VALUES ( ?,? )";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "is", $_SESSION['serveruserID'], $_REQUEST['footerContent'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot create new custom footer feature\" }";		
		endif;
		break;
	case "update-custom-footer":
		$sql = "UPDATE `custom_footer` SET `footerContent`=? WHERE `serveruserID`=?";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "si", $_REQUEST['footerContent'], $_SESSION['serveruserID']);
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot update custom footer details\" }";		
		endif;
		break;
	case "get-custom-footer":

		$sql = "SELECT `isSelected`, `footerContent` FROM `custom_footer` WHERE `serveruserID`={$_SESSION['serveruserID']}"; 
		$stmt = mysqli_prepare( $connection ,$sql );
		//mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot get custom footer details\"}";	
		else:
			mysqli_stmt_store_result( $stmt );
			if( mysqli_stmt_num_rows( $stmt ) == 1 ):
				$res = mysqli_stmt_get_result( $stmt );
				while ( $row = mysqli_fetch_assoc( $res) ):
					echo $row;
				endwhile;
				
				exit;

				$json = parseData( $res );
			else:
				$json = "{ \"errors\":\"none\", \"data\":[] }";
			endif;
			 	
		endif;
		break;
	case "set-custom-footer";
		$sql = "UPDATE `custom_footer` SET `isSelected`=1 WHERE `serveruserID`=? ";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot turn on custom footer feature\" }";		
		endif;
		break;
	case "unset-custom-footer":
		$sql = "UPDATE `custom_footer` SET `isSelected`=0 WHERE `serveruserID`=? "; 
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_SESSION['serveruserID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot turn off custom footer feature\" }";		
		endif;
		break;
	//attachments
	case "browse-attachments":
		#validate data
		if( empty( $_REQUEST['limit'] ) ):
			//set default
			$n = 50; //FIXME this could be put in brainbox.ini and apply to all fetches of this kind
		else:
			$n = $_REQUEST['limit'];
		endif;
		if( empty( $_REQUEST['offset'] ) ):
			$o = 0;
		else:
			$o = $_REQUEST['offset'];
		endif;
		$sql = "SELECT *  FROM `attachments` JOIN `fs`.`fs` USING (`fsID`)
		ORDER BY `emailID`
		LIMIT ? OFFSET ?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ii", $n, $o );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();			
		else:
			$res = mysqli_stmt_get_result( $stmt );
			$json = parseData( $res ); 	
		endif;
		break;
	//accounts
	case "fetch-accounts":
		$sql = "SELECT * FROM `labels` ";
		$stmt = mysqli_prepare( $connection ,$sql );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot fetch labels\" }";	
		else:
			$json = parseData( $res ); 	
		endif;
		break;
	case "add-email-account":
		//TODO need to update the email table AND change anything on POSTFIX ??
		$sql = "INSERT INTO virtual_users (domain_id,serveruserID,email,displayName) VALUES (?,?,?,?) ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iiss", $_REQUEST['domain_id'],$_SESSION['serveruserID'],$_REQUEST['email'],$_REQUEST['displayName'] );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json ="{ \"errors\":\"cannot fetch labels\" }";	
		else:
			$json = parseData( $res ); 	
		endif;
		
		break;
	case "add-alias-email":
		//TODO update alias table
		
		break;		
	//nb there is no update, or edit for emails
	case "delete-account":	

		break;
	//labels
	case "get-labels":
		$sql = "SELECT labelID,labelName FROM `labels` ";
		$stmt = mysqli_prepare( $connection ,$sql );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot fetch labels\" }";	
		else:
			$res = mysqli_stmt_get_result( $stmt );
			$json = parseData( $res ); 	
		endif;
		break;
	case "update-label":
		$sql = "UPDATE `labels` SET `labelName`=? WHERE labelID=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "si", $_REQUEST['labelName'], $_REQUEST['labelID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot change the email label name\"}";				
		endif;
		break;
	case "add-label":
		$sql = "INSERT INTO `labels` (`labelName`) VALUES (?)"; 
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "s", $_REQUEST['labelName'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot add label\"}";	
		else:
			$insertID = mysqli_insert_id( $connection );
			$json ="{ \"errors\":\"none\", \"insertID\": $insertID }";	
		endif;
		break;
	case "delete-label":
		$sql = "DELETE FROM `labels` WHERE labelID=? "; 
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['labelID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{\"errors\":\"cannot delete label\"}";				
		endif;
		break;
	//logs
	case "get-log-list":
		//use scandir
		//rtn an JSON list of log paths
		$logs = array_slice( scandir("./logs"), 2 ); //list of file names only
		//numbered 1 dim arr of file names
		$data = json_encode($logs);
		$json = "{ \"errors\": \"none\", \"data\": $data }";
		break;
	case "get-log-content":
		//data recd = log filename of the desired log in logs dir
		//validate logPath
		if( !$_REQUEST['filename'] ):
			$json = "{ \"errors\": \"no log filename supplied\"}";
			break;
		endif;
		//create relative real filepath
		$realpath = "./logs/{$_REQUEST['filename']}";
		//get log contents
		$contents = file_get_contents($realpath);
		//check for empty file
		if( strlen($contents) < 10 ):
			$json = "{ \"errors\":\"empty file\" }";
		else:
			//URL encode, nb must use rawurlencode() not urlencode, otherwise space char handling goes awry and does not work with javascript decodeURIComponent()
			$encodedContents = rawurlencode( $contents ); 
			//write file contents to JSON data str
			$json = "{ \"errors\":\"none\", \"data\":\"$encodedContents\" }";
		endif;
		break;
	default:
		//
		$json = "{ \"errors\": \"please stop Dave, I'm frightened.\" }";				

endswitch;

//close statment
if( $stmt ) mysqli_stmt_close( $stmt );
//close the connection
mysqli_close( $connection );

//return the result
echo $json;
