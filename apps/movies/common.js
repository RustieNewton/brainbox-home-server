/*
    common.js
    to support other js files in this app
*/
const epUrl = "ep.php";
const cssUrl = "movies.css";
const playerUrl = "moviesPlayer.php"
const formats = ["ogg","mp4","webm","m4v"];

//FIXME this should be in datakey.io/cgi
//FIXME decide on a good API and keep it
const apiEndpoint = "https://www.omdbapi.com"; 
const apikey = "69fb5b0c";
const imdbEndpoint = "https://www.imdb.com/title";

var params; //args passed in uri
var sharingGroupsHTML; // select list 
var debugging = true;

//write item html
//used in browse.php and movieApp.php
function createMovieItem( data, container ) {
  
  let linkToUse = ( data.aliasPath ) ? data.aliasPath : data.url;
  let year = ( data.Year ) ? `(${data.Year})` : "";
  
  // nb styling the image etc is in movies.css

  // add IMAGE
  var terry = document.createElement('img');
  terry.src = data.thumbPath;
  terry.classList.add('movie-poster'); // css
  terry.addEventListener("click", openMovieLink ); // listen for click 
  container.appendChild(terry);

  // add MOVIE TITLE TEXT
  // span with a hyperlink inside it
  var eric = document.createElement('span');
  eric.dataset.movieid = data.movieID;
  eric.dataset.link = linkToUse;
  eric.textContent =`${data.Title} ${year}`;
  eric.style.cursor = "pointer";
  eric.classList.add('arrowNavElement'); //spatial nav for TV
  eric.classList.add('movie-title-text'); // css to assist specialist styling in a global container class (items-container)

  //add listener to text
  eric.addEventListener("click", openMovieLink );

  //add span to container
  container.appendChild(eric);

}
function openMovieLink(e) {

    console.info("opening movie with path");

    //nb we also have movieID if we want to use that instead

    // I modified this in June 2025 to allow TV navigation to call this and pass a string arg instead of a click event

    let link;

    if (typeof e === "string") {
        // Argument is a string, use it directly, from TV navigator.js
        link = e;
    } else if (e && e.target && e.target.dataset && e.target.dataset.link) {
        // Argument is an event object with expected structure
        link = e.target.dataset.link;
    } else {
        console.warn("Invalid argument passed to openMovieLink:", e);
        return; // Exit early if the input is not valid
    }
    let url = `${playerUrl}?v=${link}`; 
    window.open( url ); // open movie player in new window 
}
