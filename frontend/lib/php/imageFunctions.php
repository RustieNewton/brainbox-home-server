<?php
//image functions

//subject from a file path 
function  getSubject($baseName) {

	$subject = $baseName;

	//remove numbers and punctuation
	$subject = preg_replace("/[\d_\-\!\;\@\:\*\&\^\%\=\?]/", " ", $subject);
	//if we can't find a 3+ letter whole word, discard the filename
	if(!preg_match("/\w{3,}/", $baseName)) $subject = "";

	//discard three letter word IMG or img!
	if(preg_match("/(IMG|DSCF|DSC|DSCI|\bscan\b|\bstb\b|\bstc\b)/", $baseName)) $subject = "";

	return $subject;
}

//get tag3 and album from a real file path
function  getTag3($filePath,$baseName,$dir) {

	global $uploadPath;

	$dirs = ""; 
	$tag3string = "";
	$album = "";
	$result = [];

	//get metadata from dir and sub dir names, put them into a single string for tag3
	$dirs = str_replace($dir, "", $filePath); // remove /srv/usb/graphics/
	$dirs = str_replace("/$baseName", "", $dirs);  //remove file /basename to leave dir1/dir2/dir3
	$dirs = explode("/",$dirs); // dir1 dir2 dir3
	$album = array_pop($dirs); // $album = dir3, $dirs = array (dir1, dir2)

	if(count($dirs) > 1)	$tag3string = implode(" ", $dirs); // "dir1 dir2"
	if(count($dirs) == 1)	$tag3string = $dirs[0];	//if no elements tag3string defaults to emptyFthumb

	$result = [$album, $tag3string];	
	return $result;

}


//get time
function getImageTimeCreated($exifData) {

	$timeCreated = "";

	if(!empty($exifData['IFD0']['DateTime'])) {
		//DateTime  is in YYYY:MM:DD HH:MM:SS format
		$timeCreated = date("Y-m-d H:i:s", strtotime($exifData['IFD0']['DateTime']));
		return $timeCreated;
	} 
	elseif(!$timeCreated && !empty($exifData['EXIF']['DateTimeOriginal'])) {
		$timeCreated = date("Y-m-d H:i:s", strtotime($exifData['EXIF']['DateTimeOriginal']));
		return $timeCreated;
	}
	elseif(!$timeCreated && !empty($exifData['EXIF']['DateTimeDigitized'])) {
		$timeCreated = date("Y-m-d H:i:s", strtotime($exifData['EXIF']['DateTimeDigitized']));
		return $timeCreated;
	}
	elseif(!$timeCreated && !empty($exifData['FILE']['FileDateTime'])) {
		//in unix time 
		$timeCreated = date("Y-m-d H:i:s", $exifData['FILE']['FileDateTime']);
		return $timeCreated;
	}

	return false;
}

//resize an image
function resizeImage( $mimeType, $imagePath, $new_width ) {
	/*
		this function uses GD built-in functions
		$mimeType 	image/jpg, image/png, image/gif
		$imagePath  	real full server path to image
		new_width 	in px, given as integer value
		
		returns true on success, or false on failure
	*/

	$imageData = false; //flat to prove image was created

	//get src image size
	list($old_width, $old_height) = getimagesize($imagePath);

	//calc new height to maintain src image proportions
	$new_height = floor( $old_height * ($new_width / $old_width ) );

	//create dest image obj
	$new_image = imagecreatetruecolor($new_width, $new_height); //takes 2 integers

	switch( $mimeType ):
		case "image/jpeg":
			$old_image = imagecreatefromjpeg( $imagePath );
			imagecopyresampled( $new_image, $old_image, 0, 0, 0, 0, $new_width, $new_height, $old_width, $old_height);
			//write data to src filepath (hopefully overwriting it)
			$imageData = imagejpeg( $new_image, $imagePath );
			break;
		case "image/png":
			$old_image = imagecreatefrompng( $imagePath );
			imagecopyresampled( $new_image, $old_image, 0, 0, 0, 0, $new_width, $new_height, $old_width, $old_height);
			//write image
			$imageData = imagepng( $new_image, $imagePath );
			break;	
		case "image/gif":
			$old_image = imagecreatefromgif( $imagePath );
			imagecopyresampled( $new_image, $old_image, 0, 0, 0, 0, $new_width, $new_height, $old_width, $old_height);
			//create image
			$imageData = imagegif( $new_image, $imagePath );		
			break;
		case "image/bmp":
			$old_image = imagecreatefrombmp( $imagePath );
			imagecopyresampled( $new_image, $old_image, 0, 0, 0, 0, $new_width, $new_height, $old_width, $old_height);
			//create png image, nb not bmp, which can't be displayed in browser
			$imageData = imagepng( $new_image, $imagePath );		
			break;
		case "image/webp":
			$old_image = imagecreatefromwebp( $imagePath );
			imagecopyresampled( $new_image, $old_image, 0, 0, 0, 0, $new_width, $new_height, $old_width, $old_height);
			//create png image, nb not bmp, which can't be displayed in browser
			$imageData = imagepng( $new_image, $imagePath );		
			break;
		default:
			//no recognised MIME type
			return false;
	endswitch;

	if($imageData):
		//new thumb image was created
		imagedestroy($old_image);
		imagedestroy($new_image);
		return true;
	endif;
	
	return false;

}

