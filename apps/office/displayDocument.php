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

//set a header ?

function parseDocx( $rawText ) {

    $replace_newlines = preg_replace('/<w:p w[0-9-Za-z]+:[a-zA-Z0-9]+="[a-zA-z"0-9 :="]+">/',"\n\r", $rawText );
    $replace_tableRows = preg_replace('/<w:tr>/',"\n\r", $replace_newlines);
    $replace_tab = preg_replace('/<w:tab\/>/',"\t",  $replace_tableRows);
    $replace_paragraphs = preg_replace('/<\/w:p>/',"\n\r", $replace_tab);
    $cleanText = strip_tags($replace_paragraphs);
    $cleanText = str_replace( "\n\r\n\r", "\n\r", $cleanText); //rm empty lines

    return $cleanText;
}
function parseOdt( $rawText ) {
    //text begins after sequence declarations, or we could use body
    $needle = "</text:sequence-decls>"; //"<office:body>"; 
    $cleanText = strstr( $rawText, $needle );//should return whol str after and incl needle
    //remove needle
    $cleanText = str_replace("</text:sequence-decls>", "", $cleanText);           
    //remove last and only tag after body
    $cleanText = str_replace("</office:text></office:body>", "", $cleanText);
    //new lines
    $cleanText = str_replace("<text:", "<br><text:", $cleanText);
    if( !empty( $cleanText ) ) 
        return $cleanText;
    return false;
}
function xlsx_to_text( $rawText ){

    $output_text = "";
    $xml_handle = DOMDocument::loadXML( $rawText, LIBXML_NOENT | LIBXML_XINCLUDE | LIBXML_NOERROR | LIBXML_NOWARNING);
    $output_text = strip_tags($xml_handle->saveXML());
    return $output_text;
}
function pptx_to_text( $zip, $realPath ){

    $output_text = "";
    if( $zip->open( $realPath ) === true ) 
    {
        $slide_number = 1; //loop through slide files
        while( ( $xml_index = $zip->locateName("ppt/slides/slide".$slide_number.".xml" ) ) !== false )
        {
            $xml_datas = $zip->getFromIndex( $xml_index );
            $xml_handle = DOMDocument::loadXML( $xml_datas, LIBXML_NOENT | LIBXML_XINCLUDE | LIBXML_NOERROR | LIBXML_NOWARNING );
            $output_text .= strip_tags( $xml_handle->saveXML() );
            $slide_number++;
        }
        if($slide_number == 1){
            $output_text .="";
        }
        return $output_text;
    }
    return false;
}
function tell_terry( $realPath ) {

    $fd = fopen( $realPath, "rb" ); //byte stream?
    $length = filesize( $realPath ); //no of bytes
    $headersize = 5120;
    $endIndex = $length - $headersize - $footersize;
    #ignore header
    fseek( $fd, $headersize );
    $buffer = fread( $fd, $length - $headersize );

    if (!$buffer || !$length) {
        die("Reading error\n");
    }

    $str = '';
    //traverse the file
    $newlines = 0;
    for ($i = 0; $i < $length; $i++) {
        //count newlines, FIXME this doesn't work, prob bec there are null bytes everywhere,
        // poss LF\0LF\0 etc 
        if( ord( $buffer[$i]) == 13 ):
             $newlines++;
        elseif( $newlines != 0 ):
            //reset if we have been counting
            $newlines = 0;
        endif;
        if( $newlines > 4 ) break;

        //ascii dec 3 is control char for end of text
        if( ord( $buffer[$i] ) == 3 ) break;

        //9 is tab \t TAB
        //10 is new line \n LF 
        //13 is carriage return \n CR
        //printing char begin at 32 until 127
        if( ( ord( $buffer[$i]) > 31 && ord( $buffer[$i]) < 127 )
            || ord( $buffer[$i]) == 9 
            || ord( $buffer[$i]) ==10 
            || ord( $buffer[$i]) == 13 
        ):
            //convert each byte to ASCII char 
            $str.= sprintf("%c", ord($buffer[$i]) );
        endif;
    }
    fclose( $fd );
    return $str;

}
function parseXl( $rawText ) {

    return $cleanText;
}
function parseTextDoc( $realPath ) {
    $rawText = file_get_contents( $realPath );
    $cleanText = nl2br( $rawText );
    return $cleanText;
}
function getRawText( $zip, $dataFile ) {

    //search for the data file in the archive
    if (($index = $zip->locateName($dataFile)) !== false) {
        // Index found! Now read it to a string
        $rawText = $zip->getFromIndex($index);
        return $rawText;
    }
    return false;
}
//extract text document file
function extracttext($realPath) {

    if( is_file( $realPath ) === false )  {
        return "not a file";
    }

    //Check for extension
    $ext  = pathinfo( $realPath, PATHINFO_EXTENSION);
    #try MIME if no ext
    if( empty( $ext )):
        $MIME = mime_content_type ( $realPath );
        switch($MIME):
            case "text/plain":
                $ext = "txt";
                break;
            case "application/x-sh":
                #bash script AVOID
                return "this is a program";
                break;
            default:
                return "I don\'t know what this file is";
        endswitch;
    endif;
    //prepare to unzip if nec
    $zipped = ['docx','xlsx','pptx','odt','ods','odp'];
    $zip = "";
    if( in_array( $ext, $zipped ) ):

        //Create a new ZIP archive object
        $zip = new ZipArchive;

        // Open the archive file
        if ( $zip->open( $realPath ) === false ) {
            //bail out
            return false;
        }
    endif;

    switch( $ext ):
		case "docx":
            $dataFile = "word/document.xml";
            $rawText = getRawText( $zip, $dataFile );
            $cleanText = parseDocx( $rawText );
            $cleanText = "<pre>$cleanText</pre>";
			break;
        case "xlsx":
            $dataFile = "xl/sharedStrings.xml"; //content file name
            $rawText = getRawText( $zip, $dataFile );
            $cleanText = xlsx_to_text( $rawText );
            break;
        case "pptx":
            //the handling is diff to docx because there are mulitiple slides, each is a doc
            $cleanText = pptx_to_text( $zip, $realPath );
            break;
        case "odt":
            $dataFile = "content.xml";
            $rawText = getRawText( $zip, $dataFile );
            $cleanText = parseOdt( $rawText );
            break;
		case "ods":
            //$dataFile = "";
            $cleanText ="open office spreadsheet handling is still coming";
			break;
		case "odp":
            //$dataFile = "";
            $cleanText ="open office presentation handling is still coming";
			break;
		case "doc":
            $cleanText = tell_terry( $realPath );
            //display as pre
            $cleanText = "<pre>$cleanText</pre>";
            break;
        case "md":
            $cleanText = parseTextDoc($realPath);
            break;
        case "txt":
            $cleanText = parseTextDoc($realPath);
            break;
		default:
			$cleanText = false;
	endswitch;
	
    //Close the archive obj if open
    if( $zip ) $zip->close();

    return $cleanText;

}
###########################################################################

//collect posted var
#path is in the form /hdd/username/documents/dir/dir/document
if( isset( $_REQUEST['path'] ) ):
	$realPath = str_replace( $aliasPath, $uploadPath, $_REQUEST['path'] );
    $cleanText = extracttext( $realPath );
else:
	$cleanText = "<h2>no document path supplied, I'm sorry Dave I am an artist, I can't work without materials</h2>";
endif;

?>

<div class="main-content "><?= $cleanText ?></div>

<?php
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
