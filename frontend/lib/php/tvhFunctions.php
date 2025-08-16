<?php
/*
	shared lib for API calls to gogglebox / tv headend server
	it is used by wishlist daemon and gogglebox app on brainbox
	filename /lib/php/tvhFunctions.php
*/
//API - set hostname for tv server
$protocol = "http";
$tvhostname = "192.168.0.20";
$port = "9981";
$tvServerUser = "bbx"; 

# EPG
function searchEpgByTitle($title) {
	/*
	{
	"totalCount":2,
	"entries":[
		{
			"eventId":57239,
			"episodeId":31185,
			"episodeUri":"crid://www.channel4.com/42664/001",
			"channelName":"Film4",
			"channelUuid":"8996b0b2dd026333741e76e9dbdf613d",
			"channelNumber":"14",
			"start":1699986900,
			"stop":1699995000,
			"title":"Crocodile Dundee II",
			"subtitle":"(1988) Comedy. Paul Hogan returns as Mick, who uses his bushcraft to save his girlfriend (Linda Kozlowski) from a drug baron. Humour reflecting attitudes of the era.  [AD,S]",
			"summary":"(1988) Comedy. Paul Hogan returns as Mick, who uses his bushcraft to save his girlfriend (Linda Kozlowski) from a drug baron. Humour reflecting attitudes of the era.",
			"widescreen":1,
			"subtitled":1,
			"audiodesc":1,
			"genre":[16],
			"nextEventId":75539
		},
		{"eventId":40321,"episodeId":31185,"episodeUri":"crid://www.channel4.com/42664/001","channelName":"Film4+1","channelUuid":"208606f3fa3c6063adf8abffdc838c59","channelNumber":"47","start":1699990500,"stop":1699998600,"title":"Crocodile Dundee II","subtitle":"(1988) Comedy. Paul Hogan returns as Mick, who uses his bushcraft to save his girlfriend (Linda Kozlowski) from a drug baron. Humour reflecting attitudes of the era.  [AD,S]","summary":"(1988) Comedy. Paul Hogan returns as Mick, who uses his bushcraft to save his girlfriend (Linda Kozlowski) from a drug baron. Humour reflecting attitudes of the era.  [AD,S]","widescreen":1,"subtitled":1,"audiodesc":1,"genre":[16],"nextEventId":75436}
	  ]
	}
	*/

	global $protocol,$tvhostname,$port;
	//nb tvh is not clever enough to match it's to its
	//therefore it will not return a match for "Its a wonderful life" if the movie title is "It's a wonderful life"
	//this is problematic
	//there seems to be no way to change the bevaviour of tvh, so we have to correct the user's film input string
	// we must ABANDON  the search using tvh 

	$encodedTitle = urlencode( $title );
	$APIpath = "/api/epg/events/grid";
	$args = "?title=$encodedTitle&fulltext=0"; //if fulltext=1 return only exact title match
	$uri = "$protocol://$tvhostname:$port$APIpath$args";
	$json = file_get_contents( $uri );
	return $json;  //nb don't convert to arr, gogglebox api wants json
}
function searchEpgByEventID( $eventID ) {
	/*
		{
		  "totalCount": 1,
		  "entries": [
		    {
		      "eventId": 184243,
		      "episodeId": 221112,
		      "episodeUri": "crid://fp.bbc.co.uk/m/10AIN",
		      "serieslinkId": 29168,
		      "serieslinkUri": "crid://fp.bbc.co.uk/b_GW42L",
		      "channelName": "BBC Radio 2",
		      "channelUuid": "c20da8bcf752d7038179315a287c5a27",
		      "channelNumber": "702",
		      "start": 1701891000,
		      "stop": 1701892800,
		      "title": "Jo Whiley",
		      "subtitle": "Jo handpicks her favourite new music from all genres of the musical spectrum.",
		      "summary": "Jo handpicks her favourite new music from all genres of the musical spectrum.",
		      "genre": [
		        48
		      ],
		      "nextEventId": 221113 // THIS IS THE BIT WE NEED TO INVESTIGATE
		    }
		  ]
		}
	*/
	global $protocol,$tvhostname,$port;
	$APIpath = "/api/epg/events/load";
	$args = "?eventId=$eventID";
	$uri = "$protocol://$tvhostname:$port$APIpath$args";
	$json = file_get_contents( $uri );
	return $json;  //nb don't convert to arr, gogglebox api wants json
}
function getEPGtoday($limit,$start) {
	//args = limit is number of records to rtn, start = EPG db row to start from
	/*
	array(13) {
	  ["eventId"]=>
	  int(186393)
	  ["episodeId"]=>
	  int(186374)
	  ["episodeUri"]=>
	  string(29) "crid://www.itv.com/1001403209"
	  ["channelName"]=>
	  string(7) "ITVBe+1"
	  ["channelUuid"]=>
	  string(32) "37b8f038482d4c6953e3b0fb5d13b031"
	  ["channelNumber"]=>
	  string(2) "58"
	  ["start"]=>
	  int(1701403200)
	  ["stop"]=>
	  int(1701482400)
	  ["title"]=>
	  string(15) "This is ITVBe+1"
	  ["subtitle"]=>
	  string(96) "Programmes start at 2am. For the full ITVBe schedule, please go to ITVBe on Freeview channel 28."
	  ["summary"]=>
	  string(96) "Programmes start at 2am. For the full ITVBe schedule, please go to ITVBe on Freeview channel 28."
	  ["genre"]=> array(1) { [0]=> int(48) }
	  ["nextEventId"]=> int(161199)
	}
	*/
	global $protocol,$tvhostname,$port;
	$APIpath = "/api/epg/events/grid";
	$args = "?limit=$limit&start=$start";
	$uri = "$protocol://$tvhostname:$port$APIpath$args";
	$json = file_get_contents( $uri );
	return $json;  //nb don't convert to arr, gogglebox api wants json
}
function getEpgByGenreKey( $genreKey, $limit ) {
		/*
		{
		  "totalCount": 1021,
		  "entries": [
		    {
		      "eventId": 37047,
		      "episodeId": 28798,
		      "episodeUri": "crid://www.channel4.com/69358/001",
		      "channelName": "Film4+1",
		      "channelUuid": "208606f3fa3c6063adf8abffdc838c59",
		      "channelNumber": "47",
		      "start": 1697136600,
		      "stop": 1697144400,
		      "title": "Pacific Rim: Uprising",
		      "subtitle": "(2018) Sci-fi action sequel starring John Boyega. Earning a living as a J\u00E4ger pilot has been tough since the monstrous Kaiju were defeated. Until a bigger threat appears... Violence. [AD,S,W]",
		      "summary": "(2018) Sci-fi action sequel starring John Boyega. Earning a living as a J\u00E4ger pilot has been tough since the monstrous Kaiju were defeated. Until a bigger threat appears... Violence. [AD,S,W]",
		      "widescreen": 1,
		      "subtitled": 1,
		      "audiodesc": 1,
		      "genre": [16],
		      "nextEventId": 37327
		    },
		*/
	global $protocol,$tvhostname,$port;
	$path = "/api/epg/events/grid?contentType=$genreKey&limit=$limit";
	$json = file_get_contents("$protocol://$tvhostname:$port$path");
	return $json;
}

