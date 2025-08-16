<?php

/*
	* script to process an uploaded video

	* check if file is uploaded, sanitize, change upload filename ??
	* check if the file exists, if so bail out
	* read video with id3 for time, geolocation,any other details
	* handle multiple videos
	* write sql and insert record
	* upload file, if fail, delete record
	* print nice output with result and any errors

	do this later on the server
	* generate a thumbnail with ffmpeg
	* transcode if user preselected it

	//convert avi files to mp4
	//https://www.phpclasses.org/package/3747-PHP-Manipulate-and-convert-videos-with-ffmpeg-program.html

*/
ini_set('memory_limit','1.5G'); //this won't work if the RAM is too small!
ini_set('post_max_size','1.5G');
ini_set('upload_max_filesize','1.5G');
ini_set('max_execution_time','240');

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
//nb cant change max file upload size here, it is too late, the file has been sent, see comments in php online manual

$allowedVideoFormats = array("mp4","m4v","webm","mpeg","mpg","vob","mpeg-4"); //TODO NEEDS TO BE SOMEWHERE CENTRAL there are some in hsFunctions
$notAllowedVideoFormats = array("avi","evo","aac","qt","mov","m4a","m4b","m4p"); //TODO THESE ARE ALLOWED, IF THEY CAN BE TRANSCODED

#############################################
# set the upload path
#############################################
if( !empty( $_POST['newAlbum'] ) ):
	//remove nasty characters from new album name
	$album =  validateForDb( $_POST['newAlbum'] );
	$album  = preg_replace( "/[\/\{}%#\$\"\(\)]/", "-", $album );
	$album  = preg_replace("/&/", "_and_", $album ); //if Eliz&Charlotte => Eliz_and_Charlotte
	$uploadDir = $uploadPath . $userDir . $videosDir .  $album . DIRECTORY_SEPARATOR;
else:
	if($_POST['oldAlbum'] == 'movies'):
		//DVD movie is being uploaded
		$album = 'movies';
		$uploadDir = $uploadPath . $userDir . 'movies' . DIRECTORY_SEPARATOR ;

	else:
		//user video to user dir
		$album = validateForDb( $_POST['userAlbum'] );
		$uploadDir = $uploadPath . $userDir . $videosDir .  $album . DIRECTORY_SEPARATOR;

	endif;

endif;

#############################################
# mk new dir if reqd
#############################################
if(!is_dir($uploadDir)):

	if(!mkdir($uploadDir, 0770, true )): //permissions to allow apache and samba access, mkdir returns false if it fails
		//TODO use include file for nice output
		die('I could not make a new album directory for the video');
	endif;
endif;

#####################################
# loop thro uploaded files
#####################################
foreach($_FILES["my_file"]["error"] as $key => $error):

	$extension = strtolower(pathinfo($_FILES["my_file"]["name"][$key], PATHINFO_EXTENSION));
	$fileName = preg_replace("/\s/", "_", pathinfo($_FILES["my_file"]["name"][$key], PATHINFO_FILENAME));
	//replace whitespaces in file name, it gives ffmpeg problems for thumbs and transcoding !! this may be fixed see sh. daemons file
	$baseName = preg_replace("/\s/", "_", pathinfo($_FILES["my_file"]["name"][$key], PATHINFO_BASENAME));
	//check it is a video format
	if(!in_array($extension, $allowedVideoFormats)):
		//error
		$errors .= "<p>$baseName is a $extension format, it cannot be read</p>";
		continue;
	endif;

	$serverPath = $uploadDir . $baseName; //uploadDir defined above c ln 98
	if(is_file($serverPath)):
		$errors .= "<p>The video $baseName is already uploaded.</p>"; 
		continue;
	endif;

	//handle upload errors
	switch($error):

		case UPLOAD_ERR_INI_SIZE:
			$errors .= "<p>The uploaded file {$_FILES['my_file']['name'][$key]} exceeds the upload_max_filesize directive in php.ini.</p>";
			continue;
		break;
		case UPLOAD_ERR_FORM_SIZE:
			$errors .= "<p>The uploaded file {$_FILES['my_file']['name'][$key]} exceeds the MAX_FILE_SIZE directive in the form.</p>";
			continue;
		break;
		case UPLOAD_ERR_PARTIAL:
			$errors .= "<p>The uploaded file {$_FILES['my_file']['name'][$key]} was only partially uploaded.</p>";
			continue;
		break;
		case UPLOAD_ERR_NO_FILE:
			$errors .= "<p>No image was selected.</p>";
			continue;
		break;
		//nb no case 5
		case UPLOAD_ERR_NO_TMP_DIR:
			$errors .= "<p>Upload has failed for {$_FILES['my_file']['name'][$key]}. PHP has not created a temporary folder.</p>";
			continue;
		break;
		case UPLOAD_ERR_CANT_WRITE:
			$errors .= "<p>Failed to write file {$_FILES['my_file']['name'][$key]} to disk.</p>";
			continue;
		break;
		case UPLOAD_ERR_EXTENSION:
			$errors .= "<p>A PHP extension stopped the file upload of {$_FILES['my_file']['name'][$key]}.</p>";
			continue;
		break;
	endswitch;


	################################################################################
	# upload current video
	################################################################################
	if (!move_uploaded_file($_FILES["my_file"]["tmp_name"][$key], $serverPath)):
		$errors .= "<p>Sorry, I couldn't move the $baseName from /tmp to the video album $album.</p>"; 
		continue;
	endif;

	###############################################################################
	# create a thumbnail from the image now on the server
	###############################################################################
	//generate a thumbnail from 1 min 59 seconds into the video
	//$thumbPath = $uploadPath . $user_dir . DIRECTORY_SEPARATOR . $thumbDir . "thumb_" . $fileName . ".jpg";
	//$videoThumb = exec("/usr/bin/ffmpeg -i \"$serverPath\" -ss 00:01:59.000 -vframes 1 \"$thumbPath\" -hide_banner"); 

	//convert thumbpath to alias path for hyperlink
	//$thumbPathDb = str_replace($uploadPath, $aliasPath, $thumbPath); //upload and alias path from config 
	//$thumbPathDb = validateForDb($thumbPathDb);

	//if it fails leave it empty the db will create a default

	###############################################################################
	# get movie data
	###############################################################################
	if($album == 'movies') 
		//try to use online db with film title and year, see ripDVD program
		//can i search with an api and make some suggestions ??
		$message .="<p>The upload is a movie, if you add a year I can find some data.</p>";

	################################################################################
	# get some metadata and stick it in db
	################################################################################
	//try to get a time created, defaults to empty
	//$timeCreated = "";
	//$timeCreated = getMediaTimeCreated($_FILES["my_file"]["tmp_name"][$key]);

	//there may be geolocation for camcorder videos
	//	$geoLocation = "";

	$filePathDb = str_replace($uploadPath, $aliasPath, $serverPath); 

	###############################################################################
	# generate query and save to db
	###############################################################################
	//SHOULD USE A ROLLBACK WITH TEST FOR EACH SOMEWHERE ELSE
	$sql = "INSERT INTO `$db`.`$tb`
		(`subject`, `album`, `filePath`, `serveruserID`,`groupID`) VALUES
		('$subject','$album','$filePathDb','$serveruserID','$groupID')";
	$result = mysqli_query($connection, $sql);
	if($result):
		$message .="<p>$baseName</p>";
	else:
		$errors .= "Could not add the video $baseName to the database: <br> $sql<br>" . mysqli_error($connection);
		//delete the file we uploaded and created, we haven't got a db entry for it 
		unlink($serverPath);
	endif;

endforeach; 


?>
