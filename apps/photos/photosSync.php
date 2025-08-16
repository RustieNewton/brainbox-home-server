<?php
##################################################################
/*

	tiff			png			gif		jpg
	conv with imagick	-			-		-	
	delete .tiff 		-			-		-
	use data for thumb	GD for thumb		GD thumb	GD THUMB
	no rotate, no data	no rotate, no data	no rotate	rotate, if exif
	
	# CAN it recognise faces? or places?
	https://cmusatyalab.github.io/openface/demo-1-web/
	http://openbiometrics.org/

	# can it tag people who are in the people database?
	people?? there is scope for a people tagging option sim to facebook, and facial recognition like synology and apple, a comma sep list of people 
	in the user's people db

scan 
	# get an array of filepaths to files
	# loop and create an alias path /hdd/...
	# get filename, basename and extension
	# check if its an image 	
		//https://secure.php.net/manual/en/function.exif-imagetype.php
		check mime type
		exif data
		file extension
	# skip or mv
	# delete hidden files ./ or ~/
	# move video files to /videos/new album
	# skip files without extension
	# check if a file is executable? chmod 660 	//https://secure.php.net/manual/en/function.is-executable.php 
	## virus scan?

transcode
	formats to convert tiff
	user can elect to leave them alone

metadata
	# use EXIF and other php classes to extract metadata in the file, time, author, year, genre, artist, track num, length, encoding

	tag3 put superior dir names into tag3 and DON'T search filePath in searchList
	timecreated use function (nb i concluded that if a photo had a dtg as its file name, it would 99% have a EXIF data too, therefore no need 
	to parse filename to get date)
	subject use fileName without extension as proxy for subject UNLESS it is a string of digits, strip out non word file names and numbers
	album use function, take last parent directory if there is one
	geoLocation use EXIF
	tag1 and tag2 ignore

create a thumbnail  
	thumb is deleted when the photo is deleted
	thumbpath is in /srv/usb/thumbs so that it does not appear in smb network shares

db
	# check for duplicates, add to 'duplicates'
	# if ok, insert to db, if error add to error
	# check for orphan db rows add to 'deleted' report
	# check for moved files add to 'moved' report
	# new photos add to db, and report in output

no report, system file

	MariaDB [media]> desc photos;
	+--------------+----------------------+------+-----+------------------------------+----------------+
	| Field        | Type                 | Null | Key | Default                      | Extra          |
	+--------------+----------------------+------+-----+------------------------------+----------------+
	| id           | int(11)              | NO   | PRI | NULL                         | auto_increment |
	| tag1         | varchar(50)          | NO   | MUL | None                         |                |
	| tag2         | varchar(50)          | NO   | MUL | None                         |                |
	| tag3         | varchar(200)         | NO   |     | NULL                         |                |
	| serverUser   | varchar(50)          | NO   | MUL | NULL                         |                |
	| group        | varchar(100)         | NO   |     | NULL                         |                |
	| timeCreated  | timestamp            | NO   |     | CURRENT_TIMESTAMP            |                |
	| timeUploaded | timestamp            | NO   |     | CURRENT_TIMESTAMP            |                |
	| subject      | varchar(256)         | NO   | MUL | NULL                         |                |
	| album        | varchar(100)         | NO   | MUL | NULL                         |                |
	| filePath     | varchar(255)         | NO   |     | NULL                         |                |
	| url          | varchar(100)         | YES  |     | NULL                         |                |
	| thumbPath    | varchar(100)         | NO   |     | /hdd/images/photoDefault.png |                |
	| geoLocation  | varchar(256)         | NO   |     | NULL                         |                |
	| peopleList   | varchar(512)         | NO   |     | NULL                         |                |
	| cameraMake   | varchar(50)          | NO   |     | NULL                         |                |
	| isDeleted    | enum('true','false') | NO   |     | false                        |                |
	| timeDeleted  | datetime             | NO   |     | NULL                         |                |
	+--------------+----------------------+------+-----+------------------------------+----------------+
*/

//set max time to 5 min !
ini_set('max_execution_time',900);

include __DIR__ . "/header.php";
include __DIR__ . "/htmlHeader.php";
include __DIR__ . "/navBar.php";
include __DIR__ . "/lib/imageFunctions.php";
$originPage = $_SERVER['HTTP_REFERER'];

