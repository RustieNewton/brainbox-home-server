<?php

//set the header
header("Content-Type: application/json");

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . $libPath . "epFunctions.php";
include $webUIRoot . $libPath . "logFunctions.php";
include $webUIRoot . $libPath . "dbFunctions.php";

//log
$LOG = "./logs/radio.log";

//err reporting
error_reporting(E_ALL);         // Report all types of errors
ini_set('display_errors', 1);   // Do not show errors in output
ini_set('log_errors', 1);       // Log errors
ini_set('error_log', $LOG);     // Send errors to your defined log file


//set defaults
$radioRecordingSavePath = $ini['uploadPath'] . "radio";
$json ="{ \"errors\":\"none\" }";
$stmt = null; //for prepared statements

//set the db
$db  = "radio";
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

//get usefult group IDs
$worldSharingID = getWorldGroupID(); //takes defaults of sharing.groupNames

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command


switch( $_REQUEST['command'] ):
    case "get-now-playing":
        if( empty($_REQUEST['url']) ):
            die();
        endif;

        $streamUrl = $_REQUEST['url'];
        $buffer = '';
        $headers = [];
        $metaInt = 0;

        // Step 1: Header callback to grab icy-metaint
        $headerCallback = function ($ch, $headerLine) use (&$headers, &$metaInt) {
            $headers[] = $headerLine;
            if (stripos($headerLine, 'icy-metaint:') !== false) {
                $metaInt = (int) trim(substr($headerLine, 12));
            }
            return strlen($headerLine);
        };

        // Step 2: Body callback to read until we reach metadata
        $bodyCallback = function ($ch, $data) use (&$buffer, &$metaInt) {
            $buffer .= $data;

            // We need metaInt bytes of audio + 1 length byte + up to 4080 bytes of metadata
            if (strlen($buffer) >= ($metaInt + 1)) {
                $metaStart = $metaInt;
                $metaLengthByte = ord($buffer[$metaStart]);
                $metaLength = $metaLengthByte * 16;

                if (strlen($buffer) >= ($metaStart + 1 + $metaLength)) {
                    return -1; // abort transfer: we got everything we need
                }
            }

            return strlen($data);
        };

        // Step 3: Init cURL
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $streamUrl,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_HTTPHEADER => ['Icy-MetaData: 1'],
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HEADERFUNCTION => $headerCallback,
            CURLOPT_WRITEFUNCTION => $bodyCallback
        ]);

        curl_exec($ch);
        curl_close($ch);

        // Step 4: Parse metadata
        if ($metaInt === 0) {
            $json = json_encode(['errors' => 'No icy-metaint in headers']);
            break;
        }

        $metaStart = $metaInt;
        $metaLengthByte = ord($buffer[$metaStart]);
        $metaLength = $metaLengthByte * 16;

        $metadataRaw = substr($buffer, $metaStart + 1, $metaLength);
        $nowPlaying = null;

        if (preg_match("/StreamTitle='(.*?)';/", $metadataRaw, $matches)) {
            $nowPlaying = $matches[1];
        }

        $json = json_encode([ "errors" => "none", 'nowPlaying' => $nowPlaying ]);

        break;
    //favourites
    case "add-favourite":
        //nb `hits` has default 1
        $sql = "INSERT INTO `favourites` ( `stationName`,`url`,`uuid`, `icon` ) 
        VALUES ( '{$_REQUEST['stationName']}', '{$_REQUEST['url']}', '{$_REQUEST['uuid']}', '{$_REQUEST['icon']}' )";
        $query = mysqli_query( $connection, $sql );
        if( !$query ):
            $dbError = mysqli_error($connection);
            $json = "{ \"errors\": \"could not add favourite\", \"dbError\": \"$dbError\" }";
        endif;
        break;
    case "delete-favourite":
        logIt($LOG,"trying to delete a favourite");
        #validate
        if( empty($_REQUEST['uuid'])):
            $json ="{ \"errors\":\"no uuid\" }";
            logIt($LOG,"no uuid provided, bailing");
            break;
        endif;
        $sql = "DELETE FROM `favourites` WHERE `uuid` =?";
        $stmt = mysqli_prepare( $connection, $sql );
        if(!$stmt):
            $json = "{ \"errors\": \"delete failed\", \"report\": \"cannot prepare statement\" }";
            break;
        endif;
        mysqli_stmt_bind_param( $stmt, "s", $_REQUEST['uuid'] );
        $execute = mysqli_stmt_execute( $stmt );           
        if( !$execute ):
            $dbError = mysqli_error($connection);
            $json = "{ \"errors\": \"delete failed\", \"dbError\": \"$dbError\" }";
            logIt($LOG,"delete failed, moving onto higher things");
        endif;
        break;
    case "fetch-favourites":
        $sql = "SELECT `id`,`uuid`,`stationName`,`url`,`icon` FROM `favourites` ORDER BY `hits` ";
    		$stmt = mysqli_prepare( $connection, $sql );
    		mysqli_stmt_execute( $stmt );
    		$result = mysqli_stmt_get_result( $stmt );
    		if( !$result ):
    			$dbError = mysqli_error( $connection );
    			$json ="{ \"errors\":\"could not fetch favourites\",\"dbError\":\"$dbError\" }"; 
    		else:
    			$json = parseData( $result );
    		endif;
        break;
    case "increment-favourites":
        logIt($LOG,"trying to increment a favourite");
        #validate
        if( empty($_REQUEST['uuid'])):
            $json ="{ \"errors\":\"no uuid\" }";
            logIt($LOG,"no uuid provided, bailing");
            break;
        endif;    
        $sql = "UPDATE `favourites` SET `hits` = `hits`+1 WHERE `uuid`=?";
        $stmt = mysqli_prepare( $connection, $sql );
        mysqli_stmt_bind_param( $stmt, "s", $_REQUEST['uuid'] );
        $execute = mysqli_stmt_execute( $stmt );                         
        if( ! $execute ):
            $errors = "could not add to hits";
            $json = "{ \"errors\": \"$errors\"}";
        endif;
        break;
    //recording
    case "save-radio-recording":
        if( empty($_REQUEST['artist']) || empty($_REQUEST['title']) || empty($_REQUEST['format'])):
            $json = "{ \"errors\": \"I cannot work without materials, I am an artist\"}";
            break;
        endif;
        //data is going to be fileData (a file), artist, title
        logIt( $LOG, "you want to save a radio recording, you are a good girl");
        logIt( $LOG, "I received some data: artist: {$_REQUEST['artist']}, title: {$_REQUEST['title']}");
        //nb we have no filename from javascript in the browser, it created a blob not a file
        //so we cannot read the filename to get the format, so we just pass the format as a var
        //strtolower( pathinfo( $_FILES["radioRecording"]["name"], PATHINFO_EXTENSION ) ) does not work
        //PHP kindly makes uploaded files avail in a $_FILES array, after saving them/it to /tmp dir
        //$uploadFileErr = $_FILES["radioRecording"]["errors"]; // what are the error codes?
        //$uploadFileTempName = $_FILES["radioRecording"]["tmp_name"];
        //set a realpath to put the file
        $format = $_REQUEST['format'];
        $filename = removeWhitespace( "{$_REQUEST['artist']} {$_REQUEST['title']}" ); // epFunctions.php
        //radio recording save path will be in brainbox.ini
        $path = $radioRecordingSavePath  . DIRECTORY_SEPARATOR . $filename . "." . $format; 
        if ( !move_uploaded_file( $_FILES["radioRecording"]["tmp_name"], $path ) ):
            logIt( $LOG, "could not move the uploaded file, oh dear what can the matter be?");
            $json = "{ \"errors\": \"failed to move uploaded file\"}";
            break;
        endif;
        if( is_file($path) ):
            $serveruserID = $_SESSION['serveruserID'] ?? null; //we can tolerate null
            $groupID = $worldSharingID ?? null; //const def earlier
            $filePath = str_replace($ini['uploadPath'],$ini['aliasPath'],$path);
            $contentType = "audio/ogg";

            //add to fs
            $sql = "INSERT INTO `fs`.`fs` 
            (`serveruserID`, `groupID`,`filePath`,`contentType`) VALUES (?,?,?,?)";
            $stmt = mysqli_prepare( $connection, $sql );
            mysqli_stmt_bind_param( $stmt, "iiss", $serveruserID, $groupID, $filePath, $contentType );
            $execute = mysqli_stmt_execute( $stmt );
            $insertID = mysqli_insert_id($connection);
            logIt($LOG, "inserted radio recording with id $insertID");

            //add to radio recordings db (nb keep alias path for now)
            $sql = "INSERT INTO `recordings` (`Title`,`Artist`,`aliasPath`,`fsID`) 
            VALUES (?,?,?,?)";
            $stmt = mysqli_prepare( $connection, $sql );
            if(!$stmt):
                $json = "{ \"errors\": \"upload failed\", \"report\": \"cannot prepare statement\" }";
                break;
            endif;
            $link = str_replace($ini['uploadPath'], $ini['aliasPath'], $path ); //(changeThis, toThis, str)
            mysqli_stmt_bind_param( $stmt, "sssi", $_REQUEST['title'], $_REQUEST['artist'], $link, $insertID );
            $execute = mysqli_stmt_execute( $stmt );
            if( ! $execute ):
                $json = "{ \"errors\": \"failed to save recording to db\"}";
                //rm it
                unlink($path);
            endif;        
        endif;
        break;
    case "get-recordings":
        $sql = "
        SELECT `recordingID`, `fsID`, `Title`,`Artist`,`filePath`
        FROM `recordings` 
        INNER JOIN `fs`.`fs` USING(`fsID`)";
        $stmt = mysqli_prepare( $connection ,$sql );
        $execute = mysqli_stmt_execute( $stmt );
        if( !$execute ):
            $json ="{ \"errors\":\"cannot read database\" }";               
        else:
            $res = mysqli_stmt_get_result( $stmt );
            $json = parseData( $res );  
        endif;
        // //read the dir
        // $recordings = scandir($radioRecordingSavePath);
        // //add a hyperlink path
        // $paths =[];
        // for( $i=0; $i<count($recordings); $i++ ) {
        //     if( $recordings[$i] == "." || $recordings[$i] == ".." ) continue;
        //     $paths[] = $ini['aliasPath'] . "radio/" . $recordings[$i];
        // }
        // //make it a JSON string
        // $JSONlist = json_encode($paths);
        // //add it to a nice payload
        // $json = "{ \"errors\": \"none\", \"data\": $JSONlist }";
        break;
    case "delete-recording":
        logIt($LOG,"trying to delete a recording");
        #validate
        if( empty($_POST['filePath']) ):
            $json ="{ \"errors\":\"insufficient data\" }";
            logIt($LOG,"no alias path, bailing");
            break;
        endif;
        //autocommit off
        mysqli_autocommit( $connection, false );
        //delete the row from fs, the radio.recordings row has constraint fk fsID on delete cascade
        $sql = "DELETE FROM `fs`.`fs` WHERE `filePath` = ?";
        $stmt = mysqli_prepare( $connection, $sql );
        mysqli_stmt_bind_param( $stmt, "s", $_POST['filePath'] );
        $execute = mysqli_stmt_execute( $stmt );
        if ($execute) {
            //execute ok, make sure of 1 row only
            $affected_rows = mysqli_stmt_affected_rows($stmt);
            
            if ($affected_rows > 1) {
                mysqli_rollback($connection);
                $report = "tried to delete more than 1 row, $dbErr";
                $json ="{ \"errors\":\"$report\" }";
                logIt($LOG, $report );
                break;  
            }
        } 
        else {
            //execute failed
            mysqli_rollback($connection);
            $dbErr = mysqli_error( $connection );
            $report = "could not delete, $dbErr";
            $json ="{ \"errors\":\"$report\" }";
            logIt($LOG, $report );
            break;  
        }

        //convert the path from alias to real
        $realPath = str_replace($ini['aliasPath'], $ini['uploadPath'],$_POST['filePath']);
        logIt($LOG, "deleting this file $realPath");
        //unlink it
        unlink($realPath);

        //test file
        if( is_file($realPath) ):
            $report = "could not delete recording";
            $json ="{ \"errors\":\"$report\" }";
            mysqli_rollback( $connection );
            logIt($LOG, $report );
        else:
            $report = "deleted recording";
            mysqli_commit($connection);
            logIt($LOG, $report );
        endif;
        break;
    default:
        $errors = "please stop Dave, I'm frightened";
        $json = "{ \"errors\": \"$errors\"}";

endswitch;

if( $stmt ) mysqli_stmt_close( $stmt );

mysqli_close( $connection );

//rtn the result
echo $json;

