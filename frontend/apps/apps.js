window.addEventListener( 'load', async () => {
	//determine which app
	var appname = identifyApp();

	//nb the app name const = appName and is declared in the landing page script
	const ep = "/apps/app-ep.php";
	const obj = new Object();
	obj.command = "increment-app-rank";
	obj.app = appname;
	const json = await sendFormData( ep, obj );
	console.log("sending data", obj )
	if( json.errors == 'none' ) {
	   console.info('updated app rank');
	} else {
		console.info('failed to update app rank')
		console.error(json.errors)
	}
	//write a snackbar div
	let snackbarElem = document.createElement('div');
	snackbarElem.id = "snackbar";
	console.info("appending snackbar to a landing page");
	document.querySelector(".landing").appendChild(snackbarElem);


});

function identifyApp() {
	//compare the app path with this list of apps
	var array = [
		"chatterbox",
		"appliances",
		"timers",
		"office",
		"squeezebox",
		"homeMovies",
		"homeLock",
		"health",
		"homeCare",
		"assistive",
		"house",
		"lightbox",
		"warmbox",
		"growbox",
		"pets",
		"inventory",
		"calendar",
		"movies",
		"photos",
		"lists",
		"notes",
		"people",
		"bookmarks",
		"phoneBox",
		"groceries",
		"websites",
		"inBox",
		"electric",
		"water",
		"banking",
		"homeVideos",
		"bookBox",
		"news",
		"vehicles",
		"savings",
		"passwords",
		"radio",
		"tv",
		"homebooks",
		"toybox",
		"audio",
		"investments",
		"properties",
		"devices",
		"zoom",
		"lunchbox",
		"heatingoil",

	];
	//FIXME this looks clunky, but it works
	//i think i can use ARRAY.contains("string") method
	var returnThis;
	array.forEach( item => { 
		if( window.location.pathname.match( item ) ) {
			//nb there is no break
			returnThis = item;
		}
	});
	return returnThis;

}