if(!isset($_POST['goOn'])) {
	echo "
	<div class=\"w3-container w3-padding-32\">
		<h3>BrainBox will add any new photos it finds </h3>
		<form action=\"{$_SERVER['PHP_SELF']}\" method=\"POST\">
		<input type=\"hidden\" name=\"goOn\" value=\"true\" >
		<label>Do you want to convert tiff files to jpg? Tiff images cannot be viewed in your browser, jpg can.</label>
		<p>Yes please <input type=checkbox name=transcode /></p>
		<p>Go on?</p>
			<button type=\"submit\" class=\"w3-btn w3-round-large colour4 textcolour5\" 
			onclick=\"showSpinner()\" >yes</button>
			<a href=\"$originPage\" ><button class=\"w3-btn w3-round-large colour3 textcolour5\" >no</button></a>
		</form>
	</div>
	<!-- spinner -->
	<div id=\"spinner\" style=\"display:none; position:fixed;z-index: 2;top:0; left:0; bottom:0; right:0;background:rgba(0,0,0,.5);\">
		<div style=\"position: absolute;left: 50%;  top: 50%;\">
		<i class=\"fa fa-circle-o-notch fa-spin\" style=\"color:white;font-size:64px;\"></i>
		<h2>This may take some time!</h2>		
		</div>
	</div>

	<script>
	function showSpinner() {
		document.getElementById('spinner').style.display = 'block';

	}
	</script>";

	exit;
}

//connect to db
if(!$connection = connectToDb())
	die ("Connect failed: " . mysqli_connect_error());
$serverDir = "";
$dbDir = "";


//define user inputs
(isset($_POST['transcode'])) ?
	$transcode = true: //checkbox returns on/or value if checked and   empty if not checked
	$transcode = false;

$db 		= "media";
$tb 		= "photos";
$added 		= "";
$errors 	= "";
$deleted 	= "";
$moved 		= "";
$existing	= "";
$next		= false;

//define the db inputs
$serverUser = $_SESSION['serverUser'];
$group = $_SESSION['userDefaults']['mediaGroup'];
$tag3Db = "";
$timeCreated = "";
$subjectDb = "";
$album = "";
$albumDb = "";
$cameraMakeDb = "";
$geoLocation = "";
$peopleTagged = "";
$dbPath = "";
$thumbPathDb = "";

//define the container for all the fs filepaths
$serverDir = $uploadPath . $graphicsDir; // has a trailing /
$filesArray = array();
$filesArray = getFilePaths($serverDir);

//define the container for all db filepaths
$dbFilesArray = false;
$dbArray = getArrayFromDb("SELECT `filePath` FROM `$db`.`$tb` WHERE `serverUser` = '$serverUser'");
if($dbArray)  $dbFilesArray = convertToOneCol($dbArray,"filePath");

/*
echo "<pre>";
var_dump($dbArray);
echo "<hr>";
var_dump($filesArray);
echo "</pre>";
exit;
*/
##################################################################################################################
# loop thro real files in /srv/usb/graphics/....
##################################################################################################################
foreach($filesArray as $filePath):
	//reset image type and exifData and if file is matched or moved
	$next 		 = false;
	$imageType 	 = false;
	$exifData 	 = false;
	$thumbPathExists = false;

	//take real path and substitute alias part
	$dbPath = str_replace($uploadPath, $aliasPath, $filePath); 
	//get the file name
	$fileName = pathinfo($filePath, PATHINFO_FILENAME); //excl .jpg
	$baseName = pathinfo($filePath, PATHINFO_BASENAME); //incl .jpg .png

	$oldPath = "";
	//if we have a db array of filepaths at all, then loop thro them. If this is the first time the script has been run there will be 
	// no data in the db, so an empty array
	if($dbFilesArray):
		foreach($dbFilesArray as $dbFilePath):

			//check for exact match, file and db are in sync, end this foreach and the outer one, ie move to the next file
			if($dbFilePath == $dbPath):
				$next = true;
//				$existing .="<p>$baseName is already in the database. I did nothing.</p>";
				break;
			endif;

			//check if file is in db exists but new filepath, get the filename in the db and the fs
			//get the filename in the db
			$dbFileName = pathinfo($dbFilePath, PATHINFO_BASENAME);
			//if our fs basename is found in the db list
			if($dbFileName == $baseName):

				$oldPath = $dbFilePath;
				$oldPath = validateForDb($oldPath);
				$newPath = validateForDb($dbPath);
				$sql = "UPDATE `$db`.`$tb` SET `filePath` = '$newPath' WHERE `filePath` = '$oldPath'";
				$result = mysqli_query($connection, $sql);
				if(!$result):