# recordings
function getFinishedRecordings() {
	// 	array(46) { 
	// ["uuid"]=> string(32) "dd31e84f437b982b3bad161e9675b1bf" 
	// ["start"]=> int(1697227200) 
	// ["start_real"]=> int(1697227050) 
	// ["stop"]=> int(1697230500) 
	// ["stop_real"]=> int(1697230920) 
	// ["duration"]=> int(3840) 
	// ["channel"]=> string(32) "dc1ffc0a1d13a3e3628f5975742570f2" 
	// ["channelname"]=> string(13) "GREAT! movies" 
	// ["disp_title"]=> string(15) "The Transporter" 
	// ["disp_subtitle"]=> string(108) "A British mercenary driver finds himself involved in a people-smuggling plot. Starring Jason Statham. (2002)" 
	// ["config_name"]=> string(32) "8116d81b9f604471ec434ba320f8806f" 
	// ["filename"]=> string(31) "/var/lib/hts/The Transporter.ts" 
	// ["errorcode"]=> int(0) 
	// ["errors"]=> int(0) 
	// ["data_errors"]=> int(2) 
	// ["dvb_eid"]=> int(0) 
	// ["fileremoved"]=> int(0) 
	// ["url"]=> string(40) "dvrfile/dd31e84f437b982b3bad161e9675b1bf" 
	// ["filesize"]=> int(778487320) 
	// ["status"]=> string(12) "Completed OK" 
	// ["sched_status"]=> string(9) "completed" 	
	global $protocol,$tvhostname,$port;

	$path = "/api/dvr/entry/grid_finished";
	$uri = "$protocol://$tvhostname:$port$path";
	$finished = file_get_contents( $uri ); //json str
	$finishedArr = json_decode( $finished, true );
	$recordings = $finishedArr['entries'];
	return $recordings;
}
function deleteFinishedRecording( $uuid ) {
	global $protocol,$tvhostname,$port;
	$path = "/api/dvr/entry/remove?uuid=$uuid";
	$uri = "$protocol://$tvhostname:$port$path";
	$json = file_get_contents( $uri );
	//returns {}
}
function getScheduledRecordings() {
	global $protocol,$tvhostname,$port;
		/*
			{
			  "entries": [
			    {
			      "uuid": "3d19fb0186f763c9a6db75c45242bed4",
			      "start_real": 1697230650,
			      "stop_real": 1697239320,
			      "sched_status": "scheduled",

			      "enabled": true,
			      "start": 1697230800,
			      "start_extra": 2,
			      "stop": 1697238900,
			      "stop_extra": 7,
			      "duration": 8640,
			      "channel": "b8c0bc548d4a300b795c91a53ff20eab",
			      "channelname": "E4",
			      "title": {
			        "eng": "Venom"
			      },
			      "disp_title": "Venom",
			      "subtitle": {
			        "eng": "(2018) Dark sci-fi action starring Tom Hardy as Marvel's anti-hero. A reporter becomes inhabited by a ferocious extraterrestrial. With Michelle Williams. Violent horror/strong language.  [AD,S]"
			      },
			      "disp_subtitle": "(2018) Dark sci-fi action starring Tom Hardy as Marvel's anti-hero. A reporter becomes inhabited by a ferocious extraterrestrial. With Michelle Williams. Violent horror/strong language.  [AD,S]",
			      "disp_description": "",
			      "pri": 2,
			      "retention": 0,
			      "removal": 0,
			      "playposition": 0,
			      "playcount": 0,
			      "config_name": "8116d81b9f604471ec434ba320f8806f",
			      "creator": "192.168.0.10",
			      "filename": "",
			      "errorcode": 0,
			      "errors": 0,
			      "data_errors": 0,
			      "dvb_eid": 0,
			      "noresched": false,
			      "norerecord": false,
			      "fileremoved": 0,
			      "autorec": "",
			      "autorec_caption": "",
			      "timerec": "",
			      "timerec_caption": "",
			      "parent": "",
			      "child": "",
			      "content_type": 0,
			      "broadcast": 0,
			      "url": "",
			      "filesize": 0,
			      "status": "Scheduled for recording",
			      "duplicate": 0,
			      "comment": "Created by dream Player for TVheadend"
			    },  ...			  
			 ],
			 "total": 2
			}
		*/
	$APIpath = "api/dvr/entry/grid_upcoming?sort=start";
	$uri = "$protocol://$tvhostname:$port/$APIpath";
	$json= file_get_contents( $uri );
	$arr = json_decode( $json, true );
	$scheduled = $arr['entries'];
	return $scheduled;
}
function setRecording( $event_id, $config_uuid ) {
	# FIXME don't we have to say how many min before and after sch time to start and stop rec?
	global $protocol,$tvhostname,$port;
	$path = "/api/dvr/entry/create_by_event?event_id=$event_id&config_uuid=$config_uuid";
	$uri = "$protocol://$tvhostname:$port$path";
	$json = file_get_contents( $uri );

	return $json;
	//rtns uuid of recording
	//{"uuid":["f91b89aee731548a31b20ffc793e487b"]} I don't think i need this
}
//util
function getDvrConfigs() {
	global $protocol,$tvhostname,$port;
		/*
			{
			  "entries": [
			    {
			      "uuid": "8116d81b9f604471ec434ba320f8806f",
			      "storage": "/var/lib/hts",
			      "skip-commercials": true,
			      "directory-permissions": "0775",
			      "file-permissions": "0664",
			      "storage-mfree": 1000,
			      "storage-mused": 0,
			      "enabled": true,
			      "name": "",
			      "profile": "fdeb880a2b18969fcd630de5ce5489e0",
			      "cache": 1,
			      "retention-days": 2147483646,
			      "removal-days": 2147483647,
			      "clone": true,
			      "rerecord-errors": 0,
			      "warm-time": 30,
			      "pre-extra-time": 0,
			      "post-extra-time": 0,
			      "epg-update-window": 86400,
			      "epg-running": false,
			      "autorec-maxcount": 50,
			      "autorec-maxsched": 0,
			      "charset": "ASCII",
			      "tag-files": true,
			      "pathname": "$t$n.$x",
			      "day-dir": false,
			      "channel-dir": false,
			      "title-dir": false,
			      "channel-in-title": false,
			      "date-in-title": false,
			      "time-in-title": false,
			      "episode-in-title": false,
			      "subtitle-in-title": false,
			      "omit-title": false,
			      "clean-title": false,
			      "whitespace-in-title": false,
			      "windows-compatible-filenames": false
			    }
			  ],
			  "total": 1
			}
		*/
	$path = "/api/dvr/config/grid";
	$json = file_get_contents("$protocol://$tvhostname:$port$path");
	return $json;
}
?>