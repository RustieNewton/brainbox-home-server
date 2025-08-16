//global movie obj
var movieObj = {}
var MIMEType;

//on load
document.addEventListener("DOMContentLoaded", initApp );
//on selecting a movie file
document.addEventListener('input', async e => {
	//user has selected a movie to upload
	if( e.target.id=='selected-movie' ) {
		//get name and clean up
		let subject = e.target.files.item(0).name;
		//rm underscore and tacks
		subject = subject.replace(/[-_]/g," ");

		//capture MIME type (we use it to decide whether to show format select list later)
		MIMEType = subject.substring(subject.length -3, subject.length);
		console.debug("video mime type is ", MIMEType);

		//rm file extension
		subject = subject.substring(0, subject.length -4);

		//change to title case
		subject = toTitleCase( subject );
		console.debug('using this title... ', subject );
		//add to movieObj
		movieObj.Title = subject;

		//check the db for a duplicate, it saves time to do it now
		console.debug("checking for duplicate");
		var obj = new Object();
		obj.command = "search";
		obj.q = subject;
		var json = await sendFormData( epUrl, obj );
		if( json.errors == 'none' ) {
			if(json.data.length > 0 ) {
				//we have a match!
				showFinish("The movie has already been uploaded");
			} else {
				//show the next section
				document.querySelector('#title-section').classList.remove('hidden');
				//update the title text input
				document.querySelector('#title').value = subject;
				document.querySelector('#year-section').classList.remove('hidden');
				console.debug("no duplicate found");
			}
		}
	}
});
document.addEventListener('click', async e => {

	//search for the movie using the title
	if( e.target.id == "search-imdb" ) {
		console.debug("searching imdb");
		//open a window and use an imdb search url
		var movieTitle = document.querySelector('#title').value;
		if( movieTitle == '' ) {
			showSnackBar("enter a movie title first", 2 );
			return;
		}
	    var query = "s=all&q=" + movieTitle; // should prob url encode
	    var url = "https://www.imdb.com/find/?"; 
	    var uri = url + query;
	    window.open( uri );
	}
	if( e.target.id =='get-movie-data') {
		console.debug("fetching movie data from datakey.io using API");
		//PING Datakey EP for stuff, nb cors mode
		//requires /lib/js/hs/homeServer.js for objectToFormData() nb not using sendFormData( ep, obj ) due to CORS
		var obj = new Object();
		obj.command = "get-movie-data";
		obj.title = document.querySelector('#title').value;
		obj.year = document.querySelector('#year').value;
		console.log("sending this data to Datakey API", obj);
		formData = new FormData();
		objectToFormData( formData, obj );
		const res = await fetch( datakeyEP, {
			method: "POST",
			mode: "cors",
			body: formData
		});
		if( res.ok ) {
			const json = await res.json();
			if( json.errors == "none" ) {
			
				//FIXME list films in select list if more than 1 result
				if( json.data.length  > 1 ) {
					showSnackBar( "there is more than 1 movie result", 3 );
				} else {
					//add the data to movieObj, we'll send it to the server later
					console.debug("adding data to movieObj");
					movieObj = json.data;
					console.debug("processing Ratings array, and adding to movieObj");
					//process the Ratings array
					var out ='';
					for(var i=0;i<movieObj.Ratings.length;i++ ) {
						out += `${movieObj.Ratings[i].Value} (${movieObj.Ratings[i].Source}) ` ;
					};
					movieObj.Ratings = out; //reassign the Ratings arr as str
					console.debug("we have movie data", movieObj );

					//display the poster
					let image = document.querySelector('#poster'); 
					image.src = movieObj.Poster;
					//hide elem we don't need
					document.querySelector('#file-section').classList.add("hidden");
					document.querySelector('#year-section').classList.add("hidden");
					document.querySelector('#search-imdb').classList.add("hidden");
					document.querySelector('#search-imdb').classList.remove("block");
					//show sharing section
					document.querySelector('#sharing-section').classList.remove("hidden");
					//show format option list if mime type is not browser-friendly
					if( formats.includes( MIMEType ) ) {
						//browser-compatible format, log it
						console.debug("browser compatible format, good");
					} else {
						//the movie format is not compatible with a browser, offer to transcode
						console.debug("NOT a browser compatible format");
						document.querySelector('#format-section').classList.remove("hidden");
					}
					//show submit button
					document.querySelector('#send-btn').classList.remove("hidden");
					//disable title and year inputs
					document.querySelector("#year").disabled = true;
					document.querySelector("#title").disabled = true;
				}
			} 
			else {
				//tell the user
				showSnackBar( "No movie data found, try shortening the title",3);
			}
		} else {
			console.error("did not get an API reply");
			console.error(res)
		}
	}
	if( e.target.id =='send-btn') {

		console.debug('trying to submit the movie and data');

		//show spinner
		startSpinner( document.querySelector('#spinner-container'), "Please chill out while I work on your request");

		//if the user has not collected title and year from imdb db, use the input fields
		if( movieObj.Title == '' ) {
			movieObj.Title = document.querySelector('#title').value
			movieObj.Year = document.querySelector('#year').value
		}
		//add the command
		movieObj.command = "upload-movie";
		movieObj.groupID = document.querySelector('#group-select').value;
		movieObj.isAdult = (document.querySelector('#is-adult').checked ) ? 1 : 0;

		// the user's desired final format
		movieObj.targetEncoding = document.querySelector('#encoding-select').value;

		//rm redundancy
		delete movieObj.Response; // 'True'
		delete movieObj.Type; // 'movie'
		
		//add movie file
		movieObj.movie_file = document.querySelector('#selected-movie').files[0];

		console.log("sending this data", movieObj );
		//nb this is enough to handle file uploads, v simple, well done js peeps
		const json = await sendFormData( epUrl, movieObj );

		if( json.errors == 'none' ) {
			stopSpinner( document.querySelector('#spinner-container') );
			//show something shumthing nighsh
			showSnackBar( "upload was successfull, 3 cheers for uploads", 3 )
			console.debug('upload worked, hooray!')
			//show message
			showFinish("Movie upload was successful");
		} 
		else {
			console.error( json );
		}
	}
});

