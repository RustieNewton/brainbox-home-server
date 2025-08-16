/*
    add-remote.js
    supporing add-remote.php
*/
//click to add
document.querySelector('#add-remote-book').addEventListener('click', async function() {
    if(debugging == 2 ) console.log("trying to add the book");
    //validate
    if( isInvalidInput( document.querySelector('#book-url') ) ) return;
    if( isInvalidInput( document.querySelector('#book-title') ) ) return;
    if( isInvalidInput( document.querySelector('#book-author') ) ) return;
    if( isInvalidInput( document.querySelector('#group-select') ) ) return;

    //get data
    var serverData = new Object();
    serverData.command = "add-remote-book";
    serverData.url = document.querySelector('#book-url').value;
    serverData.title = document.querySelector('#book-title').value;
    serverData.author = document.querySelector('#book-author').value;
    serverData.genre = document.querySelector('#genre-select').value;
    serverData.groupID = document.querySelector('#group-select').value;
    serverData.tags = document.querySelector('#book-tags').value;
    serverData.comment = nicEditors.findEditor('book-comment').getContent();
    if( serverData.comment == '<br>' ) serverData.comment = ""; //nicEditor adds this on no input from user
    serverData.download = document.querySelector('#download-original').checked; //true or false
    //send to the server
    if(debugging == 2 ) console.log("data to send it ", serverData );
    const json = await sendFormData( epUrl, serverData );
    //handle reply
    if( json.errors == 'none' ) {
        var snippet = `
        <div class="finished-container" >
        <h4>Book added</h4>
        <button onclick="goToSelf()" >Add another</button>
        <button onclick="goToAppHome()" >App</button>
        <button onclick="goToBbxHome()" >Finished</button>
        </div>`;
        showFinish( snippet ); //clear main and add styled message    }
    } else {
        console.log(json)
    }

});
async function initApp(){
    document.title = "Add internet book";

    //text editor
    new nicEditor({fullPanel : true}).panelInstance('book-comment', {hasPanel : true}); 

    // render genres
    renderGenres();
    //render groups
    if( sharingGroupsHTML ) {
        //write to select list
        document.querySelector('#group-select').innerHTML = sharingGroupsHTML;
    }
}

