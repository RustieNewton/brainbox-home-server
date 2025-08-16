<?php
/*
	* print out all files in the /srv/usb/dustbin directory TODO there is no dustbin dir !!

	UI html
	* for each file show a button to click to delete or restore file
		if restore
			POST request with db tb and id 
			set isDeleted to false, and timeDeleted to empty

	* print out the dustbin again, plus report or error message
	fs 
		documents
		photos
		music
		videos
		books
	data
		CMS
		journal
		email
		bookmarks
		calendar events
		people
		lists
		inventory
		[user personal data]
	TODO any more??

	can't be deleted
		account G/Ledger
	
*/
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
require $webUIRoot . $libPath . "dbFunctions.php";

$error = "";
$report= "";

if( !$connection = connectToDb() ) 
	die('Could not connect to the database');

//describe tables
//NB element 0 = db, element 1 = table, element 2 = row id, element 3 = subject/descr to show in UI when listing
//TODO it seems that the 4th item is not used in displaying or editing, 1,2 and 3 are used
$fs = array(
	array('files','documents','id','subject'),
	array('media','books','id','bookTitle'),
	array('media','music','id','title'),
	array('media','photos','id','subject'),
	array('media','graphics','id','subject'),
	array('media','videos','id','subject'),
	array('media','movies','id','subject'),
	array('media','podcasts','id','subject'),
	array('media','audio','id','subject'),
);
$virtual = array (
	array('files','CMS','id','subject'),
	array('mailserver','emails','id','subject'),
	array('files','bookmarks','bookmarkID','subject'),
	array('files','journal','id','subject'),
	array('calendar','calendar','id','subject'),
	array('people','personList','personID','personName'),
	array('data','lists','id','description'),
	array('inventory','inventory','id','description'),
);

//merge the two arrays of tables real files (fs) and pure data (virtual)
$databases = array_merge($fs,$virtual);

function deleteFile( $db, $tb, $filePath ) {

	global $uploadPath, $aliasPath;

	//delete from the db first, but don't commit

	//nb filePath is the unique identifier not db id col, which has diff names in diff tables
	$sql = "DELETE FROM `$db`.`$tb` WHERE `filePath` = '$filePath' ";

	//nb autocommit MUST BE turned off first, it is turned off in ln112

	$result = mysqli_query($connection,$sql);
	if( $result ):

		//if db del is ok, try to del the file
		//convert alias path (/hdd/path/to/file) to real path (/srv/usb/path/to/file)
		$path = str_replace( $aliasPath, $uploadPath, $filePath );
		$a = unlink("$path"); //nb double quotes, does this help with whitespace?
		if( $a ):
			//commit db trans
			mysqli_commit( $connection );
			//db and fs del is good
			return true;
		else:
			//rollback db del
			mysqli_rollback( $connection );
			//print error
			return false;
		endif;

	endif;

	return false;

}


if($_SERVER['REQUEST_METHOD'] == 'POST'):

	//get right id colname from fs array  nb there's no quicker way!
	foreach( $databases as $db ):

		if( $db[1] == $_POST['tb'] ):
			$idColName = $db[2];
		endif;
	endforeach;
	/* disable autocommit */
	mysqli_autocommit($connection, FALSE);

	################################
	# DELETE ALL ITEMS
	################################
	if($_POST['doWhat'] == 'empty'):

		//loop through array of virtual data tables and cols and delete in turn
		foreach( $virtual as $v ):
			$sql = "DELETE FROM `{$v[0]}`.`{$v[1]}` WHERE {$_SESSION['groupsQuery']} AND `isDeleted` = 'true'";
			$result = mysqli_query($connection,$sql);
			if( !$result ):
				$error .= "<p>{$v[0]} {$v[1]} item could not be deleted.</p>";	
			endif;
		endforeach;


		//loop the tables relating to fs
		foreach( $fs as $fsTable ):

			//get all filePaths to be deleted, from db
			$sql = "SELECT `filePath` FROM `{$fsTable[0]}`.`{$fsTable[1]}` 
				WHERE `filePath` <> '' 
				AND {$_SESSION['groupsQuery']} 
				AND `isDeleted` = 'true'"; 
			//filepath not empty ie there is a file
			$result = mysqli_query($connection,$sql);
			if( !$result ):
				$error .= "<p>I couldn't fetch a list of deleted files from {$fsTable[0]} {$fsTable[1]}</p>";
				//go to the next table
				continue;
			endif;

			//loop the array of filepaths to be deleted
			while( $file = mysqli_fetch_assoc($result) ):

				$delete = deleteFile( $fsTable[0], $fsTable[1], $file['filePath'] );
				if( $delete ):
					$message = "<p>File $filePath and database record were deleted</p>"; 
				else:
					$message = "<p>or file $filePath could not be deleted. I did not change anything in db</p>";
				endif;

			endwhile;

		endforeach;

	endif;


	################################
	# DELETE 1 item
	################################
	if($_POST['doWhat'] == 'delete'):


		//test if the item is a file or just data
		if( in_array($_POST['tb'], $fs) ):

			//its a file
			$sql = "SELECT `filePath` FROM `{$_POST['db']}`.`{$_POST['tb']}` 
				WHERE `$idColName`='{$_POST[$idColName]}' 
				AND {$_SESSION['groupsQuery']}";
			$result = mysqli_query($connection,$sql);
			if( $result ):
				//fetch result from resource
				$row = mysqli_fetch_assoc( $result );
				//convert db filePath /hdd/path/to/file to real filepath /srv/usb/path/to/file
				$path = str_replace( $aliasPath, $uploadPath, $row['filePath']); 
				//use function to delete, commit, and report
				$delete = deleteFile( $_POST['db'], $_POST['tb'], $path );
				if( $delete ):
					$message = "<p>File $filePath and database record were deleted</p>"; 
				else:
					$message = "<p>or file $filePath could not be deleted. I did not change anything in db</p>";
				endif;

			else:
				$error .= 'db query failed ' . $sql;

			endif;

		else:
			$sql = "DELETE FROM `{$_POST['db']}`.`{$_POST['tb']}` 
				WHERE `$idColName` = '{$_POST[$idColName]}' 
				AND {$_SESSION['groupsQuery']}";
			$result = mysqli_query($connection,$sql);
			$affectedRows = mysqli_affected_rows( $connection );
			if($affectedRows > 0):
				//commit db trans
				mysqli_commit( $connection );
				$report .= "<p>Item deleted from the database.<p>";
			else:
				$error .= "<p>Item was not deleted. Query was $sql</p>";
			endif;

		endif;
	endif; //dowhat = delete item

	################################
	# RESTORE item
	################################
	//nb if we are restoring a file, the file itself has remained unchained, it was just the db we flagged as deleted
	if($_POST['doWhat'] == 'restore'):
		
		//just amend db 
		$sql = "UPDATE `{$_POST['db']}`.`{$_POST['tb']}` 
			SET `isDeleted` = 'false', `timeDeleted` = '' 
			WHERE `$idColName` = '{$_POST[$idColName]}'";
		$result = mysqli_query($connection,$sql);
		$affectedRows = mysqli_affected_rows( $connection );
		if( $affectedRows > 0 ):
			//commit db trans
			mysqli_commit( $connection );
			$report .= "<p>Item restored to its full glory.<p>";
		else:
			$error .= "<p>Item was not restored. Query was $sql</p>";
		endif;

			//commit db trans
			mysqli_commit( $connection );
		($result) ? 
			$report .= "<p>Database updated for restored file.</p>" :
			$error .= "<p>problem updating the db, query was $sql</p>";
	endif;

