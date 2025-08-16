<?php
/*
    ep for camcorder home videos
*/

//set the output type
header( 'Content-Type: application/json' );

include $_SERVER['DOCUMENT_ROOT'] . "/header.php"; 
include $webUIRoot. $libPath . "epFunctions.php";
include $webUIRoot. $libPath . "logFunctions.php";
include "./lib/homemoviesLib.php"; // id3 mainly

checkSignIn(); // exits/bails if no session set, no output

//make sure there is a command
checkForCommand(); //rtns json err and bails if no command

//default output
$json = "{ \"errors\": \"none\"}";

//try to connect to db
$db = "videos";
$stmt = null;
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

//new file in app root
$LOG = "./logs/homevideos.log";

//err reporting
error_reporting(E_ALL);         // Report all types of errors
ini_set('display_errors', 1);   //  errors in output
ini_set('log_errors', 1);       // Log errors
ini_set('error_log', $LOG);     // Send errors to your defined log file

$thumbsize = $ini['thumbSize']; 

switch( $_REQUEST['command'] ):

	case "get-dir-contents":
	    // directoryToScan could be empty str
	    $directoryToScan = $_REQUEST['directoryToScan'] ?? '';

	    // rm trailing / from user dir, it causes so many problems
	    $userDir = substr($_SESSION['serverUserHomeDir'], 0, -1); // no trailing /

	    // recreate req path
	    $path = $uploadPath . $userDir . $directoryToScan . DIRECTORY_SEPARATOR;

	    // validate dir
	    if (is_dir($path)) {
	        $items = array_filter(glob($path . '*'), function($item) {
	            return basename($item) !== "recoverycipher";
	        });

	        $list = [];
	        $count = count($items);
	        for ($i = 0; $i < $count; $i++) {
	            $item = $items[$i]; // video filepath
	            $isDir = is_dir($item);

	            $videoData = [];
	            $videoData['filepath'] = $isDir ? $item . DIRECTORY_SEPARATOR : $item; // add dir sep for dirs
	            $videoData['isDir']    = $isDir;

	            // Basic filesystem times (may be null/false on some FS or with noatime)
	            $videoData['ctime'] = @filectime($item) ?: null; // inode/metadata change time
	            $videoData['mtime'] = @filemtime($item) ?: null; // last modified time
	            $videoData['atime'] = @fileatime($item) ?: null; // last access time

	            // Only analyze actual video files
	            // if (!$isDir && isLikelyVideo($item)) {
	            //     $videoData['videoCreationTime'] = getVideoCreationTime($item);
	            // } else {
	            //     $videoData['videoCreationTime'] = null;
	            // }

	            $list[] = $videoData;
	        }
	        //reorder them dir first
	        usort($list, function($a, $b) {
			    // dirs first
			    if ($a['isDir'] === $b['isDir']) return 0;
			    return $a['isDir'] ? -1 : 1;
			});

	        $json = json_encode(["errors" => "none", "data" => $list]);
	    } else {
	        $json = json_encode(["errors" => "failed", "report" => "$path"]);
	    }
	    break;
	case "search":
		$q = "%{$_REQUEST['q']}%"; // query = movie title or part of
		$sql = "SELECT `movieID`,`Title`,`Year`, m.filePath,`url` 
		FROM `movies`  m
		JOIN fs.fs f 
		USING (fsID)
		WHERE `Title` LIKE ?
		AND {$_SESSION['groupsQuery']}
		AND m.isDeleted=0";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'s', $q );
		$execute = mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		if( $result ):
			$json = parseData($result);
	    else:
			$dbErrors = mysqli_error($connection);
			$json = "{ \"errors\": \"cannot search movies\", \"dbErrors\": \"$dbErrors\" }";
		endif;
	    break;
	case "advanced-search":
		if( $_REQUEST['t'] != false ) $tQ   = "`Title` LIKE '%{$_REQUEST['t']}%' OR ( MATCH(`Title`) AGAINST ('{$_REQUEST['t']}') )"; 
		if( $_REQUEST['i'] ) $iQ   = "`genre` LIKE '%{$_REQUEST['i']}%'";
		if( $tQ && $iQ )    $tQ = $tQ . ' AND ';
		if( ( $idQ || $tQ || $iQ ) && $_SESSION['groupsQuery'] ) $groups = ' AND ' . $_SESSION['groupsQuery'];
		$sql = "SELECT `Title`,`released` FROM `movies` 
		WHERE $tQ $iQ $groups {$_SESSION['specialConditions']} {$_SESSION['limit']}";
		$result = mysqli_query($connection, $sql);
		$numOfRows = mysqli_affected_rows($connection);
		switch( $numOfRows ):
			case -1:
				$errors = "could not fetch movies";
				$json = "{ \"errors\": \"$errors\"}";
				break 2;
			case 0:
				$errors = "no movies match";
				$json = "{ \"errors\": \"$errors\"}";
				break 2;
			default:
				if( $query ):
					$res=[];
					while( $row = mysqli_fetch_assoc( $query ) ):
						$res[] = $row;
					endwhile;
					$data = json_encode( $res );
					mysqli_free_result( $query );
					$errors = "none";
					$json = "{\"errors\":\"$errors\",\"data\":$data}";
				else:
					$errors = "could not fetch";
					$json = "{ \"errors\": \"$errors\"}";
				endif;		
		endswitch;	
		break;
	case "upload":
		$uploadErr = checkUploadFileForErrors( $_FILES["movie_file"]["errors"] ); //in hsfunctions
		//bail out if there is an upload error
		if( $uploadErr ):
			$errors = "Film upload has failed. $uploadErr";
			$json = "{ \"errors\": \"$errors\" }";
			break;
		endif;

		//replace whitespaces in file name, it gives ffmpeg problems for thumbs and transcoding !! this may be fixed see sh. daemons file
		$cleanName = str_replace(" ", "_", pathinfo($_FILES["movie_file"]["name"], PATHINFO_BASENAME) );
		//set path
		$realPath = $uploadPath . $moviesDir. $cleanName;

		//check it is a video format
		$extension = strtolower( pathinfo( $_FILES["movie_file"]["name"], PATHINFO_EXTENSION ) );
		$allowedVideoFormats = array("mp4","m4v","webm","mpeg","mpg","vob","mpeg-4"); //TODO NEEDS TO BE SOMEWHERE CENTRAL there are some in hsFunctions
		$notAllowedVideoFormats = array("avi","evo","qt","mov","m4a","m4b","m4p"); //TODO THESE ARE ALLOWED, IF THEY CAN BE TRANSCODED
		if(!in_array($extension, $allowedVideoFormats)):
			//error
			$errors = "{$_FILES["movie_file"]["name"]} is a $extension format, it cannot be read";
			$json = "{ \"errors\": \"$errors\" }";
			break;
		endif;

		//check for duplicate
		if(is_file($realPath)):
			$errors = "The movie $baseName is already uploaded."; 
			$json = "{ \"errors\": \"$errors\" }";
			break;
		endif;

		//move from tmp to fs 
		if (!move_uploaded_file($_FILES["movie_file"]["tmp_name"], $realPath)):
			$json = "{ \"errors\": \"Could not upload the movie, move_uploaded_file() failed\"}";
			break;
		else:
			//set the hyperlink path
			$aliasPath = str_replace( $uploadPath, $aliasPath, $realPath );
		endif;
		//turn off autocommit
		mysqli_autocommit( $connection, false );

		//INSERT the basic movie  data
		$sql = "INSERT INTO videos.movies ( filePath, serveruserID, groupID ) VALUES (?,?,?)"; //FIXME  fs.fs not movies
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'sii', $aliasPath, $serveruserID, $groupID );
		//run the query
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			//delete the file we uploaded and created, we haven't got a db entry for it 
			unlink( $realPath );
			$dbErrors = mysqli_error($connection);
			$json = "{ \"errors\": \"$errors\", \"dbErrors\": \"$dbEsrrors\" }";
			break;
		endif;

		//all ok, get insert id
		$movieID = mysqli_insert_id( $connection ); //FIXME s/be fsID
		//free memory 
		mysqli_stmt_close( $stmt );	

		//user may have captured imdb meta data for the movie
		if( isset( $_REQUEST['Released'] ) ):
			//fetch poster
			$data = file_get_contents( $_REQUEST['Poster'] );
			//write to real path
			$write = file_put_contents( $posterRealPath, $data );
			if ( !$write ):
				//fetch failed, used default
				$posterAliasPath = $videoDefaultPath;
			else:
				$posterAliasPath = str_replace( $webUIPath, $aliasPath, $posterRealPath );
			endif;
			//create thumb
			if (is_file( $posterRealPath )):
				//resize for thumb
				$thumbRealPath = $webUIRoot . $appsDir . $moviesDir . "posters/". $cleanName .".jpg";
				exec( "ffmpeg  -i $posterRealPath -vf scale=$thumbsize:-2  $thumbRealPath" ); // thumbsize is global
				$thumbAliasPath = str_replace($webUIRoot, $aliasPath, $thumbRealPath );
			else:
				$thumbAliasPath = $videoDefaultPath;  //FIXME this is full size, need a thumb size
			endif;

			//we have extra data to process
			$sql = "UPDATE videos.movies SET `imdbID`=?,`imdbRating`=?,`imdbVotes`=?,`Genre`=?,
			`Title`=?,`Released`=?,`Year`=?,`Rated`=?,`Runtime`=?,`Director`=?,`Writer`=?,`Actors`=?,
			`Plot`=?,`Awards`=?,`Country`=?,`Language`=?,`Ratings`=?,`Production`=?,`Website`=?,`thumbPath`=?";
			//prepare the db transaction
			$stmt = mysqli_prepare($connection, $sql);
			mysqli_stmt_bind_param($stmt,'ssssssssssssssssssss', $_REQUEST['imdbID'],$_REQUEST['imdbRating'],
			$_REQUEST['imdbVotes'], $_REQUEST['Genre'],$_REQUEST['Title'],
			$_REQUEST['Released'],$_REQUEST['Year'],$_REQUEST['Rated'],$_REQUEST['Runtime'],$_REQUEST['Director'],
			$_REQUEST['Writer'],$_REQUEST['Actors'],$_REQUEST['Plot'],$_REQUEST['Awards'],$_REQUEST['Country'],
			$_REQUEST['Language'],$_REQUEST['Ratings'],$_REQUEST['Production'],$_REQUEST['Website'], $posterAliasPath );
		else:
			//update for defalt poster  FIXME add a thumb too
			$posterAliasPath = $videoDefaultPath;
			$sql = "UPDATE videos.movies SET `Poster`=?,`thumbPaths`=?";
			//prepare the db transaction
			$stmt = mysqli_prepare($connection, $sql);
			mysqli_stmt_bind_param($stmt,'ss', $posterAliasPath, $posterAliasPath ); //FIXME need a dedicated thumb image
		endif;
		//run the query
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$json = "{ \"errors\":\"could not add poster and thumb, movie was uploaded ok\" }";
		endif;
		//commit all the above
		mysqli_commit( $connection );
		break;
	case "export":
		$json = "{ \"errors\": \"you want to export your movie\"}";
		break;
	case "email-link":
		//3args = 1 movie public filePath 2 dest email 3 src email 4 message 
		//FIXME at present it is possible to access https://publichost/hdd/movies/moviename.mp4 
		//this is prob no ok, need a page to process a token, and return a webpage with 
		$json = "{ \"errors\": \"you want to email a link to your movie, that is nice\"}";
		break;
	case "update":
		$id 	= $_REQUEST['movieID'];
		//nb do NOT remove empty REQUEST elements, the user may be deleting an existing entry
		$edit='';
		foreach($_REQUEST as $key => $value)  {
			if( $key == 'movieID' ) continue;
			if( $key == 'command' ) continue;
			$edit .= "`$key`='$value',";
		}
		$edit = substr($edit, 0, -1);
		$sql = "UPDATE `movies` SET $edit WHERE `movieID`=$id ";
		$query = mysqli_query( $connection, $sql );
		if( !$query ):
			$errors = "I could not update movie";
			$dbErrors = mysqli_error( $connection );
			$json ="{\"errors\":\"$errors\",\"dbErrors\":\"$dbErrors\"}";
		endif;
		break;
	case "bin":
		$sql = "UPDATE videos.movies SET `isDeleted`=1 WHERE `movieID`=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'i', $_REQUEST['movieID'] );
		$execute = mysqli_stmt_execute($stmt);
		if( !$execute ):
			$errors = "I could not put the movie in the dustbin";
			$dbErrors = mysqli_error( $connection );
			$json ="{\"errors\":\"$errors\",\"dbErrors\":\"$dbErrors\"}";
		endif;
		break;
	case "delete":
		//Setting auto commit to false
   		mysqli_autocommit( $connection, false );
		$aliasMoviePath = $_REQUEST['filePath'];
		//get the real filepath
		$realPath = str_replace( $aliasPath, $uploadPath, $filePath );
		//FIXME this will become DELETE FROM fs.fs , which will cascade to videos.movies
		$sql = "DELETE FROM videos.movies WHERE filePath=?";
		$stmt = mysqli_prepare($connection, $sql);
		mysqli_stmt_bind_param($stmt,'s', $aliasMoviePath);
		$execute = mysqli_stmt_execute($stmt);
		if( $execute ):
			//try to delete file
			$unlink = unlink( $realPath );
			if( $unlink ):
				mysqli_commit( $connection );
			else:
				$json = "{\"errors\":\"can't delete movie using $realPath\"}";
				mysqli_rollback($connection);
			endif;
		else:
			$dbErrors = mysqli_error( $connection );
			$json ="{ \"errors\":\"Could not delete movie file, aborting\", \"dberrors\":\"$dbErrors\" }";
		endif;
		break;	
	case "capture-thumb":
		//extract data from data str //png
		list( $type, $dataStr ) = explode(';', $_REQUEST['imageData'] );
		list( $base, $data )    = explode(',', $dataStr );
		$imageBin = base64_decode( $data );
		//create filename
		$movieID = $_REQUEST['movieID'];
		$extn = substr( $type, strlen($type)-3, strlen($type) );
		$filename = "thumb_$movieID.$extn";
		//get real filepath
		$path = $webUIRoot . $appsDir . $moviesDir . "thumbs/" . $filename .".". $extn;
		//write to file
		$write = file_put_contents( $path, $imageBin );
		if( $write === false ):
			$json = "{
				\"errors\":\"I could not write the image to the server\",
				\"path\":\"$path\",
				\"type\":\"$type\",
				\"err\":\"$write\",
				\"data\":\"$data\"
			}";
		else:
			//update the db
			$sql = "UPDATE `movies` 
			SET `thumbPath` = 'thumbs/$filename' 
			WHERE `movieID`=$movieID ";
			mysqli_query( $connection, $sql );
		endif;
		break;
	default:
		$errors = "please stop Dave, I'm frightened";
		$json = "{ \"errors\": \"$errors\"}";

endswitch;

if( $stmt ) mysqli_stmt_close($stmt);	

mysqli_close( $connection );

echo $json;

