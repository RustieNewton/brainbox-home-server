/*
    movies app.js
*/
var movieObj = {}; // movie data from imdb
const groupsSelect = document.getElementById('group-select');

document.addEventListener('click', async e => {
	//search for the movie using the title
	if( e.target.id == "search-imdb" ) {
		//open a window and use an imdb search url
		var movieTitle = document.querySelector('#input-movie-title').value;
		if( movieTitle == '' ) {
			showSnackBar("enter a movie title first", 2 );
			return;
		}
	    var query = "s=all&q=" + movieTitle; // should prob url encode
	    var url = "https://www.imdb.com/find/?"; 
	    var uri = url + query;
	    window.open( uri );
	}
	//movie data
	if( e.target.id == 'get-details' ) {
		//validate
		if( !document.querySelector('#input-movie-title').value ) {
			document.querySelector('#input-movie-title').style.border = "3px solid red"
			showSnackBar( "Type the movie title", 3);
			document.querySelector('#input-movie-title').addEventListener('input', e => {
				e.target.style.border = "2px solid grey"
			});
			return;
		}
		if( !document.querySelector('#input-movie-year').value ) {
			document.querySelector('#input-movie-year').style.border = "3px solid red"
			showSnackBar( "Enter movie year or click get year button", 3);
			document.querySelector('#input-movie-year').addEventListener('input', e => {
				e.target.style.border = "2px solid grey"
			});
			return;
		}
		var obj = new Object();
		obj.command = "get-details";
		obj.title = document.querySelector('#input-movie-title').value;
		obj.year = document.querySelector('#input-movie-year').value;
		console.debug("sending this data", obj);
		const json = await sendFormData( epUrl, obj );
		if( json.errors == 'none' ) {

			//hide unnec inputs
			document.querySelector('#get-details').classList.add('hidden');
			document.querySelector('#input-movie-title').classList.add('hidden');
			document.querySelector('#input-movie-year').classList.add('hidden');
			document.querySelector('#instructions').classList.add('hidden');

			//show rip btn			
			document.querySelector('#rip').classList.remove('hidden');
			
			//show the title
			document.querySelector('#movie-title').textContent = movieObj.Title;
			document.querySelector('#movie-title').style.fontSize = "34px";

			console.debug(json.data); //data:{Response: 'False', Error: 'Movie not found!'}
			if( json.data.Error == 'Movie not found!') {
				document.querySelector('#user-messages').textContent = "I can't find the movie<br>you can go on without it";
				document.querySelector('#input-movie-genre').classList.remove('hidden');
				document.querySelector('#input-movie-rating').classList.remove('hidden');
			} 
			else {
				//save movie data to a global obj
				movieObj = json.data;
				//show the movie poster
				var image = document.querySelector('#movie-poster');
				image.width = "350";
				image.src = movieObj.Poster;
				image.alt = movieObj.Title;
			}		
		}  
		else {
			showSnackBar(`Some kind of error, ${json.errors}`, 3);
			console.debug(json.errors);
		}  
	}
	//rip DVD
	if( e.target.id == 'rip' ) {
		//check sign-in
		if( serverObj.timeRemaining == 0 ) {
			//tech the user can't go on because sharing grps are not fetched yet, and they can't proc without them
			showSnackBar( "You must sign in first", 3);
			return;
		}
		//validate
		if(  document.querySelector('#group-select').options[document.querySelector('#group-select').selectedIndex].text=='Choose' ) {
			showSnackBar("Please enter a sharing choice", 3);
			document.querySelector('#group-select').style.border = "2px solid red";
			return;
		}
		// if( document.querySelector('#encoding-select').options[document.querySelector('#encoding-select').selectedIndex].text=='Choose' ) {
		// 	showSnackBar("Please enter a format", 3);
		// 	document.querySelector('#encoding-select').style.border = "2px solid red";
		// 	return;
		// }
		var obj = new Object();
		obj.command = "rip";
		obj.groupID = 	document.querySelector('#group-select').value;
		obj.isAdult = ( document.querySelector('#is-adult').checked ) ? 1 : 0;

		// obj.encoding = 	document.querySelector('#encoding-select').value;
		//add movie data to obj, if we have any
		if( isEmptyObject( movieObj ) ) {
			//collect the data we have from the user
			obj.Title = document.querySelector('#input-movie-title').value;
			obj.Year =  document.querySelector('#input-movie-year').value;
			obj.Genre =  document.querySelector('#input-movie-genre').value;
			obj.Rating =  document.querySelector('#input-movie-rating').value;
		} 
		else {
			obj = appendToObj( movieObj, obj ); //hs.js 
		}
		var json = await sendFormData( epUrl, obj );
		if(debugging) console.log("sending this data ", obj );
		if( json.errors == 'none' ) {
			//show finish html
			showFinish( "<p>The DVD is now ripping</p> <p>This will take a LONG time</p> <p>The DVD will be ejected, but is not yet ready to watch.</p> <p>Please wait a long time before trying to play the movie.</p>");
			console.debug("DVD now ripping, you will have to be patient!")
		}  
		else if ( json.errors == 'duplicate') {
			showSnackBar("DVD already ripped", 3);
			console.debug(json.errors);
		}
		else {
			showSnackBar("Could not rip DVD", 3);
			console.debug(json.errors);
		}  
	}
	//eject
	if( e.target.id == 'eject' ) {

		var obj = new Object();
		obj.command = "eject";	
		const json = await sendFormData( epUrl, obj );
		if( json.errors == 'none' ) {
			showSnackBar("DVD ejected", 3 );
		}  else {
			showSnackBar("Could not eject the DVD", 3);
			console.debug(json.errors);
		}  
	}

});
//only run if signed in
async function initApp() {

	//set the tab title
	document.title = "Rip DVD";

	//fetch groups and write to select elem
	let groups = await fetchAllGroups();  //in hs.js
	writeChooseOption( groupsSelect );
	appendGroupOptions( groupsSelect, groups );

	//load format options
	videoFormats.forEach( writeOption ); //arr in hs.js
	//nb item becomes itemObj, just to show we can rename the obj when passed to a function
	function writeOption( item ) {
		let span = document.createElement('option');
		span.value = item;
		span.textContent = item;
		document.querySelector('#encoding-select').appendChild(span);
	}

	// Q why hide UI first ??
	//show ui section
	document.querySelector('#ui-section').classList.remove("hidden");
	//update timeout in serverObj

	console.log("rip.js loaded");
}
// empty object test => usage isEmptyObject( {} ) rtns true 
function isEmptyObject(obj) {
    if(typeof obj === 'object' && obj != null && Object.keys(obj).length !== 0){
        return false;
    } else {
        return true;
    }
}

function showFinish( message ) {
	//show a finished message
	document.querySelector('.main').innerHTML = 
	`<div class="finished-container" >
	  <h2>Finished!</h2>
	  <h3>${message}</h3>
	  <a href="index.php" ><button class="finishBtn" >Movies app</button></a>
	  <a href="${document.location.pathname}" ><button class="finishBtn" >Rip another?</button></a>
	  <a href="/index.php" ><button class="finishBtn" >Finished?</button></a>
	</div>`
}