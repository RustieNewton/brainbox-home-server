<?php
//get the config var from ini file
$PATH = '/etc/brainbox/brainbox.ini';
$ini = parse_ini_file($PATH);
//log file
$LOG = "./squeezebox.log";
$db = "music";

include $ini['webUIRoot'] . $ini['libPath'] . "epFunctions.php";
include $ini['webUIRoot'] . $ini['libPath'] . "dbFunctions.php";
include  __DIR__ . "/lib/musicbrainzFunctions.php";

//try to connect to db
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json


		$sql ="SELECT tracks.trackID,albums.artist,albums.album,tracks.title,lyrics.lyricsText
		FROM albums 
		JOIN tracks USING (albumID) 
		LEFT JOIN lyrics USING (trackID)
		LIMIT 5";
		$res = mysqli_query( $connection, $sql );
		$tracks=[];
		if ($res) {
		    while ($row = mysqli_fetch_assoc($res)) {
		        $tracks[] = $row;
		    }
		    mysqli_free_result($res); // Free result set
		} else {
		    echo "Query error: " . mysqli_error($connection); // Display error message
		    exit;
		}
		foreach( $tracks as $track ):
			if( $track['lyricsText'] == null ) {
				$artist = $track['artist'];
				$album = $track['album'];
				$songTitle = $track['title'];
				$trackID = $track['trackID'];
				addLyrics( $trackID, $artist, $album, $songTitle ); //mb functions
				echo "added lyrics to {$track['title']} by {$track['artist']} on {$track['album']}, sleeping 3 sec\n";
				sleep(3); //dont overload
			} 
			else {
				echo "{$track['title']} by {$track['artist']} on {$track['album']} already has lyrics, moving on\n";
			}
		endforeach;
		echo "finished\n";