<?php
##################################################################
/*
questions
	# ? how to handle files withouth extension
	# ? what if we find a document or a video? mv it and add to other db?

scan 
	# get an array of filepaths to files
	//https://stackoverflow.com/questions/14304935/php-listing-all-directories-and-sub-directories-recursively-in-drop-down-menu
metadata
	# not nec to put superior dir names into tag3 as filePath is searched LIKE in searchList, but if that changes, put it in tag3	
	# is there a tag system for books? can I read from a pdf? 
	# check filename for date and time
db
	# check for duplicates, use a function, return error, ok, or duplicate
	# add to duplicates, output, or error accordingly
	# if ok, insert to db, if error add to error
report
	# print out what has been added
	# print out errors
	# quit and thank you.

	* table structure for books
	+-------------+---------------+------+-----+-------------------+----------------+
	| Field       | Type          | Null | Key | Default           | Extra          |
	+-------------+---------------+------+-----+-------------------+----------------+
	| id          | int(8)        | NO   | PRI | NULL              | auto_increment |
	| timeCreated | timestamp     | NO   |     | CURRENT_TIMESTAMP |                |
	| timeUploaded| timestamp     | NO   |     | CURRENT_TIMESTAMP |                |
	| tag1        | varchar(50)   | NO   | MUL | None              |                |
	| tag2        | varchar(50)   | NO   | MUL | None              |                |
	| tag3        | varchar(200)  | NO   |     | NULL              |                |
	| serverUser  | varchar(50)   | NO   | MUL | NULL              |                |
	| group       | varchar(100)  | NO   |     | NULL              |                |
	| genre       | varchar(100)  | NO   |     | NULL              |                |
	| bookAuthor  | varchar(100)  | NO   | MUL | NULL              |                |
	| bookTitle   | varchar(256)  | NO   | MUL | NULL              |                |
	| filePath    | varchar(100)  | NO   |     | NULL              |                |
	| url         | varchar(100)  | YES  |     | NULL              |                |
	| comment     | varchar(1000) | YES  | MUL | NULL              |                |
	+-------------+---------------+------+-----+-------------------+----------------+

*/
################################################################  
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";


if(!isset($_POST['goOn'])) {
	echo "
	<div class=w3-container w3-padding-32 w3-center>
		<p>This app will read through the hard drive and add any new books it finds to the database. </p>
		<p>Do you want to continue?</p>
		<form action=\"{$_SERVER['PHP_SELF']}\" method=\"POST\">
		<input type=\"hidden\" name=\"goOn\" value=\"true\" >
		<div>
			<button type=\"submit\" class=\"w3-btn w3-round-large colour4 textcolour5\">yes</button>
			<a href=\"/tools.php\" ><button class=\"w3-btn w3-round-large colour3 textcolour5\">no</button></a>
		</div>
		</form>
	</div>
	";
	exit;
}


//connect to db
$connection = connectToDb();
if(!$connection) {
	printf("Connect failed: %s\n", mysqli_connect_error());
	exit;
}

function  getTag3($filePath,$fileName) {
	global $dirPath;

	//get metadata
	$tags = str_replace($dirPath, "", $filePath); // leave /dir1/dir2/dir3/file
	$tags = str_replace($fileName, "", $tags);  //leave /dir1/dir2/dir3/
	$tags = str_replace('/', "", $tags);  //leave dir1 dir2 dir3
	$tag3 = trim($tags);
	$tag3 = validateForDb($tag3);
	return $tag3;
}


function  getSubject($filePath) {
	//get subject
	$subject = pathinfo($filePath, PATHINFO_FILENAME); //returns file name without extensin
	$subject = validateForDb($subject);
	return $subject;
}

function  getAlbum($filePath) {
	global $tag3;

	$albumDb = "";
	if(!empty($tag3) || $tag3 !== NULL) {
		$bits = explode(" ", $tag3); //nb $tag3 does not contain /hdd/books/ only sub dirs
		$album = end($bits);
		$albumDb = validateForDb($album);
	}

	return $albumDb;
}

function getTimeCreated($filePath) {
	//set default
	$timeCreated = date("Y-m-d H:i:s", time());
	//check file 
//	if(filectime($filePath)) $timeCreated = filectime($filePath);

	return $timeCreated;
}

//set up variables
$serverUser = $_SESSION['serverUser'];
$defaults = getUserDefaults($_SESSION['serverUser']);
$group = $defaults['mediaGroup'];
$bookFormats = array("pdf","txt","doc","odt",);
$db = "media";
$tb = "books";
$toWhat = "book"; //used in report
$added = "";
$errors = "";
$deleted = "";
$moved = "";

