/* BRAINBOX JS function    */
//FIXME extend this list to all const EP urls
/*	this script does the important thing of running an init for
	serverObj
	connectionObj
	deviceObj
	it collects status data about each, which is avail for all apps
 */

var debugging = true;

const sharingEP = "/sharing/ep.php";

const datakeyEP = "https://datakey.io/api/ep.php";
const statusEP = "/cgi/register.php"; // located @ /usr/local/bin/cgi/

var serverObj = {}; //holds signedIn, timeRemaining, insideLAN properties
var connectionObj = {} // holds connection data, connType,rtt,downlink, client ip
var deviceObj = {}; // info about the device and client browser

var hasChanged = false;
var params = {};

//browser compat video formats - usage eg /apps/movies/rip.js
const videoFormats = ["mp4","webm","m4v","ogv"];
const audioFormats = ["m4a","mp3","opus","ogg"]; //widely support, no flac please
var shortMonthNames = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
var longMonthNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];
var shortWeekdays = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
var longWeekdays = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];

//I am putting this here because it may be part of web store functions 
//at present it is only used in homebooks/cards.js
var cardProviders = ["Visa", "Delta", "Electron", "Mastercard", "Maestro", "Amex", "Diners Card"];

const permissionsArr = [ ["Read & change","rw"], ["Just read","r-"] ];

//detect an input - this prob doesn't belong here
// document.addEventListener('input', function() {
// 	if( hasChanged === false ) {
// 		hasChanged = true;
// 		console.info("you have changed an input");	
// 	}
// });

async function initDevice() {

	var online = checkOnlineStatus();
	if( online ) {
		await checkSignedinStatus();
		await getNotifications();
	}

	initDeviceData();
	//force portrait except on movie player
	// FIXME   ************** TURN THIS OFF , WAIT UNTIL the webapp manifest.json allows the webapp to
	// rotate, it was changed to orientation: any on 7 Oct.
	// it may take 24 hours for chrome to reinstall the new manifest.json, per the docs
	// when the webapp rotates on the home page, we can use orientation API to force portrait on all
	// except movie player page, ( and any other video , the logic could search for a <video> element which 
	// would be better than specifying script names )
	// if( window.location.href.match(/moviesPlayer.php/) == null ) {
	// 	console.info("applying orientation correction, forcing portrait")
	// 	initOrientation();
	// }
	initGeolocation();
	initVibrate();
	initConnectionData();
	initBackgroundFetch();
	//await initPeriodicSync();
	console.info("device data is ", deviceObj );
	console.info("connection obj is ", connectionObj );
	console.info("auth object is ", serverObj );

	//update the navbar html to show status
	document.querySelector('#connection-status').textContent = `Time left: ${serverObj.timeRemaining} (${serverObj.secure})`;

	//create some elements which are in use on every page
	//create snackbar if not exists
	if( !document.querySelector('#snackbar') ) {
		var bar = document.createElement('div');
		bar.id = "snackbar";
		if( document.querySelector('#main') ) {
			document.querySelector('#main').appendChild(bar);	
		} 
		else {
			document.body.appendChild(bar);	
		}
	}
	//do the same for a modal for items 
	if( !document.querySelector('#modal-container') ) {
		var bar = document.createElement('div');
		bar.id = "modal-container";
		if( document.querySelector('#main') ) {
			document.querySelector('#main').appendChild(bar);	
		} 
		else {
			document.body.appendChild(bar);	
		}
	}
	//DITTO for datalist
	if( !document.querySelector('#datalist-container') ) {
		var bar = document.createElement('DATALIST');
		bar.id = "datalist-container";
		if( document.querySelector('#main') ) {
			document.querySelector('#main').appendChild(bar);	
		} 
		else {
			document.body.appendChild(bar);	
		}
	}
	//ditto for add-modal
	if( !document.querySelector('#add-container') ) {
		var bar = document.createElement('div');
		bar.id = "add-container";
		if( document.querySelector('#main') ) {
			document.querySelector('#main').appendChild(bar);	
		} 
		else {
			document.body.appendChild(bar);	
		}
	}
	//DITTO for sign-in modal
	if( !document.querySelector('#signin-container') ) {
		var bar = document.createElement('div');
		bar.id = "signin-container";
		if( document.querySelector('#main') ) {
			document.querySelector('#main').appendChild(bar);	
		} 
		else {
			document.body.appendChild(bar);	
		}
	}
	//ditto for signed out warning container
	if( !document.querySelector('#warning-container') ) {
		var bar = document.createElement('div');
		bar.id = "warning-container";
		if( document.querySelector('.subTitleHeader') ) {
			//append it under sub title header div
			//document.querySelector('.subTitleHeader').appendChild(bar);
			document.querySelector('.subTitleHeader').insertAdjacentElement('afterend', bar );
		} 
		else {
			document.body.appendChild(bar);	
		}
	}
	//ditto for spinner container
	if( !document.querySelector('#spinner-container') ) {
		var bar = document.createElement('div');
		bar.id = "spinner-container";
		if( document.querySelector('main') ) {
			document.querySelector('main').appendChild(bar);
		} 
		else if(document.querySelector('#main')) {
			document.querySelector('#main').appendChild(bar);
		} 
		else {
			console.error("can't add spinner container using initDevice() in hs.js");
		}
	}
	//FIXME 
	//could write footer here, and navbar ??
}

