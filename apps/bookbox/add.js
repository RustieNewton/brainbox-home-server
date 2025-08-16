/*
    add js to support add.php
*/

//select file change for book upload
document.addEventListener('change', async e => {

	if( e.target.id == 'file-input' ) {
		//on selecting a file
		console.debug('you have selected a file')
		let title = e.target.files.item(0).name;
		//rm underscore and tacks
		title = title.replace(/[-_]/g," ") 
		//rm file extension
		document.querySelector('#bookTitle').value = title.substring(0, title.length -4)
	}
});

document.addEventListener('click', async e => {
  //upload digital new book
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
    formData.append( "comment", nicEditors.findEditor('comment').getContent() ) //nb this is a div, not an input
    //console.debug('file data is ', file )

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
});
function initApp() {
    //set the tab title
    document.title = "Add digital book";
}