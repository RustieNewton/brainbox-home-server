<?php

$PATH = '/etc/brainbox/brainbox.ini';
$ini = parse_ini_file($PATH);

include $ini['webUIRoot'] . $ini['libPath'] . "epFunctions.php";
include $ini['webUIRoot'] . $ini['libPath'] . "logFunctions.php";

//log file, full path needed it seems
$LOG = "./logs/squeezebox.log";
logIt($LOG, "starting to transcode");

// Enable error reporting and log all errors
ini_set('display_errors', 0);  // Do not show errors in output
ini_set('log_errors', 1);       // Log errors
ini_set('error_log', $LOG);     // Send errors to your defined log file
error_reporting(E_ALL);         // Report all types of errors

//try to connect to db
$db = "music"; //don't touch music db, only fs db
$connection = mysqli_connect( $ini['s'], $ini['u'], $ini['p'], $db );
if(!$connection){
    logIt($LOG, "no db connection, bailing");
    die();   
}
// Get arguments from the command line, this is run as CLI script
if ($argc < 2) {
    logIt($LOG, "no args provided to transcode tracks script, bailing");
    die();
}

$args = json_decode($argv[1], true); //create arr from json str
if (!$args) {
    logIt($LOG, "Error: Failed to decode JSON arguments, bailing");
    die(); 
}

$tracks         = $args['tracks'];
$uploadedFormat = $args['uploadedFormat'];
$targetFormat   = $args['targetFormat'];
$destParent     = $args['destParent'];
$jobId          = $args['jobId'];
//get global paths from ini file
$aliasPath      = $ini['aliasPath'];
$uploadPath     = $ini['uploadPath'];

#validate
if( ! $uploadedFormat ) {
    logIt($LOG, "no uploaded format supplied");
    die();
}
if( ! $targetFormat ) {
    logIt($LOG, "no target format supplied");
    die();
}
if( ! $destParent ) {
    logIt($LOG, "no destination parent dir supplied");
    die();
}
if( ! $jobId ) {
    logIt($LOG, "no jobId supplied");
    die();
}

//def status file from jobId
$statusFile = "./status_$jobId.json"; // Store job status in a JSON file
logIt($LOG, "created status log file with ID $jobId");

// Transcode, update database, and clean up
$success = transcodeUploadedTracks($tracks, $uploadedFormat, $targetFormat, $destParent);

// Update status based on success or failure
if ($success) {
    file_put_contents($statusFile, 'completed');
    logIt($LOG, "transcode completed. JOB DONE");
} else {
    file_put_contents($statusFile, 'failed');
    logIt($LOG, "transcode failed. JOB FAILED");
}

//def
function transcodeUploadedTracks( $tracks, $uploadedFormat, $targetFormat, $destParent ) {
    //globals in this script context, which is why we generated them above
    global $LOG, $connection, $aliasPath, $uploadPath, $statusFile;

    logIt($LOG, "Starting transcode to $targetFormat...");

    try {
        // Turn off auto-commit for transaction safety
        logIt($LOG, "turning off auto commit");
        mysqli_autocommit($connection, false);

        $numOfTracks = count($tracks);
        foreach ($tracks as $track) {
            //log status
            file_put_contents($statusFile, "started track {$track['trackNum']} of $numOfTracks tracks");
            $oldAlias = $track['filePath']; 
            $src = str_replace($aliasPath, $uploadPath, $oldAlias); 
            $dest = str_replace($uploadedFormat, $targetFormat, $src); 

            // Use ffmpeg to transcode
            #https://ffmpeg.org/ffmpeg.html#Generic-options
            #cld try this too
            # ffmpeg -i $src $dest -hide_banner -loglevel quiet > /dev/null 2>&1
            $command = "ffmpeg -i $src $dest -hide_banner -loglevel quiet ";
            //logIt($LOG, "Executing: $command");
            exec($command);

            if (is_file($dest)) {
                unlink($src);
                $newAlias = str_replace($uploadedFormat, $targetFormat, $oldAlias);

                $sql = "UPDATE `tracks` 
                        SET `aliasPath`='$newAlias' 
                        WHERE  `trackID` = {$track['trackID']}";
                if (!mysqli_query($connection, $sql)) {
                    logIt($LOG, "DB update failed for $dest, cleaning up.");
                    //FIXME make this safe
                    exec("rm $destParent/*.$targetFormat");
                    mysqli_rollback($connection);
                    return false;
                }

                mysqli_autocommit($connection, true);
                logIt($LOG, "SUCCESS!! Transcoded: $dest");
            } else {
                logIt($LOG, "Transcode failed for $dest, cleaning up.");
                exec("rm $destParent/*.$targetFormat");
                return false;
            }
        }

        return true;

    } catch ( Exception $e ) {
        $err = $e->getMessage(); //this should work with logIt($LOG, $err);
        logIt($LOG, $err );
        return false;
    }
}