async function initApp() {
	console.debug("initiating app");
    //set the tab title
    document.title = "Upload ripped movie";
    
	//fetch groups select list
	writeGroupsSelectList();
	//write format select list
	writeFormatSelectList();
	//reset inputs
	document.querySelector('#title').value = "";
	document.querySelector('#year').value = "";
}
function showFinish( message ) {
	//show a finished message
	document.querySelector('#main').innerHTML = 
	`<div class="finished-container" >
	  <h2>Movie uploaded</h2>
	  <h3>${message}</h3>
	  <a href="index.php" ><button class="finishBtn" >Movies app</button></a>
	  <a href="${document.location.pathname}" ><button class="finishBtn" >Upload another</button></a>
	  <a href="/index.php" ><button class="finishBtn" >Finished?</button></a>
	</div>`
}
//TODO make this general, ie put in homeserver.js if it works
function toTitleCase(str) {
    return str.replace(
        /\w\S*/g,
        function(txt) {
            return txt.charAt(0).toUpperCase() + txt.substr(1).toLowerCase();
        }
    );
}
//add obj data to an existing object, FIXME this should go central
function mix(source, target) {
   for(var key in source) {
     if (source.hasOwnProperty(key)) {
        target[key] = source[key];
     }
   }

}
async function writeGroupsSelectList(){
	sharingGroupsHTML = await getGroups();  //in hs.js, var is defined in common.js
	document.querySelector('#group-select').innerHTML = sharingGroupsHTML;
}
function writeFormatSelectList() {
	//load format options
	formats.forEach( writeOption ); //common.js but also in hs.js FIXME

	//nb item becomes itemObj, just to show we can rename the obj when passed to a function
	function writeOption( item ) {
	    let span = document.createElement('option');
	    span.value = item;
	    span.textContent = item;
	    document.querySelector('#encoding-select').appendChild(span)
	}
}