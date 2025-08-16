<?php
//geo functions

function calcCrowFlying( $latStart, $longStart, $latEnd, $longEnd, $units ) {

	$earthRadius = 6371;  //km
	$kmToMiles = 0.621371;  //a factor, mult km to get miles
	
	//Convert each latitude and longitude decimal degrees to radians
	$radiansLatStart = ($latStart / 180) * M_PI; 
	$radiansLongStart = ($longStart / 180) * M_PI;  
	$radiansLatEnd = ( $latEnd / 180) * M_PI;  
	$radiansLongEnd = ($longEnd / 180 ) * M_PI; 

	//do some maths
	$a = pow( sin( ($radiansLatStart-$radiansLatEnd)/2 ), 2);
	$b = cos($radiansLatStart);
	$c = cos($radiansLatEnd);
	$d = pow( sin( ($radiansLongStart-$radiansLongEnd)/2 ), 2);
	$e = sqrt($a + $b * $c * $d);
	$A = sin( $e );

	//do some more maths
	$B = ( $A / sqrt( -$A * $A + 1 ) );

	if( $units == 'km' ):
		$C = $B * $earthRadius * 2;
		//format to reqd precision, 3 dec places in km = 1 metre
		return number_format( (float)$C, 3, '.', ','); //3 dec places, use ., comma for 000s 

	elseif( $units == 'miles' ):
		$C = $B * $earthRadius * 2 * $kmToMiles;
		//format to reqd precision, 3 dec places in km = 1 metre
		return number_format( (float)$C, 3, '.', ','); //3 dec places, use ., comma for 000s 
		
	else:
		return false;
	endif;
		
}

//gps function to get lat and long from exif data ######################
function getGeoLocation($exif) {
/*
GPS Latitude   		deg min sec
GPS LatitudeRef 	North/South
GPS Longitude		deg min sec
GPS LongitudeRef	West/East
GPS:ImgDirection 	nnn.nnnnnn degrees 		tells the angle of the direction that the camera points to.
GPS:ImgDirectionRef 	True North/Magnetic North	tells whether the image direction is relative to the magnetic or true north.
GPS:Altitude  		float meters		
GPS:AltitudeRef  	Above Sea Level/Below Sea level
*/
/*
["GPSLatitude"]=> array(3) { [0]=> string(4) "52/1" [1]=> string(4) "31/1" [2]=> string(8) "2377/100" } 
 ["GPSLongitude"]=> array(3) { [0]=> string(3) "1/1" [1]=> string(4) "22/1" [2]=> string(8) "5154/100" }
*/
	$latitude = "";
	$longitude = "";

	if(!empty($exif['GPS']["GPSLatitude"]) && !empty($exif['GPS']["GPSLatitudeRef"])): 	
		$latitude = getGPS($exif['GPS']["GPSLatitude"],$exif['GPS']["GPSLatitudeRef"]); 
	endif;
	if(!empty($exif['GPS']["GPSLongitude"]) && !empty($exif['GPS']["GPSLongitudeRef"])): 	
		$longitude = getGPS($exif['GPS']["GPSLongitude"],$exif['GPS']["GPSLongitudeRef"]); 
	endif;

	$geoLocation = "$latitude $longitude";

	return $geoLocation;

}

//a function called in getGeoLocation 
function getGPS($exifCoord, $hemi) {

    $degrees = count($exifCoord) > 0 ? gps2Num($exifCoord[0]) : 0;
    $minutes = count($exifCoord) > 1 ? gps2Num($exifCoord[1]) : 0;
    $seconds = count($exifCoord) > 2 ? gps2Num($exifCoord[2]) : 0;

    $flip = ($hemi == 'W' or $hemi == 'S') ? -1 : 1;

    return $flip * ($degrees + $minutes / 60 + $seconds / 3600);

}

