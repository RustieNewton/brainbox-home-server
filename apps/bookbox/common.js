/*
    shared book functions in js
*/
const epUrl = "ep.php";
const cssUrl = "books.css";
var debugging = 2;

var bookObj = {}; //container for selected password data, for modal
var sharingGroupsHTML; // select list 
var genres = [];
var params;

window.addEventListener('load', async () => {
  //get url data
  params = getUrlData(); //hs.js

  //sharing groups - we will need it 
  sharingGroupsHTML = await getGroups();
  await sleep(700);

  //get some genres 
  genres = await getBookGenres();
  //there is an initApp() in each app js
  await initApp();

});
//clicks
document.addEventListener('click', async e => {

});

async function getBookById( id ) {
    //returns json.data obj
    var obj = new Object();
    obj.command = "get-book-by-id";
    obj.bookID = id; 
    const json = await sendFormData( epUrl, obj );
    if( json.errors == 'none' ) {
      if( debugging ) console.debug(json.data);
      return json;
    }  
    else {
       showSnackBar("some kind of error", 3);
       console.debug(json.errors);
    } 
}
async function updateBook() {
    //FIXME validate
    if( isInvalidInput( document.querySelector('#title') ) ) return;
    if( isInvalidInput( document.querySelector('#author') ) ) return;
    if( isInvalidInput( document.querySelector('#groupID') ) ) return;

    //FIXME add Rich txt ed to comments with nic editor
    formData = new FormData()
    formData.append( "command", "update-book")
    formData.append( "bookID", bookObj.bookID )
    formData.append( "title", document.querySelector("#bookTitle").value )
    formData.append( "author", document.querySelector("#bookAuthor").value )
    formData.append( "tags", document.querySelector("#tags").value )
    formData.append( "genre", document.querySelector("#genre-select").value )
    formData.append( "comment", nicEditors.findEditor('comment').getContent() )
    formData.append( "groupID", document.querySelector("#group-select").value )
    const json = await sendFormData( ep, formData );
    if( json.errors == 'none' ) {
      //update data obj, we need it for the spans
      bookObj.bookTitle = document.querySelector("#title").value
      bookObj.bookAuthor = document.querySelector("#author").value
      updateItem( bookObj );
      showSnackBar("Book updated", 3 );
    }

}
async function deleteBook() {
    if(debugging) console.log("deleting")
    let url = `${epUrl}?command=delete-book&bookID=${bookObj.bookID}`
    const res = await fetch( url )
    if(res.ok) {
      const json = await res.json()
      if( json.errors == 'none' ) { 
        //need to delete from the ui
        showSnackBar("you have deleted it forever", 3 )
        deleteItem( bookObj.bookID );
  
      } else {
        console.log('some kind of error ', json.errors )
        showSnackBar("error deleting", 3 )
      }
    } else {
      const text = await res.text();
      console.log( 'search ping failed, server said ',text )
    }
  
}
async function binBook() {
    if(debugging) console.log("binning but not deleting");
    let url = `${epUrl}?command=bin-book&bookID=${bookObj.bookID}`;
    const res = await fetch( url );
    if(res.ok) {  
      const json = await res.json();
      if( json.errors == 'none' ) { 
        showSnackBar("Book in the bin", 3 );
        deleteItem( bookObj.bookID );
      } else {
        console.log('some kind of error ', json.errors );
        showSnackBar("error, not put in the bin", 3 );
      }
    } 
    else {
      const text = await res.text();
      console.log( 'search ping failed, server said ', text );
    }  
  
}

