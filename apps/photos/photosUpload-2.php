<?php
##################################################################
/*
	# script receives files and filenames in array if more than 1, $_FILES, album and a subject, required
	# script generates timeCreated, serveruser, group, fileName, thumbPath, geoLocation
	# script creates a new dir in /graphics if one does not already exist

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
	nb geolocation lat andlong can be converted to OS 
*/
################################################################  

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
include $_SERVER['DOCUMENT_ROOT'] . "/lib/php/imageFunctions.php";

//connect to files db
if(!$connection = connectToDb()) 
	die("Connect failed: <br/>". mysqli_connect_error());


//define the db inputs
$serveruserID 	= $_SESSION['serveruserID'];
$userDir 	= $_SESSION['serverUserHomeDir']; //has trailing /
$groupID 	= $_SESSION['userDefaults']['mediaGroupID'];
$subject 	= $_POST['subject'];
$subjectDb 	= validateForDb($subject);
$tag3		= "";  //tags extracted from file path
$geoLocation 	= "";
$db 		= "media";
$tb 		= "photos";

//define the output containers
$message 	= "";
$errors 	= ""; //nb files foreach has $error, not $errors
$duplicates 	= "";


#############################################
# set the upload path
#############################################
if( !empty( $_POST['newAlbum'] ) ):
	//remove nasty characters from new album name
	$album =  validateForDb( $_POST['newAlbum'] );
	$album  = preg_replace( "/[\/\{}%#\$\"\(\)]/", "-", $album );
	$album  = preg_replace("/&/", "_and_", $album ); //if Eliz&Charlotte => Eliz_and_Charlotte
elseif( isset( $_POST['userAlbum'] ) && !empty($_POST['userAlbum']) ):
	//this may not exist, if there are no user photos dir/albums
	$album = validateForDb( $_POST['userAlbum'] );
else:
	die('hmm, I haven\'t got an album to put the images into');

endif;
$albumDb 		= validateForDb($album); //val sep because we might use $album in creating a dir for videos

$imageParent 		= $uploadPath . $userDir . $graphicsDir .  $album . DIRECTORY_SEPARATOR;
$imagePath		= ""; //fs path to uploaded image

$aliasImageParent	= $aliasPath . $userDir . $graphicsDir .  $album . DIRECTORY_SEPARATOR;
$aliasImagePath		= ''; //alias web link to fs

$thumbParent		= $uploadPath . $userDir . $thumbDir; //nb thumbDir has trailing / , aliasPath and thumbDir are in brainbox.ini, there are no sub dir in
$thumbPath		= "";  //fs path to created thumbnail
$aliasThumbParent 	= $aliasPath . $userDir . $thumbDir;
$aliasThumbPath 	= "";


#############################################
# mk new dir if reqd
#############################################
if(!is_dir($imageParent)):

	if(!mkdir($imageParent, 0770, true )): //permissions to allow apache and samba access, mkdir returns false if it fails
		//TODO use include file for nice output
		die('I could not make a new album directory');
	endif;
endif;


