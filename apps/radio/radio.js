/*
    radio.js
*/

//global to hold all fetched data about the selected station
const userAgentDescription = "Brainbox Home Server Radio app 0.4";

//usage: stationData = new Object( stationData )
var stationData = { 
	"url":"",
	"stationName":"",
	"uuid":"",
	"homepage":"",
	"language":"",
	"country": "",
	"tags":"",
	"icon":""
};

let apiUrls 	= [];
let selectedUrl = null; // "de2.api.radio-browser.info";
let countryCode = "GB"; // FIXME should be chosen by user and saved in local storage
let selectedFilter; //flag for which station filter is selected if any
let lastNowPlaying = '';
let nowPlayingInterval = null; // a flag to prevent multiple calls to setInterval(getNowPlaying)
const nowPlayingPingMS = 60000; //60 sec
let nowPlayingArtist; //hold the curr artist
let nowPlayingSong; // for curr playing song

//urls
let serversUrl = "https://all.api.radio-browser.info/json/servers";

//elements
var radioPlayer 		= document.getElementsByTagName('audio')[0];
var stations 			= document.getElementById('stations-select');
var favourites 			= document.getElementById('favourites-select');
let serverSelectList 	= document.getElementById('server-select');
let chooseFilter 		= document.getElementById('choose-filter');
let filterSelect 		= document.getElementById('filter-select');
let nowPlayingElem		= document.getElementById('now-playing');
let nowPlayingContainer = document.getElementById('now-playing-container');

// let countrySelect =document.getElementById('country-select');
// let genreSelect =document.getElementById('genre-select');
// let languageSelect = document.getElementById('language-select');
let addToFavourites  	=document.getElementById('add-to-favourites');
let removeFromFavourites =document.getElementById('remove-from-favourites');
let voteBtn 			= document.getElementById('vote');
//station ui
let stationInfoSection 	= document.getElementById('station-info');
let stationIcon 		= document.getElementById('station-icon');
let stationLink 		= document.getElementById('station-link');
let stationNameElem 	= document.getElementById('station-name');
let	stationLanguage 	= document.getElementById('station-language');
let	stationCountry 		= document.getElementById('station-country');
let	stationGenre 		= document.getElementById('station-genre');

//on load
window.addEventListener('DOMContentLoaded', async e => {
		
  	//add css (function in homeServer.js)
	createCSSlinks(radioCSS); // common.js
	//set the tab title
	document.title = "Radio"

	//hide current station and now playing
	hideStationInfo();
	hideNowPlaying();

	//get a list of radio station servers
	apiUrls = await getAllServers();
	if( apiUrls ) {
		console.info("got a list of servers", apiUrls);
		//write them to a select list
		writeServersToSelectList(serverSelectList);		
		//select the first one
		selectedUrl = apiUrls[0]['name'];
		console.info("selected this url for a starting point", selectedUrl);
		console.info("its IP address is", apiUrls[0]['ip']);
		//set the server select list to this one
		serverSelectList.value = selectedUrl;

	} else {
		showSnackBar("cannot fetch servers" ,3);
		console.info("cannot fetch a list of alternative servers");
	}

	//create listener for the change server button
	document.getElementById('select-server-btn').addEventListener('click', changeUrl );

	await getStationList(countryCode);

	console.log('fetching favourites data');
	await getFavourites();

	//set radio station icon to default
	document.getElementById('station-icon').src = iconDefault;

	//report our success
	console.log("radio.js loaded")
});

// before unload
window.addEventListener('beforeunload', async e => {
	radioPlayer.pause();
	console.info('pausing media stream')
	
});

//loaded meta data listener
radioPlayer.addEventListener( "loadedmetadata", e => {
	if( debugRadio ) console.log("loaded audio metadata event fired")
});