//write item html
function createFSItem( data ) {

    var container = document.querySelector('#items-container');

    let linkToUse = ( data.filePath ) ? data.filePath : data.url;
    
    var eric = document.createElement('span');
    eric.textContent = `${data.bookTitle} (${data.bookAuthor})`;
    eric.dataset.bookid = data.bookID;
    eric.dataset.link = linkToUse;
    eric.style.cursor = "pointer";
    //add a class to help click handler
    eric.classList.add('bookFS');
    container.appendChild(eric);
    //button
    var pencil = document.createElement('button');
    pencil.classList.add('openModalBtn');
    pencil.textContent = "...";
    container.appendChild(pencil);
}
function createItem( data ) {

    //handle url or filePath ...
    let url = ( data.url ) ? data.url : data.filePath 
    //takes obj with properties bookID, url 
    return `<span data-bookid="${data.bookID}" ><a href="${url}" target="_blank" >${data.bookTitle} (${data.bookAuthor})</a></span>
      <button class="openModalBtn bookModal" >...</button>`
}
function createBookModal( data ) {
  
    //modal HTML
    return `
      <div class="bb-modal-container test" >
        <div class="bb-modal-content">
        <!-- buttons -->
        <button id="update" class="bb-btn  colour1 textcolour5" >Change</button>
        <button id="bin" class="bb-btn  colour3 textcolour5"  >Bin</button>
        <button id="delete" class="bb-btn  colour7 textcolour5" >Delete</button>
        <button class="closeModalBtn">&times;</button>
  
        <legend>Title</legend>
        <input id="bookTitle" type="text" value="${data.bookTitle}" class="bb-input" />
  
        <legend>Author</legend>
        <input id="bookAuthor" type="text" value="${data.bookAuthor}" class="bb-input" />
  
        <legend>Tags</legend>
        <input id="tags" type="text" value="${data.tags}" class="bb-input" />
  
        <legend>Genre</legend>
        <select id="genre-select" class="bb-select" >
        </select>
  
        <legend>Comment</legend>
        <div id="comment" contentEditable="true" style="border: 2px solid gray" >${data.comment}</div>
  
        <legend>Share with whom?</legend>
        <select id="groupID" class="bb-select" >
        </select>
  
        <legend>Time created:</legend> 
        <div>${data.timeCreated} </div>
  
        </div>
      </div>`
  
}
function updateItem( data ) {
      //takes obj with properties bookID, url 
      let spans = document.querySelectorAll('span')
      for( var i=0; i<spans.length; i++ ) {
          if( spans[i].getAttribute('data-bookid') == data.bookID ) {
              spans[i].innerHTML = createSpan( data )
              break;
          }
      }
}
function createSpan( data ) {
      //handle url or filePath ...
      let url = ( data.url ) ? data.url : data.filePath
      //takes obj with properties bookID, url 
      return `<span data-bookid="${data.bookID}" ><a href="${url}" target="_blank" >${data.bookTitle} (${data.bookAuthor})</a></span>`
}
function deleteItem( id ) {
      //find the relevant span
      let spans = document.querySelectorAll('span')
      for( var i=0; i<spans.length; i++ ){
          if( spans[i].getAttribute('data-id') == id ) {
              //delete the button which follows first, otherwise we lose our place in the tree
              spans[i].nextElementSibling.remove()
              spans[i].remove()
              break;
          }
      }
}
async function fetchResults( mode ) {

    if(debugging) console.debug("fetching next group of results");
  
    var obj = new Object();
    obj.command = "browse-books";
    obj.offset = offsetIndex; //global
    obj.limit = resultsNumber; // global, 50
    const json = await sendFormData( epUrl, obj );
    if( json.errors == 'none' ) {
      if( debugging ) console.debug(json.data);
      //write the results to html
      json.data.forEach( createFSItem );
      if(mode=="advance") {
        offsetIndex += resultsNumber; //amend the global var
      }
      if(mode=="retard") {
        offsetIndex -= resultsNumber;
        if( offsetIndex < 0 ) offsetIndex = 0;
      }
    
      if(debugging) console.log("new offset is ", offsetIndex );
  
    }  else {
       showSnackBar("some kind of error", 3);
       console.debug(json.errors);
    }  
}
function showFinish( snippet ){
  removeChildren( document.querySelector('#main'));
  document.querySelector('#main').innerHTML = snippet;
}
async function getBookGenres() {
  var obj = new Object();
  obj.command = "get-book-genres";
  const json = await sendFormData( epUrl, obj );
  if( json.errors == 'none' ) {
      if( json.data.length > 0 ) {
          return json.data;
      } 
  } 
  return false;
}
function renderGenres() {
  //write the genres
  if( genres ) {
    //get the container
    var container = document.querySelector('#genre-select');
    for ( var i=0; i<genres.length; i++ ) {
      var optionElem = document.createElement('option');
      optionElem.value = genres[i];
      optionElem.textContent = genres[i];
      container.appendChild(optionElem);
    }
  }
}