endif; //end if POST

######################################
# PRINT ALL DB ITEMS FLAGGED AS DELETE
######################################

$forms = "";

$found = false;
$n = 1; //counter for forms
foreach( $databases as $database ):

	$sql = "SELECT `{$database[2]}`,`{$database[3]}` FROM `{$database[0]}`.`{$database[1]}` WHERE {$_SESSION['groupsQuery']} AND `isDeleted` = 'true'";
	$result = mysqli_query($connection,$sql);
	$affectedRows = mysqli_affected_rows( $connection ); //nb not mysqli_num_rows()
/* adding groupsQuery gives these errors  
TODO this is because serveruserID was moved to the parent table of names/categories
	Could not get deleted items from this database: calendar calendar
	Unknown column 'serveruserID' in 'where clause'

	Could not get deleted items from this database: people personList
	Unknown column 'serveruserID' in 'where clause'

	Could not get deleted items from this database: data lists
	Unknown column 'serveruserID' in 'where clause'

	Could not get deleted items from this database: inventory inventory
	Unknown column 'serveruserID' in 'where clause'
*/
	switch( $affectedRows ):
		case -1:
			//there was an error selecting from db
			$error .= "<p>Could not get deleted items from this database: {$database[0]} {$database[1]}</p><p>". mysqli_error( $connection ). "</p>";
		break;
		case 0:
			//no deleted items in this table, do nothing
			
		break;
		default:
			$found = true;
			//we got data to process
			while($row = mysqli_fetch_array( $result ) ):
				$description = $row[1];
				$dustbinItems .= "
					<tr>
					<td>$description</td> 
					<td>({$database[1]})</td>
					<td><button form=\"restore$n\" class=\"w3-btn colour2 textcolour5\" >Restore</button></td>
					<td><button form=\"delete$n\" class=\"w3-btn colour7 textcolour5\"  >Delete</button></td>
					</tr>";

				$forms .= "
					<!-- restore form -->
					<form id=\"restore$n\" action=\"{$_SERVER['PHP_SELF']}\" method=\"POST\" >
					<input type=\"hidden\" name=\"doWhat\" value=\"restore\" />
					<input type=\"hidden\" name=\"{$database[2]}\" value=\"{$row[0]}\" />
					<input type=\"hidden\" name=\"db\" value=\"{$database[0]}\" />
					<input type=\"hidden\" name=\"tb\" value=\"{$database[1]}\" />
					</form>
					<!-- delete form -->
					<form id=\"delete$n\" action=\"{$_SERVER['PHP_SELF']}\" method=\"POST\" >
					<input type=\"hidden\" name=\"doWhat\" value=\"delete\" />
					<input type=\"hidden\" name=\"{$database[2]}\" value=\"{$row[0]}\" />
					<input type=\"hidden\" name=\"db\" value=\"{$database[0]}\" />
					<input type=\"hidden\" name=\"tb\" value=\"{$database[1]}\" />
					</form>";
				$n++; //incr form counter
			endwhile;
	
	endswitch;

endforeach;

if( $found === false ):
	$dustbinItems = "<p>No items in the dustbin</p>";
endif;

mysqli_close( $connection );

?>
<section>
	<div class="titleHeader">
		<i class="fa fa-trash" ></i> Inside the dustbin
	</div>

	<div class="inputForm">

		<div>
			<h2>Contents of the dustbin</h2>
			<table>
			  <?= $dustbinItems ?>
			</table>
		</div>
		<div style=margin-top:10px;>
			<form action="<?= $_SERVER['PHP_SELF'] ?>" method="POST" >
				<input type=hidden name="doWhat" value="empty" />
				<button class="w3-btn colour4 textcolour5" >Empty dustbin</button>
			</form>
		</div>

	<?= $report ?>
	<?= $error ?>
	<?= $forms ?>

	</div>
</section>
