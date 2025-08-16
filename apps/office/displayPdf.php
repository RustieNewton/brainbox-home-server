<?php
/*
	* displays document content in a browser window
	 open office
	 libre office
	 microsoft docx
	 
	the doc file has to be unzipped, and the text file processed
	and returned to the client
	
*/
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER['DOCUMENT_ROOT'] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

// Include Composer autoloader (now in webroot may 2025)
require_once  $ini['webUIRoot'] .  "vendor/autoload.php"; 
 
function read_pdf( $realPath ) {
    // Parse pdf file and build necessary objects.
    $parser = new \Smalot\PdfParser\Parser();
    $pdf    = $parser->parseFile( $realPath );
    return $pdf;
}

//collect posted var
#path is in the form /hdd/username/documents/dir/dir/document
if( isset( $_REQUEST['path'] ) ):
	$realPath = str_replace( $aliasPath, $uploadPath, $_REQUEST['path'] );
    $cleanText = read_pdf( $realPath );
else:
	$cleanText = "<h2>no document path supplied, I'm sorry Dave I am an artist, I can't work without materials</h2>";
endif;

?>

<div class="main-content "><?= $cleanText ?></div>

<?php
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
