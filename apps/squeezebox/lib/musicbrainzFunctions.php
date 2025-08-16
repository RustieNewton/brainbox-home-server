<?php
/*
		getAlbumData() returns
		$albumData = array {
		  ["mbDiscID"]=>   "fsc.d4TxmWvIfypYeqjIr3FJjMQ-",
		  ["mbReleaseGrpID"]=>  "935dde7e-8390-39fa-8e0d-1350db96bc3f",
		  ["mbReleaseID"]=>   "81be95a2-80c7-3698-a9b1-90f5143b745e",
		  ["mbArtistID"]=>   "614e3804-7d34-41ba-857f-811bad7c2b7a",

		  ["barcode"]=>   "093624777229",
		  ["amazonCode"]=>   "B00004Y6NU",

		  ["artist"]=>   "Dire Straits",
		  ["album"]=>   "Love Over Gold",
		  ["genre"]=>   "rock (7) pop rock (4) ",
		  ["albumDuration"]=>   "41 min: 7 sec",
		  ["numOfTracks"]=>  5,
		  ["releaseDate"]=>   "2000-09-19",
		  ["firstRelease"]=>   "1982-09-20",

		  ["frontCoverPath"]=>   "http://coverartarchive.org/release/81be95a2-80c7-3698-a9b1-90f5143b745e/19989970571.jpg",
		  ["backCoverPath"]=>   "http://coverartarchive.org/release/81be95a2-80c7-3698-a9b1-90f5143b745e/19989973094.jpg"
		}


		getTrackData() returns
		$trackData = array {
					 [0]=>
					 array {
						["trackLength"]=>  "14 min: 16 sec",
						["trackNum"]=>     1,
						["title"]=>        "Telegraph Road",
						["mbTrackID"]=>      "7897e19e-75a1-3d42-865b-c898ca184b79",
						["filePath"]=>     "/hdd/music/Love_Over_Gold/track01.opus"
						[trackDate] =>  "1995-06-23" 
						[composer]=> "Mark Knophler" 
						[writer]=> TODO 
						[lyricist]=>  TODO
					 },
					 more tracks
		}
		$trackData[0][trackLength]
		$trackData[0][trackNum]
		$trackData[1] ... etc
*/

//user agent header for MusicBrainz
//OS this needs to be in datakey.io server as a single API
$userAgent = "BrainBox Home Server/0.4.1 (administrator@datakey.io)";

//MUSIC BRAINZ url for releases
$discIdUrl				= "https://musicbrainz.org/ws/2/discid";
$urlRoot 				= "https://musicbrainz.org/ws/2/release";
$workUrlRoot 			= "https://musicbrainz.org/ws/2/work";
$recordingRootUrl 		= "https://musicbrainz.org/ws/2/recording";
$releaseGroupRootUrl	= "https://musicbrainz.org/ws/2/release-group";

$artUrlRoot 			= "https://coverartarchive.org/release";

#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
# get data from musicbrainz
#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
//generalised function to a url
function fetchMBdata( $url ) {

	global  $userAgent, $LOG;
	if( !is_callable('curl_init')){
		logIt($LOG, "tried to fetch musicbrainz data with cURL but it is not installed");
		return 0;
	}

	//now try with curl
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $url );
	// Disable SSL verification
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	//set user agent
	curl_setopt($ch,CURLOPT_USERAGENT, $userAgent );
	//rtn data as a str, not output
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	//Tell cURL that it should follow any redirects.
	curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
	//Tell cURL that it should only follow 3 redirects at most.
	curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
	
	$headers = [
		"Accept: application/json",
		"User-Agent: $userAgent"
	];
	curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
	
	$res = curl_exec ($ch);
	curl_close ($ch);
	if( $res === false ) {
		$report = "cURL error,bailing out: Error Number: ".curl_errno($ch)." Error String:".curl_error($ch) ;
		logIt($LOG, $report );
		return 0;
	}
	
	return $res;
}
//get recordingID - with MBID track, release, release-group or artist
function getRecordingMBID($trackID = "", $releaseID = "", $releaseGroupID = "", $artistID = "") {
	// Example usage
	//$releaseID = "21a1720c-d8a9-449c-935a-22df1978c6f0";
	//$recordingMBID = getRecordingMBID("", $releaseID, "", "");

    //pass trackID or the other var, whichever we have
    if ($trackID) {
        $url = "https://musicbrainz.org/ws/2/track/{$trackID}?inc=recording&fmt=json";
    } elseif ($releaseID) {
        $url = "https://musicbrainz.org/ws/2/release/{$releaseID}?inc=recordings&fmt=json";
    } elseif ($releaseGroupID) {
        $url = "https://musicbrainz.org/ws/2/release-group/{$releaseGroupID}?inc=releases&fmt=json";
    } elseif ($artistID) {
        $url = "https://musicbrainz.org/ws/2/artist/{$artistID}?inc=recordings&fmt=json";
    } else {
        return 0;
    }

    // $ch = curl_init();
    // curl_setopt($ch, CURLOPT_URL, $url);
    // curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // $response = curl_exec($ch);
    // curl_close($ch);
    $response = fetchMBdata( $url );
    $data = json_decode($response, true);

    if ($trackID && isset($data['recording'])) {
        return $data['recording']['id'];
    } 
    elseif ($releaseID && isset($data['media'][0]['tracks'][0]['recording']['id'])) {
        return $data['media'][0]['tracks'][0]['recording']['id'];
    } 
    elseif ($releaseGroupID && isset($data['releases'][0]['id'])) {
        return $data['releases'][0]['id']; // Fetch recordings from this ID
    } 
    elseif ($artistID && isset($data['recordings'][0]['id'])) {
        return $data['recordings'][0]['id']; // First recording found
    }

    return 0;
}
//get recordingID - a search method
function searchForRecordingMBID($artist, $title) {
	//Example usage
	//$getRecordingMBID = searchForRecordingMBID("Queen", "Bohemian Rhapsody");

    $query = "recording:\"" . urlencode($title) . "\" AND artist:\"" . urlencode($artist) . "\"";
    $url = "https://musicbrainz.org/ws/2/recording/?query=" . $query . "&fmt=json";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);
    
    if (!empty($data['recordings'])) {
        return $data['recordings'][0]['id']; // First recording MBID
    } else {
        return 0;
    }
}
function testMbResponse( $mbData ) {
	#MB does not have a record of this CD
	if( isset( $mbData['error']) && isset($mbData['help']) ):
		return false;
	endif;
	return true;
}

