/*
    moviesPlayer.js
    for moviesPlayer.php
*/

//example url is https://www.omdbapi.com/?apikey=${apikey}&plot=full&y=${year}&t=${title}
//data container
var movieData = {};
var video, playPauseBtn, seekBtn, toggleFullscreenBtn, restartBtn, recordBtn, currTimeText, durTimeText;
var controlsContainer, optionsContainer;
const maxPlaybackRate = 4;
const rewindHopInterval = 60; //seconds

//if the url is not a user movie in /hdd/movies, we can try and record it
var isRecordable = false;
const defaultThumbPath = "/images/videoDefault.png";

//save movie position when unloading
//nb beforeunload is not used, and may not work anyway
document.addEventListener("visibilitychange", saveLastPosition );

document.addEventListener("DOMContentLoaded", initApp );

//click handler
document.addEventListener('click', async e => {

  if( e.target.id == 'change-title') {
    let newTitle = document.querySelector('input[name="Title"]').value
    let fetchUrl = `${epUrl}?command=update-movie&title=${newTitle}&movieID=${movieData.movieID}`
    console.log('change film title!', fetchUrl )
    const req = await fetch( fetchUrl );
    if( req.ok ) {
      const res = await req.json();
      //write data to html
      console.log( res )
      if(res.errors=='none') {
        showSnackBar("Title updated", 2)
      }
    } else {
        const text = await req.text()
        console.log('raw response is ',text)
    }
  }
  if( e.target.id == 'get-movie-data') {
    let y = document.querySelector('input[name="Year"]').value
    let t = document.querySelector('input[name="Title"]').value 
    let url = `${apiEndpoint}?apikey=${apikey}&plot=full&y=${y}&t=${t}`

    if( !y ) {
      if( alert("enter the year of the film\n you might need to Babble it") ) {
      }
    } else {
      console.log('ping api with this url ', url )
      const req = await fetch( url )
      if( req.ok ) {
        var res = await req.json()
        console.log("got this result from film db", res )
        if(res.Response == 'True') {
          //tinker with obj before pushing to server
          res.command = "update-movie"
          res.movieID = movieData.movieID
          //rm properties we don't want
          delete res.Response
          delete res.BoxOffice
          delete res.DVD 
          delete res.Metascore 
          delete res.Type 
          //stringify Ratings 
          let ratingStr =''
          for (let key in res.Ratings ) {
            //create a ; sep list
            ratingStr += `Source: ${res.Ratings[key].Source} Rating: ${res.Ratings[key].Value};`
          }
          //update the obj
          res.Ratings = ratingStr
          //define formData
          let formData = new FormData()
          //write res obj to created formData obj
          objectToFormData( formData, res ) //homeServer.js
          //set push url 
          let pushUrl = `${epUrl}`
          const push = await fetch( pushUrl, {
            method: 'POST',
            body: formData
          } );
          //hide the button
          document.querySelector('#get-data-container').classList.add('hidden');
          //remove the spatial nav for input-year and get-movie-data
          document.querySelector('#input-year').classList.remove('arrowNavElement'); // year
          e.target.classList.remove('arrowNavElement'); //get-movie-data btn
          //show the poster
          video.poster = movieData.poster; //FIXME the poster property may be "Poster"
        } else {
          console.log("got no result")
        }
      }    
    }
  }
  if( e.target.id == 'show-movie-modal') {
    openMovieModal();
  }
  if( e.target.id == 'capture-poster') {
    console.log('trying to capture image')
    var video = document.querySelector('video')
    let canvas = document.createElement('canvas')
    var videoW = video.videoWidth
    var videoH = video.videoHeight
    //our target resize size
    //perhaps we should scale it instead ?
    canvas.width  = 450
    canvas.height = 300
    const ctx = canvas.getContext( '2d' )
    //get px data from video elem
    //android 68 on mobile devices, bless them, cannot cope with resizing, fuck knows why
    //sadly I am using ff 68 ESR as well, which was intended to help with seeing what was 
    //going on in the mobile device in the brwoser with about:debugging
    //it was also supposed to help with something elese btu my mind is now mush
      console.log("using canvas to capture image")
      //we are good to go
      ctx.drawImage(
        video, 0, 0, video.videoWidth, video.videoHeight, 0, 0, canvas.width, canvas.height
      );

      //start new form data obj
      let formData = new FormData()
      //create a base64 string from the canvas data
      let imageData = canvas.toDataURL("image/png")
      //also canvas.toBlob( options ) is available
      formData.append("imageData", imageData )
      formData.append("command", "capture-poster")
      formData.append("movieID", movieData.movieID )
      formData.append( "title", movieData.Title );
        
      const res = await fetch( epUrl, {
        method: 'POST',
        body: formData
      });
      //handle response
      if( res.ok ) {
        const json = await res.json()
        if( json.errors == 'none') {
          //print to console
          console.debug("thumb uploaded")
          console.log(json)
          //show snackbar
          showSnackBar("thumb uploaded", 2)
        } else {
          console.debug("error msg from server")
          console.debug(json)
        }
      } else {
        console.log(res)
      }
  }
  if( e.target.id == 'capture-video') {
    console.debug("wire this in for great pleasure")
  }
  if( e.target.id=='delete-movie') {
    if( confirm("are you sure?")) {
      const deleted = await deleteMovie(); //common.js
      if( deleted ) {
        window.history.back();
      } else {
        showSnackBar( "could not delete movie", 3 );
      }
    }
  }
  if( e.target.id=='bin-movie') {
    if( confirm("are you sure?")) {
      //bin
      const binIt = await binMovie();
      showSnackBar("put it in the bin", 3);
      if( debugging ) console.info(binIt);
    }
  }
});