//get a thumbnail
function getImageThumbnail( $mimeType, $imagePath, $thumbParent, $new_width=80, $new_height=100 ) {
	/*
		this function uses GD built-in functions
		https://www.php.net/manual/en/ref.image.php
		$mimeType 	image/jpg, image/png, image/gif
		$imagePath  	real full server path to image
		$thumbParent  	real path to thumb dir, has trailing / 
		w and h 	in px, given as integer values
		
		returns file name of new thumb, or false on failure
		
		//EXECUTIVE DECISION - IGNORE EXIF THUMBNAIL, it could be rotated, could be tiff, could be odd size
	*/

	$imageData = false; //container to prove image was created

	$imageName = pathinfo( $imagePath, PATHINFO_FILENAME );

	list($old_width, $old_height) = getimagesize($imagePath);
	//create image obj
	$new_image = imagecreatetruecolor($new_width, $new_height); //takes 2 integers
	//we can maintain the src image proportions, we only need provide new_width, and calc new_height
	//we would need to take out the new_height arg
	//$new_height = floor($old_height * ($new_width / $old_width));
	
	switch( $mimeType ):
		case "image/jpeg":
			$old_image = imagecreatefromjpeg($imagePath);
			imagecopyresampled($new_image, $old_image, 0, 0, 0, 0, $new_width, $new_height, $old_width, $old_height);
			$thumbName = "thumb_" . $imageName . ".jpg";
			$thumbPath = $thumbParent . $thumbName; 
			//create thumb
			$imageData = imagejpeg($new_image, $thumbPath);
			break;
		case "image/png":
			$old_image = imagecreatefrompng($imagePath);
			imagecopyresampled($new_image, $old_image, 0, 0, 0, 0, $new_width, $new_height, $old_width, $old_height);
			$thumbName = "thumb_" . $imageName . ".png";
			$thumbPath = $thumbParent . $thumbName; 
			//create thumb
			$imageData = imagepng($new_image, $thumbPath);		
			break;	
		case "image/gif":
			$old_image = imagecreatefromgif($imagePath);
			imagecopyresampled($new_image, $old_image, 0, 0, 0, 0, $new_width, $new_height, $old_width, $old_height);
			$thumbName = "thumb_" . $imageName . ".gif";
			$thumbPath = $thumbParent . $thumbName; 
			//create thumb
			$imageData = imagegif($new_image, $thumbPath);		
			break;
		default:
			return false;
	endswitch;

	if($imageData):
		//new thumb image was created
		imagedestroy($old_image);
		imagedestroy($new_image);
		//return new thumb file name
		return $thumbName;
	endif;
	
	return false;
}

//rotate image
function rotateImageUpright($imagePath, $orientation ) {

	$angle = 0;
	switch( $orientation ):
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
		$original = imagecreatefromjpeg($imagePath);
		//rotate
		$rotated = imagerotate($original, $angle, 0);
		//overwrite old file
		imagejpeg($rotated, $imagePath);
		// Standard destroy command
		imagedestroy($rotated);
		return true;
	endif;

	return false;

}

//transcode image 
function transcodeImage( $imagePath ) {
	//tiff to jpg
	//use iMagick

	$newPath = "";

	//get image data into an object
	$keymage = new Imagick($imagePath);

	//use Imagick to convert to jpg [no user choice given at this point, this may change]
	$keymage->setImageFormat('jpg');

	//create new filepath ending ...jpg TODO what about .tif ?
	$newPath = str_replace("tiff","jpg", $imagePath);

	//use Imagick to write data to new file
	$keymage->writeImage($newPath);
	
	//use PHP fs function delete the original tiff file
	unlink($imagePath);

	//update filepath to .... .jpg
	$imagePath = $newPath;
	unset($newPath);

	return true;

}

//face recognition
function findFacesInImage($filePath) {
	/*
	open source face recognition
	https://cmusatyalab.github.io/openface/demo-1-web/
	http://openbiometrics.org/

	# can it tag people who are in the people database?
	people?? there is scope for a people tagging option sim to facebook, and facial recognition like synology and apple, a comma sep list of people 
	in the user's people db
*/


}
?>