//Rustie function
function getAlbumData( $mbData ) {

	$data =[]; //container to return data
	$data['mbReleaseGroupID']	= $mbData['releases'][0]['release-group']['id'];
	$data['mbReleaseID']   		= $mbData['releases'][0]['id'];
	$data['mbArtistID']			= $mbData['releases'][0]['artist-credit'][0]['artist']['id'];
	$data['barcode']     		= $mbData['releases'][0]['barcode'];
	$data['amazonCode']    		= $mbData['releases'][0]['asin'];
	$data['artist'] 			= $mbData['releases'][0]['artist-credit'][0]['artist']['name'];
	$data['album']				= $mbData['releases'][0]['title'];
	//calc album len
	$data['albumDuration']		= getAlbumLength($mbData['releases'][0]['media'][0]['tracks']);
	$data['numOfTracks']    	= $mbData['releases'][0]['media'][0]['track-count'];
	$data['releaseDate']   		= $mbData['releases'][0]['date'];
	$data['firstRelease']		= $mbData['releases'][0]['release-group']['first-release-date'];
	//parse art urls
	$artUrls 					= getArtUrls($data['mbReleaseID']); //rtn arr
	$data['frontCoverPath']		= $artUrls['frontCoverPath'];
	$data['backCoverPath']		= $artUrls['backCoverPath'];

	return $data;
}
function getAlbumDataFromReleaseID( $mbData ) {

	//mbData from release id returns only 1 release
	//the function prior getAlbumData has many releases in ['releases'] arr, so we used the first $mbData['releases'][0] ...
	//this is the diff between this function extraction and getAlbumData()
	$data =[]; //container to return data
	$data['mbReleaseGroupID']	= $mbData['release-group']['id'];
	$data['mbReleaseID']   		= $mbData['id'];
	$data['mbArtistID']			= $mbData['artist-credit'][0]['artist']['id'];
	$data['barcode']     		= $mbData['barcode'];
	$data['amazonCode']    		= $mbData['asin'];
	$data['artist'] 			= $mbData['artist-credit'][0]['artist']['name'];
	$data['album']				= $mbData['title'];
	//calc album len
	$data['albumDuration']		= getAlbumLength($mbData['media'][0]['tracks']);
	$data['numOfTracks']    	= $mbData['media'][0]['track-count'];
	$data['releaseDate']   		= $mbData['date'];
	$data['firstRelease']		= $mbData['release-group']['first-release-date'];
	//parse art urls
	$artUrls 					= getArtUrls($mbData['id']); //rtn arr
	$data['frontCoverPath']		= $artUrls['frontCoverPath'];
	$data['backCoverPath']		= $artUrls['backCoverPath'];

	return $data;
}
#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
# art work
#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~ 
function getArtUrls( $mbReleaseID ) {

	global $artUrlRoot, $LOG;

	$artUrls = [];
	$artUrls['frontCoverPath'] = null;
	$artUrls['backCoverPath'] = null;

	//fetch album front cover art
	//nb do not specify json as with musicbrainz, this is a diff server
	//eg Love Over Gold https://coverartarchive.org/release/93ea6e98-a1b7-380b-95ef-8fd18f4cde1a
	/*
		images 
		release
			images is an arr
				front [bool]
				back  [bool]
				image  [url]
	*/
	$url = "$artUrlRoot/$mbReleaseID"; //rtns json str
	//eg https://ia902807.us.archive.org/29/items/mbid-92a59c21-b51e-4d0b-bca7-e882f990ce97/index.json
	logIt($LOG, "art url is reported to be => $url");

	//new code, I added err handling with file get contents, which kept
	// returning http503 err, re redirects, so now trying cURL
	$ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // Follow redirects (307, 301, 302)
    curl_setopt($ch, CURLOPT_MAXREDIRS, 5); // Limit to 5 redirects to prevent loops
    curl_setopt($ch, CURLOPT_TIMEOUT, 10); // Set timeout to 10 seconds
    curl_setopt($ch, CURLOPT_FAILONERROR, false); // Don't fail on HTTP errors
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Accept: application/json"]); // Set JSON header

    $json = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE); // Get HTTP status code
    $curlError = curl_error($ch); // Get cURL error if any
    curl_close($ch);

    // Check for cURL errors
    if ($json === false) {
        logIt($LOG, "cURL error fetching art URLs: $curlError");
        return $artUrls;
    }

    // Handle HTTP errors
    if ($httpCode !== 200) {
        logIt($LOG, "Error fetching art URLs: HTTP $httpCode");
        return $artUrls;
    }

	//see data structure here https://musicbrainz.org/doc/Cover_Art_Archive/API
	$artDataArray = json_decode( $json, true );
	if($artDataArray):
		foreach( $artDataArray['images'] as $image ):	
			if($image['front'] == 'true' ):
				$artUrls['frontCoverPath'] = $image['image']; // full size cover art url
			endif;

			if($image['back'] == 'true' ):
				$artUrls['backCoverPath'] = $image['image'];
			endif;

		endforeach;
	endif;
	return $artUrls;
}
//get art urls from mb data PROB DEFUNCT
function parseArt( $artJSON ) {
	/*
		obj.images[n].approved ///true false
		obj.images[n].back //false or true
		obj.images[n].front //false or true
		obj.images[n].thumbnails.{250/500/1200/small/large} //we may not have all of these
	*/
	$destArtArr = [];
	$artData = json_decode( $artJSON, true );

	for( $i=0; $i<count($artData['images']); $i++ ):
		//FIXME we can either capture a large image and use ffmpeg to reduce, prob best, or save twice
		//skip the unapproved
		if( $artData['images'][$i]['approved'] != "true" ) continue;

		if( $artData['images'][$i]['front'] == 'true' ):
			//capture front image
			//FIXME decide what size to capture
			$destArtArr['frontCoverUrl'] = $artData['images'][$i]['thumbnails']['large'];
			continue;
		elseif($artData['images'][$i]['back'] == 'true'):
			//capture back image
			$destArtArr['backCoverUrl'] = $artData['images'][$i]['thumbnails']['large'];
			continue;
		endif;
	endfor;
	//if we found somthing, rtn it
	if( count($destArtArr) > 0 ) return $destArtArr;
	//found nothing
	return false;
}
//fetch and save art
function fetchArt($url, $filename ) {

	//fetch img from a url, resize and save to fs in correct path, cleanup
	// returns true or false

	global $destParent, $LOG;

	$tempFilename = "temp.jpg";
	$coverFilename = $filename;

	if ( empty( $url ) ):
		//use default, we set them above
		$logReport = "No album art url found with Musicbrainz, using defaults";
		logIt( $LOG, $logReport );
		return false;
	else:

		//fetch remote image data
		$data = file_get_contents( $url );

		//create temp realpath for image
		$tempPath = $destParent . DIRECTORY_SEPARATOR . $tempFilename;

		//write to fs
		$jj = file_put_contents( $tempPath, $data );
		if( $jj == false ):
			//write to log
			$logReport = "found a remote cover image, but could not fetch it, or write to fs, using default instead";
			logIt( $LOG, $logReport );
			return false;
		else:
			#we have full size cover on fs, resize it
				
			#no need for sudo, dir perm= 777, owner:grp = apache www-data , must have new dest name,scaling means 760w, h to fit, div by 2 ie not odd
			# ie /srv/music/albumName/front-cover.jpg
			$realPath = $destParent . DIRECTORY_SEPARATOR . $coverFilename;

			#resize
			logIt( $LOG, "resizing cover art with ffmpeg");
			exec("/usr/bin/ffmpeg -i $tempPath -vf scale=760:-2 $realPath");

			#check the resize/rename worked
			if( !is_file($realPath) ):
				#failed...
				#rename temp to final name
				exec("mv $tempPath $realPath");
				$logReport = "Tried to resize the fetched image, but cannot, using the original large file";
				logIt( $LOG, $logReport );
				return false;
			else:
				#resize ok
				#rm temp
				cleanUpFS( $tempPath );
				return true;
			endif;
		endif;
	endif;
}
function createThumb($realpath, $filename) {

	global $LOG, $destParent;

	#create a thumb image path
	$thumbRealPath = $destParent . DIRECTORY_SEPARATOR . $filename;

	#resize cover to thumb
	logIt( $LOG, "making a thumb from front cover with ffmpeg");
	# if dest is writable by www-data we don't need sudo to run ffmpeg
	exec( "/usr/bin/ffmpeg -i $realpath -vf scale=100:-1 $thumbRealPath" );

	#check the resize/rename worked
	if( is_file($thumbRealPath) ):
		$logReport = "thumb created at $thumbRealPath";
		logIt( $LOG, $logReport );		
		return true;
	else:
		$logReport = "Can't create a thumb image from the fetched image, using default instead";
		logIt( $LOG, $logReport );
		return false;
	endif;
}
function cleanUpFS( $path ){
	global $LOG;
	if( is_file($path) ):
		exec("rm $path");
		$logReport = "file at $path cleaned up";
		logIt( $LOG, $logReport );
		return true;
	endif;
	$logReport = "file at $path does not exist, cannot clean up";
	logIt( $LOG, $logReport );
	return false;
}
function updateArtDb( $frontAliasPath, $backAliasPath, $thumbAliasPath, $albumID ){
	global $connection, $LOG;

	//update db for front cover and thumb
	$sql = "UPDATE albums 
	SET frontCoverPath=?,backCoverPath=?,thumbPath=? 
	WHERE albumID=?";
	$stmt = mysqli_prepare( $connection, $sql );
	if( ! $stmt ) {
		$logReport = "Can't prepare statement to update art real paths";
		logIt( $LOG, $logReport );			
		return false;
	}
	mysqli_stmt_bind_param( $stmt, "sssi", $frontAliasPath, $backAliasPath, $thumbAliasPath, $albumID ); 
	$execute = mysqli_stmt_execute( $stmt );
	
	mysqli_stmt_close($stmt); //close stmt

	if( !$execute ):
		//use default
		$logReport = "Can't execute statement to update db for album art";
		logIt( $LOG, $logReport );
		return false;	
	endif;
	return true;
}
#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
# lyrics updated 18 feb 2025
#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
function generateLyricsUrl( $artist, $songTitle ) {

	//constants for lyricsmode.com
    $urlRoot = "https://www.lyricsmode.com/lyrics";
    $urlEnd = ".html";

    ##############################
    # artist name 
    ##############################
    // Convert to lowercase
    $artistLC = strtolower($artist);
    //rm "the" if at str start - ie "the beatles" => "beatles"
    $artistLC = preg_replace('/^the\s/', "", $artistLC );
     //replace & with the word
    $artistLC = str_replace( "&", "and", $artistLC ); //added 25 feb
    #rm periods from an artist name
    $artistLC = str_replace(".","", $artistLC);
    // replace accented and non regular alphabetic char such as ë
    $artistLC = transliterator_transliterate('Any-Latin; Latin-ASCII', $artistLC );

    // Replace spaces with underscores
    $urlArtist = str_replace(" ", "_", $artistLC);

    // Get the first letter of the clean artist's name
    $firstLetter = $artistLC[0];

    ############################
    # song title
    ############################
    // Convert to lowercase
    $songTitleLC = strtolower($songTitle);
    // replace accented and non regular alphabetic char such as ë
    $songTitleLC = transliterator_transliterate('Any-Latin; Latin-ASCII', $songTitleLC );

    /*
		it is possible that taking out anything in brackets in a title will work
		ie Peter Gabriel  We do what we're told (Milligrams 37)
    */
	$pattern = '/\s*\(.*?\)/'; //matches leading spaces and lazy match between parenthesis
	$songTitleLC = preg_replace( $pattern, "", $songTitleLC);

    //updated 18 feb
    //clean the song from special char, but not / or . or & or @
    $findThis =["!", "?", "\"", "'", ",", "-", ":",";","#","*","”", "“", "’", "."]; 
    $songTitleLC = str_replace( $findThis, "", $songTitleLC);

    /*
	    periods are a problem, they are inconsistently handled so we much make a choice
	    in one instance (in a title) they replace . with _, in another instance (artist name) they just remove them
	    so we could try following those instances
	    I conclude that the springsteen example
	    born in the U.S.A = https://www.lyricsmode.com/lyrics/b/bruce_springsteen/born_in_the_u_s_a.html
	    is an OUTLIER and the more common treatment is just remove
	      # david bowie D.J. = https://www.lyricsmode.com/lyrics/d/david_bowie/dj.html  rm periods
		  # Pearl Jam – W.M.A. = https://www.lyricsmode.com/lyrics/p/pearl_jam/wma.html 

	    so I'll do that for both artist and song title
	
	*/
    //replace & with the word
    $songTitleLC = str_replace( "&", "and", $songTitleLC ); //added 19 feb
    //replace @ symbol with the word
    $songTitleLC = str_replace( "@", "at", $songTitleLC ); //ditto
    //replace @ symbol with the word
    $songTitleLC = str_replace( "+", "plus", $songTitleLC ); //ditto - this is untested, not seen yet

    # ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
    # handle titles with multiple song titles (medlys)
    #~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
    /*
    	eg Something in the Way / Endless, Nameless  - Nirvana
	    //split the title using / as a guide 
	    //in this case we will only take the first song, because handling multiple song lyrics
	    // for 1 track is too complicated, there are few of this kind and we can mop up manually when needed
    */
    $split = explode("/", $songTitleLC );
    $songTitleLC = $split[0]; // take the first title
    //clean the end of the string ie "Song title A / Song title B"
    $songTitleLC = trim( $songTitleLC );

    // Replace spaces with underscores
    $urlSongTitle = str_replace(" ", "_", $songTitleLC);

    // Construct the final URL
    $lyricUrl = "{$urlRoot}/{$firstLetter}/{$urlArtist}/{$urlSongTitle}{$urlEnd}";

    return $lyricUrl;
}
function getHtml($lyricUrl) {
	// Initialize cURL session
    $ch = curl_init();
    
    // Set cURL options
    curl_setopt($ch, CURLOPT_URL, $lyricUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    // Execute cURL request and get HTML content
    $html = curl_exec($ch);
    
    // Check for errors
    if (curl_errno($ch)) {
        curl_close($ch);
        return false;
        //return "Error: " . curl_error($ch);
    }
    
    // Close cURL session
    curl_close($ch);
    return $html;
}
function getRawText($html) {
	//takes HTML and extracts raw lyric text

	// Load HTML into DOMDocument
    libxml_use_internal_errors(true); // Prevents errors from malformed HTML
    $dom = new DOMDocument();
    $dom->loadHTML($html);
    libxml_clear_errors();

    // Use DOMXPath to extract the lyrics
    $xpath = new DOMXPath($dom);
    $lyricsNode = $xpath->query('//*[@id="lyrics_text"]')->item(0);
    
    if (!$lyricsNode) {
    	//return error
    	return false;
    }
    $rawText = $lyricsNode->textContent;

    return $rawText;
}
function getCleanText( $rawText ) {
    // Clean up text for lyricsmode.com
    $cleanText = str_replace("Explain\n", "", $rawText );
    $cleanText = str_replace("Request\n", "", $cleanText );
    $cleanText = str_replace("×\n", "", $cleanText );
    $cleanText = str_replace("  ", "", $cleanText );
    //clear more than 2 conseq newlines, but not 2 or 1 newline
    //there are sometimes lots of newlines at the end
    $cleanText = str_replace("\n\n\n", "", $cleanText ); 
    //OS clean up the result to avoid mysql injection, unlikely but who knows

    return $cleanText;
}
function insertLyricsToDb( $trackID, $songTitle, $artist, $album, $lyricsText ) {

	global $connection;
	//nb isHTML defaults to 0
	$sql = "INSERT INTO `lyrics` (`trackID`,`songTitle`,`artist`,`album`,`lyricsText`) 
	VALUES ( ?,?,?,?,? )";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, "issss", $trackID, $songTitle, $artist, $album, $lyricsText );
	$execute = mysqli_stmt_execute( $stmt );
	//$execute = mysqli_query( $connection, $sql );
	if( !$execute ):
		$dbError = mysqli_error($connection);
		logIt($LOG, $dbError );
		return 0;
	endif;
	return mysqli_insert_id($connection);
}
function addLyrics( $trackID, $artist, $album, $songTitle ) {
	$url = generateLyricsUrl( $artist, $songTitle );
	$html = getHtml( $url );
	if( is_string($html) === false ) return "no html"; //added 19 feb
	$raw = getRawText( $html );
	if( is_string($raw) === false ) return "no text from DOM =url was $url"; //added 18 feb
	$lyricsText = getCleanText( $raw );
	insertLyricsToDb( $trackID, $songTitle, $artist, $album, $lyricsText );
	return "lyrics found and inserted ok";
}
#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
#  meta data
#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
//unused?
function getMbWriters( $trackTitle ) {
	//container for results
	$writers 				= [];
	$writers['writer'] 		= '';
	$writers['composer'] 	= '';
	$writers['lyricist'] 	= '';

	//search for work data (ie composer, lyricist)
	//exec( "bash getMbWorkData.sh $trackTitle", $result );
	$url = "$workUrlRoot/?query=$songtitle&fmt=json";
	$jsonData = fetchMBdata( $url );

	$arr = json_decode( $jsonData, true ); //str to arr

	$works = $arr['works']; //a sub arr called works is what we want to iterate
	
	# mb returns all tracks matching any part of the query ie with telegraph anywhere in the song title, road anywhere in the title etc
	# so you tend to get a lot a results... we will have to loop all of them
	# the matches are scored 0-100, highest score most likely, highest score first
	# loop the works and wait for a match

	foreach( $works as $work ):

		//skip if no match, a score of 100 is also a perfect match! $work['score']==100
		if( $work['title'] != $trackTitle ) continue;

		//each work has an array of relations, loop that too
		foreach( $work['relations'] as $workData ):
			//writer
            if($workData['type'] == 'writer' ):
           	    $writers['writer'] .= " ".$workData['artist']['name'];
            	continue;
            endif;
            //composer
			if($workData['type'] == 'composer'):
				$writers['composer'] .= " ".$workData['artist']['name'];
				continue;
			endif;
			//lyricist
			if($workData['type'] == 'lyricist'):
				$writers['lyricist'] .= " ".$workData['artist']['name'];
				break;
			endif;

		endforeach;

		//tidy up if we have assembled a string of names
	    trim($writers['writer']);
	    trim($writers['composer']);
		trim($writers['lyricist']);
		//return the arr
		return $writers;

	endforeach;

	return false;
}
//rustie function
function formatTrackData( $tracks, $parentHyperlink, $audioFormat ) {

	//container for data
	$data = [];

	$n=1; //track num in filename
	foreach( $tracks as $key => $track ):
		//reset container for track data
		$newTrack = [];
		$newTrack['mbTrackID'] 	= $track['id'];
		$newTrack['mbRecordingID'] = $track['recording']['id'];

		$newTrack['title'] 		= $track['title'];
		$newTrack['trackNum'] 	= $track['number'];

		//reformat track length from milliseconds
		$newTrack['trackLength']= millisecsToString($track['length']);

		//extract a track date
		$newTrack['trackDate'] 	= $track['recording']['first-release-date'];
		#some tracks only have a year, convert to 1 jan yyyy
		if(strlen($newTrack['trackDate']) == 4 ) $newTrack['trackDate'] = $newTrack['trackDate'] . "-01-01";
		#bizarrely some have yyyy-mm
		if(strlen($newTrack['trackDate']) == 7 ) $newTrack['trackDate'] = $newTrack['trackDate'] . "-01";

		//add leading zero to track file name where nec
		$i = ( $n < 10 ) ? "0".$n : $n; 
		# create alias path => "/hdd/music/cleanAlbumTitle/song[nn].[format]"		
		$newTrack['filePath'] 	= "$parentHyperlink/track$i.$audioFormat"; 

		//push the track data to container
		$data[] = $newTrack;	

		$n++; //track counter

	endforeach;

	return $data;
}
//unused?
function getMbMetaData( $mbRecordingID ){
	$data = [];

	//def url
	$recordingUrl = "$recordingRootUrl/$mbRecordingID?inc=artist-credits+work-rels+url-rels+artist-rels+place-rels&fmt=json";
	$response = fetchMBdata( $url );			
	$recordingData = json_decode( $response, true ); //arr

	// Step 2: Extract Information
	$comment = "";
	$performers = [];
	$songwriters = [];
	$producers = [];
	$engineers = [];
	$studios = [];
	$urls = [];

	// Extract Comments
	if (!empty($recordingData['disambiguation'])) {
	    $comment = $recordingData['disambiguation'];
	}
	//performers
	$performers = getPerformers($recordingData);

	// Extract Songwriters & Lyricists
	##this is so deeply nested it is better to leave it here
	# rather than pass to a function
	if (!empty($recordingData['relations'])) {

			    foreach ($recordingData['relations'] as $relation) {
			        $type = $relation['type'];
			        $artistName = $relation['artist']['name'] ?? null;
			        $placeName = $relation['place']['name'] ?? null;
			        $url = $relation['url']['resource'] ?? null;

			        // Songwriters
			        if ($type === "composer" || $type === "lyricist") {
			            $songwriters[] = $artistName;
			        }

			        // Producers
			        if ($type === "producer") {
			            $producers[] = $artistName;
			        }

			        // Engineers (Recording, Mixing, Mastering)
			        if (strpos($type, "engineer") !== false) {
			            $engineers[] = "$type: $artistName";
			        }

			        // Studios
			        if ($type === "recorded at" || $type === "mixed at" || $type === "mastered at") {
			            $studios[] = "$type: $placeName";
			        }

			        // URLs (Official, Wikipedia, Discogs, etc.)
			        if ($type === "wikidata" || $type === "discogs" || $type === "official homepage") {
			            $urls[] = "$type: $url";
			        }
			    }
	}

	return $data; // an arr
}
#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
# PARSING RETURNED ARRAYS
#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
//parse mb data
function getData( $arr ) {
	$destArr = [];

	//in the order they appear in the tb
	$destArr['genre'] = NULL;
	$destArr['primaryGenre'] = NULL;
	$destArr['artist'] = $arr['artist-credit'][0]['artist']['name'];
	$destArr['album'] = $arr['title'];
	$destArr['releaseDate'] = $arr['date'];
	$destArr['firstRelease'] = NULL; //DO I CARE?
	$destArr['country'] = $arr['country'];
	$destArr['albumDuration'] = NULL; //fill in after we get track data
	$destArr['numOfTracks'] = $arr['track-count']; //we hv this already
	$destArr['label'] = $arr['label-info'][0]['label']['name'];
	$destArr['label-id'] = $arr['label-info'][0]['label']['id'];
	$destArr['barcode'] = $arr['barcode'];
	$destArr['amazonCode'] = $arr['asin'];
	$destArr['mbDiscID'] = NULL; 
	$destArr['mbReleaseGroupID'] = $arr['release-group']['id']; //may fail
	$destArr['mbReleaseID'] = $arr['id'];
	$destArr['mbArtistID'] = $arr['artist-credit'][0]['artist']['id'];
	$destArr['frontCoverPath'] = NULL; //get it later
	$destArr['backCoverPath'] = NULL; //get it later
	$destArr['thumbPath'] = NULL; //get it later
	$destArr['parentalAdvisory'] = NULL;
	return $destArr;
}
function getAlbumLength( $tracks ) {

	$t = 0;
	for( $i=0; $i<count( $tracks ); $i++ ):
		$t += $tracks[$i]['length']; //in ms (int)
	endfor;
	$albumLength = millisecsToString( $t );
	
	return $albumLength;
}
//not used?
function selectBestRelease( $releaseJSON, $artist, $title, $numOfTracks, $year, $format, $pass ) {

	//returns an array
	//args 1 the json str from mb, 2 the num of tracks uploaded, 3 the album format (cd or 12 vinyl) 4 how many times we have called this

	//arg 3 is media format => CD or 12" Vinyl
	$format = ( $format == "CD" ) ? "CD" : "12\" Vinyl"; //client sends "CD" or "vinyl"

	$data = [];
	//conv json to arr
	$dataArr = json_decode( $releaseJSON, true );
	$countryArray = ["GB","UK","US","AU", "FR","NL"];
	$count = count( $dataArr['releases'] );
	if( $count == 0 ):
		logIt( $LOG, "no releases found, bailing out");
		 return false;
	endif;

	if( $pass == 1 ):
		logIt( $LOG, "#################################################");
		logIt( $LOG, "this is pass 1, we apply strict filters");
		logIt( $LOG, "#################################################");
		//we know the number, because it is in the data as $dataArr['count']
		logIt( $LOG, "json converted to arr, number of releases in the array is {$dataArr['count']}");
		logIt( $LOG, "iter the releases, the number of releases in the array measured by count() is $count");
		// iter the releases
		for( $i=0; $i<$count; $i++ ):
			logIt( $LOG, "reading next release");
			printRelease( $dataArr, $i );
			$artistMatch = false;
			$titleMatch = false;
			$statusMatch = false;
			$formatMatch = false;
			$yearMatch = false;
			$perfectScore = false; //score of 100
			$scorePass = false; //relevance score is greater than 80
			$tracksMatch = false; //MB track num = uploaded track num
			$tracksPass = false; //MB track num is more than uploaded track num
			$countryMatch = false;

			//artist name
			$MBartistName = '';
			if( $dataArr['releases'][$i]['artist-credit'][0]['name'] ):
				$MBartistName = $dataArr['releases'][$i]['artist-credit'][0]['name'];
			elseif( $dataArr['releases'][$i]['artist-credit'][0]['artist'][0]['name'] ):
				$MBartistName = $dataArr['releases'][$i]['artist-credit'][0]['artist'][0]['name'];
			else:
				$MBartistName = $dataArr['releases'][$i]['artist-credit'][0]['artist'][0]['sort-name'];
			endif;
			//test for name (nb we converted to l/c before calling this function so treat mb name the same)
			if( strtolower($MBartistName) == $artist ):
				$artistMatch = true;
			endif;

			//album title
			if( strtolower($dataArr['releases'][$i]['title']) == $title ):
				$titleMatch = true;
			endif;

			//status
			if( $dataArr['releases'][$i]['status'] == "Official" ):
				$statusMatch = true;
			endif;

			//track count
			$MBtracksNum = 0;
			if( $dataArr['releases'][$i]['track-count'] ):
				$MBtracksNum = $dataArr['releases'][$i]['track-count'];
			elseif( $dataArr['releases'][$i]['media'][0]['track-count'] ): //there are 2 poss places to find number of tracks
				$MBtracksNum = $dataArr['releases'][$i]['media'][0]['track-count'];
			endif;
			//if we have found a number of tracks and they match our uploads
			if( $MBtracksNum && $dataArr['releases'][$i]['track-count'] == $numOfTracks ):
				$tracksMatch = true;
			endif;
			//if track numbers don't match, try the weaker test
			if( $tracksMatch === false && $dataArr['releases'][$i]['track-count'] >= $numOfTracks ):
				//there are more tracks on music brainz than we uploaded, we may have ripped less than a whole album,
				//who wants yellow octopuses garden anyway?
				$tracksPass = true;
			endif;

			//score / relevance == 100 
			if( $dataArr['releases'][$i]['score'] == 100 ):
				$perfectScore = true;
			elseif( $dataArr['releases'][$i]['score'] > 80 ):
				$scorePass = true;
			endif;

			//format
			if( $dataArr['releases'][$i]['media'][0]['format'] == $format ):
				; //CD or 12" Vinyl
				$formatMatch = true;
			endif;

			//year
			if( strpos( $dataArr['releases'][$i]['release-events'][0]['date'], $year ) !== false ):
				$yearMatch = true;
			endif;

			//country of release test
			if( in_array( $dataArr['releases'][$i]['country'], $countryArray ) ):
				$countryMatch = true;
			endif;

			//conduct our pass 1 tests ignoring these tests for now
			//$yearMatch = false;
			//$perfectScore = false; //score of 100

			if( $titleMatch && $artistMatch && $tracksPass && $statusMatch && $formatMatch && $scorePass && $countryMatch ):
				logIt( $LOG, "found matching album release on pass 1");
				logIt( $LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
				return $dataArr['releases'][$i];
			endif;
			logIt( $LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");

		endfor;

		logIt( $LOG, "finished pass 1, no release passed the tests, trying pass 2");
		//select second pass flag
		$pass = 2;
		//call this function again
		selectBestRelease( $releaseJSON, $artist, $title, $numOfTracks, $year, $format, $pass );
	endif;

	if( $pass == 2 ):
		logIt( $LOG, "#################################################");
		logIt( $LOG, "this is pass 2, we apply looser filters");
		logIt( $LOG, "#################################################");
		// iter the releases
		for( $i=0; $i<$count; $i++ ):
			logIt( $LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
			logIt( $LOG, "reading next release");
			printRelease( $dataArr, $i );
			$artistMatch = false;
			$titleMatch = false;
			$statusMatch = false;
			$scorePass = false; //relevance score is greater than 80
			$tracksPass = false; //MB track num is more than uploaded track num

			//artist name
			$MBartistName = '';
			if( $dataArr['releases'][$i]['artist-credit'][0]['name'] ):
				$MBartistName = $dataArr['releases'][$i]['artist-credit'][0]['name'];
			elseif( $dataArr['releases'][$i]['artist-credit'][0]['artist'][0]['name'] ):
				$MBartistName = $dataArr['releases'][$i]['artist-credit'][0]['artist'][0]['name'];
			else:
				$MBartistName = $dataArr['releases'][$i]['artist-credit'][0]['artist'][0]['sort-name'];
			endif;
			//test for name (nb we converted to l/c before calling this function so treat mb name the same)
			if( strtolower($MBartistName) == $artist ):
				$artistMatch = true;
			endif;

			//album title
			if( strtolower($dataArr['releases'][$i]['title']) == $title ):
				$titleMatch = true;
			endif;

			//status
			if( $dataArr['releases'][$i]['status'] == "Official" ):
				$statusMatch = true;
			endif;

			//track count
			$MBtracksNum = 0;
			if( $dataArr['releases'][$i]['track-count'] ):
				$MBtracksNum = $dataArr['releases'][$i]['track-count'];
			elseif( $dataArr['releases'][$i]['media'][0]['track-count'] ): //there are 2 poss places to find number of tracks
				$MBtracksNum = $dataArr['releases'][$i]['media'][0]['track-count'];
			endif;
			if( $dataArr['releases'][$i]['track-count'] >= $numOfTracks ):
				//there are more tracks on music brainz than we uploaded, we may have ripped less than a whole album,
				//who wants yellow octopuses garden anyway?
				$tracksPass = true;
			endif;

			//score / relevance == 100 
			if( $dataArr['releases'][$i]['score'] > 80 ):
				$scorePass = true;
			endif;

			if( $titleMatch && $artistMatch && $tracksPass && $statusMatch  && $scorePass  ):
				logIt( $LOG, "found matching album release on pass 2");
				return $dataArr['releases'][$i];
			endif;

		endfor;
		logIt( $LOG, "finished pass 2, no release passed the tests, trying pass 3");
		//select second pass flag
		$pass = 3;
		//call this function again
		selectBestRelease( $releaseJSON, $artist, $title, $numOfTracks, $year, $format, $pass );
	endif;

	if( $pass == 3 ):
		logIt( $LOG, "#################################################");
		logIt( $LOG, "this is pass 3, we apply loosest filters");
		logIt( $LOG, "#################################################");
		// iter the releases
		for( $i=0; $i<$count; $i++ ):
			logIt( $LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
			logIt( $LOG, "reading next release");
			printRelease( $dataArr, $i );
			$artistMatch = false;
			$titleMatch = false;
			$tracksPass = false; //MB track num is more than uploaded track num

			//artist name
			$MBartistName = '';
			if( $dataArr['releases'][$i]['artist-credit'][0]['name'] ):
				$MBartistName = $dataArr['releases'][$i]['artist-credit'][0]['name'];
			elseif( $dataArr['releases'][$i]['artist-credit'][0]['artist'][0]['name'] ):
				$MBartistName = $dataArr['releases'][$i]['artist-credit'][0]['artist'][0]['name'];
			else:
				$MBartistName = $dataArr['releases'][$i]['artist-credit'][0]['artist'][0]['sort-name'];
			endif;
			//test for name (nb we converted to l/c before calling this function so treat mb name the same)
			if( strtolower($MBartistName) == $artist ):
				$artistMatch = true;
			endif;

			//album title
			if( strtolower($dataArr['releases'][$i]['title']) == $title ):
				$titleMatch = true;
			endif;

			//track count
			$MBtracksNum = 0;
			//find the num of track in mb data
			if( $dataArr['releases'][$i]['track-count'] ):
				$MBtracksNum = $dataArr['releases'][$i]['track-count'];
			elseif( $dataArr['releases'][$i]['media'][0]['track-count'] ): //there are 2 poss places to find number of tracks
				$MBtracksNum = $dataArr['releases'][$i]['media'][0]['track-count'];
			endif;
			if( $dataArr['releases'][$i]['track-count'] >= $numOfTracks ):
				//there are more tracks on music brainz than we uploaded, we may have ripped less than a whole album,
				//who wants yellow octopuses garden anyway?
				$tracksPass = true;
			endif;

			//conduct our tests
			if( $titleMatch && $artistMatch && $tracksPass ):
				logIt( $LOG, "found matching album release on pass 3");
				return $dataArr['releases'][$i];
			endif;
		endfor;
	endif;

	logIt( $LOG, "finished searching releases on pass $pass, could not find a match");
	return false;
}
//unused?
function printRelease( $dataArr, $i ) {
	logIt( $LOG, "Status: {$dataArr['releases'][$i]['status']}; Year: {$dataArr['releases'][$i]['release-events'][0]['date']}; Format: {$dataArr['releases'][$i]['media'][0]['format']}; Title: {$dataArr['releases'][$i]['title']}; NumTracks: {$dataArr['releases'][$i]['track-count']}: Artist: {$dataArr['releases'][$i]['artist-credit'][0]['name']}: Score: {$dataArr['releases'][$i]['score']}");
}
//unused?
function parseTracks( $tracksJSON ) {
	global $LOG;

	$destTracksArr = [];
	$trackData = json_decode( $tracksJSON, true );
	//init a cum total for album
	$destTracksArr['album-total-seconds'] = 0;
	//test the track numbering
	$isAnalogue = false;
	if( preg_match("/^A1$/", $trackData['media'][0]['tracks'][0]['number'] ) ):
		$isAnalogue = true;
		$n = 1;
	endif;

	for( $i=0; $i<count( $trackData['media'][0]['tracks'] ); $i++ ):

		#track num can be in the form A1-An and B1-Bn
		if( $isAnalogue ):
			$destTracksArr[$i]['trackNum'] = $n;
			$n++;
		else:
			$destTracksArr[$i]['trackNum'] = $trackData['media'][0]['tracks'][$i]['number'];
		endif;
		$destTracksArr[$i]['mbTrackID'] = $trackData['media'][0]['tracks'][$i]['id'];
		$destTracksArr[$i]['mbRecordingID'] = $trackData['media'][0]['tracks'][$i]['recording']['id'];
		$destTracksArr[$i]['trackLength'] = millisecsToString($trackData['media'][0]['tracks'][$i]['length']);
		$destTracksArr[$i]['trackDate'] = $trackData['media'][0]['tracks'][$i]['recording']['first-release-date'];
		$destTracksArr[$i]['title'] = $trackData['media'][0]['tracks'][$i]['title'];
		$destTracksArr[$i]['primaryGenre'] = parsePrimaryGenre( $trackData['media'][0]['tracks'][$i]['recording']['genres'] );
		//add up all the track lengths here
		$destTracksArr['album-total-seconds'] += $trackData['media'][0]['tracks'][$i]['length'];

		//leave these as NULL, so we can see what we need to get next
		$destTracksArr[$i]['mbWorkID'] = NULL;
		$destTracksArr[$i]['composer'] = NULL;
		$destTracksArr[$i]['lyricist'] = NULL;
		$destTracksArr[$i]['writer'] = NULL;
		//$destTracksArr[$i]['lyricUrl'] = NULL; //FIXME i can't find this anywhere help!
		$destTracksArr[$i]['producer'] = NULL; //comma sep str 
		$destTracksArr[$i]['executive'] = NULL;
		$destTracksArr[$i]['arranger'] = NULL;
		$destTracksArr[$i]['engineer'] = NULL;
		$destTracksArr[$i]['instrument'] = NULL; // name (disambig) - instrument, ... 
		$destTracksArr[$i]['vocal'] = NULL;
		logIt( $LOG, "parsed {$trackData['media'][0]['tracks'][$i]['title']} ...");

	endfor;
	//there is a flag for cover art, capture it
	$destTracksArr['cover-art'] = $trackData['cover-art-archive']['front']; //str true or false
	//save the genre str using of the first track
	$destTracksArr['album-genre-string'] = formatMbGenres( $trackData['media'][0]['tracks'][0]['recording'] );
	//format album leng
	$destTracksArr['albumLength'] = millisecsToString( $destTracksArr['album-total-seconds']);
	unset($destTracksArr['album-total-seconds']);

	return $destTracksArr;
}
//unused?
function parseRecordingData( &$tracksArr){
	global $recordingRootUrl, $LOG; 
	/* 
	sep 2022 - there is a serious rate limiting prob with the following it makes 2 calls to mb for each track, 
	mb only allows 1 call per second from an ip
	cld do this slowly while the tracks are uploading to fs tmp
	*/
	//iterate the tracks, use recording id, ping recordings res, parse it, add to arr
	//engineer, producer, instrumetalist, sound, executive, vocal
	//ADD workID to track arr
	//call recordings resource
	//https://musicbrainz.org/ws/2/recording/<recording id>?inc=artists+artist-rels+work-rels
	for( $i=0; $i<count($tracksArr); $i++ ){
		//debugging
		$num = count($tracksArr);
		
		logIt( $LOG, "tracks arr has $num tracks...");

		logIt( $LOG, "fetching recordings data for each track, this one has index $i ...");
		$url = $recordingRootUrl . $tracksArr[$i]['mbRecordingID'] . "?inc=artists+artist-rels+work-rels";
		logIt( $LOG, "trying this ...$url");
		$json = fetchData( $url );
		$recordingArr = json_decode( $json, true );
		$relations = $recordingArr['relations']; //an arr of arb len
		
		//iter the recording arr and add to tracks
		$producer = "";
		$engineer = "";
		$executive = "";
		$arranger = "";
		$instrument = "";
		$vocal = "";
		$sound="";
		logIt( $LOG, "parsing data for index $i ...");
		for( $j=0; $j<count($relations); $j++ ) {
			//nb I have omitted the category "sound", because i don't know what it means and im tired
			if( $relations[$j]['type'] == "producer" ) {
				$producer .+ "{$relations[$j]['artist']['name']}, ";
			}
			if( $relations[$j]['type'] == "engineer" ) {
				$engineer .+ "{$relations[$j]['artist']['name']}, ";
			}
			if( $relations[$j]['type'] == "sound" ) {
				$engineer .= "{$relations[$j]['artist']['name']}, ";
			}
			if( $relations[$j]['type'] == "arranger" ) {
				$arranger .= "{$relations[$j]['artist']['name']}, ";
			}
			if( $relations[$j]['type'] == "executive" ) {
				$executive .+ "{$relations[$j]['artist']['name']}, ";
			}
			if( $relations[$j]['type'] == "instrument" ) {
				//if we have some extra info, includ it
				$extra = ( !empty( $relations[$j]['artist']['disambiguation'] ) ) ? ", {$relations[$j]['artist']['disambiguation']}" : "";
				$instrument .= " {$relations[$j]['attributes'][0]} ({$relations[$j]['artist']['name']}$extra), ";
			}
			if( $relations[$j]['type'] == "vocal" ) {
				//if we have some extra info, includ it
				$extra = ( !empty( $relations[$j]['artist']['disambiguation'] ) ) ? ", {$relations[$j]['artist']['disambiguation']}" : "";
				$vocal .= " {$relations[$j]['attributes'][0]} ({$relations[$j]['artist']['name']}$extra), ";
			}
			//capture workID when we find it
			if( $relations[$j]['work'] ) {					
				$tracksArr[$i]['mbWorkID'] = $relations[$j]['work']['id']; 
			}
		}
		$tracksArr[$i]['producer'] 	= substr(trim($producer), 0, -1 );
		$tracksArr[$i]['engineer'] 	= substr(trim($engineer), 0, -1 );
		$tracksArr[$i]['sound'] 	= substr(trim($sound), 0, -1 );
		$tracksArr[$i]['arranger'] 	= substr(trim($arranger), 0, -1 );
		$tracksArr[$i]['executive'] = substr(trim($executive), 0, -1 );
		$tracksArr[$i]['instrument'] = substr(trim($instrument), 0, -1 );
		$tracksArr[$i]['vocal'] 	= substr(trim($vocal), 0, -1 );
		
		logIt( $LOG, "waiting 2 sec ...");
		//debug catchem
		if( $i > 12 ) break;
		sleep(2);
	}
	logIt( $LOG, "finished with recordings data ...");
	return $tracksArr;
}
//unused?
function parseWorksData( $tracksArr ) {
	global $workRootUrl, $LOG;
	logIt( $LOG, "trying to fetch works data for each track ...");
	//iter tracks using workID to get composer, lyricist
	for( $i=0; $i<count($tracksArr); $i++ ) {
		//call work resource
		$url = $workRootUrl . $tracksArr[$i]['mbWorkID'] . "?inc=artist-rels&fmt=json";
		$json = fetchData( $url );
		$arr = json_decode( $json, true );
		//extract composer and writer from relations
		$relations = $arr['relations'];
		for( $j=0; $j<count($relations); $j++ ) {
			if( $relations[$j]['type'] == "composer" ) {
				$tracksArr[$i]['composer'] = $relations[$j]['artist']['name'];
			}
			if( $relations[$j]['type'] == "lyricist" ) {
				$tracksArr[$i]['lyricist'] = $relations[$j]['artist']['name'];
			}
			if( $relations[$j]['type'] == "writer" ) {
				$tracksArr[$i]['writer'] = $relations[$j]['artist']['name'];
			}
		}

		sleep(2);
		//debug catchem
		if($i > 12 ) break;
	}
	logIt( $LOG, "finished with works ...");
	return $tracksArr;
}
//unused?
function getPerformers( $recordingData ) {
	$performers = [];
	// Extract Main Performers
	foreach ($recordingData['artist-credit'] as $artist) {
	    $performers[] = $artist['name'];
	}
	return $performers;
}
#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
# GENRES
#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
//unused? duplicated anyway!!
function parsePrimaryGenre( $genreData ) {

	// $genres is a fixed array of genre names for music, incl as an incl in music-ep
	global $genres;

	//sort them by count descending
	usort($genreData, function($a, $b) { return $b['count'] - $a['count']; } );
	//take the first one, we'll have to take a punt on whether it is the best one
	return $genreData[0]['name'];

	//iter our list of music genres
	for($i=0; $i<$genreData; $i++ ) {
		for( $j=0; $j<count($genres); $j++ ) {
			if( $genres[$j] == $genreData[$i]['name'] ) {
				return $genres[$j];
			}
		}
	}
	return "Unknown";
}
//used
function formatMbGenres( $genreData ) {

	/*
		 this data structure
		    title (album name)
		    first-release-date (yyyy-mm-dd)
		    primary-type ('album' etc ...)
			genres [an array, see below]
				count (how many votes)
				name
			id  [the release-group id you used in the url]

		therefore we sort genres[] by count, then write name to a space or comma sep list with count in ()
	*/

	//set the return var before starting
	$genreStr = '';

	$genres = $genreData['genres'];
	//sort them by count descending
	//FIXME use & to change the array itself as a pointer, so we don't have to do this again for the 
	//find primary genre function below
	usort($genres, function($a, $b) {
		return $b['count'] - $a['count'];
	});
	//loop the genres
	foreach($genres as $genre):
	    $genreStr .= "{$genre['name']} ({$genre['count']}) ";
	endforeach;
	$genreStr = trim($genreStr);
	return $genreStr;
}
//used
function getPrimaryGenre( $genreStr ) {

	preg_match('/^(.*?) \(\d+\)/', $genreStr, $matches);

	if (!empty($matches[1])) {
	    return $matches[1]; // Output: "alternative rock"
	} 
	else {
		return "Unknown";
	}
}
#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
# FORMATTING
#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
function formatReleaseDate( $releaseDate ) {
	if( empty($releaseDate) || $releaseDate == null ):
		$releaseDate = NULL; #handle empty str
	elseif( strlen($releaseDate) == 4 ):
		 $releaseDate = "$releaseDate-01-01"; #input = year only ie YYYY, add mnth + day
	elseif( strlen($releaseDate) == 7 ):
		 $releaseDate = "$releaseDate-01"; #input = year only YYYY-MM, add mnth
	endif;
	return $releaseDate;
}
function millisecsToString($trackMillis) {
	//reformat track length from milliseconds
	$n = $trackMillis/1000; //conv to n seconds
	$trackMin = floor($n/60);
	$trackSec = floor($n) % 60;
	$trackLengthString = "$trackMin min: $trackSec sec";
	return $trackLengthString;
}
function cleanTitleForFS( $title ) {
	//revised May 2024, after elipsis char ... was missed
	//it is better to keep what we know we want (alphanumeric char) rather than define char we don't want

	$cleanArr = []; //output arr
	$arr = str_split( $title ); //string to arr

	foreach( $arr as $char ):
		//add alpha char and spaces only to $clean arr
		if( preg_match("/[a-z]|[A-Z]|[0-9]|\s/", $char ) ):
			$cleanArr[] = $char;
		endif;
	endforeach;
	//convert arr of clean char to a single str
	$cleanStr = implode("",  $cleanArr );
	return $cleanStr;

	// #some titles have a + and & symbol, which causes prob for the browser in the url and fs mkdir
	// $clean	= preg_replace( "/(\s)?&(\s)?|(\s)?\+(\s)?/", " and ", $title );//  & char or + char with or without spaces before and after
	// $clean = preg_replace("/\x90/", "-", $clean ); //rm 0x90 char, which MB provides instead of - sometimes, it is replace with space later
	// #albums without a name appear like this [Led Zeppelin IV], so clean []
	// $clean	= preg_replace( "/[\[\]]/","",  $clean);
	// #punc and control char, stuff we really don't want in the fs
	// $clean 	= preg_replace( "/[\/:;@~#*!$%?<>.,{}'’`\"=]/", "", $clean );
	// #backslashes, I mean really!?
	// $clean	= str_replace( "\\", "", $clean );
	// # elipsis
	// $clean 	= preg_replace( "/\u2026/", "", $clean );
	//return $clean;
}
function cleanTitle( &$str ) {
	//nb this is specifically for titles so we can compare upload filenames with MB or ID3 title strings

	//FIXME I could clean all non printable char, and punc in one go
	//https://alvinalexander.com/php/how-to-remove-non-printable-characters-in-string-regex/
	//"Title":"\/If Things Were Perfect"
	// eg "Title":"%The Sky Is Broken"
	$pattern = "/[\"’'\.,%*+=~{}<>\#]/";

	$str = stripslashes($str); // back and forward slashes 
	$str = preg_replace("/\(.+\)/", "", $str ); //rm (stuff in parenthses) incl ()
	$str = preg_replace("/\x90/", "-", $str ); //rm 0x90 char, which MB provides instead of - sometimes, it is replace with space later
	$str = preg_replace("/\[.+\]/", "", $str ); //rm stuff in [square brackets] plus []
	$str = trim($str); //rm () may leave spaces ie "Norweigan Wood (this bird has flown)" 
	$str = preg_replace("/\s\s/", " ", $str ); // "word word (rm this) word word", will leave 2 consec spaces
	$str = preg_replace( $pattern, "", $str ); //rm some punctuation
	$str = preg_replace("/\s?[_-]\s?/", " ", $str ); // replace "_" and "-" " - " " -" etc with whitespace

	//need to replace foreign lang char like e acute c circumflex in french to plain old anglo saxon
	$str = preg_replace("/[èêëé]/iu", "e", $str );
	$str = preg_replace("/[àáâãäå]/iu", "a", $str );
	$str = preg_replace("/[ç]/iu", "c", $str );
	$str = preg_replace("/[ìíîï]/iu", "i", $str );
	$str = preg_replace("/[òóôõö]/iu", "o", $str );
	$str = preg_replace("/[ùúûü]/iu", "u", $str );
	$str = preg_replace("/[ÿ]/iu", "y", $str );
	$str = preg_replace("/[ñ]/iu", "n", $str );
	$str = preg_replace("/[æ]/iu", "ae", $str );

	return $str;
}

#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
# DB functions
#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
function insertAlbum( $albumData ) {

	//returns inserted album id or false
	global $connection, $LOG;

	$artist				= $albumData['artist'];
	#the album name str does not need cleaning, it is just data
	$title				= $albumData['album'];
	$releaseDate  		= formatReleaseDate( $albumData['releaseDate'] );
	$firstRelease 		= formatReleaseDate( $albumData['firstRelease'] );
	$albumDuration		= $albumData['albumDuration'];
	$numOfTracks		= $albumData['numOfTracks'];
	$barcode			= $albumData['barcode'];
	$amazonCode			= $albumData['amazonCode'];
	$mbDiscID			= ( $albumData['mbDiscID'] ) ? $albumData['mbDiscID']: null;
	$mbReleaseGroupID	= $albumData['mbReleaseGroupID'];
	$mbReleaseID		= $albumData['mbReleaseID'];
	$mbArtistID			= $albumData['mbArtistID'];
	$genre 				= $albumData['genre'];
	$primaryGenre 		= $albumData['primaryGenre'];
	$country			= $albumData['country'];
	$frontCoverPath 	= $albumData['frontCoverPath'];
	$backCoverPath 		= $albumData['backCoverPath'];
	$thumbPath 			= $albumData['thumbPath'];
	$parentalAdvisory	= ( $albumData['parentalAdvisory'] == 'true' ) ? 1 : 0;	

	//add album, nb there are no fs or link paths at this point
	$sql = "INSERT INTO `albums` 
	(artist, album, releaseDate,firstRelease,albumDuration,numOfTracks,
	barcode,amazonCode,
	mbDiscID,mbReleaseGroupID, mbReleaseID, mbArtistID,
	genre,primaryGenre, country,
	frontCoverPath,backCoverPath,thumbPath, parentalAdvisory ) 
	VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, "sssssissssssssssssi", 
		$artist,$title,$releaseDate, $firstRelease, $albumDuration,
		$numOfTracks,$barcode,$amazonCode,$mbDiscID,$mbReleaseGroupID,$mbReleaseID,
		$mbArtistID,$genre,$primaryGenre, $country,
		$frontCoverPath,$backCoverPath,$thumbPath, $parentalAdvisory );
	$execute = mysqli_stmt_execute( $stmt );
	$affectedRows = mysqli_affected_rows($connection);
	if( !$execute ):
		$dbError = mysqli_error($connection);
		$LOGReport = "Could not add album data to db, aborting, $dbError ";
		logIt($LOG, $LOGReport);
		return false;
	else:
		//get insert id
		$albumID = mysqli_insert_id($connection);
		$LOGReport = "album data added to db, with id $albumID\n";
		logIt($LOG, $LOGReport);
		return $albumID;
	endif;
}
function updateTracksTableForTranscode( $tracksArr, $uploadedFormat, $targetFormat ) {

	global $connection;

	//update fs table
	$sql = "UPDATE fs.fs SET filePath=? WHERE filePath=?";
	$stmt = mysqli_prepare( $connection ,$sql );
	for( $i=0; $i<count($tracksArr); $i++ ) {

		$changeThis = $tracksArr[$i]['uploadPath'];
		$toThis = str_replace( $uploadedFormat, $targetFormat, $changeThis );

		mysqli_stmt_bind_param( $stmt, "ss", $toThis, $changeThis );
		$execute = mysqli_stmt_execute( $stmt );
		if( $execute == false ) return false;
	}

	//update tracks table
	$sql = "UPDATE music.tracks SET aliasPath=? WHERE aliasPath=?";
	$stmt = mysqli_prepare( $connection ,$sql );
	for( $i=0; $i<count($tracksArr); $i++ ) {

		$changeThis = $tracksArr[$i]['aliasPath'];
		$toThis = str_replace( $uploadedFormat, $targetFormat, $changeThis );

		mysqli_stmt_bind_param( $stmt, "ss", $toThis, $changeThis );
		$execute = mysqli_stmt_execute( $stmt );
		if( $execute == false ) return false;
	}
	return true;
}
# june 2025
function updateWishlistForRip($artist, $album) {
	global $connection;

	$sql = "DELETE FROM `music`.`wishlist` WHERE `artist` = ? AND `album` = ?";
	$stmt = mysqli_prepare($connection, $sql);

	if (!$stmt) {
		// Optional: Log error with mysqli_error($connection)
		return false;
	}

	mysqli_stmt_bind_param($stmt, "ss", $artist, $album);
	mysqli_stmt_execute($stmt);

	$rowsDeleted = mysqli_stmt_affected_rows($stmt); // More reliable than mysqli_affected_rows()

	mysqli_stmt_close($stmt); // Always clean up

	return $rowsDeleted > 0;
}

//mar2025
function checkForAlbumDuplicate($artist, $album) {
	global $connection;
	$sql = "SELECT 1 FROM `albums` WHERE `artist` = ? AND `album` = ? LIMIT 1";
	$stmt = mysqli_prepare($connection, $sql);

	if (!$stmt) {
		// Optional: handle error
		return false;
	}

	mysqli_stmt_bind_param($stmt, "ss", $artist, $album);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_store_result($stmt); // Necessary to get num_rows
	$n = mysqli_stmt_num_rows($stmt);

	mysqli_stmt_close($stmt); // Good practice

	return $n > 0;
}

#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
# fs actions (mostly for pre-ripped tracks)
#~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
function getCDDiscID() {
	global $LOG;
	exec("lsblk | sed -n '/rom/p' | cut -c -3", $a );
	$device = $a[0];
	$devPath = "/dev/$device";
	logIt( $LOG, "device is at this location $devPath");
	exec("sudo getDiscID $devPath", $b );
	$discid = $b[0];
	logIt( $LOG, "getDiscID program returned this string ... $discid");
	return $discid;
}
function addRealpathsToFILES( $tracksArr, $destParent ) {
	global $LOG; 

	//adds track real paths to files listed in FILES global arr
	//we need therefore just a track num to create a filename ( track02.mp3 )
	//we then prepend the destination parent to create the full path

	/*	FILES ARR is global
			$_FILES['tracks']['name'][0]-[n] //the filename

			$_FILES['tracks']['tmp_name'][0]-[n]  /tmp/phpxxxxx
			$_FILES['tracks']['error'][0]-[n] 0 for no err [0],[0],[0]
			$_FILES['tracks']['type'][0]-[n] //mime type
			$_FILES['tracks']['size'][0]-[n] //int ie [693437],[783402],...
			$_FILES['tracks']['filePath'][0]-[n]   //added fs destination

		MP3 data may be avail in a file
			$tags['Track']  //num  ie 07
			$tags['Title']  //song title

		tracksArr pass as arg 1
		[16] => Array
	        (
	            [trackNum] => 07  or B3   //use this
	            [title] => The Sky Is Broken //use this

	            [mbTrackID] => 3c55be76-af16-385c-9402-ed8a38e4d7ca
	            [mbRecordingID] => d21d2fcb-e19c-44a8-a193-e3e16484ec5c
	            [trackLength] => 4 min: 20 sec
	            [trackDate] => 1999-05-17
	        )	
	*/

	//add a realPath arr, we will populate it 
	logIt($LOG, "starting to add realpaths");
	$_FILES['tracks']['realPath'] = [];

	#get the file extn from first file
	$ext = pathinfo( $_FILES["tracks"]["name"][0], PATHINFO_EXTENSION);
	//logIt($LOG, "uploaded file extn is $ext");

	//method 1
	logIt($LOG,"starting method 1");
	parseForTrackNumInFilename($tracksArr, $destParent, $ext);
	//method 2
	logIt($LOG,"starting method 2");
	parseForTrackNumInID3Tags($tracksArr, $destParent, $ext);
	//method 3
	logIt($LOG,"starting method 3");
	parseForTitleInID3Tags($tracksArr, $destParent, $ext );
	//method 4
	logIt($LOG,"starting method 4");
	parseWithTitleInFilename( $tracksArr, $destParent, $ext );

	//test the FILES arr, if any gaps, bail out
	//looking for unmatched data for every file in FILES
	logIt($LOG,"testing result for gaps...");	
	for( $i=0;$i<count($_FILES['tracks']['name']);$i++):
		if( empty( $_FILES['tracks']['realPath'][$i] ) ):
			logIt($LOG,"gap found, bailing out");
			return false;
		endif;
		//logIt($LOG, "$i. realpath is {$_FILES['tracks']['realPath'][$i]}");
	endfor;

	logIt($LOG,"no gaps, all good");
	return true;
}
function checkForUnwantedMbTracks($tracks){
	// tracksArr pass as arg 1
	// [16] => Array
    //     (
    //         [trackNum] => 07  or B3   //use this
    //         [title] => The Sky Is Broken //use this
	//			[filePath] => alias path /hdd/music/ablum/trackname.ogg
    //         [mbTrackID] => 3c55be76-af16-385c-9402-ed8a38e4d7ca
    //         [mbRecordingID] => d21d2fcb-e19c-44a8-a193-e3e16484ec5c
    //         [trackLength] => 4 min: 20 sec
    //         [trackDate] => 1999-05-17
    //     )	

	global $LOG, $uploadPath, $aliasPath;
	//look for redundant mb data, user has uploaded incomplete tracks from an album
	//compare mb track arr (say 10 tracks) with FILES arr (say 8 tracks)
	//iterate the mb data, check each one against all the FILES, if no match, unset
	logIt($LOG, "starting to look for redundant MB track rows");
	for( $i=0; $i<count($tracks); $i++ ):
		$found = false;
		//compare aliaspath and realpath after changing
		$tracksRealpath = str_replace($aliasPath, $uploadPath, $tracks[$i]['filePath']);
		//logIt($LOG, "MB title is {$tracks[$i]['title']}");
		//logIt($LOG, "its alias path converted is $tracksRealpath");

		for( $j=0; $j<count($_FILES['tracks']['realPath']); $j++ ):
			if( $_FILES['tracks']['realPath'][$j] == $tracksRealpath ) $found = true;
		endfor;
		//del this MB track as we found no matching FILES upload file
		if( $found == false ):
			logIt($LOG, "NO MATCH = deleting this {$tracks[$i]['title']}...");
			unset($tracks[$i]);
		endif;
	endfor;
	// Reindex the array - we may have removed some elements
	# nb I could check for removal first, but the extra lines of code are unnec
	$tracks = array_values($tracks);

	return $tracks;
}
//check track numbers
function checkTrackNumbering($tracksArr) {
	//no need to pass $tracksArr by reference & as the foreach does that
	global $LOG;
	//prob, some MB track numbering is in sides A1-n B1-n
	// we can take A1 => 1 A5=> 5
	// we can get the highest A value, say 5
	// we can get the B value then add to the highest A value
	//alter the track numbers on mb data
	logIt($LOG, "conforming Musicbrainz track numbers if nec");
	$highestA=0;
	foreach($tracksArr as &$track ) {
		
		if( preg_match("/^A/", $track['trackNum'] ) ) {
			$track['trackNum'] = substr($track['trackNum'], 1, 1);
			// echo "found an A side {$track['trackNum']}".PHP_EOL;
			if( $track['trackNum'] > $highestA ) $highestA = $track['trackNum'];
		}
	}
	unset($track); // Break reference to prevent unintended modifications
	if( $highestA == 0 ){
		logIt($LOG, "track numbering is fine");
		return $tracksArr;
	} else {
		//we found our target track numbering, report the A side result
		logIt($LOG, "tracks are labelled A and B, processing side B");	
	}
	//iter for B sides
	foreach($tracksArr as &$track ) {
		
		if( preg_match("/^B/", $track['trackNum'] ) ) {
			//logIt($LOG, "found a B side labelled {$track['trackNum']}");
			//extract num
			$Bnum = substr($track['trackNum'], 1, 1);
			//add it to A side
			$Bnum = $Bnum + $highestA;
			$track['trackNum'] = $Bnum;
			//logIt($LOG, "B side num is now $Bnum" );
		}
	}
	unset($track); // Break reference to prevent unintended modifications
	return $tracksArr;
}
//method 1
function parseForTrackNumInFilename( $tracksArr, $destParent, $ext ) {
	global $LOG;
	//iterate all the file names, sub iterate all the track mb data 
	for( $i=0; $i< count($_FILES['tracks']['name']); $i++ ):
		for( $j=0; $j<count( $tracksArr ); $j++ ):	

			$mbTrackNum = $tracksArr[$j]['trackNum']; //eg 07 or 7
			if( (int)$mbTrackNum < 10 && strlen($mbTrackNum) == 1 ) {
				$mbTrackNum = "0".$mbTrackNum; //prepend zero
			}
			$haystack = $_FILES['tracks']['name'][$i]; //eg 07_songtitle.mp3
			//look for track num at start of filename
			//str_starts_with(string $haystack, string $needle)
			if( str_starts_with( $haystack, $mbTrackNum ) ):

				//logIt( $LOG, "looked for mb track num in filename, found $mbTrackNum in $haystack");
				//create trackname
				$trackName = "track$mbTrackNum.$ext";

				#append to files arr
				$_FILES['tracks']['realPath'][$i] = "$destParent/$trackName";
				//logIt($LOG, "adding realpath {$_FILES['tracks']['realPath'][$i]}");
				break;
			endif; 
		endfor;
	endfor;
}
//method 2
function parseForTrackNumInID3Tags($tracksArr, $destParent, $ext) {
	global $LOG;
	//check mp3
	$extLC = strtolower( $ext );
	if( $extLC != "mp3" ) return false;
	//mp3 files
	for( $i=0; $i< count($_FILES['tracks']['name']); $i++ ):

		//test if we have aleady created a realpath
		if( isset( $_FILES['tracks']['realPath'][$i] ) ) continue;

		//extract tag
		$tags = false;
		//ty to read
		$tags = tagReader( $_FILES["tracks"]["tmp_name"][$i] );
		if(! $tags) continue; //try next upload file
		//else get track num and title
		$tagTrackNum = $tags['track'];
		for( $j=0; $j<count( $tracksArr ); $j++ ):	

			$mbTrackNum = $tracksArr[$j]['trackNum']; //eg 07 or 7
			if( (int)$mbTrackNum < 10 && strlen($mbTrackNum) == 1 ) {
				$mbTrackNum = "0".$mbTrackNum; //prepend zero
			}
			if( $tagTrackNum == $mbTrackNum ):

				//logIt( $LOG, "found a matching tag track number and mb track num");

				//create trackname
				$trackName = "track$mbTrackNum.$ext";

				#append to files arr
				$_FILES['tracks']['realPath'][$i] = "$destParent/$trackName";
				//logIt($LOG, "adding realpath {$_FILES['tracks']['realPath'][$i]}");
				break;
			endif; 
		endfor;
	endfor;
}
//method 3
function parseForTitleInID3Tags($tracksArr, $destParent, $ext ) {
	global $LOG;
	//check mp3
	$extLC = strtolower( $ext );
	if( $extLC != "mp3" ) return false;
	//mp3 files
	for( $i=0; $i< count($_FILES['tracks']['name']); $i++ ):

		//test if we have aleady created a realpath
		if( isset( $_FILES['tracks']['realPath'][$i] ) ) continue;

		//extract tag
		$tags = false;
		//ty to read
		$tags = tagReader( $_FILES["tracks"]["tmp_name"][$i] );
		if( !isset( $tags['title'] ) ):
			//try the other method
			$tags = readID3v1($_FILES["tracks"]["tmp_name"][$i]);
			if( ! $tags ) continue; //next FILES file
		endif;
		//else get title
		$tagTitle = cleanTitle( $tags['title'] );

		//LOOP
		for( $j=0; $j<count( $tracksArr ); $j++ ):	

			$mbTitle  = cleanTitle( $tracksArr[$j]['title'] );

			if( $tagTitle == $mbTitle ):

				//logIt( $LOG, "found a matching tag title and mb title");
				$mbTrackNum = $tracksArr[$j]['trackNum']; //eg 07 or 7
				if( (int)$mbTrackNum < 10 && strlen($mbTrackNum) == 1 ) {
					$mbTrackNum = "0".$mbTrackNum; //prepend zero
				}				
				//create trackname
				$trackName = "track$mbTrackNum.$ext";

				#append to files arr
				$_FILES['tracks']['realPath'][$i] = "$destParent/$trackName";
				//logIt($LOG, "adding realpath {$_FILES['tracks']['realPath'][$i]}");
				break;
			endif; 
		endfor;
	endfor;
}
//method 4
function parseWithTitleInFilename( $tracksArr, $destParent, $ext ) {
	global $LOG;
	//LOOP
	for( $i=0; $i< count($_FILES['tracks']['name']); $i++ ):

		//test if we have aleady created a realpath
		if( isset( $_FILES['tracks']['realPath'][$i] ) ) continue;

		#clean filename, basename without ext
		$fileTitle = pathinfo( $_FILES["tracks"]["name"][$i], PATHINFO_FILENAME );
		$fileTitle = strtolower($fileTitle);
		$fileTitle = cleanTitle($fileTitle);
		#further complication, my shit encoding led to "trackTitle.wav.mp3"
		if( preg_match("/wav$/", $fileTitle) ):
			$fileTitle = substr($fileTitle, 0,-3); //rm last 3 char
		endif;
		logIt($LOG,"file name is $fileTitle");

		for( $j=0; $j<count( $tracksArr ); $j++ ):	

			$mbTitle = strtolower($tracksArr[$j]['title']); //eg back in black
			$mbTitle = cleanTitle( $mbTitle );
			//logIt($LOG, "mb title is $mbTitle");
			//look for exact match
			if( $fileTitle == $mbTitle ):

				//logIt( $LOG, "found an EXACT matching file song tile and mb song title");

				$mbTrackNum = $tracksArr[$j]['trackNum']; //eg 07 or 7

				if( (int)$mbTrackNum < 10 && strlen($mbTrackNum) == 1 ) {
					$mbTrackNum = "0".$mbTrackNum; //prepend zero
				}
				//create trackname
				$trackName = "track$mbTrackNum.$ext";

				#append to files arr
				$_FILES['tracks']['realPath'][$i] = "$destParent/$trackName";
				//logIt($LOG, "adding realpath {$_FILES['tracks']['realPath'][$i]}");
				break;
			endif;
			//look for clean title inside something longer
			// eg filename may include track num, album, artist or all
			logIt($LOG, "no exact match, trying str in str");
			if( strpos( $fileTitle, $mbTitle ) != false ):

				//logIt( $LOG, "found a matching file song tile and mb song title");
				$mbTrackNum = $tracksArr[$j]['trackNum']; //eg 07 or 7
				if( (int)$mbTrackNum < 10 && strlen($mbTrackNum) == 1 ) {
					$mbTrackNum = "0".$mbTrackNum; //prepend zero
				}				
				//create trackname
				$trackName = "track$mbTrackNum.$ext";

				#append to files arr
				$_FILES['tracks']['realPath'][$i] = "$destParent/$trackName";
				//logIt($LOG, "adding realpath {$_FILES['tracks']['realPath'][$i]}");
				break;
			endif;

		endfor;
	endfor;	
}
function readID3v1($filepath) {

	if(! $filepath ) return 0;

	$file = fopen( $filepath, "r" );
   
	fseek($file, -128, SEEK_END);
   
	$tag = fread($file, 3);
	$data =[];
	if($tag == "TAG") {

		$data["title"] = trim(fread($file, 30));
   
		$data["artist"] = trim(fread($file, 30));
   
		$data["album"] = trim(fread($file, 30));
   
		$data["year"] = trim(fread($file, 4));
   
		$data["genre"] = trim(fread($file, 1));
   
	} 
	fclose($file);

	if( count($data) > 0 ) return $data;
	return false;
}
function tagReader($file){

	if( ! is_file($file) ) return false;

	$result = [];

	$id3v23 = array("TIT2","TALB","TPE1","TRCK","TDRC","TLEN","USLT");
	$id3v22 = array("TT2","TAL","TP1","TRK","TYE","TLE","ULT");

	$fsize = filesize($file);
	$fd = fopen($file,"r");
	$tag = fread($fd,$fsize);
	$tmp = "";
	fclose($fd);
  
	if (substr($tag,0,3) == "ID3") {
	  $result['FileName'] = $file;
	  $result['TAG'] = substr($tag,0,3);
	  $result['Version'] = hexdec(bin2hex(substr($tag,3,1))).".".hexdec(bin2hex(substr($tag,4,1)));
	}
	#validate reading
  	if( !isset($result['Version']) ) return false;

	if($result['Version'] == "4.0" || $result['Version'] == "3.0"){
	  for ($i=0;$i<count($id3v23);$i++){
		if (strpos($tag,$id3v23[$i].chr(0))!= FALSE){
		  $pos = strpos($tag, $id3v23[$i].chr(0));
		  $len = hexdec(bin2hex(substr($tag,($pos+5),3)));
		  $data = substr($tag, $pos, 9+$len);
		  for ($a=0;$a<strlen($data);$a++){
			$char = substr($data,$a,1);
			if($char >= " " && $char <= "~") $tmp.=$char;
		  }
		  if(substr($tmp,0,4) == "TIT2") $result['title'] = substr($tmp,4);
		  if(substr($tmp,0,4) == "TRCK") $result['track'] = substr($tmp,4);
		  // if(substr($tmp,0,4) == "TALB") $result['album'] = substr($tmp,4);
		  // if(substr($tmp,0,4) == "TPE1") $result['author'] = substr($tmp,4);
		  // if(substr($tmp,0,4) == "TDRC") $result['year'] = substr($tmp,4);
		  // if(substr($tmp,0,4) == "TLEN") $result['length'] = substr($tmp,4);
		  // if(substr($tmp,0,4) == "USLT") $result['lyric'] = substr($tmp,7);
		  $tmp = "";
		}
	  }
	}
  
	if($result['Version'] == "2.0"){
	  for ($i=0;$i<count($id3v22);$i++){
		if (strpos($tag,$id3v22[$i].chr(0))!= FALSE){
		  $pos = strpos($tag, $id3v22[$i].chr(0));
		  $len = hexdec(bin2hex(substr($tag,($pos+3),3)));
		  $data = substr($tag, $pos, 6+$len);
		  for ($a=0;$a<strlen($data);$a++){
			$char = substr($data,$a,1);
			if($char >= " " && $char <= "~") $tmp.=$char;
		  }
		  if(substr($tmp,0,3) == "TT2") $result['title'] = substr($tmp,3);
		  if(substr($tmp,0,3) == "TRK") $result['track'] = substr($tmp,3);
		  // if(substr($tmp,0,3) == "TAL") $result['album'] = substr($tmp,3);
		  // if(substr($tmp,0,3) == "TP1") $result['author'] = substr($tmp,3);
		  // if(substr($tmp,0,3) == "TYE") $result['year'] = substr($tmp,3);
		  // if(substr($tmp,0,3) == "TLE") $result['length'] = substr($tmp,3);
		  // if(substr($tmp,0,3) == "ULT") $result['lyric'] = substr($tmp,6);
		  $tmp = "";
		}
	  }
	}
  
	if( count($result) > 0 ) return $result;
	return false;
}
function makeThumb( $srcPath, $destPath, $scale ) {

	global $LOG, $ini;

	//try to resize
	exec( "/usr/bin/ffmpeg -i $srcPath -vf scale=$scale:-1 $destPath" );
	//prove it
	if( is_file( $destPath ) ):
		//it worked
		//convert real thumb path to link path
		$linkPath = str_replace($ini['uploadPath'], $ini['aliasPath'], $destPath );
		return $linkPath;
	endif;

	return false;
}
//not used?
function saveCoverArt( $url, $savePath ){
	//arg = the http link of the file
	//arg 2 = the server real path to save to

	//return hyperlink path to saved art file if ok, false if not

	global $LOG, $ini;

	$imageData = file_get_contents( $url );
	if( $imageData ):
		logIt( $LOG, "image data fetched ok");
		//try to save to fs
		$put = file_put_contents( $savePath, $imageData );
		if( $put ):
			//convert real path to the link path on server
			$link = str_replace( $ini['uploadPath'], $ini['aliasPath'], $savePath );
			logIt( $LOG, "image saved, returning this link $link");
			return $link;
		else:
			logIt( $LOG, "could not save image data to fs, using default path instead");
			return false;
		endif;
	else:
		logIt( $LOG, "could not get image data from url {$url}, using defaults instead");
		return false;
	endif;

	return false;
}
function moveUploadedTracks() {
	//use data in the files arr to mv them to the corr dir
	global $LOG;
	for( $i=0; $i< count($_FILES["tracks"]["name"]); $i++ ):

		$srcPath = $_FILES["tracks"]["tmp_name"][$i];
		$destPath = $_FILES["tracks"]["realPath"][$i];
		$LOGReport = "moving $srcPath to $destPath";
		logIt( $LOG, $LOGReport );
		$move = move_uploaded_file( $srcPath, $destPath ); 

		if( ! $move ):
			//just report failure
			$LOGReport = "DID NOT upload track $srcPath to => $destPath";
			logIt( $LOG, $LOGReport );
			return false;
		endif;

	endfor;

	return true;
}