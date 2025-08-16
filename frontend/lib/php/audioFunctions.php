<?php
//audio functions

//get tag3 and album from a REAL FILE PATH
function  getTag3AndAlbum($dbParentDir) {

	//arg1 = /hdd/audio/band/albumName   or   /hdd/audio/albumName

	global $aliasPath, $audioDir;

	$dirs = "";  //container for directory names
	$album = ""; //container for album
	$tag3string = ""; //container for tag3
	$result = []; //array to return tag3 and album

	//get metadata from dir and sub dir names, put them into a single string for tag3
	$dirs = str_replace($aliasPath.$audioDir, "", $dbParentDir); // remove /hdd/audio/
	$dirs = explode("/",$dirs); // dir1 dir2 dir3
	$album = array_pop($dirs); // $album = dir3, $dirs = array (dir1, dir2)

	if(count($dirs) == 1):
		$tag3string = implode(" ", $dirs); // "dir1 dir2"
	else:		
		$tag3string = $dirs[0];	//if no elements tag3string defaults to empty
	endif;

	$result = [$tag3string,$album];

	return $result;

}

//used in system script musicSynchro.php
function getCoverPath($ID3Data,$albumName,$albumPath) {

	//tries to get album art from file, and save to new album dir, returns filename if succ else returns false

	$imageName = false;
	if(!empty($ID3Data['comments']['picture'][0]['data'])) {

		//if album art data exists, write it to an image file on the server
		$image 		= $ID3Data['comments']['picture'][0]['data'];
		$imageName 	= "$albumName-cover.jpg";// png or jpg????????????????
		$destination 	= $albumPath . DIRECTORY_SEPARATOR . "$imageName"; 
		if(file_put_contents($destination, $image)) {
			return $imageName;
		}
	}

	return $imageName;
}


//artist
function  getArtistFromID3($ID3Data) {

	global $artist;

	if(!empty($ID3Data['comments']['artist'][0])):
		$artist = $ID3Data['comments']['artist'][0];

	elseif(isset($_POST['artist']) && !empty($_POST['artist'])):
		$artist = $_POST['artist'];

	endif;

	return $artist;
}

function getAlbumFromID3($ID3Data) {

	global $album;

	if(!empty($ID3Data['comments']['album'][0])):
		$album = $ID3Data['comments']['album'][0];

	elseif(isset($_POST['album']) && !empty($_POST['album'])):
		$artist = $_POST['album'];

	endif;

	return $album;

}

//genre
function getGenreFromID3($ID3Data) {

	global $genre;

	if(!empty($ID3Data['comments']['genre'][0]))  {
		$genre  = $ID3Data['comments']['genre'][0];
	}

	return $genre;
}

//year
function getYearFromID3($ID3Data) {

	global $year;
	if(!empty($ID3Data['comments']['year'][0])) {
		$year   = $ID3Data['comments']['year'][0];
	}
	elseif(!empty($ID3Data['comments']['recording_time'][0])) {
		$year   = $ID3Data['comments']['recording_time'][0];
	}
	elseif(!empty($ID3Data['comments']['date'][0])) {
		//in yyyy-mm-dd format
		$bits = explode("-", $ID3Data['comments']['date'][0]);
		$year = $bits[0];
	}

	return $year;
}

//composer
function getComposerFromID3($ID3Data) {

	global $composer;
	if(!empty($ID3Data['comments']['composer'][0])) {
		$composer   = $ID3Data['comments']['composer'][0];
	}

	return $composer;
}

//title
function getTitleFromID3($ID3Data) {

	global $title;
	if(!empty($ID3Data['comments']['title'][0])) {
		$title   = $ID3Data['comments']['title'][0];
	}

	return $title;
}

//track num
function getTrackNumFromID3($ID3Data) {

	global $trackNumFound;

	if(!empty($ID3Data['comments']['track'][0])):
		$trackNumFound = true;
		echo "genre found in id3 tags = $genre" . PHP_EOL;

		return $ID3Data['comments']['track'][0];
	endif;

	return false;

}

