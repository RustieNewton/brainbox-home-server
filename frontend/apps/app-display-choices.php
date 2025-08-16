<?php
/*
    app-display-choices.php
    choose which app boxes appear on apps.php 
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<div class="titleHeader"><i class="fa fa-th "></i>  What apps to show?</div> 

<div class="subTitleHeader" > 
	<a href="index.php" >Go back</a>
</div>

<div class="inputForm" > 
    <p>Green means display app, grey means don't</p>
    <p>Click to change</p>
    <div id="list" ></div>

</div>

<!-- snackbar here, MUST have id=snackbar, to fit homeServer.css -->
<div id="snackbar" ></div>


<script>

//onload fetch list
window.addEventListener('load', async e => {

	//add css and manifest links
	createCSSlinks( "/apps/tweak/tweak.css" );
	console.debug('loaded tweak.css')
	let url = `app-ep.php?command=fetch-app-list`
	let request = {}//{ mode: 'cors', cache: "no-store", headers: {'User-Agent': 'Datakey.io/0.3 (Brainbox Home Server Radio app)'} }
	let req = await fetch( url, request );
	if( req.ok ) {
		const res = await req.json();
		if(res.errors == 'none') {
		        let list = document.querySelector('#list')
		        console.log(res.data)
		        //write the list
		        list.innerHTML = res.data.map( createItem ).join('\n')
		} else {
		        throw res.errors;
		}
	}

	console.log("js loaded")
});

document.addEventListener('click', async e => {

    //check the click is on a list item
    if( e.target.classList.contains('item') ){

        console.debug(e.target)
        //get the isDisplayed property
        let isDisplayed
        //toggle the value
        (  e.target.dataset.isdisplayed == 1) ? isDisplayed = 0 : isDisplayed = 1;
        //get id to change
        let id  = e.target.dataset.id
        //ping server
        let url = `app-ep.php?command=update-app&id=${id}&isDisplayed=${isDisplayed}`
        let request = {}//{ mode: 'cors', cache: "no-store", headers: {'User-Agent': 'Datakey.io/0.3 (Brainbox Home Server Radio app)'} }
        let req = await fetch( url, request );
        if( req.ok ) {
            const res = await req.json();
		if( res.errors == 'none' ) {
		    console.debug('got an answer', res.errors )
		    //toggle attribute
		    if( e.target.dataset.isdisplayed == 1 ) {
		        e.target.dataset.isdisplayed = 0
		        e.target.style.background = 'grey'
		    } else {
		        e.target.dataset.isdisplayed = 1
		        e.target.style.background = 'green'
		    }
		    //show snackbar ok
		    //nb 
		    showSnackBar( "you changed it", 3  )

		} else {
		    console.error('got an error trying to update')
		    console.error(res.errors)
		    showSnackBar( "did not change it", 3  )
		}

	} 

    }

});

function createItem( item ){

    //set background to green if displayed, else grey
    var backgroundColour;
    ( item.isDisplayed == 0 ) ? backgroundColour = 'grey' : backgroundColour = 'green'
    //nb we don't need 'title' for the db, only id and isDisplayed values
    return `<div 
    class="item"
    data-id="${item.id}" 
    data-isdisplayed="${item.isDisplayed}" 
    style="background:${backgroundColour}" >
    ${item.title}
    </div>`
}

</script>