//canplay listener
radioPlayer.addEventListener( "canplay", async function () {
	if( debugRadio ) console.info('canplay event fired, playing stream')
	radioPlayer.play();

	//call get now playing function
	await getNowPlaying();
	//show track info
	showNowPlaying();

	//show station info
	showStationInfo();

	// Set timer only if not already set
	resetNowPlayingTimer();
	if (!nowPlayingInterval) { //global flag
		nowPlayingInterval = setInterval(getNowPlaying, nowPlayingPingMS );
	}
	//ping src db to notify it of using this station
	await notifyDbMaintainer( stationData.uuid );

});

//when user wants to change the filter (language, country, genre )
chooseFilter.addEventListener('change', async e => {
	
	let url, optionList, jsonObj;

	switch( e.target.value ){
		
		case 'language':
			//get a list of languages
			url = `https://${selectedUrl}/json/languages`;
			//languageSelect.style.display = "block";
			jsonObj = await pingStationDb( url );
			optionList = jsonObj.map( createList ).join('\n');
			filterSelect.innerHTML = optionList;
			selectedFilter = "language";
			break;
		case 'country':
			//get a list of countries
			url = `https://${selectedUrl}/json/countries`;
			// countrySelect.style.display = "block";
			jsonObj = await pingStationDb( url );
			optionList = jsonObj.map( createList ).join('\n');
			filterSelect.innerHTML = optionList;
			selectedFilter = "country";
			break;
		case 'genre':
			//get a list of genres
			url = `https://${selectedUrl}/json/tags`;
			// genreSelect.style.display = "block";
			jsonObj = await pingStationDb( url );
			optionList = jsonObj.map( createList ).join('\n');
			filterSelect.innerHTML = optionList;
			selectedFilter = "genre";
			break;
	}

	function createList( data ){
		// nb .name from the radio db, I use stationName elesewhere
		return `<option value=${data.name} >${data.name}</option>`;
	}
});

//fetch by filter
filterSelect.addEventListener("change", async e => {
	let optionChosen = e.target.value;
	var url, jsonObj, optionList;

	if( selectedFilter == "country" ) {
		console.log(`trying to get a list of stations for country ${optionChosen}`);
		url = `https://${selectedUrl}/json/stations/bycountry/${optionChosen}`;
	}
	if( selectedFilter == "genres" ) {
		console.log(`trying to get a list of stations for tags ${optionChosen}`);
		url = `https://${selectedUrl}/json/stations/bytag/${optionChosen}`;
	}
	if( selectedFilter == "language" ) {
		console.log(`trying to get a list of stations for languages ${optionChosen}`);
		url = `https://${selectedUrl}/json/stations/bylanguage/${optionChosen}`;
	}
	console.log('using this url ', url )
	jsonObj = await pingStationDb( url );
	console.log('got data', jsonObj );
	//write option list
	optionList = jsonObj.map( createStationOption ).join('\n');
	//append to id=stations
	stations.innerHTML = optionList;
}); 

//play after selecting a station
stations.addEventListener('change', changeStationUI );

/* FAVOURITES */
favourites.addEventListener('change', async e => {
	//e is the select list, not the selected element
	changeStationUI(e);
	//update favourites
	await incrementFavourites( stationData.uuid );
});
addToFavourites.addEventListener('click', addFavourite );
removeFromFavourites.addEventListener('click', deleteFavourite );

/* VOTING */
voteBtn.addEventListener('click', addVote );