##############################################################################
# loop thro uploaded files
##############################################################################
foreach($_FILES["my_file"]["error"] as $key => $error):

	//handle upload errors
	switch($error) {

		case UPLOAD_ERR_INI_SIZE:
			$error .= "<p>The uploaded file {$_FILES['my_file']['name'][$key]} exceeds the upload_max_filesize directive in php.ini.</p>";
			continue;
		break;
		case UPLOAD_ERR_FORM_SIZE:
			$error .= "<p>The uploaded file {$_FILES['my_file']['name'][$key]} exceeds the MAX_FILE_SIZE directive in the form.</p>";
			continue;
		break;
		case UPLOAD_ERR_PARTIAL:
			$error .= "<p>The uploaded file {$_FILES['my_file']['name'][$key]} was only partially uploaded.</p>";
			continue;
		break;
		case UPLOAD_ERR_NO_FILE:
			$error .= "<p>No image was selected.</p>";
			continue;
		break;
		//nb no case 5
		case UPLOAD_ERR_NO_TMP_DIR:
			$error .= "<p>Upload has failed for {$_FILES['my_file']['name'][$key]}. PHP has not created a temporary folder.</p>";
			continue;
		break;
		case UPLOAD_ERR_CANT_WRITE:
			$error .= "<p>Failed to write file {$_FILES['my_file']['name'][$key]} to disk.</p>";
			continue;
		break;
		case UPLOAD_ERR_EXTENSION:
			$error .= "<p>A PHP extension stopped the file upload of {$_FILES['my_file']['name'][$key]}.</p>";
			continue;
		break;
	}

	//if($error == UPLOAD_ERR_OK): don't need this if the above works

	$fileName 		= basename($_FILES["my_file"]["name"][$key]);
	$fileName		= preg_replace( "/[\s\'\"]/", "-", $fileName );
	$imagePath 		= $imageParent . $fileName;
	$aliasImagePath 	= $aliasImageParent . $fileName;

	#########################################################
	#if photo name already exists in the dir, skip
	#########################################################
	if(is_file($imagePath))  {
		$duplicates .= "<p>$fileName is already on the server</p>"; 
		continue;
	}

	#########################################################
	#  try to get exifData
	#########################################################
	$exifData	= false;
	$exifData = @exif_read_data($_FILES["my_file"]["tmp_name"][$key], 0, true);
	if(!$exifData)
		$message .="<p>No EXIF metadata found for $fileName</p>";

	//check it is an image 
	$imageType 	= false;
	$x = exif_imagetype($_FILES["my_file"]["tmp_name"][$key]);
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

	//get image type from exif mime type if exists
	if($exifData && !$imageType):
		$mimeType = "";
		$mimeType = $exifData['FILE']['MimeType'];
		$imageType = preg_replace("/image\//","",$mimeType);
	endif;

	//if we STILL can't get image type from EXIF, perhaps it doens't have any, use file extension
	if(!$imageType) 
		$imageType = strtolower(pathinfo($_FILES["my_file"]["name"][$key], PATHINFO_EXTENSION)); // may return ""?

	//flag up files with no extension and no EXIF
	if($imageType == "") {
		$errors .= "<p>$fileName is unidentified, I can't tell if it is an image. Please inspect it yourself.</p>";
		//skip to next file
		continue;
	}

	################################################################################
	# time 
	################################################################################
	$timeCreated	= false;
	if($exifData):
		//date could be in 3 places, FILE IFD0 or EXIF !!
		$timeCreated = getImageTimeCreated($exifData);
	else:
		//manually supply time now, don't bother with the db supplying it, too much to rewrite SQL statment!
		$timeCreated = date("Y-m-d H:i:s");
	endif;

	################################################################################
	# meta data
	################################################################################
	//camera make and model
	if(isset($exifData['IFD0']['Make'])||isset($exifData['IFD0']['Model'])):
		$cameraMake = $exifData['IFD0']['Make'] . ", " . $exifData['IFD0']['Model']; //prob no need to validate, its in a JSON string
	endif;
	//focal length
	if(isset($exifData['EXIF']["FocalLength"])):
		//focal length $exifData['EXIF']["FocalLength"]=> string(7) "254/100" in mm 
		$fl = explode("/", $exifData['EXIF']["FocalLength"] );
		$focalLength = $fl[0] / $fl[1];		
	endif;
	//aperture
	if(isset($exifData['EXIF']['ApertureValue'])):
		//aperture $exifData['EXIF']['ApertureValue'] string(7) "227/100"  ie 2.27
		$av = explode("/", $exifData['EXIF']["ApertureValue"] );
		$aperture = $av[0] / $av[1];		
	endif;
	//f number
	if(isset($exifData['COMPUTED']["ApertureFNumber"])):
		//ie f/2.2
		$fNumber = $exifData['COMPUTED']['ApertureFNumber']; 
	endif;
	//shutter speed
	if(isset($exifData['EXIF']['ExposureTime'])):
		//shutter speed = exposure time 	$exifData['EXIF']['ExposureTime'] string(5) "1/100"  leave as 1/100 ie 0.01 sec
		$shutterSpeed = $exifData['EXIF']["ExposureTime"]; 
	endif;
	//ISO speed used
	if(isset($exifData['EXIF']['ISOSpeedRatings'])):
		//exposure time	$exifData['EXIF']["ISOSpeedRatings"]=>    int(50)
		$isoSpeed = $exifData['EXIF']["ISOSpeedRatings"]; 
	endif;
	//image height
	if(isset($exifData['COMPUTED']['Height'])):
		$height = $exifData['COMPUTED']['Height']; 
	endif;
	//image width
	if(isset($exifData['COMPUTED']['Width'])):
		$width = $exifData['COMPUTED']['Width']; 
	endif;
	//image size
	if(isset($exifData['FILE']['FileSize'])):
		$size = $exifData['FILE']['FileSize']; 
		$size = $size / 1000000;
		$size = round($size, 2); // 4.44 Mb decimal(4,2)
	endif;
	//image MIME type
	if(isset($exifData['FILE']['MimeType'])):
		$mimeType = $exifData['FILE']['MimeType']; 
	endif;

	################################################################################
	# geo location
	################################################################################
	if(isset($exifData['GPS']))
		$geoLocation = getGeoLocation($exifData['GPS']);