//					$moved .= "<p>$fileName</p>";
//				else:
					//WRITE TO LOG $error .= "<p>Could not process moved file: $oldPath to $newPath</p>";
				endif;
				$next = true;
				break;
			endif;
		endforeach;
	endif;

	//if we found a match or moved file, go on to next file
	if($next) continue;

	######################################################################
	# no match and not moved, => process new db record for this file
	###########################################################################

	//delete hidden files and skip to next
	if(preg_match("/\/\./",$filePath)):
		unlink($filePath);
		continue;
		
	/*	
			(unlink($filePath)) ?
			$errors .= "<p>I deleted a hidden file $fileName</p>":
			$errors .= "<p>I tried but could not delete a hidden file $filePath</p>";
		*/
	endif;

	//check it is an image
	$x = exif_imagetype($filePath);
	switch($x) {
		case 1:
		$imageType = "gif";
		break;
		case 2:
		$imageType = "jpg";
		break;
		case 3:
		$imageType = "png";
		break;
	}

	//if image type not obtained try to get image type from exif mime type if exists
	if($exifData && !$imageType):
		$mimeType = "";
		$mimeType = $exifData['FILE']['MimeType'];
		$imageType = preg_replace("/image\//","",$mimeType);
	endif;

	//if we can't get image type from EXIF, perhaps it doens't have any, use file extension
	if(!$imageType) 
		$imageType = strtolower(pathinfo($filePath, PATHINFO_EXTENSION)); // may return ""?

	//flag up files with no extension and no EXIF
	if($imageType == "") {
		//write to log $errors .= "<p>$baseName is unidentified, I can't tell if it is an image. Please inspect it yourself.</p>";
		continue;
	}

	if($transcode === true) {

		$newPath = "";

		if($imageType == "tif" || $imageType == "tiff") {
		//user input in a checkbox
			//get image data into an object
			$image = new Imagick($filePath);

			//use Imagick to convert to png [no user choice given at this point, this may change]
			$image->setImageFormat('png');

			//create new filepath ending ...png
			if(preg_match("/(.tiff|.tif)/",$filePath, $match)) {
				$newPath = str_replace($match[0],".png",$filePath);
			}

			//use Imagick to write data to new file
			$image->writeImage($newPath);
	
			//use PHP fs function delete the original tiff file
			unlink($filePath);

			//update filepath to .... .png
			$filePath = $newPath;
			unset($newPath);

			//report something
			$added .= "<p>I converted the image $fileName from .tif to .png format and added it.</p>";
		}

	}

	//is_executable ( string $filename ) : bool  nb it is not clear how the function works, is it just looking for an extension ie .sh or .exe ?
	//it is possible to put php code in an image, 
	//open file read for <?php tags or hex encoded

	//READ EXIF DATA IF PRESENT
	//nb most png don't have exif hence I've used @ to suppress errors
	if($imageType == "jpg"||$imageType == "jpeg") {
		// read all available tags into an associative array, returns false if no EXIF @ suppresses any error messages
		$exifData = @exif_read_data($filePath, 0, true);
	}

	$subject   	= getSubject($fileName);  //not validated for db
	$subjectDb 	= validateForDb($subject);
	$dir		= $uploadPath . $graphicsDir;
	//get album and tag3 from filepath, 
	$tags		= getTag3($filePath,$baseName,$dir); 
	$tag3Db 	= validateForDb($tags[1]);
	$album		= $tags[0]; //may be used for moving videos (below)
	$albumDb 	= validateForDb($album); 

	###########################################################################
	# if file is a video then move it to videos and flag it up
	###########################################################################
	$dest = "";
	if(in_array($imageType, $videoFileTypes)):
	
		$dest = $uploadPath . $videosDir . $album;

		//test if we've already created the dir 
		if(!is_dir($dest)):
			//use PHP to create new dir, 777 allows apache and samba access
			mkdir($dest,0777);
		endif; 

		//use PHP to try to move video to new album
		$dest .= "/" . $baseName;
		//make sure we havn't already moved it
		if(!is_file($dest)):
			(rename($filePath,$dest)) ? 
				$errors .= "I found a video and moved $baseName to $album in videos<br>":
				$errors .= "I found a video but I could not move $baseName to videos.<br>";
		endif;
	endif;

	// get time created 	
	if($exifData)
		$timeCreated = getImageTimeCreated($exifData);

	//get camera make and model
	if(isset($exifData['IFD0']['Make'])||isset($exifData['IFD0']['Model'])):
		(isset($exifData['IFD0']['Make'])) ? 	$make=$exifData['IFD0']['Make']: $make="";
		(isset($exifData['IFD0']['Model'])) ? 	$model=$exifData['IFD0']['Model']: $model="";
		$cameraMake = $make . " " . $model;
		$cameraMakeDb = validateForDb($cameraMake);
	endif;

	#########################################################################
	# get any geo location info
	#########################################################################
	if(isset($exifData['GPS']))
		$geoLocation = getGeoLocation($exifData);


	#########################################################################
	# reorient the image JPG and PNG with GD only
	#########################################################################