//speak the words => may only belong on the index page in index.js, but it might be used elsewhere
function speakTheWords(wordString) {

	if ('speechSynthesis' in window) {

		//var voices = window.speechSynthesis.getVoices();
		var speakingVoice = new SpeechSynthesisUtterance();
		//speakingVoice.voice = voices[1];
		speakingVoice.voiceURI = 'native';
		speakingVoice.volume = 1; // 0 to 1
		speakingVoice.rate = 0.7; // 0.1 to 10
		speakingVoice.pitch = 1; //0 to 2
		speakingVoice.text = wordString;
		speakingVoice.lang = 'en-Uk';

		window.speechSynthesis.speak(speakingVoice);

	}
}
//get data from url
function getUrlData() {
	//rtns an obj with params as properties
	var params = new Object;

	//window.location.search is empty string if there is no query in the url
	if( window.location.search != '' ) {
		var erica = new URLSearchParams( window.location.search );
		erica.forEach(function( value, key ) { //nb args are this way round!
			params[key] = value;
		});
		return params;
	}
	return false;
}
//DATALIST -- populate a datalist for a given element when typing in a search box
async function getDatalist( q, command, datalistElem, ep ) {

	//fetch matches for search str
	let fetchUrl = `${ep}?command=${command}&q=${q}`;
	console.log('fetching at this url ', fetchUrl );
	const res = await fetch( fetchUrl );
	if( res.ok ) {
	  //rtns an array called data, with id,description
	  const json = await res.json();
	  console.debug('got data');
	  //console.debug(jsonObj.data)
	  if(json.errors == 'none') {
		//clear datalist
		datalistElem.innerHTML = '';
		json.data.forEach(writeDatalist);
		//let dataStr = jsonObj.data.map( writeDataList ).join('\n');
		//datalistElem.innerHTML = dataStr;
  
	  }
	} else {
	  const text = await res.text();
	  console.log('raw response is ',text);
	}

	function writeDatalist( data ) {
		//map all id and descr variations onto 2 fixed var
		let description = ''
		let id = ''
		//handle password particulars
		if( data.passwordID ) {
			//console.debug('writing datalist for password')
			//console.debug('data obj is ', obj)
			id = data.passwordID;
			description = data.siteName;
		}
		//handle people
		if( data.personID ) {
			//console.debug('writing datalist for contact')
			//console.debug('data obj is ', obj)
			id = data.personID;
			description = data.personName;
		}
		//handle email
		if( data.toEmail ) {
			id = data.personID;
			description = data.toEmail;
		}
		//handle do		
		if( data.documentID ) {
			id = data.documentID;
			description = data.description;
		}

		//handle photos

		//create the options and append
		var opt = document.createElement('option');
		opt.value = description; //nb not the is, this is what is displayed when selected
		opt.textContent = description;
		opt.dataset.id = id;
		datalistElem.appendChild(opt);	

		//return `<option value="${description}" data-id="${id}" >${description}</option>`
	} //end writeDataList
	
}

