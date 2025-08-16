<?php

/*

db

	* for documents
	MariaDB [files]> DESC documents;
	+------------------+----------------------+------+-----+-------------------+-----------------------------+
	| Field            | Type                 | Null | Key | Default           | Extra                       |
	+------------------+----------------------+------+-----+-------------------+-----------------------------+
	| id               | int(8)               | NO   | PRI | NULL              | auto_increment              |
	| timeCreated      | datetime             | YES  |     | CURRENT_TIMESTAMP |                             |
	| timeUpdated      | datetime             | YES  |     | CURRENT_TIMESTAMP | on update CURRENT_TIMESTAMP |
	| tag1             | varchar(50)          | YES  | MUL | None              |                             |
	| tag2             | varchar(50)          | YES  | MUL | None              |                             |
	| tag3             | varchar(200)         | NO   |     | NULL              |                             |
	| personName       | varchar(255)         | YES  | MUL | NULL              |                             |
	| serveruserID     | int(11)              | YES  |     | NULL              |                             |
	| groupID          | int(11)              | YES  |     | NULL              |                             |
	| groupPermissions | enum('r-','rw')      | NO   |     | r-                |                             |
	| subject          | varchar(256)         | NO   | MUL | NULL              |                             |
	| filePath         | varchar(500)         | NO   |     | NULL              |                             |
	| url              | varchar(200)         | YES  |     | NULL              |                             |
	| isDeleted        | enum('true','false') | NO   |     | false             |                             |
	| timeDeleted      | datetime             | NO   |     | NULL              |                             |
	+------------------+----------------------+------+-----+-------------------+-----------------------------+
	get an array of filepaths

	check mime type
	check extension
	check for executables
	check for viruses
	if img 
		check for text with tesseract ocr and 
		if no text, mv to graphics, 

	read filename => subject
	read parent dir names => tag3
	read file a time file c time
	get text content 
		unpack .odt .docx, read meta data
		.pdf with pdfreader 
	index text content
		several steps
	add inverted index to db
	
	check the files.documents table for the filename 
	
*/

################################################################  
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";

//connect to db
$connection = connectToDb();
if(!$connection) die("I could not connect to the database. The error was :\n" . mysqli_connect_error());

//set up variables
$groupID = $_SESSION['userDefaults']['docGroupID'];
$db = "files";
$tb = "documents";

//get an array of file paths from documents dir
$dirPath = $uploadPath . $documentsDir;
$filesArray = getFilePaths($dirPath);

//get a list of filePaths from db in an array
$dbFilesArray = selectFromDb($db,$tb,'filePath','1=1');

