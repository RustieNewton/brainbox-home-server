/*
	search.js
*/
//listener for typing in search input
document.querySelector('input[type=search]').addEventListener('keyup', e => searchPurchases );

function initApp() {
	//clear the search input
	document.querySelector('#search-input').value = '';
	document.querySelector('#search-input').focus();
}
async function searchPurchases(e) {
	console.log('typing')
	//nb keyCode is deprecated @ Feb 2021, see snippets in Brainbox notes
	if( e.code == 'Backspace' || e.code == 'Delete' ) return;
	if( typeof e.target.value == 'undefined' ) return;
	
	//or search str more than or eq 3 or less than 18 and after every 2 letters entered
	if(  e.target.value.length >= 3 &&  e.target.value.length < 18 &&  e.target.value.length % 2 == 0 ) {

		var obj = new Object();
		obj.command = "search-purchases";
		obj.q = e.target.value;
		obj.offset = 0; // TODO this should be dynamic, where to start
		obj.rowCount = 500;  //how many results to return
		const json = await sendFormData( groceriesEP, obj );
		if( json.errors == 'none' ) {
			if(groceryDebug == 2 ) console.log( "got reply ", json );
			if( json.data.length > 0 ) {
				//clear list
				removeChildren(document.querySelector('#items-container'));
				removeChildren(document.querySelector('#grocery-list-messages'));
				//write new data to container
				json.data.forEach( item => writeSearchSpan(item) );
			} 
			else {
				removeChildren(document.querySelector('#grocery-list-messages'))
				writeMessage("Nothing found");
				removeChildren(document.querySelector('#items-container'));
			}
		} else {
			showSnackBar("Error fetching grocery data", 3 );
			console.log(json);
		}
	}
}

//add grocery item to HTML output to lovingly display all
function writeSearchSpan( itemObj ) {

	//<div> <img src= ..> <span> [date] [item ]</span> </div>  <div class="modalbutton" >...</div>

	var fragment = new DocumentFragment();
	let firstElem = document.createElement('div');

	//append image
	let image = document.createElement('img');
	image.src = itemObj.imgUrl;
	image.height = 40;
	image.width = 40;
	firstElem.appendChild(image);

	//append item info
	let itemElem = document.createElement('span');
	itemObj.purchaseDate = getDateForDisplay( itemObj.purchaseDate );
	var q; // a str to rep weight or vol of the item
	if(itemObj.iv == 0 ) q = `Weight: ${itemObj.iw}`;
	if( itemObj.iw == 0 ) q =`Vol: ${itemObj.iv}`;
	itemElem.textContent = `${itemObj.purchaseDate} ${itemObj.itemStr}, Price: ${itemObj.ic}, Item Qty: ${q}` ;
	firstElem.appendChild(itemElem);

	//append firstElem div to fragment
	fragment.appendChild(firstElem);

	//create a tmp placeholder span in case we need a button or something
	let itemElem2 = document.createElement('span');
	//append placeholder div to fragment
	fragment.appendChild(itemElem2);

	//append button
	//let btn = document.createElement('button');
	//btn.textContent = "...";
	//btn.classList.add('openModalBtn');
	//fragment.appendChild(btn);
	if( document.querySelector('#items-container') ) document.querySelector('#items-container').appendChild(fragment);
}