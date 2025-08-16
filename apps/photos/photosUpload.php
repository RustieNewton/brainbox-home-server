<?php
/*
	* get 1 or more photos from client fs
	* get user indexing 
		album
		tags
		subject

	# script receives files and filenames in array if more than 1, $_FILES, album and a subject, required
	# script generates timeCreated, serveruser, group, fileName, thumbPath, geoLocation
	# script creates a new dir in /graphics if one does not already exist

	MariaDB [media]> desc photos; TODO this is out of date ...
	+--------------+----------------------+------+-----+------------------------------+----------------+
	| Field        | Type                 | Null | Key | Default                      | Extra          |
	+--------------+----------------------+------+-----+------------------------------+----------------+
	| id           | int(11)              | NO   | PRI | NULL                         | auto_increment |
	| tag1         | varchar(50)          | NO   | MUL | None                         |                |
	| tag2         | varchar(50)          | NO   | MUL | None                         |                |
	| tag3         | varchar(200)         | NO   |     | NULL                         |                |
	| serveruserID   | varchar(50)          | NO   | MUL | NULL                         |                |
	| groupID        | varchar(100)         | NO   |     | NULL                         |                |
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

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
$parentDir = $photosDir;

if($_SERVER['REQUEST_METHOD'] == 'POST'):

	$myFile = $_FILES['my_file'];
	$fileCount = count($myFile["name"]);
	$message = "";
	$errors = "";
	$query = "";
	$db = "media";
	$tb = "photos";
	$connection = connectToDb();
	$serverParentDir = $uploadPath . $_SESSION['serverUserHomeDir'] . $parentDir; //has trailing /
	$aliasParentDir  = $aliasPath  . $_SESSION['serverUserHomeDir'] . $parentDir;

	//process posted data to form tag1 and tag2 corr
	$_POST = processTagsForDb( $_POST );

	//escape single quotes for database
	$_POST = validateForDb( $_POST );

	//set a counter for ok files
	$n=0;
	foreach ($_FILES["my_file"]["error"] as $key => $error) {

		if ($error == UPLOAD_ERR_OK) {

			//upload was fine, process the document
			// set upload path ie /srv/usb/documents/file
			$baseName 	= basename($_FILES["my_file"]["name"][$key]);
			$realPath 	= $serverParentDir . $baseName; 
			$dbPath 	= $aliasParentDir  . $baseName; 

			//check for duplicates before uploading
			$duplicates = checkForDbDuplicates( $db, $tb, "filePath", $dbPath );

			switch($duplicates) {

				case -1:
					$errors .= "<p>I could not check if there was a duplicate for $baseName</p>";
				break;

				case 0:
					//no duplicates, insert photo metadata to database
					$query = " INSERT INTO `$db`.`$tb` (`subject`, `serveruserID`, `groupID`,`tag1`, `tag2`, `filePath`) 
						VALUES ('{$_POST['subject']}','{$_SESSION['serveruserID']}','{$_POST['groupID']}',
						'{$_POST['tag1']}','{$_POST['tag2']}', '$dbPath')";
					$result = mysqli_query($connection, $query);

					//if data not written to db, add document to error list and skip uploading file
					if(!$result) {

						$errors .= "<p>Could not add $baseName to the database</p><p>query was $query</p>";
					} 
					else { 
						//if successful, try to upload file
						$move = move_uploaded_file( $_FILES["my_file"]["tmp_name"][$key], $realPath );

						//if move is successful, write some output and increment file counter
						if($move) {
							$message .= "<p>File $baseName was uploaded</p>";
							$n++; //count successful uploads  
						} 
						else {
							//if file upload unsuccessful, delete db entry and skip to next file
							$lastID =  mysqli_insert_id($connection);
							$sql = "DELETE FROM `$db`.`$tb` WHERE `id` = '$lastID'"; // it is not documentID at pres
							$result = mysqli_query($connection, $sql);
							$errors .= "<p>The file $baseName was not uploaded or put in the database.$move</p>
							<p>src {$_FILES["my_file"]["tmp_name"][$key]}, dest was $realPath</p>";
						}		
					}
				break;

				default:
					$duplicates .= "<p>$baseName is already in the database.</p>";

			} //end switch
		} 
		else {
			switch($error) {
				case 1:
				  $errors .="<p>The uploaded file exceeds the upload_max_filesize directive in php.ini.</p>";
				break;
				case 2:
				  $errors .="<p>The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form.</p>";
				break;
				case 3:
				  $errors .="<p>The uploaded file was only partially uploaded.</p>";
				break;
				case 4:
				  $errors .="<p>No music was selected.</p>"; //nb no case 5
				break;
				case 6:
				  $errors .="<p>Upload has failed. PHP has not created a temporary folder.</p>";
				break;
				case 7:
				  $errors .="<p>Failed to write file to disk.</p>";
				break;
				case 8:
				  $errors .="<p>A PHP extension stopped the file upload</p>";
				break;
			}
		}
	}

	//we have finished checking the db for duplicates, adding to the db if none, and uploading each file
	//prepare a report and print it

	//check the db counter, to see how many files were added to the db
	switch($n) {

		case 0:
		$message .= "<p>No files were added to the database.</p>";

		break;
		case 1:
		$message .= "<p>One file was added to the database.</p>";

		break;
		default:
		$message .= "<p>$n files were added to the database.</p>";
		break;
	}	

	//print a thank you and nav buttons TODO the finished container class is a bit clunky ...
	echo 	
		"<div class=\"finished-container\"> 
		$message
		$errors
		<p class=w3-padding ><a href=\"<?= {$_SERVER['PHP_SELF']} ?>\" class=\"againBtn\">Again?</a></p>
		<p class=w3-padding ><a href=\"/index.php\" class=\"finishBtn\">Finish</a></p>
		</div>";

	exit;
endif;

//get HTML list of tags for input form
$tagList = getNewTagList();
//get permissions into an option list
include $webUIRoot . $includePath . "permissionsArray"; //nb the file has no extension
$optionListPermissions = getOptionListSharingPermissions( $permissionsArray, "r-" );
//get groups into an option list
$optionListGroups = getOptionListWithID( $_SESSION['groupNames'], $_SESSION['userDefaults']['docGroupID'], false ); //modalGroupSelectList($_SESSION['userDefaults']['docGroup'], "Nobody", "");

//get an option list  video  albums
$albumOptions = getAlbums( $parentDir ); 
//if there are user dir in the parent dir, show user that choice
( $albumOptions ) ?
	$existingAlbumChoice =  "<option value=\"oldAlbum\">An existing album</option>" :
	$existingAlbumChoice = "";

?>

<div class="titleHeader ">
	<i class="fa fa-camera " ></i>  Upload photos
</div> 

<div class="subTitleHeader" > 
  <a href="/photosLanding.php" >Back to photos  &raquo;</a> 	<a href="./help/help-photos.php" >Learn more &raquo;</a>
</div>

<div class="inputForm" >

	<form id="uploadForm" action="<?= $_SERVER[' PHP_SELF'] ?>" method="POST" enctype="multipart/form-data" >

	    <legend>Select your photo(s)</legend>
	    <p>You can select one or more</p>
	    <input type="file" name="my_file[]" multiple required >

	    <legend>Subject</legend>
	    <input type="text" class="w3-input" name="subject" placeholder="describe the photo or group of photos ... " required />	 

	   <select name="albumType" class="w3-select" onclick="displayWhat(this,'newAlbum','oldAlbum');">
	     <option value="newAlbum">A new album</option>
	     <?= $existingAlbumChoice ?>		
	   </select>	

		<div id="newAlbum" style="display: none;">
			<legend>Album name:</legend>	    
			<input name="newAlbum"  type="text" class="w3-select" placeholder="our summer holiday" />
			<?= $existingAlbumChoice ?>	 
		</div>	

		<div id="oldAlbum" style="display: none;">
			<legend>Which existing album?</legend>
			<select name="userAlbum" class="w3-select">
				<?= $albumOptions ?>
			</select>
		</div>	

		<legend>Share with?</legend>
			<select name="groupID" class="w3-select">
			<?= $optionListGroups ?>
			</select>

		<legend>Can they change anything?</legend>
			<select name="groupPermissions" class="w3-select">
			<?= $optionListPermissions ?>
			</select>

		  <?= $tagList ?>  

		 <legend>Freeform labels: (optional)</legend>
		 <input type="text"  class="w3-select" name="tag3" placeholder="..any other search keywords" >

	</form>	

	<button form="uploadForm" class="inputBtn colour2 textcolour5" onclick="showSpinner()">+</button>

</div>

	<!-- spinner -->
	<div id="spinner" style="display:none; position:fixed;z-index: 2;top:0; left:0; bottom:0; right:0;background:rgba(0,0,0,.5);">
	<div style="position: absolute;left: 50%;  top: 50%;">
	<p>Uploading some files may take a few seconds...</p>
	<i class="fa fa-circle-o-notch fa-spin" style="color:white;font-size:64px;"></i></div>
	</div>

<script>

function showSpinner() {
	document.getElementById('spinner').style.display = 'block';

}

function displayWhat(obj,id1,id2) {
	txt = obj.options[obj.selectedIndex].value;
	document.getElementById(id1).style.display = 'none';
	document.getElementById(id2).style.display = 'none';
	if ( txt.match(id1) ) {
		document.getElementById(id1).style.display = 'block';
	}
	if ( txt.match(id2) ) {
		document.getElementById(id2).style.display = 'block';
	}
}

var fileSelect = document.querySelector('input[type="file"]');
fileSelect.addEventListener('input', function(){

	let subjectInput = document.querySelector('input[name="subject"]');
	let subject = fileSelect.files.item(0).name;
	subject = subject.replace(/[-_]/g," ") //rm underscore and tack,
	subjectInput.value = subject.substring(0, subject.length -4) //remove file extension

});


</script>

<?php 
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