//get an array of file paths from documents dir
$dirPath = $uploadPath . $booksDir; // from config.php,  has a trailing /
$filesArray = getFilePaths($dirPath);
//put files into db alias format, nb & changes the elements
foreach($filesArray as &$filePath) {
	$filePath = str_replace($uploadPath, $aliasPath, $filePath); 
}
//var_dump($filesArray);exit;
//get a list of filePaths from db in an array
$dbFilesArray = selectFromDb($db,$tb,'filePath','1=1');

foreach($filesArray as $filePath) {

	global $bookFormats;
	$skip = false;

	//check it is a book format
	$bookType = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));	
	if(!in_array($bookType, $bookFormats)) { 
		//error
		$errors .= "<p>$fileName is not a book</p>";
		$skip = true;
	}
	if($skip === true) continue;

	$exactMatch = false;
	$movedFile = false;
	$oldPath = "";
	foreach($dbFilesArray as $dbFilePath) {
		if($exactMatch) continue;
		if($movedFile) continue;

		//check for exact match, file and db are in sync
		if($dbFilePath['filePath'] == $filePath) {
			$exactMatch = true;
		}

		//check if file is in db exists but new filepath
		$dbFileName = pathinfo($dbFilePath['filePath'], PATHINFO_BASENAME);
		$fileName = pathinfo($filePath, PATHINFO_BASENAME);
		if($dbFileName == $fileName && $exactMatch == false) {
			$movedFile = true;
			$oldPath = $dbFilePath['filePath'];
		}

	}

	//process findings
	if($exactMatch) continue;
	if($movedFile) {
		
		$oldPath = validateForDb($oldPath);
		$filePath = validateForDb($filePath);
		$sql = "UPDATE `$db`.`$tb` SET `filePath` = '$filePath' WHERE `filePath` = '$oldPath'";
		$result = mysqli_query($connection, $sql);
		if($result) $moved .= "<p>$filePath</p>";
		if(!$result) $error .= "<p>Could not proces moved file: $filePath</p>";
	}

	//if no exact match for a file in the db, nor a moved file found, insert new db record for this file
	if($exactMatch === false && $movedFile === false) {

		//make a thumbnail of the book?
	
		//READ document tags?

		//get book author ??

		//read fs directories for indexing clues
		$tag3 = getTag3($filePath,$fileName);
		$timeCreated = getTimeCreated($filePath);
		$bookTitleDb = getSubject($filePath);
		$albumDb = getAlbum($filePath);
		//nb timeUploaded is default to timestamp in db, hence ignored

		$sql = " INSERT INTO `$db`.`$tb` (`tag3`,`serverUser`,`group`,`timeCreated`,`bookTitle`,`album`,`filePath`) 
			VALUES ('$tag3','$serverUser','$group','$timeCreated','$bookTitleDb','$albumDb','{$dbFilePath['filePath']}' )";
		$result = mysqli_query($connection, $sql);
		$insert = mysqli_affected_rows($connection);
		switch($insert) {
			case -1:
			$errors .= "<p>There was a problem inserting $fileName to the database.</p>";
			break;
			default:
			//if ok add to results		
			$added .= "<p>$subjectDb</p>"; // this prob needs to be $subject, without the '' escaping
			break;
		}
	}
}


//check for db items with no equivalent file
foreach($dbFilesArray as $dbFilePath) {

	$found = false;
	
	//loop thro array of (altered) real filePaths
	foreach($filesArray as $filePath) {

		//if find match continue
		if($found) continue;

		//found a file for db entry
		if($dbFilePath['filePath'] == $filePath) {
			$found = true;			
		}
	}

	//couldn't match a file to the db
	//nb the foreach loop of files above should conform the db to the fs, can match file paths, no need to match fileNames
	if(!$found) {
		$sql = "DELETE FROM `$db`.`$tb` WHERE `filePath` = '{$dbFilePath['filePath']}'";
		$result = mysqli_query($connection, $sql);
		if($result) $deleted .= "<p>$filePath</p>";
		if(!$result) $errors .= "<p>could not delete $toWhat: {$dbFilePath['filePath']}</p>";
	
	}
}

if(empty($added)) $added = "None";
if(empty($deleted)) $deleted = "None";
if(empty($moved)) $moved = "None";
if(empty($errors)) $errors = "None";

//PRINT results
//prepare for printing
echo "<div class=\"w3-container w3-padding colour4 textcolour5\">" ;
echo "<a href=\"/index.php\" ><button class=\"w3-btn w3-round-large colour2 textcolour5\">Finish</button></a>";
echo "<hr>" . $toWhat ."s without database entry were as follows: (record added)<br/>";
echo $added;
echo "<hr>Database records without a $toWhat were as follows: (record deleted)<br/>";
echo $deleted;
echo "<hr>These" . $toWhat . "s had moved: (database updated)<br/>";
echo $moved;
echo "<hr>" . $toWhat ."s not added to the database were as follows: (database error)<br/>";
echo $errors;
echo "</div>";

include './footer.php'; 
?>