#fs operations
	################################################################################
	# upload current image
	################################################################################
	if (!move_uploaded_file($_FILES["my_file"]["tmp_name"][$key], $imagePath)) {
		$message .= "<p>Sorry, I couldn't move the $fileName from /tmp to the photo album.</p>";
		continue;
	}

	#############################################################################
	# transcode tiff to png
	#############################################################################
	if(($imageType == "tif"||$imageType == "tiff" ) && is_file($imagePath) ):

		$transcode = transcodeImage( $imagePath );
		if($transcode)
			//report something
			$message .= "<p>I converted the image $fileName from .tiff to .jpg format.</p>";

	endif;

	#########################################################################
	# reorient the image JPG and PNG with GD only
	#########################################################################
	if(isset( $exifData['IFD0']['Orientation']) && is_file($imagePath) ):	

		$rotate = rotateImageUpright($imagePath, $exifData['IFD0']['Orientation'] );
		if($rotate) $message .="I rotated $fileName to upright.";
	endif;

	###############################################################################
	# create a thumbnail from the image now on the server TODO with what program ??
	###############################################################################
	if( is_file($imagePath) ): 
		$thumbName = getImageThumbnail( $imageType, $imagePath, $thumbParent );
		if( $thumbName ):
			// creates thumbnail file in /srv/usb/thumbs/ and returns filePath or false
			$aliasThumbPath = $aliasThumbParent . $thumbName ;
			$message .="<p>Thumbnail created</p>";
		else:
			//manually supply the default, too complicated to rewrite the SQL query and allow db to supply the default
			$aliasThumbPath = "/hdd/images/photosDefault.png";
			$message .= "<p>I could not create a thumbnail, using the default instead</p>";
		endif;
	endif;

//add to db
	###############################################################################
	# generate query and save to db
	###############################################################################
	$sql = " INSERT INTO `$db`.`$tb` (`serveruserID`,`groupID`,`timeCreated`,`subject`,`album`,`filePath`,`cameraMake`,`focalLength`,`aperture`,`fNumber`,
		`shutterSpeed`,`isoSpeed`,`height`,`width`,`size`,`mimeType`,`geoLocation`,`thumbPath`) 
		VALUES ('$serveruserID','$groupID','$timeCreated','$subjectDb','$albumDb','$aliasImagePath','$cameraMake', '$focalLength','$aperture','$fNumber',
		'$shutterSpeed','$isoSpeed','$height','$width','$size','$mimeType','$geoLocation','$aliasThumbPath')";
	$result = mysqli_query($connection, $sql);
	if($result):
		$message .="<p>$fileName</p>";
	else:
		$errors .= "<p>Could not add $fileName to the database " . mysqli_error($connection) . "</p>";
	endif;

endforeach; 

if(empty($errors)) 	
	$errors = "No errors, all good.";
if(empty($duplicates)) 	
	$duplicates = "No duplicates, all good.";

echo "
<div class=\"w3-container w3-padding-32\" >
	<p>The files have been uploaded</p>
	<p><a href=\"/index.php\"><button class=\"w3-btn w3-round-large colour2 textcolour5\">Finish</button></a></p>
	<p><a href=\"/photosUpload-1.php\"><button class=\"w3-btn w3-round-large colour2 textcolour5\">Again</button></a></p>
	<hr>
	<p>Added to the server?</p>
	<p>$message</p>
	<hr>
	<p>Errors?</p>
	<p>$errors</p>
	<hr>
	<p>Duplicates?</p>
	<p>$duplicates</p>
</div>";


?>