foreach($filesArray as $filePath) {

	//$filePath is the true filepath on the server ie /srv/usb/dir1/dir2/file.xtn

	//fileName is the true path filename
	$fileName = pathinfo($filePath, PATHINFO_BASENAME);

	//put files into db alias format, nb & changes the elements
	$aliasFilePath = str_replace($uploadPath, $aliasPath, $filePath); 

	$exactMatch = false;
	$movedFile = false;
	$oldPath = "";
	foreach($dbFilesArray as $dbFilePath) {

		//check for exact match, file and db are in sync
		if($dbFilePath['filePath'] == $aliasFilePath) {
			$exactMatch = true;
			break;
		} 

		//check if fs file is IN the db but moved ie new db filepath
		$dbFileName = pathinfo($dbFilePath['filePath'], PATHINFO_BASENAME);
		if($dbFileName == $fileName && $exactMatch == false) {
			$movedFile = true;
			$oldPath = $dbFilePath['filePath'];
			break;
		}
	}

	//process findings
	if($exactMatch == true) continue;
	if($movedFile == true ) {
		
		$oldPath = validateForDb($oldPath);
		$aliasFilePath = validateForDb($aliasFilePath);
		$sql = "UPDATE `$db`.`$tb` SET `filePath` = '$aliasFilePath' WHERE `filePath` = '$oldPath'";
		$result = mysqli_query($connection, $sql);
		if($result) $moved .= "<p>$aliasFilePath</p>";
		if(!$result) $errors .= "<p>Could not process this moved file: $aliasFilePath</p>";
	}

	//if no exact match for a file in the db, nor a moved file found, insert new db record for this file
	if($exactMatch == false && $movedFile == false) {

		//get subject
		$subject = pathinfo($filePath, PATHINFO_FILENAME); //returns file name without extensin
		$subject = validateForDb($subject);

		//guess metadata, assume directory names are significant
		$tags = str_replace($dirPath, "", $filePath); // leave /dir1/dir2/dir3/file
		$tags = str_replace($fileName, "", $tags);  //leave /dir1/dir2/dir3/
		$tags = str_replace('/', "", $tags);  //leave dir1 dir2 dir3
		$tag3 = trim($tags);
			
		//PHP FILE FUNCTIONS MAY HELP DO THESE WORK ????
		//$size = filesize($filePath);

		/*	
		this function recognises ALL files as executable and moved them ALL to quarantine !  this will take ages to sort out
		*/

		if(is_executable($filePath)) {
			$errors .= "<p>This file is an executable file and has been quarantined.</p>";
			$quarantinePath = "/srv/usb/quarantine/$fileName";
			rename($filePath, $quarantinePath);
		}

		if(fileatime($filePath)) {
			$a = 	fileatime($filePath);	
			$timeCreated = date("Y-m-d H:i:s", $a); 
		} 
		else {
			$timeCreated = date("Y-m-d H:i:s", time());
		}
		if(filemtime($filePath)) {
			$b = filemtime($filePath);
			$timeUpdated = date("Y-m-d H:i:s", $b); 
		} 
		else {
			$timeUpdated = date("Y-m-d H:i:s", time());
		}


		$sql = "INSERT INTO `$db`.`$tb` (`timeCreated`,`timeUpdated`,`serverUser`,`group`, `tag3`, `subject`, `filePath`) 		
			VALUES ('$timeCreated','$timeUpdated','$serverUser','$group','$tag3','$subject','$aliasFilePath')";
		$result = mysqli_query($connection, $sql);
		$insert = mysqli_affected_rows($connection);
		switch($insert) {
			case -1:
			$errors .= "<p>There was a problem inserting $filePath to the database.<br/>" . mysqli_error($connection) .'</p>';
			break;
			default:
			//if ok add to results		
			$added .= "<p>$subject: $aliasFilePath</p>";
		}
	}
}

if($debug == true) {
	echo "<pre>";
	echo $errors;
	echo "<pre>";
exit;
}


//check for orphan db items (ie no related file in fs)
foreach($dbFilesArray as $dbFilePath) {

	//set a flag 
	$found = false;
	
	//loop thro array of real filePaths
	foreach($filesArray as $filePath) {

		if($dbFilePath['filePath'] == $filePath) {
			$found = true;
			break;
		}
	}

	//couldn't match a file to the db
	if($found == false) {
		$sql = "DELETE FROM `$db`.`$tb` WHERE `filePath` = '{$dbFilePath['filePath']}'";
		$result = mysqli_query($connection, $sql);
		if($result) $deleted .= "<p>db:{$dbFilePath['filePath']} || fs:$filePath</p>";
		if(!$result) $errors .= "<p>could not delete {$dbFilePath['filePath']}</p>";
	
	}
}

if(empty($added)) $added = "None";
if(empty($deleted)) $deleted = "None";
if(empty($moved)) $moved = "None";
if(empty($errors)) $errors = "None";
//if no changes, say so
(empty($added) && empty($deleted) && empty($moved) && empty($errors)) ? $noChange = "<p><strong>No changes were necessary</strong></p>" : $noChange = "";

//PRINT results
//prepare for printing
echo "<div class=\"inputForm\">" ;
echo "<a href=\"/index.php\" ><button class=\"w3-btn w3-round-large colour2 textcolour5\">Finish</button></a>";
echo $noChange;
echo "<p><strong>These database records for new files were added</strong></p>";
echo $added;
echo "<p><strong>These orphaned database records without a matching file were deleted</strong></p>";
echo $deleted;
echo "<p><strong>These database records were updated for these moved files</strong></p>";
echo $moved;
echo "<p><strong>These files could not be added to the database</strong></p>";
echo $errors;
echo "</div>";

include './footer.php'; 
?>
