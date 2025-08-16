<?php
// upload bookmarks #####################################
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

include_once './lib/simple_html_dom.php';

if($_SERVER['REQUEST_METHOD'] !== 'POST') 
	die("You have come here by mistake.");

//NEEDS FILE UPLOAD ERROR HANDLING SEE MUSIC 


if(pathinfo($_FILES['filename']['name'], PATHINFO_EXTENSION) !== "html")
	die('<div class="w3-container w3-center"><h3>The file is not html, please import an html bookmark file.</h3></div>');  

$connection = connectToDb();
$output = "";
$skipped = "";
$n = ""; //skipped count
$tagList = getTagList("None-None");

// Create DOM from URL or file
$html = file_get_html("{$_FILES['filename']['tmp_name']}");

// Find all links
foreach($html->find('a') as $element) {
	//strip out non-functional urls ie javascript
	if (stripos($element->href, 'javascript') !== false) 	continue;  //any bookmarklet
	if (stripos($element->href, 'data:text') !== false) 	continue;  // any inbrowser mucking about with text editors
	if (stripos($element->href, 'place:folder') !== false) 	continue;  //mozilla recently bookmarked link
	if (stripos($element->href, 'place:type') !== false) 	continue;  // mozilla recent tags link

	//list results	
	$url = $element->href;
	$subject = $element->innertext; 

	//escape single quotes from description before db entry, can use plaintext instead of innertext
	$subject = str_replace("'","''", $subject); 

	//check if url is already in the db
	$checkDb = mysqli_query($connection, "SELECT `id` FROM `files`.`bookmarks` WHERE `url` = '$url' " );
	if(mysqli_affected_rows($connection) == 1) {
	    $skipped .= "<p>$url</p>";
	    $n++;
	    continue;
	}

	//else stick it in the db 
	$sql = "INSERT INTO `files`.`bookmarks` (`type`,`serverUser`,`subject`,`url`) 
	VALUES ('web page','{$_SESSION['serverUser']}','$subject','$url')";
	$result = mysqli_query($connection, $sql);
	if(!$result) die ("Could not save bookmarks to the database.<br>
		Got stuck on this bookmark: $subject: $url <br>query was <br>$sql" . mysqli_error($connection));
	$lastID =  mysqli_insert_id($connection);

	//display the results in rows	nb name=bmkid not id, so that dbProcess doesn't 
	$output .= "
	     <div>
		<input type=\"hidden\" name=\"bkmkid[]\" value=\"$lastID\" />
		$url
		$tagList
	     </div>
	     <hr>"; 

} //end foreach
 
$html->clear(); //to clear memory, 
unset($html);  //ditto

if($n != 0) $skipped = "<div>These bookmarks are already in your database</div><div>$skipped</div>";

//write the html results in a form to submit to dbProcess for adding tags
echo "
<div class=\"w3-container\">
<h3>Thank you, these bookmarks have been imported to your Brainbox:</h3>
<form method=\"POST\" action=\"/dbProcess.php\" >
<input type=\"hidden\" name=\"doWhat\" value=\"addTags\">
$output
<div> <button type=\"submit\" class=\"inputBtn colour2 textcolour5\">+</button></div>
</form>
$skipped
</div>";

?>
