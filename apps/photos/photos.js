/*
    photos.js
    for photosApp.php
*/

const epUrl = "photos-ep.php"
//const shareEP = "/sharing/sharing-ep.php"
const cssUrl = "photos.css"
var photoObj //container for selected photo, for modal

//no built in sleep function in js, try this, I used to to pause slightly between AJAX calls so Apache doesn't think we are spammers
function sleep(ms) {
      return new Promise(resolve => setTimeout(resolve, ms));
}

//init on load
window.addEventListener('load', async e => {

  createCSSlinks( cssUrl )
  console.log('init- added css link')
  //set the tab title
  document.title = "Photos"
  //clear search input
  console.log('clearing search input')
  if(document.querySelector('#search-input')) {
    document.querySelector('#search-input').value = ''
  }
});

//set a flag
var typingStarted = false
//focus in search box when typing starts
window.addEventListener('keydown', e => {
    if( typingStarted === false ) {
	console.log('you have started typing')
	//focus in search input box
	if(document.querySelector('#search-input')) {
		document.querySelector('#search-input').focus()
	}
	typingStarted = true
    }
});

//search
if(document.querySelector('#search-input')) {
	document.querySelector('#search-input').addEventListener('keyup', async e => {

	    //follow typing in the search bar, use groceries example
	    console.debug('keyCode is ', e.keyCode )
	    console.debug('key is  ', e.key )

	    //don't do owt if backspace = keyCode 8 , delete keyCode 46, space keyCode 32
	    if( e.keyCode == 8 || e.keyCode == 46 || e.keyCode == 32 ) return

	    //search str 3 or more letters and less than 10
	    //search after every 2 letters entered
	    if( e.target.value.length > 2 &&  e.target.value.length < 10 ) {
		    if( e.target.value.length % 2 == 0 ) {
		    	await displaySearchedItems( e.target.value )
		    } 
	    }
	});

}

//select list change 
document.addEventListener('change', async e => {

	if( e.target.id == 'photo-input' ) {
		var file = e.target.files[0];
		//on selecting a file
		console.debug('you have taken a photo')
		drawOnCanvas(file); 
	}
});
//something like this in groceries
function drawOnCanvas(file) {
    var reader = new FileReader();
    reader.onload = function (e) {
      var dataURL = e.target.result,
          c = document.querySelector('canvas'), // see Example 4
          ctx = c.getContext('2d'),
          img = new Image();
 
      img.onload = function() {
        c.width = img.width;
        c.height = img.height;
        ctx.drawImage(img, 0, 0);
      };
 
      img.src = dataURL;
    };
 
    reader.readAsDataURL(file);
  }


