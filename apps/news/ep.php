<?php
/*
    ep for news
*/

//set the output format, nb must be here, as functions below may return json and exit
header( 'Content-Type: application/json' );

include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; // starts a session, generates $ini arr from /etc/brainbox/brainbox.ini
include $webUIRoot. $libPath . "epFunctions.php";
include $webUIRoot. $libPath . "dbFunctions.php";

$signedIn = checkSignIn(); // bool user can have all results

//any db??
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

//has  device has been registered while signed in?
$confirmedDevice = checkForConfirmedDevice(); //epFunctions bool

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command

//set debug
$debug = false;

//no reports please
error_reporting(0);

//set grou default
//$groupID = ( empty( $_REQUEST['groupID'] ) ) ? $_SESSION['userDefaults']['dataGroupID']: $_REQUEST['groupID'];
//$everybodyQuery = "`groupID` = (SELECT `groupID` FROM `sharing`.`groupNames` WHERE `groupName`='Everybody' )";

//default output
$json = "{ \"errors\": \"none\"}";

switch($_REQUEST['command']):
	//search items
    case "fetch-rss":
        //data recd
        $url = $_REQUEST['url'];

        //make a curl req 
        if( !is_callable('curl_init')){
			echo "curl not installed";
			exit;
        }
        //now try with curl
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url );
        // Disable SSL verification
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        //rtn data as a str, not output
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        //Tell cURL that it should follow any redirects.
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        //Tell cURL that it should only follow 3 redirects at most.
        curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
        
        //put res in a string
        //res should be an XML document in full
        $res = curl_exec ($ch);
        if( $res === false ) {
            $errStr = "curl failed with these error codes. " . curl_errno($ch) . " " .curl_error($ch);
            $json = "{ \"errors\": \"$errStr\"}";
            exit;
        }
        curl_close ($ch);

        //add to a JSON data structure
        //$resEncoded = urlencode( $res );
        echo $res; //$resEncoded;
        exit;
        //$json = "{ \"errors\": \"none\",\"data\": \"$resEncoded\"}";
        //break; send to client

		break;


	default:
            $errors = "please stop Dave, I'm frightened";
            $json = "{ \"errors\": \"$errors\"}";

endswitch;

if( isset($stmt) ) mysqli_stmt_close( $stmt );
mysqli_close( $connection );

//flush results to client
echo $json;
