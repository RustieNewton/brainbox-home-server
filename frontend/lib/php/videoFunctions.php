<?php 
//video functions
//get time 
function getVideoTimeCreated($filePath) {

	$fileCreated = false;

	// Initialize ID3 object
	$getID3 = new getID3;
	$tags = $getID3->analyze($filePath);
	getid3_lib::CopyTagsToComments($tags);

	//webm timecreated
	if(!empty($tags["matroska"]["info"][0]["DateUTC_unix"])) 
		$fileCreated = $tags["matroska"]["info"][0]["DateUTC_unix"];
	//mp4 timecreated
	if(!empty($tags["quicktime"]["moov"]["subatoms"][0]["creation_time_unix"])) 
		$fileCreated = $tags["quicktime"]["moov"]["subatoms"][0]["creation_time_unix"];

	//if no timecreated or timeupdated found above, set it to now
	if(!$fileCreated && fileatime($filePath)) 
		$fileCreated = fileatime($filePath);

	(!$fileCreated) ?
		$timeCreated = date("Y-m-d H:i:s", time()):
		$timeCreated = date("Y-m-d H:i:s", $fileCreated);

	return $timeCreated;
}

//create a thumbnail with ffmpeg
function getVideoThumbnail($file) {

	//https://github.com/PHP-FFMpeg/PHP-FFMpeg

	$frame = $video->frame(FFMpeg\Coordinate\TimeCode::fromSeconds(42));
	$frame->save('image.jpg');

}

//transcode the video 
function transcodeVideo($filePath,$outputCodec) {
	//use handbrake 



}

//face recognition
function findFacesInVideo($filePath) {
	//open source face recognition for video?



}