/* ###### get address detail into a datalist with AJAX TODO which page is this on ??? */
function getAddressData(str1,str2) {
	if (str1 == "") {
		document.getElementById("addressDatalist").innerHTML = "";
		return;
	} 
	else {
		xmlhttp = new XMLHttpRequest();
		xmlhttp.onreadystatechange = function() {
			if (this.readyState == 4 && this.status == 200) {
				 document.getElementById("addressDatalist").innerHTML = this.responseText;
			}
		};
		xmlhttp.open("GET","/getAddressDetail.php?detail="+str2+"&name="+str1,true);
		xmlhttp.send();
	}
}
//toggle viz of an elem by id
function toggleModal( id ) {

	var elem = document.getElementById(id)

	if( elem.style.display == "none") {
		elem.style.display = "block"
		console.log('showing the element with id ' + id)
	} else {
		elem.style.display = "none"
		console.log('hiding the element with id ' + id)
	}
}
//TOGGLE CLASSES  hide or reveal elements with class=classname
function toggleViz(name) {
    var x = document.getElementsByClassName(name);
    z = x.length;
  
    for(i=0; i< z; i++) {
	   if(x[i].style.display == 'block') { 
		x[i].style.display = 'none';
	   }
	   else {
		x[i].style.display = 'block';	
	  }
    }
}
/* show new THIS CAN BE GENERALISED  TODO use toggleViz */
function showNew(elem){

	if(elem.value == 'new') {
		document.getElementById('new').style.display = "block"
	}
	else {
		document.getElementById('new').style.display = "none"
	}
}
//pass the id of the div to reveal it 
function revealNewDiv(obj,divToReveal) {
	
	var txt = obj.options[obj.selectedIndex].value;
	var elem = document.getElementById(divToReveal);

	if(txt.match(divToReveal)) {
		elem.style.display = 'block';
	} else {
		elem.style.display = 'none';

	}
}
//fs upload, put filename into subject element
function showname( fileInputElem, subjectInput ) {

	let subject = fileInputElem.files.item(0).name
	//rm underscore and tack
	subject = subject.replace(/[-_]/g," ")
	//remove file extension
	subject.substring(0, subject.length -4)
	//add edit file name to subject input elem
	subjectInput.value = subject
}
//fs upload, show a spinner while uploading
function startSpinner( parent, message ) {
	//styling is in hs.css 
	var outerDiv = document.createElement('div');
	outerDiv.id = "spinner";
	//create an inner div with icon and text
	var innerDiv = document.createElement('div');
	var heading = document.createElement('h2');
	heading.textContent = message;
	var icon = document.createElement('i');
	icon.classList.add("fa");
	icon.classList.add("fa-circle-o-notch");
	icon.classList.add("fa-spin");
	//add them all up
	innerDiv.appendChild(icon);
	innerDiv.appendChild(heading);
	outerDiv.appendChild(innerDiv);
	//append to supplied parent
	parent.appendChild(outerDiv);
	/*
	expected output
	<div style="position:fixed;z-index: 2;top:0; left:0; bottom:0; right:0;background:rgba(0,0,0,.5);" >
		<div style="position:absolute;left:50%;top:50%;">
		   <i class="fa fa-circle-o-notch fa-spin" style="color:white;font-size:80px;"></i>
		  <h2 class="bb-padding" >Files can be large... this may take a while!</h2>
		</div>
	</div>
	 */	

}
function stopSpinner( parent ) {

	removeChildren( parent );

}
//TODO ditto, used many times
function displayWhat(obj,id1,id2) {
	txt = obj.options[obj.selectedIndex].value;
	document.getElementById(id1).style.display = 'none';
	document.getElementById(id2).style.display = 'none';
	if ( txt.match(id1) ) {
		document.getElementById(id1).style.display = 'block';
	}
	if ( txt.match(id2) ) {
		document.getElementById(id2).style.display = 'block';
	}
}

function toggleVizWithId(id) {
	//console.debug('trying to toggle elem with id=', id )
	let x = document.getElementById(id)	
	if (x.style.display == "block") {
		x.style.display = "none";
	} else {
		x.style.display = "block";
	}
}
function toggleClass( id, fromClass, toClass ) {

	let elem = document.getElementById(id)
	elem.classList.add( toClass )
	elem.classList.remove( fromClass )
}
//FIXME this may be irrel
function onError( err ) {
	console.error( err )
}
/* homemade slider toggle, css in homeserver.css see groceriesApp and groceries.js for usage */
function toggleSlider(e) {
	if( e.classList.contains('selected') ){
		e.classList.remove('selected')
	} else {
		e.classList.add('selected')
	}
}		
//snackbar
function showSnackBar( text, n ) {
	//console.debug('calling snackbar function')
	//the ui must have an elem with id=snackbar to match the css
	//nb the .showSnackbar class includes animation and visibility it is in /lib/css/hs/homeServer.css
	let snackbar = document.getElementById( 'snackbar' )
	snackbar.style.zIndex = 5
	snackbar.classList.add('show')
	snackbar.textContent = text;
	setTimeout(function(){ snackbar.classList.remove('show'); }, n * 1000 );
}

// ~~~~~~~~~~~~~~~~~~~~  UI functions ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~


// DATE FUNCTIONS ########################################################################
//generate a timestamp in str format yyyy-mm-dd HH-ii-ss format
function getTimestampForDb() {	
	let dateObj = new Date()
	let yr = dateObj.getFullYear();
	let mo = appendLeadingZeros( dateObj.getMonth()+1 );
	let dy = appendLeadingZeros( dateObj.getDate() );
	let hr = appendLeadingZeros( dateObj.getHours() );
	let mi = appendLeadingZeros( dateObj.getMinutes() );
	let se = appendLeadingZeros( dateObj.getSeconds() );
	return `${yr}-${mo}-${dy} ${hr}:${mi}:${se}`;

}
function renderYearsOptions(container, howManyYears) {
    var currentYear = new Date().getFullYear();
    for( var i=0; i<howManyYears; i++ ) {
        var option = document.createElement('option');
        option.value = currentYear;
        option.innerText = currentYear;
        container.appendChild(option);
        currentYear++;
    }
}
function renderMonthsOptions( container ) {
    //longMonthNames = array of month names in hs.js
    for( var i=0; i<longMonthNames.length; i++ ) {
        var option = document.createElement('option');
        option.value = appendLeadingZeros(i+1); //our month data is 07 etc
        option.innerText = longMonthNames[i];
        container.appendChild(option);
    }
}
function renderCardProvidersOptions( container ) {
    //cardProviders = array of providers in hs.js
    for( var i=0; i<cardProviders.length; i++ ) {
        var option = document.createElement('option');
        option.value = cardProviders[i];
        option.innerText = cardProviders[i];
        container.appendChild(option);
    }
}

