<?php
/*
	* displays unformatted txt, or csv and json files in textarea
	* saves changes in textarea
	data
		id
		db alias filePath

*/
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER['DOCUMENT_ROOT'] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

//connect to db
$connection = connectToDb();

//collect posted var

if(isset($_REQUEST['id'])):
	$id = $_REQUEST['id'];
else:
	die("You didn't give me a document reference.");
endif;

if(isset($_POST['dbFilePath'])):

	$dbFilePath = $_POST['dbFilePath'];
	$realFilePath   = str_replace( $aliasPath, $uploadPath, $dbFilePath );
else:
	die("I can't go on without a filepath...");
endif;

######################################################
# user changes
######################################################
if( $_SERVER['REQUEST_METHOD'] == 'POST' ):

	if( isset( $_POST['content'] ) ):

		if(file_put_contents( $realFilePath, $_POST['content']) ):

				//update db with new time, and index
				$sql = " UPDATE `files`.`documents` SET `timeUpdated` = NOW() WHERE `id`='$id'" ;
				$result = mysqli_query($connection, $sql);
				if(!$result) {
					$message ='<p>File saved but could not update database record: <br>' . mysqli_error($connection) .'</p>';
				} else {
					$message = "<p>File saved and databased updated.</p>";
				}
		else:
			$message = "<p>File not saved</p>"; 
		endif;

		echo "
		<div class=\"w3-container w3-padding-32 w3-center\">
			$message
			<p><a href=\"/searchList.php\" class=\"w3-btn w3-round-large colour2 textcolour5\">Search results</a></p>
			<p><a href=\"/index.php\" class=\"w3-btn w3-round-large colour2 textcolour5\">Finish</a></p>
		</div>";
		exit;

	endif; //endif contents exists

endif; //endif post


//get file data
if($dbFilePath) {

	$dbEntry = getArrayFromDb("SELECT `subject` FROM `files`.`documents` WHERE `filePath`='$dbFilePath' ");
	$subject = $dbEntry[0]['subject'];
}
else {
	//SEARCH by id
	$dbEntry = getArrayFromDb("SELECT `filePath`,`subject` FROM `files`.`documents` WHERE `id`='$id'");
	$dbFilePath = $dbEntry[0]['filePath'];
	$realFilePath = str_replace($aliasPath, $uploadPath, $dbEntry[0]['filePath']);
	$subject = $dbEntry[0]['subject'];
}

//get filename
$fileName 	= pathinfo( $realFilePath, PATHINFO_FILENAME );

//GET THE FILE CONTENTS
$content = file_get_contents($realFilePath);

//get file data
$lastAccessed = date("H:i d M Y", fileatime($realFilePath));
$lastModified = date("H:i d M Y", filemtime($realFilePath));
$size = filesize($realFilePath);
$fileSize = number_format($size/1024, 2); // in Kb

?>

<!-- HTML print of the file to be edited, within a form, so it can be posted back to the script above, updating the file -->
<div class="w3-container"> 

	<div class="titleHeader">Subject: <?= $subject ?></div>

	<form action="<?=  $_SERVER['PHP_SELF']?>" method="POST" >
		<input type="hidden" name="id" value="<?= $id ?>" >
		<!--<input type="hidden" name="realFilePath" value="<?= $realFilePath ?>" >-->
		<input type="hidden" name="dbFilePath" value="<?= $dbFilePath ?>" >

		<!--THIS IS THE TEXT AREA INPUT -->
		<div>
			<textarea name="content" rows="20" style="width:100%"><?= $content ?></textarea>
		</div>

		<div>
			<button class="w3-btn w3-round-large colour4 textcolour5 " >Save</button>
			<button type="reset" class="w3-btn w3-round-large colour3 textcolour5" >Undo</button>
			<a href="/searchList.php" class="w3-btn w3-round-large colour2 textcolour5">Search results</a>
		</div>
	</form>

	<p>File name: <?= $fileName ?></p>
	<p>File last accessed: <?= $lastAccessed ?></p>
	<p>File last modified: <?= $lastModified ?></p>
	<p>File size: <?= $fileSize ?> Kb</p>
</div>

<?php
include './footer.php';
?>