/*
	if(isset($exifData['IFD0']['Orientation'])):

			$angle = 0;
			switch($exifData['IFD0']['Orientation']):
				case 3:
					$angle = 180;
					break;
				case 6:
					$angle = -90;
					break;
				case 8:
					$angle = 90;
					break;
			endswitch;

			if($angle != 0):
				//get image data
				$original = imagecreatefromjpeg($filePath);
				//rotate
				$rotated = imagerotate($original, $angle, 0);
				//overwrite old file
				imagejpeg($rotated, $filePath);
				// Standard destroy command
				imagedestroy($rotated);
			endif;
	endif;
*/
	###############################################################################
	# create a thumbnail from the image now on the server
	###############################################################################
/*
	//check we don't already have a thumb, generate the expected file path to thumb dir
	$thumbPathExists = $uploadPath . $thumbDir . "thumb_" .$baseName;
	if(!is_file($thumbPathExists)):
		//thumbnail doesn't exist, try to make one
		if($thumbPath = getImageThumbnail($imageType,$filePath)):
			// creates thumbnail file in /srv/usb/thumbs/ and returns filePath or false
			$thumbPath = str_replace($uploadPath, $aliasPath, $thumbPath);
			$thumbPathDb = validateForDb($thumbPath);
		else:
			$thumbPath = $imageDefaultPath; // in config
		endif;
	endif;
*/

	#######################
	# put the data in db
	#########################
	$dbPath = validateForDb($dbPath);
	$sql = " INSERT INTO `$db`.`$tb` (`tag3`,`serverUser`,`group`,`timeCreated`,`subject`,`album`,`filePath`,`cameraMake`,`geoLocation`,`thumbPath`) 
		VALUES ('$tag3Db','$serverUser','$group','$timeCreated','$subjectDb','$albumDb','$dbPath','$cameraMakeDb', '$geoLocation','$thumbPathDb')";
	$result = mysqli_query($connection, $sql);
	$insert = mysqli_affected_rows($connection);

	switch($insert):

		case -1:
		//write to error log $errors .= "<p>There was a problem inserting $fileName to the database.</p>";
		break;

		default:
		//if ok add to results		
		$added .= "<p>$fileName</p>";
		break;

	endswitch;
endforeach;

//if we have a db array of filepaths at all, then loop thro them
if($dbFilesArray):
	//check for db items with no equivalent file
	foreach($dbFilesArray as $dbFilePath):

		//reset a flag 
		$found = false;
	
		//loop thro array of real filePaths
		foreach($filesArray as $filePath):

			//take real path and substitute alias part
			$filePath = str_replace($uploadPath, $aliasPath, $filePath); 

			//found a file for db entry
			if($dbFilePath == $filePath):
				$found = true; //set a flag
				break; //leave the loop
			endif;
		endforeach;

		//couldn't match the fs to the db
		if(!$found):

			$sql = "DELETE FROM `$db`.`$tb` WHERE `filePath` = '$dbFilePath'";
			$result = mysqli_query($connection, $sql);
			if($result) 
				$deleted .= "<p>$filePath</p>";
			if(!$result) 
				$errors .= "<p>I tried but could not delete $dbFilePath</p>";
	
		endif;
	endforeach;
endif;

if(empty($added)) 	$added = "None";
if(empty($deleted)) 	$deleted = "None";
if(empty($moved)) 	$moved = "None";
if(empty($errors)) 	$errors = "None";

//PRINT results
echo "<div class=\"w3-container w3-padding colour4 textcolour5\">" ;
echo "<a href=\"/index.php\" ><button class=\"w3-btn w3-round-large colour2 textcolour5\">Finish</button></a>";
echo "<hr>Images without database entry were as follows: (record added)<br/>";
echo $added;
echo "<hr>Already in the database: (did nothing)<br/>";
echo $existing;
echo "<hr>Database records without an image were as follows: (record deleted)<br/>";
echo $deleted;
echo "<hr>These images had moved: (database updated)<br/>";
echo $moved;
echo "<hr>Images which could not be added to the database were as follows: (database error)<br/>";
echo $errors;
echo "</div>";

?>