//helper for dates
function appendLeadingZeros(n){
	if(n <= 9){
	return "0" + n;
	}
	return n
}
//FIXME the next two function are the SAME!!
function getDateForDateElem() {
	//formatted date for input elem of type 'date'
	var today = new Date();
	var dd = today.getDate();
	var mm = today.getMonth()+1; //January is 0!
	var yyyy = today.getFullYear();
	dd = appendLeadingZeros(dd);
	mm = appendLeadingZeros(mm);  
	return `${yyyy}-${mm}-${dd}`;
}
function formatDateForDateElem( dateStr ) {
	//formatted date for input elem of type 'date'
	var today = new Date(dateStr);
	var dd = today.getDate();
	var mm = today.getMonth()+1; //January is 0!
	var yyyy = today.getFullYear();
	dd = appendLeadingZeros(dd);
	mm = appendLeadingZeros(mm);  
	return `${yyyy}-${mm}-${dd}`;
}
function getDateForDisplay(suppliedDate) {
	var dateObj = new Date(suppliedDate);
	var dd = dateObj.getDate();
	var mmNum = dateObj.getMonth(); //January is 0!
	var mm = shortMonthNames[mmNum];
	var yyyy = dateObj.getFullYear();
	dd = appendLeadingZeros(dd);
	mm = appendLeadingZeros(mm);
  
	return `${dd} ${mm} ${yyyy}`;

}

