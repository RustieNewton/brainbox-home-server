//documents.js
const ep = "";

window.addEventListener( 'DOMContentLoaded', async function() {
    //fetch sharing groups
    //write to select list
	//fetch user's document sub directories
    //write to select list
});
//click handler
document.addEventListener('click', e => {

	if( e.target.classList.contains('outer')||e.target.classList.contains('sliderX')) {
		if(document.querySelector(".sliderX").classList.contains('selected') ) { 
			document.querySelector(".sliderX").classList.remove('selected');
		} else {
			document.querySelector(".sliderX").classList.add('selected');
		}
	}
	if( e.target.id == 'submit-btn' ) {
		//validate
		//collect data
		//send to server
		//handle reply
		
		showSnackBar("you want to submit a document, good for you ", 3 );
		document.querySelector('#spinner').style.display = "block";
	}
});

//change in file input, get file name and stick it in subject line
document.addEventListener('change', e=> {
	
	if( e.target.id == 'file-input') {
		let subjectInput = document.getElementById('subject');
		//takes 2 args, file input element obj, and subject input element
		showname( e.target, subjectInput );	//hs.js
	}
	if( e.target.id == 'folder-select' ) {
		
		if( e.target.value == 'new-folder' ) {
			document.querySelector('#new-folder-div').classList.remove('hidden')
		} else {
			document.querySelector('#new-folder-div').classList.add('hidden')
		}
	}
});

