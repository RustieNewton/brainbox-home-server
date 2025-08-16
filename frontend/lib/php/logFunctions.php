<?php 
###############################################################################
# log writing
###############################################################################

//general funtion, returns true on success, or error message with path and narr

function writeToLog( $path, $narrative ) {

	$dtg = date("d M Y H:i:s");
	$content = "Time: $dtg. " . $narrative . PHP_EOL; 
	if( !file_put_contents( $path, $content, FILE_APPEND ) ):
		return false;
	endif;

	return true;
}
function logIt( $path, $narrative ) {
	#validate args
	if( ! $path ) return ;
	if( ! $narrative ) return;

	$dtg = date("d M Y H:i:s");
	$content = "Time: $dtg. " . $narrative . PHP_EOL; 
	if( !file_put_contents( $path, $content, FILE_APPEND ) ):
		return false;
	endif;

	return true;
}
function writeToErrorLog($narrative) {

	global $ini; //from header.php

	$dtg = date("H:i:s j F Y");
	$content = "$dtg. " . $narrative . PHP_EOL;
	$path =  $ini['webUIRoot'] . $ini['logPath'] . $ini['errorLog'];

	if( !file_put_contents( $path, $content, FILE_APPEND ) ):
		return false;
	endif;

	return true;
}

function writeToSystemLog($narrative) {

	global $ini; //from header

	$dtg = date("H:i:s j F Y");

	$path =  $ini['webUIRoot'] . $ini['logPath'] . $ini['systemLog'];
	$content = "$dtg. " . $narrative . PHP_EOL;

	if( !file_put_contents( $path, $content, FILE_APPEND ) ):
		return false;
	endif;

	//success
	return true;
}