/* _____________________ SIGN IN FUNCTIONS  ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~*/
const getCookie = (key) => {
    return `; ${document.cookie}`.split(`; ${key}=`).pop().split(`;`).shift();
};
/* functions for each app to handle sign in status of user */
// get server vs user status FIXME rename this ...
async function checkSignedinStatus() {
	// get sign-in status
	console.info("fetching signin status from server on this url ", statusEP );
	//FIXME there is an issue here
	//a user can be signed in but timed out...
	const res = await fetch( statusEP );
	if( res.ok ) {
		const json = await res.json();
		if(json.errors=='none'){
			//rtn serverID, public domain, client IP, timeRemaining (sec), signedIn(1/0),insideLAN
			//assign signed in status to serverObj
			if(json.signedIn ==1 ) {
				serverObj.signedIn = 1;
			} 
			else {
				serverObj.signedIn = 0;
			}
			//nb we also look at domain name above to determine location
			if(json.insideLAN ==1 || window.location.host == "brainbox" ) {
//				console.log("you are inside the home");
				serverObj.secure = "PRIVATE";
				connectionObj.clientIP = "You don't have a public IP";

			} 
			else {
//				console.log("you are outside the home")
				serverObj.secure = "PUBLIC";
				connectionObj.clientIP = json.clientIP;
			}
			if( json.timeRemaining == 0 ) {
				serverObj.timeRemaining = 0;
			} 
			else {
				serverObj.timeRemaining = json.timeRemaining/60;
				serverObj.timeRemaining = serverObj.timeRemaining.toFixed(0);
//				console.log("you are still timed in ")
			}
			//capture other details
			serverObj.publicDomain = json.publicDomain;
			serverObj.serverID = json.serverID;

		}
	}
}
//online?
function checkOnlineStatus() {
	
	if( 'onLine' in navigator ) {
		connectionObj.isOnline = navigator.onLine;

		window.addEventListener('offline', function() { 
			document.querySelector('nav').style.background = 'red';
		});

		window.addEventListener('online', function() {
			document.querySelector('nav').style.background = 'none';
			document.querySelector('nav').classList.add('colour2'); //blue2
		});
		return true;
	} else {
		return false;
	}
}
//orientation init
function initOrientation() {
	//screen orientn to keep app in portrait mode
	if ('orientation' in screen) {
		deviceObj.screenOrient = true;
		// API supported, yeah!
		//https://developer.mozilla.org/en-US/docs/Web/API/ScreenOrientation/onchange
		screen.orientation.addEventListener( 'change', () => {
			//lock the screen if orientation change, but allow if in the movies player app
			if( !window.location.href.match(/moviesPlayer/)) {
				//secondary is upside down...
				//FIXME this may not work on mobile devices
				screen.orientation.lock('portrait-primary');
			}
		});
		//FIXME this doesn't do any useful yet, it is here for demo purposes
		window.addEventListener('deviceorientation', function(event) {
			// Get the left-to-right tilt (in degrees).
			// nb allocate these var to deviceObj .....................
			var tiltLR = event.gamma;
			
			// Get the front-to-back tilt (in degrees).
			var tiltFB = event.beta;
		
			// Get the direction of the device (in degrees).
			var direction = event.alpha;
//			console.log(`device orientation triggered`, tiltLR, tiltFB, direction );

		});
	} 
	else {
		deviceObj.screenOrient = false;
	}
}
//geolocation init
function initGeolocation() {
	//where are we?
	if( 'geolocation' in navigator ) {
		deviceObj.geo = true;
		//FIXME this only works if the user clicks something ie 'start' or 'send something'
		//nb i thought the mobile device could report location to bbx when o/side the home and 
		//making reqests, this may help smart thermostat and smart lighting	
	} 
	else {
		deviceObj.geo = false;
	}
}
//can we vibrate?
function initVibrate() {
	// Vibrate in sequence.
	if (window.navigator && window.navigator.vibrate) {
		deviceObj.vibrate = true;
		//usage is ... navigator.vibrate([500, 250, 500]);
	} 
	else {
		deviceObj.vibrate = false;
	}
}
//do we have connection data?
function initConnectionData() {
	//if we are on mobile device we can access network type
	//FF does NOT have a navigator.connection property, so check for it first
	if ( typeof navigator.connection != 'undefined' ) {
		if( typeof navigator.connection.type != 'undefined' ) {
			connectionObj.connType = navigator.connection.type;
		} 
		else {
			connectionObj.connType = navigator.connection.effectiveType;
		}
		//navigator.connection gives us other data on desktop or mobile
		connectionObj.returnTime = navigator.connection.rtt;
		connectionObj.downlink = navigator.connection.downlink;
	} 
	else {
		//FF browser, can't say anything useful
		connectionObj.connType = "not known-FF browser";
		connectionObj.returnTime = "not known-FF browser";
		connectionObj.downlink = "not known-FF browser";
	}
}
//do we have background fetch avail?
function initBackgroundFetch() {
	//collect some info about the connection between client and server
	if ('BackgroundFetchManager' in self) {
		// This browser supports Background Fetch!
		connectionObj.backgroundFetch = true;
	} 
	else {
		connectionObj.backgroundFetch = false;
	}
}
//get some device data
function initDeviceData() {
	//DEVICE CAPABILITIES, saved to device object
	deviceObj.memory = navigator.deviceMemory;
	deviceObj.cores = navigator.hardwareConcurrency;
	deviceObj.lang = navigator.language;
	deviceObj.isTracked = (navigator.doNotTrack) ? false : true;
	deviceObj.isMobile = ( navigator.maxTouchPoints == 0 ) ? false : true;	
	deviceObj.width = window.screen.width;
	deviceObj.height = window.screen.height;
	deviceObj.deviceIDStr = getDeviceIDStr();
}
//go in hs.js generate
function getDeviceIDStr(){

	var a = window.navigator.platform;   // platform: "Linux x86_64 ff  chr
	var b = window.navigator.hardwareConcurrency;// hardwareConcurrency: 2 ff chr
	var c = window.navigator.productSub; // productSub: "20100101" ff chr
	var d = window.navigator.vendor;//  window.navigator.vendor   = Google Inc.  chr  ="" ff
	var e = window.navigator.userAgent; // userAgent:  ff chr
	var f = window.navigator.language;  // language: "en-GB" ff chr
  
	//chrome only
	//var g = window.navigator.deviceMemory;
	//the chrome user agent is new
	if( window.navigator.userAgentData ) {
		try{
			if( typeof  window.navigator.userAgentData['brands'] != 'undefined' ) {
				//chrome
				console.debug("found some new data on Chrome browser with navigator.userAgentData ");
				for( var i=0; i<window.navigator.userAgentData['brands'].length; i++ ) {
				  console.log(window.navigator.userAgentData['brands'][i]['brand'])// brand:Chromium etc, version:99
				  console.log(window.navigator.userAgentData['brands'][i]['version'])
				}
			  }
					  
		} catch(err) {
			console.log("this is not a Chrome browser, userAgentData is not avail");
		}
	}
	//ff only
	// buildID: "20181001000000" ff
	// window.navigator.oscpu; FF "Linux x86_64" ff 
	return `${a}-${b}-${c}-${d}-${e}-${f}`;
  
}
async function getNotifications() {
	console.info("notifications coming soon ... ")
}
async function initPeriodicSync() {

	//service worker reference registration
	const registration = await navigator.serviceWorker.ready;
	// feature detection
	if ('periodicSync' in registration) {

		// Background Periodic Sync functionality
		console.info( "periodic sync is avail to you ... ")
		console.info(registration.periodicSync)
		connectionObj.periodicSync = true;
	} 
	else {
		console.info("periodic sync may not be avail to you");
		connectionObj.periodicSync = false;
	}
}