async function changeStationUI(e) {
	if( debugRadio ) console.info("changing station", e.target );	

	//hide current station while we change
	hideStationInfo();
	hideNowPlaying();

	//clear stationData obj
	stationData = new Object(stationData); //this works
	//save selected station data from select list to obj
	let selectedOption 		= e.target.options[e.target.selectedIndex]
	stationData.stationName = selectedOption.text;  
	stationData.url 		= selectedOption.value
	stationData.uuid 		= selectedOption.dataset.uuid;
	stationData.homepage 	= selectedOption.dataset.homepage;
	stationData.country		= selectedOption.dataset.country;
	stationData.language 	= selectedOption.dataset.language;
	stationData.tags 		= selectedOption.dataset.tags;
	stationData.icon 		= (selectedOption.dataset.icon) ? selectedOption.dataset.icon : iconDefault;
	if ( debugRadio ) console.info("station data", stationData)
	
	//write data to html
	stationNameElem.textContent = stationData.stationName;
	if(typeof stationData.icon == 'undefined') {
		stationIcon.src = iconDefault;
	} else {
		stationIcon.src = convertProtocol( stationData.icon );
	}	
	if(typeof stationData.homepage == 'undefined') {
		stationLink.classList.add("hidden");
	} else {
		stationLink.href = stationData.homepage;
		stationLink.classList.remove("hidden");
	}
	if ( typeof stationData.language == 'undefined') {
		stationLanguage.classList.add("hidden");
	} else {
		stationLanguage.textContent = stationData.language;
		stationLanguage.classList.remove("hidden");
	}
	if ( typeof stationData.country == 'undefined') {
		stationCountry.classList.add("hidden");
		stationCountry.textContent 	= stationData.country;
	} else {
		stationCountry.textContent = stationData.language;
		stationCountry.classList.remove("hidden");
	}
	if ( typeof stationData.tags == 'undefined') {
		stationGenre.classList.add("hidden");

	} else {
		stationGenre.textContent 	= stationData.tags;
		stationGenre.classList.remove("hidden");
	}	
	

	//set the audio src to the url selected 
	//THIS SHOULD TRIGGER canplay event
	setRadioSource( stationData.url );

	//display of station and now playing is controlled in "canplay" listener	
}
function showStationInfo(){
	stationInfoSection.classList.remove('hidden');
}
function hideStationInfo(){
	stationInfoSection.classList.add('hidden');
}
function hideNowPlaying(){
	nowPlayingContainer.classList.add('hidden');
}
function showNowPlaying() {
	nowPlayingContainer.classList.remove('hidden');
}
function writeServersToSelectList(serverSelectList){
	//apiUrls is global
	for( i=0; i<apiUrls.length; i++ ){
		let option = document.createElement('option');
		option.value = apiUrls[i].name;
		option.textContent = apiUrls[i].name;
		serverSelectList.appendChild(option);
	}
}
async function changeUrl(){
	//set the global value to the new value
	selectedUrl = serverSelectList.value; //global

	//make a call to the new url
	await getStationList(countryCode);
}
async function getStationList(countryCode){

	//get stations based on server location	
	console.info(`fetching stations for ${countryCode}`)
	let url = `https://${selectedUrl}/json/stations/bycountrycodeexact/${countryCode}`
	let jsonObj = await pingStationDb( url );
	if( jsonObj ) {
		console.info("data fetched, writing to station list");
		//add first option
		var first = document.createElement('option')
		first.text = "Choose station"
		first.selected =true
		stations.add( first ); //nb useful method
		//write option list
		jsonObj.forEach( createStationOption )

	} else {
		showSnackBar("Cannot fetch stations, please select a different server", 3);
		console.log("failed to fetch radio stations from remote server, we really ought to save them locally too");
	}
}
//favs
async function getFavourites() {
	var serverData = new Object();
	serverData.command = "fetch-favourites";
	let json = await sendFormData( radioEP, serverData );
	if( json.errors == 'none') {
		//add first option, nb def above
		var first = document.createElement('option')
		first.text = "Choose station"
		first.selected =true
		favourites.add( first );
		json.data.forEach( createFavouritesOption );
	} else {
		showSnackBar("There was a problem fetching your favourite stations", 3);
		console.error('error fetching favourites, data is ', json.data )
	}	
}
async function deleteFavourite() {
	//validate
	if(! stationData.uuid ) {
		console.log("cannot delete a favourite, nothing selected");
		return;
	}
	let serverData = new Object();
	serverData.command = "delete-favourite";
	serverData.uuid = stationData.uuid;
	console.log("sending delete fav data", serverData);
	const json = await sendFormData( radioEP, serverData );
	if( json.errors == 'none' ) {
		//rm from select list
		let x = document.querySelector('#favourites-select')
		x.remove(x.selectedIndex)
		showSnackBar("Favourite deleted", 3 );
	} else {
		showSnackBar("Not removed - how disappointing", 3);
	}
}
async function addFavourite() {
	//validate
	if(! stationData.uuid ) {
		console.log("cannot add a favourite, no radio channel selected");
		return;
	}
	//is it already a fav?
	if( favourites[favourites.selectedIndex].dataset.uuid == stationData.uuid ) {
		console.log("already a favourite, pay attention");
		return;
	}
	//add the command to station data obj global
	stationData.command = "add-favourite";
	let formData = new FormData()	
	//add data to formData obj
	objectToFormData( formData, stationData );
	const json = await sendFormData( radioEP, formData );
	if( json.errors == 'none' ) {
		console.log(`added to fav, and got this response`)
		//add to the select list
		createFavouritesOption( stationData )
		showSnackBar( "added to favourites", 3 );
	} else {
		showSnackBar("Could not add to favourites", 3 );
	}
}
function createFavouritesOption( data ){
	let option = document.createElement('option')
	option.text = data.stationName
	option.value = data.url
	option.setAttribute('data-id', data.id ); //tb row id
	option.setAttribute('data-uuid', data.uuid )
	option.setAttribute('data-icon', data.icon )
	favourites.add( option ) // 'favourites' is global
}
async function incrementFavourites( uuid ) {
	const serverData = new Object();
	serverData.command = "increment-favourites";
	serverData.uuid = uuid;
	const json = await sendFormData( radioEP, serverData );
	if( json.errors == 'none' ) {
		if( debugRadio ) console.info("favourites incremented"); 
	} else {
		if(debugRadio) console.error("favourites NOT incremented");
	}
}

