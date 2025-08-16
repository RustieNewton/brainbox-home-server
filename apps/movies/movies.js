/*
    movies app.js
*/
var title     = false;
var date      = false;
var genre     = false;
let itemsContainer;
let showAllButton;
let searchInput;
let clearBtn;

document.addEventListener('DOMContentLoaded', initApp());

async function initApp() {

  createCSSlinks( cssUrl ); //no special styling yet

  //set the tab title
  document.title = "Search movies";

  //get param from url, in case we want to launch a search on loading
  params = getUrlData();
  if( params ) {
    //if no args passed, params will be false
    title = params.t;
    date = params.d;
    genre = params.i;
    console.debug(`title: ${title},date: ${date}, genre: ${genre}`);
  
  }

  if( title ) {
    console.debug('need to look for a movie')
    var obj = new Object();
    obj.command = "search";
    obj.q = title; //nb EP takes var='q' not 'title'
    const json = await sendFormData( epUrl, obj );
    if( json.errors == 'none' ) {
      console.debug(json.data);
      //write the results to html
      json.data.forEach( createMovieItem );
      //document.querySelector('#items-container').innerHTML = json.data.map( createListItem ).join('\n');				
    }  else {
      showSnackBar("some kind of error", 3);
      console.debug(json.errors);
    }
  }

  //clear search input
  clearSearchInput(document.querySelector('#search-input'));

  //get some sharing groups just in case
  // if(debugging) console.log("getting sharing groups into html options");
  // sharingGroupsHTML = await fetchAllGroups();

  // showAllButton = document.getElementById('fetch-all');
  // if( showAllButton ) showAllButton.addEventListener('click', showAll);

  itemsContainer = document.getElementById('items-container');
  if( itemsContainer ) {
    searchInput = document.getElementById('search-input');
    clearBtn = document.getElementById("clear-btn");

    searchInput.addEventListener('keypress', searchMovies);
    searchInput.addEventListener("input", function() {
        clearBtn.style.display = this.value ? "block" : "none";
    });

    clearBtn.addEventListener("click", function() {
        searchInput.value = "";
        searchInput.focus();
        clearBtn.style.display = "none";
    });

  }

  console.info("finished init"); 
}
async function searchMovies(e){

    let pattern = /[a-z]|[0-9]/;
    if(  !pattern.test( e.target.value ) ) { 
      return;
    }

    //or search str 3 or more and less than 15
    if( e.target.value.length > 2 &&  e.target.value.length < 15 ) {
          //search after every 2 letters entered
      //if( e.target.value.length % 2 == 0 ) {
        await displayMovieItems( e.target.value )
      //}
    }  
}
//display items matching search string
async function displayMovieItems( q ) {
  //fetch results
  var serverData = new Object();
  serverData.command= "search";
  serverData.q = q;
  const json = await sendFormData( epUrl, serverData );
  if ( json.errors == "none" ) {
    if( debugging ) console.info( "movie data fetched ", json.data );

    //clear the prev results
    removeChildren( itemsContainer ); //container = global

    //write the results to html
    json.data.forEach((data) => createMovieItem(data, itemsContainer));

    //create new spatial nav list for TV
    if( isTV ){
      console.log("running spatial nav in movies, save this index position = ", currentNavIndex );
      initSpatialNavigation(undefined,  currentNavIndex ); // reset navigation elem and provide previous index to have it present on close
    }

  } else {
    console.log('some kind of error ', json.errors )
  }
}

function createMovieModal( data ) {
  //write the results to modal
  var modalHTML = writeMovieHTML( data );
  document.querySelector('#modal-container').innerHTML = modalHTML;

  //add click handler to close modal
  if( document.querySelector('#modal-container').innerHTML != "" ) document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
  //FIXME add other click handlers
  document.querySelector('#delete').addEventListener( "click", deleteMovie );

  //set select list values
  document.querySelector('#modal-permissions-select').value = data.groupPermissions;
  document.querySelector('#modal-groups-select').value = data.groupID;
}
function writeMovieHTML(data) {
      //modal HTML
      modalHTML = `
      <div class="bb-modal-container test" >
        <div class="bb-modal-content">
        <!-- buttons -->
        <button id="update" class="bb-btn  colour1 textcolour5" >Change</button>
        <button id="bin" class="bb-btn colour4 textcolour5"  >Bin</button>
        <button id="delete" class="bb-btn colour7 textcolour5" >Delete</button>
        <button class="closeModalBtn update-modal">&times;</button>
  
        <legend>Title</legend>
        <input id="title" value="${data.Title}" class="bb-input" />
  
        <legend>Internet link</legend>
        <input id="url" type="url" value="${data.url}" class="bb-input" />
  
        <legend>Share with?</legend>
        <select id="modal-groups-select" class="bb-select" ></select>
  
        <legend>What can sharers do with this movie?</legend>
        <select id="modal-permissions-select" class="bb-select" >
          <option value="r-" >Just read it</option>
          <option value="rw" >Read and change it</option>
        </select>
  
        </div>
      </div>`;
  return modalHTML;

}
async function showAll() {
    //get all movies
    var obj = new Object();
    obj.command = "fetch-all";
    const json = await sendFormData( epUrl , obj );
    if( json.errors == 'none' ) {
      console.debug(json.data)
      //write the results to html
      json.data.forEach( createMovieItem );
      //document.querySelector('#items-container').innerHTML = res.data.map( createListItem ).join('\n');
    }
    else {
      console.log('some kind of error ', json );
    }  
}