/*   SIGN IN POPUP MODAL FOR UI pages, the html is written to a warning div in the UI   */
function displaySignedOut() {
	var addthis = document.createElement('div');
	addthis.classList.add('centre');
	addthis.classList.add('colour3');
	addthis.classList.add('textcolour2');
	addthis.classList.add('bb-padding-8');
	addthis.style = "background:grey;";

	addthis.innerHTML = `
	<span>You are signed out, most things won't work! </span>
	<button id="sign-in-span" class="bb-btn colour5 textcolour1" >Sign in</button>`;
	document.querySelector('#warning-container').appendChild(addthis);
	document.querySelector('#sign-in-span').addEventListener('click', openSignInModal );
}
function openSignInModal() {

	var addthis = document.createElement('div');
	addthis.classList.add('bb-modal-container');
	addthis.classList.add('test');
	addthis.innerHTML =  `
	  <div class="bb-modal-content">  
	      
		<button class="closeModalBtn" onclick="closeModal(this)" >&times;</button>
		<div class="bb-large colour6">
			
				<input id="username" type="text" style="margin-top:100px" class="BBpassword centre" placeholder="BrainBox user name" autocomplete="off" /> 
				<input id="password-input" type="password" class="BBpassword centre" placeholder="password" autocomplete="off" />
				<button id="sign-in-btn" class="centre bb-large colour2 textcolour5" >Sign in</button>
				<div id="toggle-password-btn" class="centre bb-large colour4 textcolour5"  >Show password</div>
			
			<!-- toggle caps lock warning -->
			<div id="caps-lock-warning" class="centre" ></div>
		</div>`;
	document.getElementById('signin-container').appendChild(addthis);
	//add style to buttons
	document.getElementById('sign-in-btn').style="width:90%;max-width:600px;margin-bottom:15px;padding: 15px 20px;border-radius: 4px;text-align: center;cursor:pointer"
	document.getElementById('toggle-password-btn').style="width:90%;max-width:600px;margin-bottom:15px;padding: 15px 20px;border-radius: 4px;text-align: center;cursor:pointer"

	//add listeners for form functions
	document.querySelector('#password-input').addEventListener('keydown', function (e) {
		checkCapsLock(e);
	} );
	document.querySelector('#toggle-password-btn').addEventListener('click', function (e) {
		togglePasswordViz(e);
	});
   	document.querySelector('#sign-in-btn').addEventListener('click', async function () {

        const signedIn = await signIn(); // timeout in sec or 0 on failure
        if( signedIn ) {
          showSnackBar('You are now signed in', 3 );
          closeModal();
		  removeChildren( document.querySelector('#warning-container') );
		  //reset serverObj, instead of running initDevice() again
		  serverObj.signedIn = 1;
		  serverObj.timeRemaining = signedIn; // FIXME don't like the way this works
		  await initApp();
		} 
		else {
          showSnackBar('Sign in failed', 3 );
          console.info("signed in failed");
        }
   	});

}
//keep this here - it is used by sign in page and openSignInModal() above
async function signIn() {

	//returns timeout or 0

	//def endpoint
	// FIXME this REALLY needs to go somewhere else !!
	let authEP = "/auth/ep.php";
	
	//validate inputs
	if( isInvalidInput( document.querySelector('#username') ) ) return;
	if( isInvalidInput( document.querySelector('#password-input') ) ) return;

	var obj = new Object();
	obj.command = "sign-in";
	obj.username = document.querySelector('#username').value;
	obj.password = document.querySelector('#password-input').value;
	// console.log("sending sign in creds ", obj );
	const json = await sendFormData( authEP, obj );
	if( json.errors == 'none' ) {
		return json.timeout;
	} else {
		return 0;
	}
}
//widely used - is it??
function findElementsWithZIndex(zIndexValue) {
    return Array.from(document.querySelectorAll('.bb-modal-container')).filter(element => {
        return window.getComputedStyle(element).zIndex === String(zIndexValue);
    });
}
//old
// function closeModal(e) {
// 	//this may be called with e = element clicked
// 	//or without a click inside another function
// 	var elemToClose;
// 	if( e ) {
// 		console.info("we have close modal WITH  a click event");
// 		//work out which modal we are closing
// 		elemToClose = e.parentNode.parentNode;
// 	} else {
// 		console.info("close modal without a click event");
// 		//should only be 1
//     	elemToClose = document.querySelector('.bb-modal-container');
// 	}

// 	console.info("closing this elem ", elemToClose );
// 	// //rm all elem from any modal present in the DOM (should only be 1)
// 	removeChildren( elemToClose );
// 	//change the class to trigger animation
// 	elemToClose.classList.remove("test");
// 	//elementToClose.classList.replace("viz","no-viz");

// 	//rm the parent container itself
// 	elemToClose.parentNode.removeChild( elemToClose );	
// }
function closeModal(e) {
    var elemToClose;
    if (e) {
        console.info("we have close modal WITH a click event");
        elemToClose = e.parentNode.parentNode;
    } else {
        console.info("close modal without a click event");
        elemToClose = document.querySelector('.bb-modal-container');
    }

    console.info("closing this elem ", elemToClose);
    
    // Remove children (content) first
    removeChildren(elemToClose);
    
    // // Add fade-out class and wait for animation to complete before removing the element
    // elemToClose.classList.remove("test");  // Remove the class that keeps it visible
    // elemToClose.classList.add("fade-out"); // Add a class that triggers fade-out animation

    // Add shrink-and-fade animation - added for testing mar 2025
    elemToClose.classList.remove("test");
    elemToClose.classList.add("shrink-fade-out");

    // Wait for animation to complete before removing the element
    elemToClose.addEventListener("animationend", function () {
        elemToClose.parentNode.removeChild(elemToClose);
    }, { once: true }); // The `{ once: true }` ensures this only runs once
}