//TODO add fast fwd buttons, see kitchen tablet david smith tab
async function saveLastPosition(){
  //check if video has finished
  if( video.currentTime < video.duration ) {
    const serverData = new Object();
    serverData.command = "save-last-position";
    serverData.movieID = movieData.movieID;
    serverData.lastPosition = video.currentTime;
    if( debugging ) console.info("sending this data ", serverData );
    const json = await sendFormData( epUrl, serverData );
    if( debugging ) console.log("updating server with last video position");
    if( json.errors == 'none' ) {
      console.log("last position saved");
    } else {
      console.error( json.errors );
    }
  }
}
// function confirmIsRecordable( url ) {
//   if( url.match(/\/hdd\/movies\//)) return false;
//   return true;
// }
function resetTimeDisplays(){
  //display zeros
  currTimeText.textContent = `0:00`;
  durTimeText.textContent = `0:00`;  
}
function togglePlay() {
  
  if( video.paused ) {
    video.play();
    playPauseBtn.textContent = "Pause";
  } else {
    video.pause();
    //set the next action
    playPauseBtn.textContent = "Play";
  }
}
function seekVideo() {
  //total time
  let T = video.duration;
  //what % does our slider represent?
  let proportion =  seekSlider.value/100;
  //how far thro the video have we selected?
  let t = T * proportion;
  video.currentTime = t;
  if( debugging ) console.info( "new current time after seeking is ", t );
}
function updateSeekSlider() {
  //get video current time and mult by 
  var seekerProportion = video.currentTime * ( 100 / video.duration );
  seekSlider.value = seekerProportion; //value is between 0 and 100 
  //update current time text
  var currMins = Math.floor( video.currentTime / 60 );
  var currSecs = Math.floor( video.currentTime - ( currMins * 60 ) );
  var totalMins = Math.floor( video.duration / 60 ); //duration in sec
  var totalSecs = Math.floor( video.duration - ( totalMins * 60 ) );
  currMins = appendLeadingZeros( currMins );
  currSecs = appendLeadingZeros( currSecs );
  //display the resulting times
  currTimeText.textContent = `${currMins}:${currSecs}`;
  durTimeText.textContent = `${totalMins}:${totalSecs}`;
}
function restartVideo(){
  if( debugging ) console.log("restarting video");
  video.pause();
  video.currentTime = 0;
  playPauseBtn.textContent = "Play";
  //resetTimeDisplays();
  updateSeekSlider();
  //video.play();
}
function toggleFullScreen() {
  //we should check for fullscreen first
  const hasFullscreen = document.fullscreenEnabled; //boo
  if( hasFullscreen ) {
    //use fullscreen, as sunscreen
    if ( document.fullscreenElement === null ) { //null if no elem is in fullscreen
      video.requestFullscreen();
      //add a listener for TV, when back or return btn is pressed, exit
      document.addEventListener("keydown", leaveFullscreenMode );
    } 
    else if (document.exitFullscreen) {
      document.exitFullscreen();
    }

  } else {
    showSnackBar("full screen not available", 3 );
  }
}
function leaveFullscreenMode( e ) {
  //listen for RETURN button on remote
  //https://developer.samsung.com/smarttv/develop/tizen-net-tv/guides/user-interaction.html
  if( e.key == "XF86Back" ) {
    document.exitFullscreen();
    document.removeEventListener( leaveFullscreenMode );
  }
}
function setTotalTime() {
  //6539 sec
  let totalHours = Math.floor( video.duration / 60 );
  console.log("total hours = ", totalHours )
  let totalMins = Math.round( video.duration - ( totalHours * 60 ) );
  document.querySelector('#total-time').textContent = `${totalHours}:${totalMins}`
}
function toggleOptions(e) {
    if( optionsContainer.classList.contains('hidden')) {
      optionsContainer.classList.remove('hidden');
      //chg button text
      e.target.textContent = "Hide options";
      controlsContainer.scrollIntoView();
    } else {
      optionsContainer.classList.add('hidden');
      //chg btn txt
      e.target.textContent = "Show options";
      optionsContainer.scrollIntoView();
    }
}
async function fetchMovieData( v ) {

  let fetchUrl = `${epUrl}?command=fetch-movie-data&v=${v}`
  console.log("fetching with this url ", fetchUrl )
  let res = await fetch( fetchUrl )
  if( res.ok ) {
      let json = await res.json()
      if( json.errors == 'none') {
        return json.data[0]
      } else {
        console.error("did not fetch movie data, got this error")
        console.error( json.errors)
        return false
      }  
  }
}
async function addToHits( movieID ) {
  let url = `${epUrl}?command=add-to-hits&movieID=${movieID}`
  let res = await fetch( url )
  if( res.ok ) {
    let json = await res.json()
    if( json.errors == 'none') {
      console.log("added to hits")
    } else {
      console.error("did not add to hits, got this error")
      console.error( json.errors)
      console.error( json.dberror)
      console.error( json.dataRecd)
    }
  }
}
function openMovieModal() {

  //write the modal, add listeners, and display
  writeModalHTML();

  //read from movieData obj
  var dataContainer = document.querySelector('#modal-movie-data-container');
  for( const key in movieData ){
    if(key =='movieID') continue
    if(key =='thumbPath') continue
    if(key =='serveruserID') continue
    if(key =='groupID') continue
    if(key =='groupPermissions') continue
    if(key =='aliasPath') continue
    if(key =='filesize') continue
    if(key =='contentType') continue
    if(key =='atime') continue
    if(key =='mtime') continue
    if(key =='ctime') continue
    if(key =='isDeleted') continue
    if(key =='isArchived') continue
    if(key =='isScrambled') continue

    if(key =='imdbID') {
      document.querySelector('#modal-imdb-link').href = `${imdbEndpoint}/${movieData[key]}`;
      continue
    }
    if(key =='Poster') {
      document.querySelector('#modal-movie-poster').src = `${movieData[key]}`;
      continue
    }
    var elem = document.createElement('div');
    elem.innerText = `${key}: ${movieData[key]}`;
    dataContainer.appendChild(elem);
    
  }
}
//open a modal for adding
function writeModalHTML() {

	//modal-container is created by initDevice() in hs.js
	var modalContainer = document.querySelector('#modal-container');
	//write the modal
	modalContainer.innerHTML = 
	`<div class="bb-modal-container test" >

	  <div class="bb-modal-content">

      <!-- buttons -->
      <span class="closeModalBtn modalNavElement">&times;</span>

      <!-- movie poster -->
      <img id="modal-movie-poster"  />

      <!-- imdb link -->
      <a href="" id="modal-imdb-link" target="_blank" ><button class="bb-btn modalNavElement" >IMDB</button></a>

      <!-- movie data -->
      <div id="modal-movie-data-container" ></div>

  	</div>

	</div>`;

	//add event listener for closeModal() in hs.js
	document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
  //update the list of spatial nav elements
  initSpatialNavigation( "modalNavElement" );
}
function setPoster(movieData) {
  /* add a poster
    there are 3 alternatives
    1) poster from db 
    2) poster from thumbnail 
    3) default image
   */
  var poster;
  if( !movieData.Poster ) {
    poster = defaultThumbPath;
  } else {
    //we have a poster from the online db
    poster = movieData.Poster
  }
  video.setAttribute('poster', poster );
}
function setStartPosition( lastPosition ) {
  if( lastPosition == null ) return;
  video.currentTime = lastPosition;
  if(debugging) console.info("setting video current time to last position saved in db tb");
  return true;
}
function initPlayer() {

  //create elem obj refs
  video = document.querySelector('video');
  //button refs
  playPauseBtn = document.querySelector('#toggle-play');
  seekSlider = document.querySelector('#seekslider');
  toggleFullscreenBtn = document.querySelector('#toggle-fullscreen');
  restartBtn = document.querySelector('#restart');
  recordBtn = document.querySelector('#capture-stream');
  fastfwdBtn = document.querySelector('#fastfwd');
  rewindBtn = document.querySelector('#rewind'); 
  optionsBtn = document.querySelector('#show-movie-options');
  controlsContainer = document.querySelector('#controls-container');
  optionsContainer = document.querySelector('#options-container');
  currTimeText = document.querySelector('#curr-time-text');
  durTimeText = document.querySelector('#dur-time-text');

  //create some listeners
  playPauseBtn.addEventListener('click', togglePlay ); //nb the event incl targ is sent to function
  seekSlider.addEventListener('change', seekVideo );
  toggleFullscreenBtn.addEventListener('click', toggleFullScreen );
  restartBtn.addEventListener('click', restartVideo );
  fastfwdBtn.addEventListener('click', fastfwdVideo );
  rewindBtn.addEventListener('click', rewindVideo );
  optionsBtn.addEventListener('click', toggleOptions ); //nb the event incl targ is sent to function
  video.addEventListener('timeupdate', updateSeekSlider );
  video.addEventListener('loadeddata', updateSeekSlider ); //can't use vid dur until it has loaded

  //can we record the stream?
  // isRecordable = confirmIsRecordable( params.v ); // params is global, but passing it for clarity
  // if( isRecordable  ) {
  
  //   //show the record button
  //   document.querySelector('#record-video-container').classList.remove('hidden');
  //   //add spatial nav
  //   document.querySelector('#record-video-container').classList.add('arrowNavElement');
  //   //FIXME add a listener to record AV

  // }
  //resetTimeDisplays();
  //if( video.readyState == 4 ) updateSeekSlider();
}
async function initApp() {

  createCSSlinks( cssUrl )

  //get any data passed in url
  params = getUrlData(); //def in common.js
  let v = params.v;

  //set up the player
  initPlayer();

  //validate url input
  if( v == '' ) {
    //we need a v arg
    document.querySelector('#main').innerHTML = `<div>I am an artist, I must have materials to work with</div>`;
    return;
  }

  //set the video source
  if( v.match(/http/gi) ) {
    console.log("we have an external resource")
    if( v.match(/youtube.com/) ) {
      //deal with youtube this way
      // https://www.youtube.com/embed/XGSy3_Czz8k
      "https://www.youtube.com/embed/tgbNymZ7vqY"
      //parse the youtube url
      if( !v.match(/embed/) ) {
        v = v.replace("youtube.com","youtube.com/embed");
      }       
    }
    video.classList.add('hidden');
    var iframe = document.querySelector('iframe');
    iframe.src = v;
    iframe.classList.remove('hidden');

  }
  else {
    video.src = v;
  }

  //fetch movie data from brainbox if avail
  movieData = await fetchMovieData( v )
  console.log("tried to get some movie data", movieData);
  //set the display accordingly
  if( movieData.Rated == null ) {
    //Rated is a proxy for all movie db data
    document.querySelector('#get-data-container').classList.remove('hidden')
  } else {
    document.querySelector('#show-modal-container').classList.remove('hidden')
  }

  //set the start position of the movie
  setStartPosition(movieData.lastPosition);

  setPoster(movieData);

  //write the title
  document.querySelector('input[name="Title"]').value = movieData.Title;
  //add the year
  document.querySelector('input[name="Year"]').value = movieData.Year;
  //add the Rated property
  document.querySelector('#rated-display').textContent = movieData.Rated;
  //add listeners
  document.querySelector('#copy-movie-link').addEventListener('click', copyMovieLink );

  //increm hits
  await addToHits( movieData.movieID );

  console.debug("moviesPlayer.js loaded");
}
async function deleteMovie() {

  let go = confirm("are you sure you want to delete this movie forever, you can't go back..")
  if( !go ) return 0;

  //delete it
  let serverData = new Object();
  serverData.command = "delete-movie";
  serverData.aliasPath = movieData.aliasPath;
  serverData.movieID = movieData.movieID;
  serverData.Poster = movieData.Poster;
  serverData.thumbPath = movieData.thumbPath;
  if(debugging) console.log( "sending this data ", serverData );
  
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    return 1;
  } 
  else {
    console.log(json);
    return 0;
  }
}
async function binMovie() {

  //delete it
  let serverData = new Object();
  serverData.command = "bin-movie";
  serverData.fsID = movieData.fsID;
  if(debugging) console.log( "sending this data ", serverData );
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    showSnackBar( "Movie binned", 3 );
    return 1;
  } 
  else {
    console.log(json);
    showSnackBar( "movie was not deleted ", 3 );
    return 0;
  }
}
function copyMovieLink() {
  navigator.clipboard.writeText(window.location.href);
  showSnackBar("link copied" ,3 );
}
function fastfwdVideo(){
  //nb this and rewindVideo() cld be done with 1 function and forward or backward arg, the code is the same otherwise
  console.info("hopping forward");
  //2 poss 1 = video already playing, 2 = video paused
  if( !video.paused ) {
    video.pause();
    playPauseBtn.textContent = "Play";
  }
  //hop foward by hop interval
  video.currentTime = video.currentTime + rewindHopInterval; //global in seconds

}
function rewindVideo() {
  console.info("hopping backwards");
  //2 poss 1 = video already playing, 2 = video paused
  //stop video, then rewind
  if( !video.paused ) {
    video.pause();
    playPauseBtn.textContent = "Play";
  }
  //video cannot play in reverse, so we have to hop
  video.currentTime = video.currentTime - rewindHopInterval; //global in seconds
}
function increasePlaybackRate() {
  //max is global const
  if( video.playbackRate > maxPlaybackRate ) return;
  if( video.playbackRate == 0.3 ) video.playbackRate = 0.5;
  if( video.playbackRate == 0.5 ) video.playbackRate = 1;
  if( video.playbackRate >= 1 ) video.playbackRate++;
  video.play();
}
function decreasePlaybackRate() {
  if( video.playbackRate == 0.3 ) return;
  if( video.playbackRate == 1 ) {
    video.playbackRate = 0.5;
  } else if( video.playbackRate == 0.5 ) {
    video.playbackRate = 0.3;
  } else {
    video.playbackRate--;
  }
  video.play();
}