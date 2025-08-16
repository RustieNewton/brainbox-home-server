<?php
##################################################################
/*
	* a processing page to upload physical file books
*/
################################################################  
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";


//file/ book not submitted, generate error
if (empty($_FILES['my_file']['name'][0]) ) {

	die("You haven't selected a book to upload.");
}

//connect to files db
$connection = connectToDb();
if (!$connection) {
   printf("Connect failed: %s\n", mysqli_connect_error());
   exit();
}

//set some var
$message = '';
$errors = '';
$notUploaded = '';
$serverParentDir = $uploadPath. $_SESSION['serverUserHomeDir'] . $booksDir; // ie /srv/usb/user_name/books/  
$dbParentDir     = $aliasPath . $_SESSION['serverUserHomeDir'] . $booksDir; 
$db = "media";
$tb = "books";
$serveruserID = $_SESSION['serveruserID'];
$groupID = $_SESSION['userDefaults']['mediaGroupID'];

//loop through the uploaded books
foreach($_FILES["my_file"]["error"] as $key => $errors) {

	if ($errors == UPLOAD_ERR_OK) {

		$baseName = basename($_FILES["my_file"]["name"][$key]);
		$uploadPath = $serverParentDir . $baseName;

		//if book name already exists in the dir, skip
		if(is_file($uploadPath)) {
			$errors .= "<p>$baseName is already uploaded ...</p>";
			continue;
		}

		//upload current book
		if( !move_uploaded_file( $_FILES["my_file"]["tmp_name"][$key], $uploadPath) ):
			$errors .= "<p>I could not move $baseName to the server</p>";
			continue;
		endif;

		// generate db query
		$dbPath = $dbParentDir . $baseName;
		$_POST = validateForDb($_POST);
		$sql = "INSERT INTO `$db`.`$tb` (`serveruserID`,`groupID`,`genre`,`bookAuthor`, `bookTitle`, `filePath`, `comment`) 
		VALUES ('$serveruserID','$groupID','{$_POST['genre']}','{$_POST['bookAuthor']}', '{$_POST['bookTitle']}', '$dbPath','{$_POST['comment']}')";
		$result = mysqli_query($connection, $sql);
		if(!$result):
			$message .= "Could not add {$_POST['bookTitle']} to the database."; 
			$errors .= mysqli_error($connection);
			//rm the uploaded file
			unlink( $uploadPath );

		else:
			$message .= "{$_POST['bookTitle']} added to the database.<br>";

		endif;

	}
	else {
	      //echo "Sorry, there was an error uploading your book: . <br/>$errors";
		$errors .= "<p>I did not upload {$_POST['bookTitle']}</p>";
  	}

} //end for loop

echo "
<div class=\"w3-container w3-center w3-padding-32\" >

	<p><a href=\"/index.php\"><button class=\"w3-btn w3-round-large colour2 textcolour5\">Finish</button></a></p>
	<p><a href=\"/booksUpload-1.php\"><button class=\"w3-btn w3-round-large colour4 textcolour5\">Again</button></a></p>

	<p><b>Added to the server?</b></p>
	<p>$message</p>

	<p><b>Errors?</b></p>
	<p>$errors</p>

</div>";
 
?>