//go thro album in db and fill in any gaps found
function tidyMusicDb($savedAlbumPath) {

	global $argv, $connection, $aliasPath, $uploadPath, $sambaDir, $audioDir, $coverPath, $year, $genre, $album, $artist;

	/* this is the sitn we are correcting
			IT MAY BE POSSIBLE TO EXECUTE ALL THE CODE BELOW AS A SINGLE DB QUERY
	+--------+---------+--------+-----------+--------+-------
	| artist | album   | title  | coverPath |  year  | genre |
	+--------+---------+--------+-----------+--------+-------
	| peter  | album 1 | song 1 | 		|	 | rock  |
	| peter  |         | song 2 | /path....	|  1973  |       |
	| peter  | album 1 | song 3 |		|        | rock  |
	|        | album 1 | song 4 | /path ... |  1973  |       |
	+--------+---------+--------+-----------+--------+-------
	*/
	
	$dbParentPath = str_replace($uploadPath.$argv[1].DIRECTORY_SEPARATOR.$sambaDir, $aliasPath.$audioDir, $savedAlbumPath);
	$dbParentPath = validateForDb($dbParentPath);
	$albumQuery = mysqli_query($connection, "SELECT `album` FROM `media`.`music` WHERE `album`<>'' AND `filePath` LIKE '$dbParentPath%' LIMIT 1");
	if(mysqli_affected_rows($connection) == 1):
		$records = mysqli_fetch_assoc($albumQuery);
		$album = $records['album'];
	endif;
	$artistQuery = mysqli_query($connection, "SELECT `artist` FROM `media`.`music` WHERE `artist`<>'' AND `filePath` LIKE '$dbParentPath%' LIMIT 1");
	if(mysqli_affected_rows($connection) == 1):
		$records = mysqli_fetch_assoc($artistQuery);
		$artist = $records['artist'];
	endif;
	//RUN ANOTHER QUERY FOR genre and year, because we can't be sure that we have them at all, we can be sure of artist and album
	$genreQuery = mysqli_query($connection,"SELECT `genre` FROM `media`.`music` WHERE `genre`<>'' AND `filePath` LIKE '$dbParentPath%' LIMIT 1");
	if(mysqli_affected_rows($connection) == 1):
		$records = mysqli_fetch_assoc($genreQuery);
		$genre = $records['genre'];
	endif;
	$yearQuery = mysqli_query($connection,"SELECT `year` FROM `media`.`music` WHERE `year`<>'' AND `filePath` LIKE '$dbParentPath%' LIMIT 1");
	if(mysqli_affected_rows($connection) == 1):
		$records = mysqli_fetch_assoc($yearQuery);
		$year = $records['year'];
	endif;

	//sambinsert collected data to all rows relating to the album
	$tidySql = "UPDATE `media`.`music` SET `album`='$album',`artist`='$artist',`genre`='$genre',`year`='$year', `coverPath`='$coverPath' WHERE `filePath` LIKE '$dbParentPath%' ";
	$tidyUpQuery = mysqli_query($connection, $tidySql);

	echo "tidying db, using album=$album,artist=$artist,genre=$genre,year=$year, I will run a query like this\n $tidySql " . PHP_EOL;
	//print outcome
	if($tidyUpQuery):
		return true;
	else:
		return false;
	endif;
}
//used for UPLOADING an album, ie a group of related tracks forming an album
function getAlbumArt($array) {

	$albumArt = false;

	//check the album directory
	//an array of filepaths to album tracks $array is submitted
	foreach($array as $filePath) {
		$extn = strtolower(pathinfo($filePath, PATHINFO_EXTENSION)); 
		if($extn == "jpg" || $extn == "png" ) { 
			$albumArt = pathinfo($filePath, PATHINFO_BASENAME); //basename = file name + extn
		}
	}

	//check ID3 tags for album art
	if($albumArt === false) {
		$album = "";
		$image = "";
		$ID3Data = "";
		$destination = "";
		//read file for album art data
		$getID3 = new getID3;

		foreach($array as $filePath) {
			//stop if we've found album art in one of the tracks
			if($albumArt) break;

			$ID3Data = $getID3->analyze($filePath);
			getid3_lib::CopyTagsToComments($ID3Data);

			if(!empty($ID3Data['comments']['picture'][0]['data'])) {

				//if album art data exists, write it to an image file on the server
				$image = $ID3Data['comments']['picture'][0]['data'];
				//get the full path to parent dir of the track being read, and generate a new server path for the image
				$serverDir = pathinfo($filePath, PATHINFO_DIRNAME); //ie /srv/usb/audio/album1
				//get parent dir name (ie the album name)
				$album = end(explode("/",$serverDir)); // ie album1

				$destination = $serverDir . "/$album-cover.jpg"; // png or jpg????????????????
				if(file_put_contents($destination, $image)) {
					$albumArt = "$album-cover.jpg";
				}
			}
		}
	}

	//if not, try an online db THIS MIGHT BE THE FIRST THING!
	//freedb.freedb.org 8080 used by Asunder utility

	return $albumArt; // a filename.extn or false

}

?>
