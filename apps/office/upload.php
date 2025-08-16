<?php
/*
	* get document from client fs 
	* get user indexing 
	* and upload it 
	array(11) { 
		["subject"]=> string(41) "Building Control Application Confirmation" 
		["newAlbum"]=> string(0) "" 
		["userAlbum"]=> string(9) "Extension" 
		["groupID"]=> string(1) "4" 
		["groupPermissions"]=> string(2) "r-" 
		["tag1"]=> string(8) "Projects" 
		["tag2"]=> array(14) { [0]=> string(0) "" [1]=> string(0) "" .. [10]=> string(9) "extension" [12]=> string(0) "" [13]=> string(0) "" } 
		["newTag1"]=> string(0) "" 
		["newTag2"]=> array(2) { [0]=> string(0) "" [1]=> string(0) "" } 
		["tag3"]=> string(0) "" 
	} 
*/

//include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
$parentDir = $documentsDir; //in .ini file, has trailing /
$subDir	   = "";

/*
if($_SERVER['REQUEST_METHOD'] == 'POST'):

	#############################################
	# create a new dir TODO in a central function all fs files use it, music, video, docs, photos, 
	#############################################
	if( !empty( $_POST['newAlbum'] ) ):
		//remove nasty characters from new album name
		$subDir =  validateForDb( $_POST['newAlbum'] );
		$subDir  = preg_replace( "/[\/\{}%#\$\"\(\)]/", "-", $subDir );
		$subDir  = preg_replace("/&/", "_and_", $subDir ); //if Eliz&Charlotte => Eliz_and_Charlotte
		//add a /
		$subDir .= DIRECTORY_SEPARATOR;

	elseif( isset( $_POST['userAlbum'] ) && !empty($_POST['userAlbum']) ):
		//this may not exist, if there are no user photos dir/albums
		$subDir = validateForDb( $_POST['userAlbum'] );
		//add a /
		$subDir .= DIRECTORY_SEPARATOR;
	endif;

	$serverParentDir = $uploadPath . $_SESSION['serverUserHomeDir'] . $parentDir . $subDir; 
	$aliasParentDir  = $aliasPath  . $_SESSION['serverUserHomeDir'] . $parentDir . $subDir;

	//make a new dir if nec
	if( !empty( $_POST['newAlbum'] )):
		if( !mkdir( $serverParentDir, 0777, true ) ): //permissions to allow apache and samba access, mkdir returns false if it fails
			die('I could not make a new album directory');
		endif;
	endif;

	$myFile = $_FILES['my_file'];
	$fileCount = count($myFile["name"]);
	$message = "";
	$errors = "";
	$query = "";
	$connection = connectToDb();
	$db = "files";
	$tb = "documents";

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
			$baseName 	= pathinfo( $_FILES["my_file"]["name"][$key], PATHINFO_BASENAME );
			$realPath 	= $serverParentDir . $baseName; 
			$dbPath 	= $aliasParentDir  . $baseName; 

			//check for duplicates before uploading
			$duplicates = checkForDbDuplicates( $db, $tb, "filePath", $dbPath );

			switch($duplicates) {

				case -1:
					$errors .= "<p>I could not check if there was a duplicate for $baseName</p>";
				break;

				case 0:
					//no duplicates, insert document metadata to database
				     $query = " INSERT INTO `$db`.`$tb` (`subject`, `serveruserID`, `groupID`,`groupPermissions`, `tag1`, `tag2`, `tag3`, `filePath`) 
						VALUES ('{$_POST['subject']}','{$_SESSION['serveruserID']}','{$_POST['groupID']}','{$_POST['groupPermissions']}',
						'{$_POST['tag1']}','{$_POST['tag2']}','{$_POST['tag3']}', '$dbPath')";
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
//$tagList = getNewTagList();
//get permissions into an option list
include $webUIRoot . $includePath . "permissionsArray"; //nb the file has no extension
$optionListPermissions = getOptionListSharingPermissions( $permissionsArray, "r-" );
//get groups into an option list
$optionListGroups = getOptionListWithID( $_SESSION['groupNames'], $_SESSION['userDefaults']['docGroupID'], false );

//get an option list of document dirs
$dirOptions = getAlbums( $parentDir ); 
//if there are user dir in the parent dir, show user that choice
( $dirOptions ) ?
	$existingDirChoice =  "<option value=\"oldAlbum\">An existing folder</option>" :
	$existingDirChoice = "";
*/

?>
<section >
	<div class="titleHeader">
		<i class="fa fa-file-o"></i> Upload documents
	</div> 

	<div class="subTitleHeader" > 
		<a href="/documentsLanding.php" >&laquo; Back to documents</a>
	</div>

	<main class="inputForm">
	<!-- 	<form action="<?= $_SERVER['PHP_SELF'] ?>" method="POST" enctype="multipart/form-data"> -->

			<legend>Select your document(s):</legend>
			<input type="file" id="file-input" multiple />

			<legend>Subject?</legend> 
			<input type="text" id="subject"  class="w3-select"  />

			<legend>Which folder?</legend> 
			<select id="folder-select" class="bb-select" >
				<option value="0" selected >Choose</option>		
				<option value="new-folder">A new folder</option>
				<!-- js to fetch and write other dir here -->		
			</select>	

			<div id="new-folder-div" class="hidden" >
				<legend>Folder name:</legend>	    
				<input id="new-folder"  type="text" class="bb-input" placeholder="My_project" />	 
			</div>	

			<legend>Share with?</legend>
			<select id="groupID" class="bb-select">					
				<option value=0 selected >Choose</option>
				<!-- js to fetch and write sharing groups here -->
			</select>

			<legend>Encrypt it?</legend>
			<p>You can unscramble it with your Brainbox password</p>
				<div class="slider-container">
					<span >No</span>
					<div class="outer">
						<div class="sliderX"></div>
					</div>
					<span>Yes</span>
			 	</div>

			<legend>Can other users change anything?</legend>
				<select id="groupPermissions" class="bb-select">
					<option value=0 selected >Choose</option>
					<option value="r-" >Just read it</option>
					<option value="rw" >Read and change it</option>
				</select>

			<legend>Freeform tags?</legend>
			<input type="text" class="bb-select" id="tags" placeholder="..any other search keywords" >

			<button type="submit" class="inputBtn" id="submit-btn" >+</button>

			<!-- snackbar -->
			<div id="snackbar" ></div>

		<!-- </form>-->

	</main>


	<!-- spinner -->
	<div id="spinner" style="display:none; position:fixed;z-index: 2;top:0; left:0; bottom:0; right:0;background:rgba(0,0,0,.5);">
		<div style="position: absolute;left: 50%;  top: 50%;">
		<p>Uploading some files may take a few seconds...</p>
		<i class="fa fa-circle-o-notch fa-spin" style="color:white;font-size:64px;"></i></div>
	</div>



<?php
include $_SERVER["DOCUMENT_ROOT"] . '/footer.php';
?>
</section>

<script src="upload.js"></script>