//call closeModal() with esc key
// OS where is this used?
function closeModalWithEsc( e ) {
	console.log("you pressed this key ", e.key );
	if( e.key == "Escape") {
	  closeModal();
	  document.removeEventListener('keydown', closeModalWithEsc );
	}
}
//widely used
function checkCapsLock(e) {
	//https://developer.mozilla.org/en-US/docs/Web/API/KeyboardEvent/getModifierState
  	var elem = document.querySelector('#caps-lock-warning');
	if( e.getModifierState("CapsLock") ) {
		elem.style.background = "red";
		elem.textContent = "CAPS LOCK is on!"
	} else {
		elem.style.background = "";
		elem.textContent = ""
	}
}
function togglePasswordViz(e) {
	//find the password elem
	var togglethis = document.querySelector('#password-input');
	//toggle the type attribute of the password input between text/password, the browser will do the rest
	if ( togglethis.type == "password") {
		togglethis.type = "text";
		e.target.textContent = "Hide password";
	} else {
		togglethis.type = "password";
		e.target.textContent = "Show password";
	}
}
function getTimeForDisplay( suppliedDate ) {
	//take datetime data from sql db
	var dateObj = new Date(suppliedDate);
	var hh = dateObj.getHours();
	var mm = dateObj.getMinutes(); 
  	hh = appendLeadingZeros(hh);
  	mm = appendLeadingZeros(mm);
  	
	return `${hh}:${mm}`;
}
//app functions, to be used sitewide
function createCSSlinks( filename ) {

	let appCSS = document.createElement('link')
	appCSS.rel = "stylesheet"
	appCSS.type = "text/css"
	appCSS.href = filename;
	appCSS.media = "screen, print"  //also 'all'
	document.head.appendChild( appCSS )	
	console.log('css link created')
}

//create formData from an object
/*
	nb converting to arr first is not nec
	let keys = Object.keys( data )
	let vals = Object.values( data )
	for( var i=0; i < keys.length; i++ ){
		formData.append(`${keys[i]}`, `${vals[i]}`); 
	}
*/
async function sendFormData( ep, obj ) {
	var res, formData, json;
	if( obj instanceof FormData ) {
		//obj  may be FormData obj, or just a plain js object
		formData = obj;
	} 
	else {
		formData = new FormData();
		objectToFormData( formData, obj );
	}

	res = await fetch(ep, {
     	 method: "POST",
     	 body: formData
	});
	if(res.ok) {
		var clone = res.clone();
		try {
			var json = await res.json();
			return json;			
		}
		catch(e) {
			var rawText = await clone.text();
			console.error("error fetching");
			console.error(rawText)
			return false;
		}
	} else {
      showSnackBar("did not get a reply from the server")
      console.debug( res )
      return false;
	}
}
//nb leave this function outside any other function
function objectToFormData( formData, data ) {
	for( var key in data ) {
			if(data.length > 1 ){
				for(var i=0; i<data.length; i++ ) {
					formData.append(key, data[i][key] );
				}
			}
		formData.append(key, data[key]);
	}
}
//add extend or merge one object to another
function appendToObj( addThis, toThis ) {
   // iterate over the user object
   for ( const key in addThis ) {
      toThis[key] = addThis[key];
      //console.log(`${key}: ${addThis[key]}`);
   }
   return toThis;
}

//~~~~~~~~~~~~~~~~~~~~~~~~~~~~~ validation ~~~~~~~~~~~~~~~~~~~~~~~~~~~~
function isInvalidInput(elem) {
	
	//clear the highlight if present
	elem.classList.remove('highlight-element');

	//the elem is a content editable div, a rich text editor
	if( elem.contentEditable == "true" ) { //attribute is a str not bool
		if( elem.textContent.length <= 4  ) { //nicedit has a bug, an "empty" div contains <br>
		  elem.classList.add('highlight-element');
		  showSnackBar("Please complete the highlighted box", 3 );
		  return true;
		}
		return false;
	} 
	else {
		//standard input elem
		if( elem.value == '' || elem.value == 0 ) {
		  elem.classList.add('highlight-element');
		  showSnackBar("Please complete the highlighted box", 3 );
		  return true;
		}
		return false;
	}

}