async function addVote() {
	//validate
	if( ! stationData.uuid ) {
		showSnackBar("You cannot vote for no station",3);
		if( debugRadio) console.info("please grow up");
		return;
	}
	let url = `https://${selectedUrl}/json/vote/${stationData.uuid}`;
	if( debugRadio) console.log(`voting on this url ${url}`);
	let res = await pingStationDb( url );
	if( debugRadio) console.log(`voted and got this response`);
	if( debugRadio) console.log( res );
	showSnackBar( "vote recorded", 3);
}
/* ping function used by all buttons  */
async function pingStationDb( url ) {

	//nb the db maintainer is looking for a user agent string in the headers
	// def as a const in this script
	let request = { 
		headers: 
			{
			'User-Agent': userAgentDescription,
			'Content-type': 'application/json; charset=utf-8'
			} 
		}
	let res = await fetch( url, request );
	if( res.ok ) {
		let jsonObj = await res.json();
		return jsonObj;
	}
	return false;
}
function convertProtocol( url ) {
	//convert http to https
	if( url.match(/http:/)) {
		url = url.replace("http:", "https:");
	}
	return url;
}
async function setRadioSource(url) {

	//set secure https
	url = convertProtocol( url ); //http => https
	//added with help of chatgpt mar 2025
	if( url.match(/m3u8/)) {
		if (Hls.isSupported()) {
	        var hls = new Hls();
	        hls.loadSource(url); //HLS web resource
	        hls.attachMedia(radioPlayer); //audio elem
	        hls.on(Hls.Events.MANIFEST_PARSED, function () {
	            radioPlayer.play();
	        });
	    } else if (radioPlayer.canPlayType('application/x-mpegURL')) {
	        // Fallback for Safari
	        radioPlayer.src = url;
	        radioPlayer.play();
	    } else {
	    	showSnackBar("Can't play this station", 4);
	        if( debugRadio) console.error("HLS not supported in this browser.");
	    }
	} 
	else {
		//not HLS, use vanilla url
		radioPlayer.src = url;
	}
}
function createStationOption( stationData ){
	//FIXME check url for m3u8 file, they can't be played in Firefox or Chrome or Edge desktop tho mobile support seems good
	//https://caniuse.com/?search=M3U8

	//nb public db provides stationData.name, I use stationName in my db
	let option = document.createElement('option')
	option.text = stationData.name
	option.value = stationData.url_resolved
	option.setAttribute('data-stationname', stationData.name )	
	option.setAttribute('data-uuid', stationData.stationuuid )
	option.setAttribute('data-icon', stationData.favicon )
	option.setAttribute('data-country', stationData.country )
	option.setAttribute('data-language', stationData.language )
	option.setAttribute('data-tags', stationData.tags )
	option.setAttribute('data-homepage', stationData.homepage )
	stations.add( option ) //global 'stations'
}
async function notifyDbMaintainer( uuid ) {
	let url = `https://${selectedUrl}/json/url/${uuid}`;
	const res = await pingStationDb( url );
	//TODO check this is the right way to return selected stations to db maintainer
	if( debugRadio && res ) console.log('informed the db maintainer of the station selected, got a response', res );
}
async function getAllServers(){
	let url = serversUrl;
	const req = await fetch(url);
	// const req = await fetch(url, 
	// 	{
	// 	    method: 'GET',
	// 	    mode: 'no-cors'
	// 	}
	// )
	if( debugRadio ) console.info(req);
	if(req.ok){
		let json = await req.json();
		// an array[{"ip": "ip address","name": "domain name"},{"ip": "ip address","name": "domain name"}]
		return json; 
	}
	return false;
}
async function getNowPlaying() {
	try {
		const serverData = {
			command: "get-now-playing",
			url: stationData.url
		};
		const json = await sendFormData(radioEP, serverData);

		if (json.errors === "none") {
			console.info("now playing", json.nowPlaying);
			let cleanStr = cleanUpNowPlayingStr(json.nowPlaying);
			nowPlayingElem.textContent = cleanStr;
			//get the artist and song
			let bits = parseNowPlaying(cleanStr);
			nowPlayingArtist = bits.artist;
			nowPlayingSong = bits.song;
		} else {
			nowPlayingElem.textContent = "Not sure really";
			console.log(json);
		}
	} catch (err) {
		console.error("Fetch failed:", err);
		nowPlayingElem.textContent = "Connection error";
	}
}
function cleanUpNowPlayingStr(str){
	//remove &amp:
	str = str.replace("&amp;","&",str);
	return str;
}
//simpler vv of parseNowPlaying()
// function parseNowPlaying(str) {
// 	const parts = str.split(/\s-\s/);
// 	if (parts.length === 2) {
// 		return {
// 			song: parts[0].trim(),
// 			artist: parts[1].trim()
// 		};
// 	}
// 	// fallback if it doesn't match the pattern
// 	return {
// 		artist: '',
// 		song: str.trim()
// 	};
// }
function parseNowPlaying(str) {
	const original = str.trim();

	// Common delimiters
	const delimiters = [' - ', ' – ', ': ', ' | ', ' by '];

	for (let delimiter of delimiters) {
		const parts = original.split(delimiter);

		if (parts.length === 2) {
			const [first, second] = parts.map(p => p.trim());

			// Heuristic: if one part is very short, it's probably the artist
			// or assume second is artist by your original rule
			const isLikelyArtist = second.length <= 4 || /\b(feat\.?|vs\.?)\b/i.test(second);

			return {
				song: first,
				artist: second
			};
		}
	}

	// Fallback: single string, assume it's a song
	return {
		artist: '',
		song: original
	};
}

function resetNowPlayingTimer() {
	if (nowPlayingInterval) {
		clearInterval(nowPlayingInterval);
		nowPlayingInterval = null;
	}
}