//clicks
document.addEventListener('click', async e => {

  //close modal
  if( e.target.classList.contains('closeModalBtn')) {
    //rm modal element
    document.querySelector('#modal-container').innerHTML='';

  }

  //show modal button
  if(e.target.classList.contains('open-modal-btn')) {

	    bookObj = {}
	    //get bookID from sibling span
	    bookObj.bookID = e.target.previousElementSibling.dataset.bookid
	    let url = `${epUrl}?command=get-book-by-id&bookID=${bookObj.bookID}`
	    console.log('trying to fetch addr data using this url ', url )
	    const res = await fetch( url )
	    if(res.ok) {
	      const json = await res.json();

	      if( json.errors == 'none' ) { 
		console.log('got this data', json.data[0] )
		let modal = createModal( json.data[0] )
		//write HTML modal
		document.querySelector('#modal-container').innerHTML = modal;

	      } else {
		console.log('some kind of error ', json.errors )
		showSnackBar( json.errors, 3 )
	      }
	  
	  } else {
	      const text = await res.text();
	      console.log( 'search ping failed, server said ',text )
	    }
  } //end open modal


  //add
  if( e.target.id == "add") {

    formData = new FormData()
    formData.append( "command", "add-book")
    let file = document.querySelector("#file-input").files[0]
    formData.append( "my_file", file)
    //nb file.name, file.size (eg nnnnnn), file.type (eg. application/pdf), file.lastModified (millisec since epoch) are also avail
    formData.append( "bookAuthor", document.querySelector("#bookAuthor").value )
    formData.append( "bookTitle", document.querySelector("#bookTitle").value )
    formData.append( "tags", document.querySelector("#tags").value )
    formData.append( "genre", document.querySelector("#genre").value )
    formData.append( "comment", document.querySelector("#comment").innerHTML ) //nb this is a div, not an input
    console.debug('file data is ', file )

    const res = await fetch( epUrl, {
      method: "POST",
      body: formData
    }).catch(console.error);

    if(res.ok) {
        const json = await res.json();
        if( json.errors == 'none' ) { 
	  console.debug('book uploaded')
          showSnackBar("Book uploaded", 3 )
        } else {
	  console.debug('book not uploaded', json.errors )
          showSnackBar("error, book not uploaded", 3 )
        }  

    } else {
	console.debug('ajax failed', res )
	showSnackBar("did not get an res.ok", 3 )
    }

  }


  //update
  if( e.target.id == "update") {

    formData = new FormData()
    formData.append( "command", "update-book")
    formData.append( "bookID", bookObj.bookID )
    formData.append( "bookTitle", document.querySelector("#bookTitle").value )
    formData.append( "bookAuthor", document.querySelector("#bookAuthor").value )
    formData.append( "tags", document.querySelector("#tags").value )
    formData.append( "genre", document.querySelector("#genre").value )
    formData.append( "comment", document.querySelector("#comment").innerHTML )
    //update data obj, we need it for the spans
    bookObj.bookTitle = document.querySelector("#bookTitle").value
    bookObj.bookAuthor = document.querySelector("#bookAuthor").value
    const res = await fetch( epUrl, {
      method: "POST",
      body: formData
    });

    if(res.ok) {
        const json = await res.json();
        if( json.errors == 'none' ) { 
	  updateItem( bookObj )
          showSnackBar("Book updated", 3 )

        } else {
          showSnackBar("error, book not updated", 3 )
        }  

    } else {
      showSnackBar("did not get an res.ok")
      console.debug( res )
    }
  }

  //delete
  if( e.target.id == "delete") {

    console.log("deleting")
    let url = `${epUrl}?command=delete-book&bookID=${bookObj.bookID}`
    console.debug('pinging this url ', url )
    const res = await fetch( url )
    if(res.ok) {
      const json = await res.json()
      if( json.errors == 'none' ) { 
        //need to delete from the ui
        showSnackBar("you have deleted it forever", 3 )
        deleteItem( bookObj.bookID )
 
      } else {
        console.log('some kind of error ', json.errors )
        showSnackBar("error deleting", 3 )
      }
    } else {
      const text = await res.text();
      console.log( 'search ping failed, server said ',text )
    }
  }

  //bin item
  if( e.target.id == "bin") {
    console.log("binning but not deleting")
    let url = `${epUrl}?command=bin-book&bookID=${bookObj.bookID}`
    const res = await fetch( url )
    if(res.ok) {  
      const json = await res.json();
      if( json.errors == 'none' ) { 
        showSnackBar("Book in the bin", 3 )
        deleteItem( bookObj.bookID )
      } else {
        console.log('some kind of error ', json.errors )
        showSnackBar("error, not put in the bin", 3 )
      }
    } 
    else {
      const text = await res.text();
      console.log( 'search ping failed, server said ')
    }  
  }
/*
*/

});

//display items matching search string
async function displaySearchedItems( q ) {

  let url = `${epUrl}?command=search-books&q=${q}`
  console.log('sending search term to server, this url ', url )
  const res = await fetch( url )
  if(res.ok) {

    const json = await res.json()
    if( json.errors == 'none' ) { 
      console.log( json.data[0] )
      //write the results to html
      document.querySelector('#items-container').innerHTML = json.data.map( createItem ).join('\n')
    } else {
      console.log('some kind of error ', json.errors )
    }
  } else {
    const text = await res.text()
    console.log( 'search ping failed, server said ',text )
  }
}

//write the span and the button
function createItem( data ) {

  //handle url or filePath ...
  let url = ( data.url ) ? data.url : data.filePath 
  //takes obj with properties bookID, url 
  return `<span data-bookid="${data.bookID}" ><a href="${url}" target="_blank" >${data.bookTitle} (${data.bookAuthor})</a></span>
    <button class="open-modal-btn" >...</button>`
}


function createModal( data ) {

  //modal HTML
  return `
    <div class="bb-modal-container test" >
      <div class="bb-modal-content">
      <!-- buttons -->
      <button id="update" class="w3-btn w3-round-large colour1 textcolour5" >Change</button>
      <button id="bin" class="w3-btn w3-round-large colour3 textcolour5"  >Bin</button>
      <button id="delete" class="w3-btn w3-round-large colour7 textcolour5" >Delete</button>
      <button class="closeModalBtn">&times;</button>

      <legend>Title</legend>
      <input id="bookTitle" type="text" value="${data.bookTitle}" class="bb-input" />

      <legend>Author</legend>
      <input id="bookAuthor" type="text" value="${data.bookAuthor}" class="bb-input" />

      <legend>Tags</legend>
      <input id="tags" type="text" value="${data.tags}" class="bb-input" />

      <legend>Genre</legend>
      <input id="genre" type="text" value="${data.genre}" class="bb-input" />

      <legend>Comment</legend>
      <div id="comment" contentEditable="true" style="border: 2px solid gray" >${data.comment}</div>

      <legend>Share with whom?</legend>
	<select id="groupID" class="w3-select" >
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
		if( spans[i].getAttribute('data-bookid') == id ) {
			//delete the button which follows first, otherwise we lose our place in the tree
			spans[i].nextElementSibling.remove()
			spans[i].remove()
			break;
		}
	}
}