// ~~~~~~~~~~~~~~~~~~~~ helper functions ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
function makeid(length) {
   var str           = '';
   var characters       = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
   var charactersLength = characters.length;
   for ( var i = 0; i < length; i++ ) {
      str += characters.charAt(Math.floor(Math.random() * charactersLength));
   }
   return str;
}
//no built in sleep function in js, try this, I used to to pause slightly between AJAX calls so Apache doesn't think we are spammers
async function sleep(ms) {
	return new Promise(resolve => setTimeout(resolve, ms));
}
//clear elem (with nesting)
function removeChildren( parent ) {
    while (parent.lastChild) {
        parent.removeChild(parent.lastChild);
    }
}
//clean up text content of contentEditable divs
function cleanContentEditableText(text) {
	//strip out <br>, we really don't want them, contentEditable creates <div> for each newline
	cleanText = text.replaceAll('<br>','');
	cleanText = cleanText.replaceAll('\n');
	cleanText = cleanText.replaceAll('\r');
	return cleanText;  	
}
//clear input FIXME there are 2 functions doing sim things
function clearField(id) {
	document.getElementById(id).value = "";
}
function clearSearchInput(elem) {
	if( elem )  elem.value = '';
	return;
}
//clipboard
async function copyInputText( e ) {
	if ( navigator.clipboard ) {
		console.info( "we have navigator.clipboard, using that");
		let copyThis = e.value;
		// copy text TO the clipboard
		await navigator.clipboard.writeText( copyThis );
	} 
	else {
		console.info("no navigator.clipboard avail, using execCommand()");
		//use execCommand()
		e.select();
		//copy selected input text
		document.execCommand("Copy");
		//rm the caret from the element (else virtual keyboard will come up on mobile)
		e.blur();
	}
}
async function clearClipboard() {
	let setThis = "the clipboard is now empty";
	document.focus();
	// copy text TO the clipboard
	await navigator.clipboard.writeText( setThis );
}
//~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~ navigation on finish
function goToAppHome() {
	window.location.href = "./index.php";
}
function goToBbxHome(){
	window.location.href = "/index.php";
}
function goToSelf() {
	window.location.reload();
}

//~~~~~~~~~~~~~~~~~~~~~  select list html ~~~~~~~~~~~~~~~~~~~~~~~~~~~~
function writeChooseOption( selectListElem ) {
	var elem = document.createElement("option");
	elem.value = 0;
	elem.textContent = "Choose";
	elem.selected =true;
	selectListElem.appendChild(elem);
}
function writeAllOption( selectListElem ) {
	var elem = document.createElement("option");
	elem.value = 99;
	elem.textContent = "All";
	selectListElem.appendChild(elem);
}
function writeNoneOption( selectListElem ) {
	var elem = document.createElement("option");
	elem.value = -1;
	elem.textContent = "None";
	selectListElem.appendChild(elem);
}
// NB was called getGroups() renamed and altered
async function fetchGroups() {
	var serverData = new Object();
	serverData.command = "fetch-custom-groups";
	const json = await sendFormData( sharingEP, serverData );
	if( json.errors == 'none' ) {
		return json.data;
	} else {
		console.error("could not fetch sharing groups ", json );
		return false;
	}
}
// NB was called getGroups() renamed and altered
async function fetchAllGroups() {
	var serverData = new Object();
	serverData.command = "fetch-all-groups";
	const json = await sendFormData( sharingEP, serverData );
	if( json.errors == 'none' ) {
		return json.data;
	} else {
		console.error("could not fetch sharing groups ", json );
		return false;
	}
}
function appendGroupOptions( selectListElem, groupsArr ) {
	for( i=0; i<groupsArr.length; i++ ) {
		var elem = document.createElement("option");
		elem.value = groupsArr[i].groupID;
		elem.textContent = groupsArr[i].groupName;
		selectListElem.appendChild(elem);
	}
}

function setGroupsDefault( groupName ) {

	var selectList = document.querySelector("#groups-select");
	var options = selectList.options;

	//select the supplied groupName
	for( i=0; i<options.length; i++ ) {
		if( options[i].innerHTML == groupName ) {
			selectList.selectedIndex = options[i].index;
		}
	}
}
function writeGroupOptions( data ) {
	return `<option value="${data.groupID}" >${data.groupName}</option>`
}
//FIXME make this obsolete - replace with writePermissions
function writePermissionsOptions() {
    //read only is default
	return `
	<option value="0" >Choose</option>
    <option value="r-" >Read only</option>
    <option value="rw" >Read and change</option>`
}
function appendPermissionsOption( selectListElem ) {
	//permissionsArr def in this hs.js
	for( i=0; i<permissionsArr.length; i++ ) {
		var elem = document.createElement("option");
		elem.value = permissionsArr[i][1];
		elem.textContent = permissionsArr[i][0];
		selectListElem.appendChild(elem);
	}
}
//this is used generally
function writeOptgroupOptions(data ){
	var str;
	str += "<option value=\"0\" >Choose</option>";
    var line1=data[0].line1;
    str += `<optgroup label="${line1}">`;
    for( j=0; j<data.length; j++ ) {
      if( line1 == data[j].line1 ) {
        str += `<option value="${data[j].accountID}" >${data[j].line2}</option>`;
      } 
      else {
        line1 = data[j].line1;
        str += `</optgroup>`;
        str += `<optgroup label="${line1}">`;
        str += `<option value="${data[j].accountID}" >${data[j].line2}</option>`;
      }
    }
    return str;
}

