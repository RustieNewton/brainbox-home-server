/* function order of functions for groceries */
//#######################            init menu listeners
function initMenuListeners() {
	//menu button (+) open add modal
	document.querySelector('#open-add-modal-btn').addEventListener('click', openAddModal );
	//main menu modal
	document.querySelector('#main-menu').addEventListener('click', openMainModal );

}
//########## main menu
function openMainModal() {
	//write html
	document.querySelector('#modal-container').innerHTML = createMainMenuModal();
	if( viewFlag == "unpicked" ){
		//set the next view 
		document.querySelector('#picked-or-unpicked-modal-btn').textContent = "Basket";
	} else {
		document.querySelector('#picked-or-unpicked-modal-btn').textContent = "On the shelf";
	}
	//add listeners we need now
	//menu item - open smart start modal
	document.querySelector('#smart-list-modal-btn').addEventListener( 'click', openSmartStartModal );
	//menu item - order summary (totals)
	document.querySelector('#order-summary-modal-btn').addEventListener( 'click', openOrderSummaryModal );
	//menu item - checkout items at the till
	document.querySelector('#checkout-modal-btn').addEventListener( 'click', openCheckoutModal );
	//menu item - show picked items in list
	document.querySelector('#picked-or-unpicked-modal-btn').addEventListener( 'click', toggleView );
	//menu item - save a paper or pdf copy
	document.querySelector('#save-copy-btn').addEventListener( 'click', openSaveCopyModal );
	//menu item - delete whole order
	document.querySelector('#delete-order-btn').addEventListener( 'click', openDeleteOrderModal );
	//menu item - howto button
	document.querySelector('#howto-modal-btn').addEventListener( 'click', openHowtoModal );
	//close modal again
	document.querySelector('.close-modal-btn').addEventListener('click', closeMainModal );	

	//ease modal to screen
	document.querySelector('#main-menu-modal').classList.replace("no-viz","viz"); //native method
	//toggleClass( "main-menu-modal", "no-viz", "viz" ); //hs.css
}
function closeMainModal() {

	//ease modal from view
	//toggleClass( "main-menu-modal", "viz", "no-viz" ); //hs.css
	document.querySelector('#main-menu-modal').classList.replace("viz","no-viz"); //native method

	//rm listeners
	//menu item - open smart start modal
	document.querySelector('#smart-list-modal-btn').removeEventListener( 'click', openSmartStartModal );
	//menu item - order summary (totals)
	document.querySelector('#order-summary-modal-btn').removeEventListener( 'click', openOrderSummaryModal );
	//menu item - checkout items at the till
	document.querySelector('#checkout-modal-btn').removeEventListener( 'click', openCheckoutModal );
	//menu item - show picked items in list
	document.querySelector('#picked-or-unpicked-modal-btn').removeEventListener( 'click', toggleView );
	//menu item - save a paper or pdf copy
	document.querySelector('#save-copy-btn').removeEventListener( 'click', openSaveCopyModal );
	//menu item - delete whole order
	document.querySelector('#delete-order-btn').removeEventListener( 'click', openDeleteOrderModal );
	//menu item - howto button
	document.querySelector('#howto-modal-btn').removeEventListener( 'click', openHowtoModal );
	//close modal again
	document.querySelector('.close-modal-btn').removeEventListener('click', closeMainModal );
	//rm html
	removeChildren( document.querySelector('#modal-container') );
	
}
//#####################  delete order
function openDeleteOrderModal() {
	
	//hide menu
	//toggleClass( "main-menu-modal", "viz", "no-viz" );
	document.querySelector('#main-menu-modal').classList.replace("viz","no-viz"); //native method

	//write html
	document.querySelector('#modal-container').innerHTML = createDeleteOrderModal(); // modals.js
	//add listener to delete and close
	document.querySelector('#close-delete-order-modal').addEventListener('click', closeDeleteOrderModal );
	document.querySelector('#confirm-delete-all-btn').addEventListener('click', executeDeleteOrder );
}
function closeDeleteOrderModal() {
	console.log("closing delete order modal");
	//rm listeners first
	document.querySelector('#close-delete-order-modal').removeEventListener('click', closeDeleteOrderModal );
	document.querySelector('#confirm-delete-all-btn').removeEventListener('click', executeDeleteOrder );
	//rm html
	removeChildren( document.querySelector('#modal-container') );
}
async function executeDeleteOrder() {
	var iAmSure = confirm("Delete the whole order?");
	if( iAmSure ) {
		console.info("you are sure");
		var serverData = new Object();
		serverData.command = "delete-all";
		const json = await sendFormData( groceriesEP, serverData );
		if( json.errors == "none" ) {
			//hide the modal
			closeDeleteOrderModal();
			//clear the list
			removeChildren( document.querySelector('#grocery-list-output') );
			//write a message
			writeMessage("Order deleted. I love your style.");
			showSnackBar('Whole order deleted ',3 );
		} 
		else {
			showSnackBar('problem, see console',3 );
			console.error( json.errors );
		}
	}
}

//#######################  add new item #####################
function openAddModal() {
	
	//write html
	document.querySelector('#modal-container').innerHTML = createAddModal();

	//add listeners we need now
	document.querySelector('#close-add-modal').addEventListener( 'click', closeAddModal );
	document.querySelector('#clear-search').addEventListener('click', clearSearch );
	//type to search
	document.querySelector('#search-groceries').addEventListener('keyup', searchToAdd );
	//select from datalist
	document.querySelector('#search-groceries').addEventListener( 'input', selectItem );

	//ease modal to screen
	//toggleClass( "add-item-modal", "no-viz", "viz" );
	document.querySelector('#add-item-modal').classList.replace("no-viz","viz"); //native method

	//clean up
	document.querySelector('#search-groceries').value = '';
	console.log( "clearing search grocery datalist ");
	removeChildren( document.querySelector('#datalist-container') );
}
function clearSearch() {
	itemObj.reset_all();
	//clear the datalist
	console.log( "clearing search grocery datalist ");
	removeChildren( document.querySelector('#datalist-container') ); 
	//clear the search input
	document.querySelector('#search-groceries').value = '';
	
	//hide basic info
	document.querySelector('#add-modal-inputs-section').classList.add("hidden");
	//empty basic measure div
	removeChildren( document.querySelector('#basic-measures') );

	//empty addn info
	removeChildren( document.querySelector('#add-modal-additional') );
}
async function searchToAdd(e){
		//nb keyCode is deprecated @ Feb 2021, see snippets in Brainbox notes
		if( e.code == 'Backspace' || e.code == 'Delete' ) return;
		if( typeof e.target.value == 'undefined' ) return;
		console.log( "keyup event " );
		if(  e.target.value.length >= 3 &&  e.target.value.length < 18 &&  e.target.value.length % 2 == 0 ) {
			await fetchDatalistData( e.target.value );
		}
}
//populate datalist from db as user types ( searchToAdd() )
async function fetchDatalistData( q ) {

	const res = await fetch(`${groceriesEP}?command=simple-search&q=${q}`);
	//rtns coreID,itemID,itemStr,sectionID plus so much more
	if( res.ok ) {
		const json = await res.json(); 
		if( json.errors == 'none' ) {
			if(groceryDebug) console.info( "got some search results, writing to datalist ", json.data );
			document.querySelector('#datalist-container').innerHTML = json.data.map( createItemDatalist ).join('\n');
		} 
		else {
			showSnackBar( json.errors,3 );
		}
	}
}
//write data to datalist ( fetchDatalistData() )
function createItemDatalist( data ) {
	//nb id need option id I think to locate the selected item
	return `
	<option 
	  id="${data.itemStr}"
	  value="${data.itemStr}"
	  data-coreid=${data.coreID}
	  data-itemid=${data.itemID}  
	  data-sectionid=${data.sectionID}
	  data-pm=${data.pm}
	  data-defaultsize =${data.defaultSize}
	>${data.itemStr}</option>`;
}
//select item from datalist (keyup listener)
function selectItem(e) {

		//clicking datalist triggers input event, and whole text of search elem is avail
		//FILTER out if the input text content is not in the datalist
		if( document.querySelector('#datalist-container').children.length == 0 ) return;

		if( document.querySelector('#datalist-container').options.namedItem(e.target.value) != null ) {
			//clear any item data, the var is global
			itemObj = new Object(itemStructure); // itemStructure def in common.js, itemObj def in groceries.js
			// nb we need the unedited itemStr anyway to check for edits 
			itemObj.itemStr = document.querySelector('#datalist-container').options.namedItem(e.target.value).value;
			itemObj.coreID = document.querySelector('#datalist-container').options.namedItem(e.target.value).dataset.coreid; 
			itemObj.itemID = document.querySelector('#datalist-container').options.namedItem(e.target.value).dataset.itemid; 
			itemObj.pm = document.querySelector('#datalist-container').options.namedItem(e.target.value).dataset.pm;
			itemObj.defaultSize = document.querySelector('#datalist-container').options.namedItem(e.target.value).dataset.defaultsize;
			itemObj.sectionID  = document.querySelector('#datalist-container').options.namedItem(e.target.value).dataset.sectionid;
			console.info('saving item str, pm, defaultSize from the selected datalist option to itemObj, it is ', itemObj );

			//show the basic inputs
			document.querySelector("#add-modal-inputs-section").classList.remove('hidden');
			// show q and pm as min inputs for now
			writeQuantitySection(document.querySelector('#basic-measures') );
			writePricingMethodsOptionList( document.querySelector('#basic-measures'), pricingArr ); //( parent, arr ) arr is global, but clearer as an arg
			//set the default pm obtained from server
			document.querySelector('#pricing-method-select').value = itemObj.pm;
			// show explanatory pricing blurb
			var divToWriteTo = document.querySelector('#pricing-explanatory');
			setPmExplanatoryText( divToWriteTo, itemObj, pricingArr );

			// add listeners for new buttons
			document.querySelector('#pricing-method-select').addEventListener('change', handlePmChange );
			document.querySelector('#add-modal-show-additional').addEventListener( 'click', showAdditionalInputs );
			document.querySelector('#add-to-list-btn').addEventListener('click', addItem );
			document.querySelector('#add-to-basket-btn').addEventListener('click', addItemToBasket );
			document.querySelector('#search-groceries').addEventListener('change', captureItemChange );

			//unfocus from the input, otherwise mobile dev can bring up virtual keyboard
			e.target.blur();

		}
}
//button click
function showAdditionalInputs(e) {

	let divToAddTo = document.querySelector('#add-modal-additional');

	if(  itemObj.hasAdditionalInputs == 0 ) {
		//show next step in button text
		e.target.textContent = "No item details";
		//toggle flag
		itemObj.hasAdditionalInputs = 1;

		//write req inputs
		pm = itemObj.pm;
		writeAdditionalInputs( pm, divToAddTo );
	} 
	else {
		//show next step in button text
		e.target.textContent = "Have you got a price?"; //set next step
		//toggle flag
		itemObj.hasAdditionalInputs = 0;
		//clear the div
		removeChildren( divToAddTo );
	}

	//scroll into view
	document.querySelector('#cost-section').scrollIntoView();
}
async function addItem() {

	//validate
	//should never happen, bec the add button listener is activated only when an item is selected and obj created
	if( typeof itemObj.itemStr == 'undefined' ) { //we capture an item str when user clicks in datalist
		showSnackBar( "nothing to add, please search your soul for meaning", 3);
		return;
	}

	//validate addn inputs, if present
	if( itemObj.hasAdditionalInputs ) {
		validateMeasuresInputs();
	}
	//no need to validate q, it cannot be 0 or empty

	var serverData = new Object;
	serverData.command = "add-to-current-order";

	//get current item str (which may be edited by user )
	var editedStr = document.querySelector('#search-groceries').value;

	//deal with edited item str
	handleItemStrChange( itemObj );  //sets newItem flag
	serverData.newItem = itemObj.newItem;

	//collect data from the datalist dataset 
	//nb the itemObj already contains coreID, itemID, itemStr, sectionID, defaultSize, pm
	//NB we CANNOT use saved unedited itemStr to id correct datalist option
	//this is because the datalist is emptied if the user types any more characters
	//therefore we must save coreID and itemID when first fetched from the server
	//at this stage we don't need sectionID and defaultSize for the server, they are UI things
	serverData.coreID 	= itemObj.coreID;
	serverData.itemID 	= itemObj.itemID;
	serverData.pm 		= itemObj.pm;

	//get pm index for pricing arr
	//nb not stored on server, we use it to parse ic, pc etc
	let pm = itemObj.pm;
	serverData.isPack = determineIsPack(pm);
	serverData.defaultSize = itemObj.defaultSize; //not for purch tb, but for updating span
	//collect q
	itemObj.q = document.querySelector("#quantity-section input").value;
	//copy to serverData
	serverData.q = itemObj.q;

	//######################################################
	//read UI for basic data
	//######################################################
	serverData.itemStr = editedStr; // get the str in the search box, it will either be edited or not

	if( itemObj.hasAdditionalInputs ) {
		mapQuantities(itemObj);  //reads DOM, updates itemObj
		console.log("itemObj back from mapQuantities it is now ", itemObj )
		//pass weights and measures from itemObj to serverObj
		serverData.ipp 	= itemObj.ipp; 
		serverData.ic 	= itemObj.ic;
		serverData.pc 	= itemObj.pc;			
		serverData.iv 	= itemObj.iv;
		serverData.pv 	= itemObj.pv;
		serverData.iw 	= itemObj.iw;
		serverData.pw 	= itemObj.pw;
		serverData.il 	= itemObj.il;
		serverData.pl 	= itemObj.pl;		 
	} 
	else {
		serverData.ipp 	= 0; 
		serverData.ic 	= 0;
		serverData.pc 	= 0;			
		serverData.iv 	= 0;
		serverData.pv 	= 0;
		serverData.iw 	= 0;
		serverData.pw 	= 0;
		serverData.il 	= 0;
		serverData.pl 	= 0;	
	}

	//#############################################################
	//send new item data
	//#############################################################
	console.info( "sending this to server ",  serverData );

	const json = await sendFormData( groceriesEP, serverData );		
	if( json.errors == 'none' ) {

		//add table id of newly inserted item, in case we edit it
		serverData.purchaseID = json.purchaseID;

		//a new item gets a new insert ID for items table, returned from server, called itemID
		if(serverData.newItem == 1 ) {
			console.log("creating new itemID for new item, adding it to serverData obj");
			serverData.itemID = json.itemID;
		} 
		//clear message div, if there is a message, we don't want it
		removeChildren( document.querySelector('#grocery-list-messages') );
		//we need to add a couple of datapoints which the server didn't need, but the item span has
		//they were stored in itemObj when datalist item was clicked
		serverData.sectionID = itemObj.sectionID;
		serverData.defaultSize = itemObj.defaultSize;

		//display new item
		console.log("writing new item to UI using serverData obj");
		writeItemSpan( serverData );

		//re-sort the items
		console.log('sorting displayed item spans');
		sortDisplayedItems('unpicked');
			
		//dont' close the add item modal, user prob wants it again
		//nb DONT use .focus() ... it brings up keyboard on mobile devices, and blocks vision

		//report success
		showSnackBar( "Item added", 3 );
	} 
	else {
			//if there is an error we get dbError as well as json.error
			console.error( json.dbError );
			showSnackBar( json.dbError, 3 );
	}
		
	//reset add-item modal, and tidy up
	clearSearch();

	//do not close the modal, they may search again
}
async function addItemToBasket() {
	alert("not ready yet");
	return;
}
function closeAddModal() {

	console.log("closing add modal");

	//rm listeners first	
	document.querySelector('#clear-search').removeEventListener('click', clearSearch );
	document.querySelector('#search-groceries').removeEventListener('keyup', searchToAdd );
	document.querySelector('#search-groceries').removeEventListener( 'input', selectItem );
	document.querySelector('#add-to-list-btn').removeEventListener('click', addItem );
	document.querySelector('#search-groceries').removeEventListener('change', captureItemChange );


	//these only appeared if datalist clicked
	if(document.querySelector('#pricing-method-select')) 
		document.querySelector('#pricing-method-select').removeEventListener('change', handlePmChange );
	if(document.querySelector('#add-modal-show-additional')) 
		document.querySelector('#add-modal-show-additional').removeEventListener( 'click', showAdditionalInputs );
	if(document.querySelector('#add-to-list-btn')) 
		document.querySelector('#add-to-list-btn').removeEventListener('click', addItem );
	if(document.querySelector('#get-related-pricing'))
		document.querySelector('#get-related-pricing').removeEventListener('click', getRelatedPricing ); //asyn	

	//ease modal out of sight
	//toggleClass( "add-item-modal", "viz", "no-viz" );
	document.querySelector('#add-item-modal').classList.replace("viz","no-viz"); //native method

	//clean up
	removeChildren( document.querySelector('#modal-container') );
	//reset the itemObj, if exists, it gets created if an item is selected
	if( itemObj.purchaseID !== "undefined" ) itemObj.reset_all(); //if we don't do this the itemStructure thing will not be empty
}
//#################### edit item modal   #######################
function setItemObj(e){
	//fetch data for the item

	itemObj.purchaseID = e.target.dataset.purchaseid; //needed to fetch data, update and del item
	itemObj.coreID = e.target.dataset.coreid; //needed for 'next week' button
	itemObj.itemID = e.target.dataset.itemid; //needed for img, subs, barcode etc
	itemObj.sectionID = e.target.dataset.sectionid
	itemObj.itemStr = e.target.textContent

	itemObj.q = e.target.dataset.q
	itemObj.pm = e.target.dataset.pm
	let pm = itemObj.pm;
	itemObj.isPack = determineIsPack( pm );
	itemObj.ipp = e.target.dataset.ipp

	itemObj.defaultSize = e.target.dataset.defaultsize

	//the following may be defaults of 0 or 1, if no data has been input
	itemObj.ic = e.target.dataset.ic
	itemObj.pc = e.target.dataset.pc
	itemObj.iw = e.target.dataset.iw
	itemObj.pw = e.target.dataset.pw
	itemObj.iv = e.target.dataset.iv
	itemObj.pv = e.target.dataset.pv
	itemObj.il = e.target.dataset.il
	itemObj.pl = e.target.dataset.pl
	//nb flags in itemStructure // itemStructure def in common.js
	itemObj.hasAdditionalInputs = 1;

}
function openEditModal(e) {

	//use e to get data from the clicked item
	itemObj = new Object(itemStructure); // itemStructure def in common.js
	setItemObj( e ); //global
	console.log( "item obj is ", itemObj );

	//write the modal
	document.querySelector('#modal-container').innerHTML = createItemModal(); //modals.js

	//add pm and q
	var divToAddTo = document.querySelector('#static-section');
	writeQuantitySection( divToAddTo );
	writePricingMethodsOptionList( divToAddTo, pricingArr );
	//write pm explan
	explanatoryDiv = document.querySelector('#pricing-explanatory');
	setPmExplanatoryText( explanatoryDiv, itemObj, pricingArr );

	// update UI with itemObj data
	document.querySelector('#itemStr').value = itemObj.itemStr;
	document.querySelector('#quantity-section input').value = itemObj.q;
	document.querySelector('#pricing-method-select').value = itemObj.pm;
	//if the item is in the basket, hide "in basket button"
	if( e.target.classList.contains("picked") ) 
		document.querySelector('#in-basket-btn').classList.add("hidden");

	var nextDivToAddTo = document.querySelector('#measures-section');
	let tempPm = itemObj.pm;
	writeAdditionalInputs( tempPm, nextDivToAddTo );

	//write data to html
	insertDataToModal(itemObj);

	//add listeners
	document.querySelector('#itemStr').addEventListener('change', captureItemChange );
	if(document.querySelector('#pricing-method-select')) 
		document.querySelector('#pricing-method-select').addEventListener('change', handlePmChange );
	document.querySelector('#finished-edit-btn').addEventListener('click', finishedEdit ); //async
	document.querySelector('#next-week-btn').addEventListener('click', setNextWeek ); //async
	document.querySelector('#in-basket-btn').addEventListener('click', inBasket ); //async
	document.querySelector('#delete-item-btn').addEventListener('click', deleteItem ); //asyn
	document.querySelector('#get-related-pricing').addEventListener('click', getRelatedPricing ); //asyn	

	//ease into view, with animation
	//toggleClass( "edit-item-modal", "no-viz", "viz" );
	document.querySelector('#edit-item-modal').classList.replace("no-viz","viz"); //native method

	//set the rating
	// if( itemObj.rating == 1 ) {
	// 	//we hate this one
	// 	document.querySelector('#current-rating').textContent = "Yuk / Errrgh";
	// } else if ( itemObj.rating == 5 ) {
	// 	//rating = 5, we love this one
	// 	document.querySelector('#current-rating').textContent = "Yum / mmmmmm ";
	// } else {
	// 	//we meh this one
	// 	document.querySelector('#current-rating').textContent = "Meh / Errrr";
	// }
	
	// //hide subs input if foodstuff is a core item, subs is a row in items tb only
	// //if a foodstuff is core item only, it has an itemID == 0, 
	// if( itemObj.itemID > 0 ) {
	// 	//it is an item, show subs input, which defaults to hidden
	// 	document.querySelector('#substitutes-section').classList.remove('hidden');
	// }

	//handle never again choice
	//never again is a binary choice in items tb, 1 or 0
	// if( itemObj.itemID > 0 ) {
	// 	//it is an item, show "never again" button, which defaults to hidden
	// 	document.querySelector('#never-again-section').classList.remove('hidden');
	// }
}
//read the DOM and insert values from itemObj/item span
function insertDataToModal(itemObj) {
	//read the DOM and insert values
	if( itemObj.isPack ) {
		//there is always a cost section
		document.querySelector('#cost-section input').value = itemObj.pc;

		//weight is a special case with 3 poss
		if( document.querySelector('#weight-section input')) {
			if( itemObj.pm == 3 ) {
				//we have a pack of items with a total weight
				document.querySelector('#weight-section input').value = itemObj.pw;
			} else {
				//if we have w, we have a pack of items with indiv w
				document.querySelector('#weight-section input').value = itemObj.iw;
			}
		}

	} else {
		//we always have a cost section
		document.querySelector('#cost-section input').value = itemObj.ic;
		if( document.querySelector('#weight-section input')) 
			document.querySelector('#weight-section input').value = itemObj.iw;
	}
	//q is always just q
	document.querySelector('#quantity-section input').value = itemObj.q;
	//ipp is conditional, but only 1 value
	if( document.querySelector('#ipp-section input'))
		document.querySelector('#ipp-section input').value = itemObj.ipp;
	//vol in ui is always iv
	if( document.querySelector('#volume-section input'))
		document.querySelector('#volume-section input').value = itemObj.iv;
	//len in ui is always il
	if( document.querySelector('#length-section input'))
		document.querySelector('#length-section input').value = itemObj.il;
	//calc and insert icpu
	setIcpu(itemObj); //one function does it all
}
async function getRelatedPricing() {
	console.log("getting related pricing from earlier purchases");
	serverData = new Object();
	serverData.command = "get-related-pricing";
	serverData.coreID = itemObj.coreID;
	serverData.itemID = itemObj.itemID;
	console.debug('sending this obj', serverData);
	const json = await sendFormData( groceriesEP, serverData );
	if( json.errors == "none" ) {
		console.info('got res ', json );

		//create new dev to hold modal, we are using modal-container already
		var relatedPricingContainer = document.createElement("div");
		relatedPricingContainer.id = "related-pricing-modal-container";
		document.querySelector('#main').appendChild(relatedPricingContainer);

		//write modal
		relatedPricingContainer.innerHTML = createRelatedPricingModal();

		//write data
		var container = document.querySelector('#price-comparision-container');
		var data = json.data;
		writeRelatedPurchase( container, data );

		//ease into view
		//toggleClass( "related-pricing-modal", "no-viz", "viz");
		document.querySelector('#related-pricing-modal').classList.replace("no-viz","viz"); //native method

		//add listener
		document.querySelector('#close-related-pricing-modal').addEventListener('click', closeRelatedPricingModal );		

	} else {
		console.error('got an error', json.errors )
		console.error( json.dbError )
	}
}
function writeRelatedPurchase(container, data) {
	//add curr icpu for curr purchase
	let pm = itemObj.pm;
	let defaultSize = itemObj.defaultSize;
	let isPack  =itemObj.isPack;
	let icpu = calcIcpu( pm, defaultSize, isPack );
	let todayUnformatted = new Date(); // now
	today = dateToYMD(todayUnformatted);
	let firstLine = `<div>£${icpu}/Kg ${today} ( today's purchase )</div>`;
	container.innerHTML = firstLine;

	for( var i=0; i< data.length; i++ ) {
		//purchaseDate, icbw, icbv 
		let date = new Date(data[i].purchaseDate);
		let purchaseDate= dateToYMD(date);

		if( data[i].icbw ) {
			//we have a w
			let w = parseFloat( data[i].icbw ).toFixed(2);
			let html = `<div>£${w}/Kg ${purchaseDate} </div>`;
			container.innerHTML += html;
		}
		if( data[i].icbv ) {
			//we have a v
			let v = parseFloat( data[i].icbv ).toFixed(2);
			let html = `<div>£${v}/litre ${purchaseDate} </div>`;
			container.innerHTML += html;
		}		
	}
	function dateToYMD(date) {
	    var d = date.getDate();
	    d = (d <= 9 ) ? '0'+d : d;
	    var mIndx = date.getMonth(); //Month from 0 to 11
	    var m = shortMonthNames[mIndx]; // arr in hs.js
	    var y = date.getFullYear();
	    return `${d} ${m} ${y}`;
	}
}
function closeRelatedPricingModal() {
	//rm listener first
	document.querySelector('#close-related-pricing-modal').removeEventListener('click', closeRelatedPricingModal );

	//ease out of view first
	//toggleClass( "related-pricing-modal", "viz", "no-viz");
	document.querySelector('#related-pricing-modal').classList.replace("viz","no-viz"); //native method

	//delete contents
	removeChildren(document.querySelector('#related-pricing-modal-container'));
	//del container
	document.querySelector('#related-pricing-modal-container').remove();
}
async function setNextWeek() {
	serverData = new Object();
	serverData.command = "next-week";
	serverData.coreID = itemObj.coreID;
	serverData.purchaseID = itemObj.purchaseID;
	console.debug('sending this obj', serverData);
	const json = await sendFormData( groceriesEP, serverData );
	if( json.errors == "none" ) {
		console.info('got no errors from server, trying to change the client list');
		//clear the modal
		removeChildren( document.querySelector('#modal-container') );
		//del from display
		deleteItemSpan( itemObj )
		//sort
		sortDisplayedItems( 'unpicked');
		showSnackBar('Item saved for next week', 3 );			
	} else {
		console.error('got an error', json.errors )
		console.error( json.dbError )
	}
}
async function deleteItem() {
	if( !connectionObj.isOnline ) {
		showSnackBar("no network available. You top person.", 3 );
		return;
	}
	serverData = new Object();
	serverData.command = "delete-one";
	serverData.purchaseID = itemObj.purchaseID;
	console.debug("sending this data to server, ",  serverData );
	const json = await sendFormData( groceriesEP, serverData );
	if( json.errors == "none" ) {
		//delete the span and resort
		deleteItemSpan( itemObj );
		//sort remainder
		sortDisplayedItems('unpicked');
		//clear modal
		closeEditModal();
		//clear item data
		itemObj.reset_all();
		showSnackBar( "Item deleted. You are so wonderful, it hurts me to see it.", 3 )
	} else {
		//the server didn't like our data
		console.debug( json )
	}
}
async function updateServerForPurchase(itemObj) {
	//run for inBasket() and finishedEdit() functions
	//itemObj is updated because it is global, serverData is an extract of itemObj

	console.log('trying to update server ');
	//update the server if we have connection
	if( connectionObj.isOnline == false ) {
		console.info("there is no network, will sync when next online");
		showSnackBar("there is no network, will sync when next online", 3 );
		return false;
	}

	//update the server
	let serverData = new Object();
	serverData.command 		= "update-purchase";
	serverData.purchaseID	= itemObj.purchaseID;
	serverData.coreID 		= itemObj.coreID;
	serverData.itemID 		= itemObj.itemID;
	serverData.itemStr 		= itemObj.itemStr;
	serverData.newItem		= itemObj.newItem;
	serverData.pm 			= itemObj.pm;
	serverData.isPack		= itemObj.isPack;

	//collect calc ic,pc,iw,pw etc from UI inputs, add to itemObj
	mapQuantities( itemObj );
	//collect q
	itemObj.q = document.querySelector("#quantity-section input").value;

	//pass weights and measures from itemObj to serverObj
	serverData.ipp 	= itemObj.ipp; 
	serverData.ic 	= itemObj.ic;
	serverData.pc 	= itemObj.pc;			
	serverData.iv 	= itemObj.iv;
	serverData.pv 	= itemObj.pv;
	serverData.iw 	= itemObj.iw;
	serverData.pw 	= itemObj.pw;
	serverData.il 	= itemObj.il;
	serverData.pl 	= itemObj.pl;
	serverData.q 	= itemObj.q;

	console.debug('sending this data as serverData ', serverData);
	const json = await sendFormData( groceriesEP, serverData );
	if( json.errors == "none" ) {
		return true;
	} else {
		console.error('got an error', json.errors );
		return false;
	}
}
async function inBasket() {

	console.log(" handling in basket button");
	/*
		validate first,
		if price or weight or volume are zero or empty, don't allow user
		to put item in the basket, when it comes to checkout and confirming 
		we should force completion of data
	*/
	//validation
	let isOk = validateMeasuresInputs(); //returns bool
	if( !isOk ) return;

	//if item is edited update server first
	if( itemObj.isEdited ) { 
		//nb this code is repeated in finishedEdit() better code would not repeat
		//OSIO only say it once
		console.log("item is edited, update server first")

		//deal with edited item str
		handleItemStrChange( itemObj );

		//nb we update itemObj with any UI changes in the following function
		let success = await updateServerForPurchase(itemObj);
		if( success ) {
			//rewrite the item span html for new data
			updateSpan( itemObj );
		} else {
			showSnackBar( "cannot update the item on server",3)
		}
	}

	let purchaseID = itemObj.purchaseID;	
	setPickedClass(purchaseID, "unpicked", "picked"); //id, from class, to class
	sortDisplayedItems('unpicked');

	//clear the modal
	closeEditModal();

	//report
	showSnackBar('Updated and in your basket', 2 );
}
async function finishedEdit() {

	console.log(" handling finished edit button")

	//if we edited, update server first, then update item span
	if( itemObj.isEdited ) {
		console.log("item is edited, must update server");

		//validation of zero inputs is not nec here, only when putting item in basket

		//deal with edited item str
		handleItemStrChange( itemObj );

		//nb we update itemObj for changes to UI values in the following function

		let success = await updateServerForPurchase(itemObj);
		if( success ) {
			//update item in the list, itemObj has been updated with new inputs for ic,pc etc
			updateSpan( itemObj );
			//sort again
			sortDisplayedItems('unpicked');
		} else {
			console.log("cannot update the serve leaving item unchanged")
			showSnackBar('cannot update the server, leaving item unchanged',3 );			
		}
	} else {
		console.log("item is not edited, one must simply close the modal")
	}

	//empty the modal HTML
	closeEditModal();
}
function closeEditModal() {

	//rm listeners first
	document.querySelector('#itemStr').removeEventListener('change', captureItemChange );
	//if(document.querySelector('#pricing-method-select')) 
		document.querySelector('#pricing-method-select').removeEventListener('change', handlePmChange );
	document.querySelector('#finished-edit-btn').removeEventListener('click', finishedEdit ); //async
	document.querySelector('#next-week-btn').removeEventListener('click', setNextWeek ); //async
	document.querySelector('#in-basket-btn').removeEventListener('click', inBasket ); //async
	document.querySelector('#delete-item-btn').removeEventListener('click', deleteItem ); //asyn
	document.querySelector('#get-related-pricing').removeEventListener('click', getRelatedPricing ); //asyn	

	//toggle to no-viz first
	//toggleClass( "edit-item-modal", "viz", "no-viz" );
	document.querySelector('#edit-item-modal').classList.replace("viz","no-viz"); //native method

	//rm html
	removeChildren( document.querySelector('#modal-container'));

	//clear the data
	console.log( "clearing the item obj");
	itemObj.reset_all();

	//report
	console.log( "closing edit modal");
}
//#################### add and edit modals ####################
//rtn a bool
function determineIsPack(pm){
	var pmIndex = pm - 1;
	//the pricing table holds flags for isPack =1 where the pm is for packs, so we can just read it off from glob arr
	return pricingArr[pmIndex]['isPack'];
}
function validateMeasuresInputs() {
	console.log("looking for zero or empty inputs in UI");
	//returns true or false, and displays snackbar on err

	//cost can be empty or 0
	if( document.querySelector('#cost-section input').value == 0) { //it is a str '0' but evaluates to int
		showSnackBar( "enter a cost please", 4);
		return false;
	} 
	// weight section, check we have one, then test value
	if( document.querySelector('#weight-section input') ) {
		if( document.querySelector('#weight-section input').value ==0 ) {
			showSnackBar( "enter a weight please, the bigger the better",4 );
			return false;
		}
	}  
	// vol section, check we have one, then test value
	if( document.querySelector('#volume-section input') ) {
		if( document.querySelector('#volume-section input').value ==0 ) {
			showSnackBar( "enter a volume please, I am an artist",4 );
			return false;
		}
	}  
	// length section, check we have one, then test value
	if( document.querySelector('#length-section input') ) {
		if( document.querySelector('#length-section input').value ==0 ) {
			showSnackBar( "give me some length please",4 );
			return false;
		}
	} 
	// ipp section, check we have one, then test value
	if( document.querySelector('#ipp-section input') ) {
		//ipp must be int more than 1
		if( document.querySelector('#ipp-section input').value==0 ) {
			showSnackBar( "enter items in the pack please, I am growing impatient",4 );
			return false;
		}
	} 
	return true;
}
function validateMeasuresWithoutUI(e) {
	console.log("looking for zero or empty inputs in item with right swipe");
	//returns true or false, and displays snackbar on err
	if( e.target.dataset.ic == 0 ) {
		showSnackBar( "enter a cost please", 4);
		return false;		
	}
	//vol
	if( e.target.dataset.pm == 7 && (e.target.dataset.ipp ==0 || e.target.dataset.iv ==0) ) {
		showSnackBar( "update volume first please", 4);
		return false;	
	}
	if( e.target.dataset.pm == 6 && e.target.dataset.iv==0 ) {
		showSnackBar( "enter a volume please", 4);
		return false;	
	}
	//weight
	if( e.target.dataset.pm == 1 && e.target.dataset.iw == 0 ) {
		showSnackBar( "enter a weight please", 3);
		return false;	
	}
	if( ( e.target.dataset.pm == 2 || e.target.dataset.pm == 3) && (e.target.dataset.ipp == 0||e.target.dataset.iw==0) ) {
		showSnackBar( "update weight please", 4);
		return false;	
	}
	//no weight
	if( e.target.dataset.pm == 5 && e.target.dataset.ipp == 0 ) {
		showSnackBar( "enter number of items in a pack please", 3);
		return false;	
	}

	//len
	if( e.target.dataset.pm == 10 && e.target.dataset.il==0 ) {
		showSnackBar( "enter a length please", 4);
		return false;
	}
	if( e.target.dataset.pm == 11 && (e.target.dataset.ipp == 0 || e.target.dataset.il==0 ) ) {
		showSnackBar( "update length please", 4);
		return false;
	}
	return true;
}
//pm select list change event
function handlePmChange(e) {
	//used when pm select is changed, this can happen in 2 states
	//1 the user has not clicked "add item details"
	//2 the user HAS clicked add item details
	//in 1 we simply update itemObj.pm
	//in 2 we update itemobj.pm AND update the UI
	//summary, update itemObj in all cases, and update UI if case 2

	console.log(" handling pm change in select list");
	let pm = e.target.value;

	// update itemObj.pm, it is easier to maintain it here, rather than reading the select list each time
	itemObj.pm = pm;
	console.log( "updating itemObj for new pm of ", itemObj.pm );

	//update UI to show explanatory for selected pm
	let explanatoryDiv = document.querySelector('#pricing-explanatory');
	setPmExplanatoryText( explanatoryDiv, itemObj, pricingArr );

	//set isPacked flag
	itemObj.isPack = determineIsPack(pm);

	//q is visible at all times, much change it regardless of hasAdditionalInputs
	updateQForPackOrItem( itemObj );

	//we set a flag when user clicked "add item details" button
	if( itemObj.hasAdditionalInputs ) {
		//we can be writing in the edit modal OR the add modal
		var divToAddTo;
		if(document.querySelector('#add-modal-additional'))
			divToAddTo =document.querySelector('#add-modal-additional');
		if(document.querySelector('#measures-section'))
			divToAddTo =document.querySelector('#measures-section');
		let pm = itemObj.pm;

		writeAdditionalInputs( pm, divToAddTo );

		//change ui descriptions for item vs pack
		updateHeadersForPackOrItem( itemObj );

	} 
}
function writeAdditionalInputs( pm, divToAddTo ) {
	console.log("running writeAdditionalInputs "); 	

	let pmIndex = pm -1;
	let pmData = pricingArr[pmIndex];

	//clear div if there are any elem
	if( divToAddTo.children.length > 0 ) {
		console.log("div has children, remove them before writing new ones");
		removeChildren( divToAddTo );
	}

	//price in every case
	writeCostSection( divToAddTo );

	//update which inputs are visible for given pm
	console.log("channging UI modal to this pm ", pm );
	//NB SWITCH IS SENSITIVE TO INT vs TEXT CHAR OF NUMBER, but in other places js treats them the same NOT HERE
	//get a proper int first
	let intPm = parseInt( pm );
	switch( intPm ) {
			case 1:
				//weight
				writeWeightSection( divToAddTo );
				break;
			case 2:
				//
				writeWeightSection( divToAddTo );
				writeIppSection( divToAddTo );
				break;
			case 3:
				//4 chicken thighs, 8 sausages, 4 baked potatoes
				//weight
				writeWeightSection( divToAddTo );
				writeIppSection( divToAddTo );
				break;
			case 4:
				//there is no weight input, use default

				break;
			case 5:
				//est default weight, pack of these
				// no weight
				writeIppSection( divToAddTo );
				break;
			case 6:
				//single bottle
				//vol
				writeVolumeSection( divToAddTo );
				break;
			case 7:
				//pack /box / case of bottle
				//vol
				writeVolumeSection( divToAddTo );
				writeIppSection( divToAddTo );
				break;
			case 8:
				//1 item, no measures
				break;
			case 9:
				//pack of item, no measures
				writeIppSection( divToAddTo );
				break;
			case 10:
				//1 item, length
				writeLengthSection( divToAddTo );
				break;
			case 11:
				//1 item, length
				writeLengthSection( divToAddTo );
				writeIppSection( divToAddTo );
				break;
			default:
				console.log("no matches for switch ")
	}
	//add listener for price comparision
	document.querySelector('#get-related-pricing').addEventListener('click', getRelatedPricing ); //asyn
	/* 
	 nb the click event listener for all these divs (there are a lot) are at the doc level 
	 this is because the actual button elements change a lot, and may or may not be present
	 you can't set a listener for a button that doesn't exist yet, but you can set a document
	 listener that tests if it is or not
	*/
}
function updateQForPackOrItem( itemObj ){

	//update UI quantity text content for either items or packs 
	console.log("updating quant header to How many packs/items?");

	if( itemObj.isPack ) {
		document.querySelector('#quantity-section h2').textContent = "How many packs?";
	} 
	else {
		document.querySelector('#quantity-section h2').textContent = "How many items?";
	}
}
//how many items? to how many packs? and vice versa
function updateHeadersForPackOrItem( itemObj ){

	//update UI text content for either items or packs 
	if( itemObj.isPack ) {
		console.log("have a pack");

		document.querySelector('#cost-section h2').textContent = "Pack cost?";

		//nb vol and len are never packed with total vol and total len, always by the item
		if( itemObj.pm == 3 )
			document.querySelector('#weight-section h2').textContent = "Pack weight?";
	} 
	else {
		console.log("do not have a pack");

		document.querySelector('#cost-section h2').textContent = "Item cost?";		

		if( itemObj.pm ==1 || itemObj.pm ==2 )
			document.querySelector('#weight-section h2').textContent = "Item weight?";
	}
}

//take ui and create measures data for server
function mapQuantities( obj ) {

	if( obj.isPack == 0 ) {
		//read cost input, must be ic
		obj.ic = document.querySelector('#cost-section input').value;

		//NOT a pack => set iw,iv, il

		//rtns null if not exists
		if( document.querySelector('#weight-section input') ) {
			obj.iw = document.querySelector('#weight-section input').value; //default = 0
		} 
		//rtns null if not exists
		if( document.querySelector('#volume-section input') ) {
			obj.iv = document.querySelector('#volume-section input').value; //default = 0
		} 
		//rtns null if not exists
		if( document.querySelector('#length-section input') ) {
			obj.il = document.querySelector('#length-section input').value; //default = 0
		} 
	} 
	else {

		//we must have ipp
		obj.ipp = document.querySelector('#ipp-section input').value;

		//read cost input, must be ic
		obj.pc = document.querySelector('#cost-section input').value;
		//calc ic
		obj.ic = obj.pc / obj.ipp;
		//trim to 2 dec places
		obj.ic = obj.ic.toFixed( 2 );

		//IS a pack => set pw,pv,pl, ipp
		//CALCULATE iw, iv, il
		if( document.querySelector('#weight-section input') ) {
			//with w we could have a pw or an iw
			if( obj.pm == 2 ) {
				//we have iw
				obj.iw = document.querySelector('#weight-section input').value; //default = 0
				//calc pw
				obj.pw = obj.iw * obj.ipp;	
			} else {
				//we have pw
				obj.pw = document.querySelector('#weight-section input').value; //default = 0
				//calc iw
				obj.iw = obj.pw / obj.ipp;
				//trim float to 2 dec places, we need a clean int
				obj.iw = obj.iw.toFixed( 0 );
			}
		} 
		//rtns null if not exists
		if( document.querySelector('#volume-section input') ) {
			//vol will always be item volume
			obj.iv = document.querySelector('#volume-section input').value; //default = 0
			//calc pv
			obj.pv = obj.iv * obj.ipp;
		}
		//rtns null if not exists
		if( document.querySelector('#length-section input') ) {
			//packs will always have item length
			obj.il = document.querySelector('#length-section input').value; //default = 0
			//calc pl
			obj.pl = obj.il * obj.ipp;
		} 
	}
	return obj;
}
//item str input change event (user changed item name)
function captureItemChange(e) {
	//change event fires when user leaves the input, by clicking or touching outside the element
	//nb can't use e.target, becuase this fires as the user clicks OUTSIDE
	//sadly the change event is also fired when user selects from the datalist, at this point
	//there can be no changes to the itemStr, so we need another test first, compare the db itemStr
	//to the value in the input given by e.target.value
	if( itemObj.itemStr != e.target.value ) {
		//we have a change
		itemObj.itemStrNew = e.target.value; //capture changed str, retain orig, in case user decides not to use new
		itemObj.isEdited = 1;
		itemObj.itemStrChanged = 1;	
	}
}
function handleItemStrChange(itemObj) {
	console.log("checking if item string is changed")
	if( itemObj.itemStrChanged ) {
		var newItem = confirm("you have changed the description- do you want to save this as a new food item?");
		if( newItem ) {
			itemObj.newItem = 1;
			itemObj.itemStr = itemObj.itemStrNew; //set item str to the one we saved with captureItemChange() listener
		} else {
			itemObj.newItem = 0;
			//no need to change itemStr, use the one already captured
		}
	}
}
//################## cost,quant, w&measures buttons #####################
function changeCost(e) {
	console.log('you are changing the cost');
	let step = e.target.getAttribute('data-c')/100;
	console.log('we are going to increase the cost by ',step);
	//get input to change, either ic or pc
	let divToChange = e.target.parentNode.querySelector('input'); //there isonly 1 input in the parent div elems

	//test curr value in case it is empty
	if( divToChange.value == '' ) divToChange.value = 0;
	//conv text val to float
	let currentValue = parseFloat(divToChange.value);
	//add up
	let newValue = currentValue + step;
	//format
	newValue = newValue.toFixed(2); //NaN
	//change the elem
	divToChange.value = newValue;
	setIcpu(itemObj);

	//flag the change
	itemObj.isEdited = 1;		
}
function zeroTheCost(e) {
	// itemObj.ic = 0;
	// itemObj.pc = 0;
	//get input to change
	let divToChange = e.target.parentNode.querySelector('input'); //there isonly 1 input in the parent div elems
	divToChange.value = 0;
	// document.querySelector('#ic').value = itemObj.ic; //type=number
	// document.querySelector('#pc').value = itemObj.pc; //ditto
	// document.querySelector('#tc').textContent = itemObj.calc_tc(); //span, calc tc sets and returns value
	// document.querySelector('#icbw').textContent = itemObj.calc_icbw(); //span
	// document.querySelector('#icbv').textContent = itemObj.calc_icbv();
	itemObj.isEdited = 1;
	setIcpu(itemObj);
}
function changeWeight(e){
		console.log('you are changing the weight');
		//get input to change, either ic or pc
		let divToChange = e.target.parentNode.querySelector('input'); //there isonly 1 input in the parent div elems
		let step = parseInt ( e.target.getAttribute('data-q') );
		console.log('we are going to increase the weight by ',step);
		//test curr value in case it is empty
		if( divToChange.value == '' ) divToChange.value = 0;
		//conv text val to float
		let currentValue = parseInt( divToChange.value );
		//add up
		let newValue = currentValue + step;
		//change the elem
		divToChange.value = newValue;
		itemObj.isEdited = 1;
	setIcpu(itemObj);
}
function zeroTheWeight(e){
		console.log('you are zeroing the weight');
		//get input to change, either ic or pc
		let divToChange = e.target.parentNode.querySelector('input'); //there isonly 1 input in the parent div elems
		//change the elem
		divToChange.value = 0;

		itemObj.isEdited = 1;
		setIcpu(itemObj);
}
function changeQuantity(e){
		console.log('you are changing the q');
		//get input to change
		let divToChange = e.target.parentNode.querySelector('input'); //there isonly 1 input in the parent div elems
		let step = parseInt ( e.target.getAttribute('data-q') );
		console.log('we are going to increase the q by ',step); //nb this maybe 1 or -1
		//test curr value in case it is empty
		if( divToChange.value == '' ) divToChange.value = 0; //should not be nec
		//conv text val to float
		let currentValue = parseInt( divToChange.value );
		//add up
		let newValue = currentValue + step;
		//if 0 set to 1
		if( newValue == 0 ) newValue = 1; //elem has min=1, but it doesn't prevent 0  or less being entered, doh!
		//change the elem
		divToChange.value = newValue;

		itemObj.isEdited = 1;
		if( itemObj.hasAdditionalInputs ) setIcpu(itemObj);
}
function clearQuantity(e){
		console.log('you are zeroing the q');
		//get input to change
		let divToChange = e.target.parentNode.querySelector('input'); //there isonly 1 input in the parent div elems
		//change the elem
		divToChange.value = 1;

		itemObj.isEdited = 1;
			setIcpu(itemObj);
}
function changeIpp(e){
		console.log('you are changing the ipp');
		//get input to change
		let divToChange = e.target.parentNode.querySelector('input'); //there isonly 1 input in the parent div elems
		let step = parseInt ( e.target.getAttribute('data-q') );
		console.log('we are going to increase the ipp by ',step);
		//test curr value in case it is empty
		if( divToChange.value == '' ) divToChange.value = 0;
		//conv text val to float
		let currentValue = parseInt( divToChange.value );
		//add up
		let newValue = currentValue + step;
		//change the elem
		divToChange.value = newValue;

		itemObj.isEdited = 1;
	setIcpu(itemObj);
}
function clearIpp(e){
		//i changed the default to 0 on the server 25 oct 2023
		console.log('you are setting the ipp to 0');
		//get input to change
		let divToChange = e.target.parentNode.querySelector('input'); //there isonly 1 input in the parent div elems
		//change the elem
		divToChange.value = 0;

		itemObj.isEdited = 1;
			setIcpu(itemObj);
}
function changeVolume(e){
		console.log('you are changing the vol');
		//get input to change
		let divToChange = e.target.parentNode.querySelector('input'); //there isonly 1 input in the parent div elems
		let step = parseInt ( e.target.getAttribute('data-q') );
		console.log('we are going to increase the vol by ',step);
		//test curr value in case it is empty
		if( divToChange.value == '' ) divToChange.value = 0;
		//conv text val to float
		let currentValue = parseInt( divToChange.value );
		//add up
		let newValue = currentValue + step;
		//change the elem
		divToChange.value = newValue;

		itemObj.isEdited = 1;
			setIcpu(itemObj);
}
function zeroTheVolume(e){
			console.log('you are zeroing the vol ');
		//get input to change
		let divToChange = e.target.parentNode.querySelector('input'); //there isonly 1 input in the parent div elems
		//change the elem
		divToChange.value = 0;

		itemObj.isEdited = 1;
			setIcpu(itemObj);
}
function changeLength(e){
		console.log('you are changing the length');
		//get input to change
		let divToChange = e.target.parentNode.querySelector('input'); //there isonly 1 input in the parent div elems
		let step = parseInt ( e.target.getAttribute('data-q') );
		console.log('we are going to increase the length by ',step);
		//test curr value in case it is empty
		if( divToChange.value == '' ) divToChange.value = 0;
		//conv text val to float
		let currentValue = parseInt( divToChange.value );
		//add up
		let newValue = currentValue + step;
		//change the elem
		divToChange.value = newValue;
		itemObj.isEdited = 1;
		setIcpu(itemObj);
}
function zeroTheLength(e){
		console.log('you are zeroing the length ');
		//get input to change
		let divToChange = e.target.parentNode.querySelector('input'); //there isonly 1 input in the parent div elems
		//change the elem
		divToChange.value = 0;
		itemObj.isEdited = 1;
		setIcpu(itemObj);
}
function updateTotalCost() {
	let cost = document.querySelector('#cost-section input').value;
	let quantity = document.querySelector('#quantity-section input').value;
	return cost * quantity;
}
function setIcpu(itemObj) {
	console.log("icpu - calculating, getting units and updating UI");
	let pm = itemObj.pm;
	let defaultSize = itemObj.defaultSize;
	let isPack = itemObj.isPack;
	let icpu = calcIcpu( pm, defaultSize, isPack ); //rtn float eg 2.33 OR false
	if( !icpu ) {
		clearIcpu();
		return;
	}
	let unitsStr = determineIcpuUnits( pm ); //rtns a str eg "£/metre"
	updateUIforIcpu( icpu, unitsStr );
}
function calcIcpu( pm, defaultSize, isPack ){

	//returns a float 2 dec places for icpu OR false if can't calc
	//read the DOM for values, calc considering pm, defaultSize and isPack

	console.log("calculating icpu using pm of ", pm )
	var cost, unitVal, icpu;

	cost = document.querySelector('#cost-section input').value; //£
	console.log("cost is ", cost )
	if( cost == 0 || cost == '' ) return false;

	//get v
	if( document.querySelector('#volume-section input'))
		unitVal = document.querySelector('#volume-section input').value / 1000; // in ml 
	//get len
	if( document.querySelector('#length-section input'))
		unitVal = document.querySelector('#length-section input').value; // in m
	//get w
	if( document.querySelector('#weight-section input'))
		unitVal = document.querySelector('#weight-section input').value /1000; //kg

	//we can test for 0 here
	if( unitVal == 0 || unitVal == '' ) return false;

	//no v, len or w
	//if we have no unit inputs it could be item by weight, ie eggs or single apple or cabbage
	//or it could be a DVD or pink bra and panty set, with no weight
	//to test we can check the pm again
	if( pm == 4 || pm == 5 ) {
		console.log(" we have a food item without weight, lets use default size of ..", defaultSize );
		//use default weight
		unitVal = defaultSize / 1000;
	}
	//if no measure, it must be an item ie DVD or newspaper
	if( pm == 8 || pm == 9 ) {
		unitVal = 1; // ie £3 for 1 unit =f £3/unit, £3 for 2 units = £1.50/unit
	}

	//if all this fails, rtn err
	if( typeof unitVal == 'undefined' ) return false;

	icpu = cost / unitVal;
	icpu = icpu.toFixed( 2 );
	console.log("unit val (Kg, Litres, metres ) is ", unitVal );
	console.log("icpu before checking if for pack adj is ", icpu );
	if( isPack ) {
		console.log("there is a pack, adjusting for it");
		//validate ipp first
		let ippVal = document.querySelector('#ipp-section input').value;
		if( ippVal == 0 || ippVal == '' ) return false;

		//we only have a pw if packed items with total weight (4 chicken thighs 450g)
		if( pm == 3 ) { //pack with total w
			console.log("we have a total weight already");
			return icpu;
		}
		else {
			//in all other cases we have an item w, v or len, and a pack, so divide again
			console.log( " we have indiv weights in a pack of n, so divide again by n")
			icpu = icpu / document.querySelector('#ipp-section input').value;
			icpu = icpu.toFixed( 2 ); //trim again, else 3.8586858685868
			return icpu;
		}
	} 
	console.log("no adj needed for packs, unit val is still ", icpu )
	return icpu;
}
function determineIcpuUnits( pm ) {
	//returns a str for relevant £ per unit
	if( pm == 1 || pm == 2 || pm==3 ) return "£/kg";
	if( pm == 4 || pm == 5  ) return "£/kg";
	if( pm == 6 || pm == 7  ) return "£/litre";
	if( pm == 8 || pm == 9  ) return "£/item";
	if( pm == 10 || pm == 11 ) return "£/metre";
}
function updateUIforIcpu( icpu, unitsStr ) {
	document.querySelector('#icpu').textContent = `${icpu}`;
	document.querySelector('#icpu-units').textContent = `${unitsStr}`;
}
function clearIcpu(){
	document.querySelector('#icpu').textContent = `n/a`;
	//document.querySelector('#icpu-units').textContent = `${unitsStr}`;	
}
//################### checkout modal ###########################
async function openCheckoutModal() {
	//if no items 
	if(addUpQuantities("basket") == 0 ){
		showSnackBar('nothing to checkout, put something in your basket first', 3 );
		return;
	}
	if( connectionObj.isOnline === false ) {
		showSnackBar("You are not online, you can't confirm the order now", 3 );
		return;
	}

	//ask if they want to add to accounts
	const useAccounts = confirm( "do you want to add to accounts as well? Click cancel if no");
	if( useAccounts ) {
		//we must be signed in
		if( serverObj.timeRemaining == 0 ) {
			//toggleClass("main-menu-modal","viz","no-viz"); // hide modal nav
			document.querySelector('#main-menu-modal').classList.replace("viz","no-viz"); //native method
			openSignInModal(); //show signin modal
			//showSnackBar("you need to sign in to confirm", 3 );
			return;
		}

	} 
	//set the flag accordingly, we need it when confirm basket button is clicked
	//we must convert true/false from confirm() because it will be sent to the 
	//server as a string !! 'true' or 'false' and so if( useAccounts ) will always be true ! WTF
	if( useAccounts ) {
		itemObj.useAccounts = 1;
	} else {
		itemObj.useAccounts =0;
	}

	//hide menu modal
	//toggleClass('main-menu-modal','viz','no-viz');
	document.querySelector('#main-menu-modal').classList.replace("viz","no-viz"); //native method

	//write modal html
	document.querySelector('#modal-container').innerHTML = createCheckoutModal(); // modals.js
	//set current date to current date in input
	document.querySelector('#transaction-date').value = getDateForDateElem();
	if( useAccounts ) {
		//fetch and write sets to select list
		await getSets();
		//unhide, show accounts, supermarket and banks select lists
		document.querySelector('#use-accounts').classList.remove("hidden");
		document.querySelector('#set-select').addEventListener('change', fetchAccountsAndBanks );
	}

	//add listeners
	document.querySelector('#close-checkout-modal').addEventListener('click', closeCheckoutModal );
	document.querySelector('#confirm-basket').addEventListener('click', confirmBasket );

}
function closeCheckoutModal() {
	console.log("closing checkout modal");
	//rm listeners
	document.querySelector('#close-checkout-modal').removeEventListener('click', closeCheckoutModal );
	document.querySelector('#set-select').removeEventListener('change', fetchAccountsAndBanks );
	document.querySelector('#confirm-basket').removeEventListener('click', confirmBasket );
	//rm html
	removeChildren( document.querySelector('#modal-container'));
}
async function fetchAccountsAndBanks(e) {
		//user is choosing a set of accounts to confirming the whole order
		if(groceryDebug ) console.log("set selected, fetching accounts payable supermarkets and bank accounts");
		//supermarket creditor accounts
		var obj = new Object();
		obj.setID = e.target.value;
		obj.line1 = "Accounts payable"
		obj.line2 = "Supermarkets"
		obj.command = "get-accounts-by-line2";
		if(groceryDebug ) console.log(`sending this data to ${accountsEP}`, obj );

		var json = await sendFormData( accountsEP, obj );
		//write it to the select list
		document.querySelector('#supermarket-select').innerHTML = `<option selected disabled >Choose</option>`;
		document.querySelector('#supermarket-select').innerHTML += json.data.map( item => createOptionList( item.accountID, item.accountName) ).join('\n');
		console.log('fetched this data, ', json.data );
		//don't stress apache
		await sleep(1000);

		//get some bank accounts
		obj.line1="cash";
		obj.line2 ="cash at bank";
		json = await sendFormData( accountsEP, obj );
		//write it to select list
		document.querySelector('#bank-select').innerHTML = `<option selected disabled >Choose</option>`;
		document.querySelector('#bank-select').innerHTML += json.data.map( item => createOptionList( item.accountID, item.accountName) ).join('\n');
		console.log('fetched this data, ', json.data );

}
async function confirmBasket() {

		console.log("confirming just items in the basket");
		if( itemObj.useAccounts ) {
			//validate sets, bank account, and supermarket select lists
			if( isInvalidInput( document.querySelector('#set-select') ) ) return;
			if( isInvalidInput( document.querySelector('#bank-select') ) ) return;
			if( isInvalidInput( document.querySelector('#supermarket-select') ) ) return;			
		}

		//get a list of items in the basket
		let pickedElems = document.querySelectorAll('.picked');
		let itemsArray = [];
		for( var i=0; i<pickedElems.length; i++ ) {
			let arr = [ pickedElems[i].dataset.purchaseid, pickedElems[i].dataset.coreid ]; //purchaseID and coreID
			itemsArray.push( arr );
		}
		//creat a serverdata obj
		const serverData = new Object();
		serverData.command = "confirm-basket";
		//set flag if we want to add to accounts tb as well, set in openCheckoutModal()
		serverData.useAccounts = itemObj.useAccounts;
		serverData.transactionDate = document.querySelector('#transaction-date').value;
		if( itemObj.useAccounts ) {
			serverData.setID = document.querySelector('#set-select').value;
			serverData.bankAccountID = document.querySelector('#bank-select').value;
			serverData.accountID = document.querySelector('#supermarket-select').value;
			serverData.orderValue = addUpCosts("basket");
		}
		//we always need an arr of [purchaseid, coreid]
		serverData.itemsArray = JSON.stringify( itemsArray );
		//send data
		console.info("sending this data ", serverData );
		const json = await sendFormData( groceriesEP, serverData );

		//handle reply
		if( json.errors == 'none' ) {
			//empty list
			removeChildren(document.querySelector('#grocery-list-output'));
			//report in UI
			writeMessage("No items in your list. You are beautiful.");
			//rm modal html
			removeChildren( document.querySelector('#modal-container'));
			//report
			showSnackBar('You have confirmed the order as a purchase. Your list will now be empty',3 );
		} 
		else {
			showSnackBar('problem, see console',3 )
			console.debug( json.errors )
		}
}
async function getSets() {

	//fetch all account sets
	let fetchUrl = `${accountsEP}?command=get-sets`
	console.log('fetching sets from this url ', fetchUrl )
	var res = await fetch( fetchUrl );
	if( res.ok ) {	
		
		var jsonObj = await res.json();
		let htmlStr = "<option value='0' selected >Choose</option>";
		htmlStr += jsonObj.data.map( writeOptions ).join('\n');
		document.querySelector('#set-select').innerHTML = htmlStr;
        function writeOptions( data ) {
            return `<option value="${data.setID}" >${data.setName}</option>`
        }  
    } 
    else {
        const text = await res.text();
        console.log('raw response is ',text);
    }
    await sleep(600); //600ms to keep apache calm
    
}
//#################  howto modal  ###############################
function openHowtoModal() {

	//toggleClass( "main-menu-modal", "viz", "no-viz" );
	document.querySelector('#main-menu-modal').classList.replace("viz","no-viz"); //native method

	//write html
	document.querySelector('#modal-container').innerHTML = createHowToModal(); // modals.js
	//add listener
	document.querySelector('#close-howto-modal').addEventListener('click', closeHowtoModal );

}
function closeHowtoModal() {
	console.log("closing howto modal");
	//rm listener
	document.querySelector('#close-howto-modal').removeEventListener('click', closeHowtoModal );
	//rm html
	removeChildren( document.querySelector('#modal-container')); 

}
//##############   order summary  #########################
function openOrderSummaryModal() {
	
	//close the menu modal (hide it using classes)
	//toggleClass('main-menu-modal','viz','no-viz');
	document.querySelector('#main-menu-modal').classList.replace("viz","no-viz"); //native method

	//write modal html
	document.querySelector('#modal-container').innerHTML = createOrderSummaryModal(); // modals.js
	//add listeners
	document.querySelector('#close-order-summary-modal').addEventListener('click', closeSummaryOrderModal );

	//update UI
	//decided to show basket only if there are basket items, and whole list only if not
	//the sections default to visible, so add class=hidden to hide them
	if( addUpQuantities("basket") == 0 ) {
		//hide basket summary, we don't have anything in it
		document.querySelector('#basket-summary').classList.add("hidden");
		document.querySelector('#list-value').textContent = addUpCosts();
		document.querySelector('#list-number').textContent = addUpQuantities();
		document.querySelector('#list-weight').textContent = addUpWeights() / 1000;
	} else {
		//show the basket section, hide whole list
		document.querySelector('#whole-list-summary').classList.add("hidden");
		document.querySelector('#basket-value').textContent = addUpCosts("basket");
		document.querySelector('#basket-number').textContent = addUpQuantities("basket");
		document.querySelector('#basket-weight').textContent = addUpWeights("basket") / 1000;
	}
}
function closeSummaryOrderModal() {
	console.log( "closing order summary modal");
	//rm listeners
	document.querySelector('#close-order-summary-modal').removeEventListener('click', closeSummaryOrderModal );
	//rm html
	removeChildren( document.querySelector('#modal-container')); 
}

//########### save a copy  #####################################
function openSaveCopyModal() {
	
	//close the menu modal (hide it using classes)
	//toggleClass('main-menu-modal','viz','no-viz');
	document.querySelector('#main-menu-modal').classList.replace("viz","no-viz"); //native method

	//write modal html	
	document.querySelector('#modal-container').innerHTML = createSavePaperCopyModal(); // modals.js
	//add listeners
	document.querySelector('#close-save-copy-modal').addEventListener('click', closeSaveCopyModal );
	document.querySelector('#print-list-btn').addEventListener('click', printGroceryList );
	document.querySelector('#make-pdf-btn').addEventListener('click', convert_HTML_To_PDF );
}
function closeSaveCopyModal() {
	console.log("closing save copy modal");
	//rm listeners (do this first, otherwise elem don't exist)
	document.querySelector('#close-save-copy-modal').removeEventListener('click', closeSaveCopyModal );
	document.querySelector('#print-list-btn').removeEventListener('click', printGroceryList );
	document.querySelector('#make-pdf-btn').removeEventListener('click', convert_HTML_To_PDF );
	//remove modal html
	removeChildren( document.querySelector('#modal-container') );
}
function printGroceryList( ) {

	var divToPrint =document.querySelector('#grocery-list-output');
	//Get the HTML of whole page
	let oldPage = document.body.innerHTML;
	document.body.innerHTML = ''
	let heading = document.createElement('h2')
	heading.textContent = "Brainbox grocery order"
	document.body.appendChild( heading )
	document.body.appendChild( divToPrint )

    //Print Page
    window.print();

    //Restore orignal HTML
    document.body.innerHTML = oldPage;
    //I think I have to restore the listeners, the close button does not function
	document.querySelector('#close-save-copy-modal').addEventListener('click', closeSaveCopyModal );
	document.querySelector('#print-list-btn').addEventListener('click', printGroceryList );
	document.querySelector('#make-pdf-btn').addEventListener('click', convert_HTML_To_PDF );
	//re init the menu listeners, I have destroyed them all!
    initMenuListeners();

}
function convert_HTML_To_PDF() {
	//don't think this can be generalised, need to 
	//pass these as args
	var elems = "grocery-list-item";
	var title = "My grocery list";
	var fontsize = 16;
	var headerfontsize = 22;

	/*   Convert HTML content to PDF  lib is in lib/hs/jsPDF */
	var doc = new jsPDF();

	//loop items and print them to a pdf doc
	let items = document.querySelectorAll( elems );
	let length = items.length;

	//add a header
	doc.setFontSize( headerfontsize );
	doc.text(20, 10, title );
	//start a counter to move each line down the pdf page
	var lineCntr = 20;
	doc.setFontSize( fontsize );

	console.debug('found some items ', length )

	//give the nested loops a label, so we can break out of both
	dance:
	//loop section names nb arr at top of script
	for( var i=0; i<sectionArr.length; i++ ) {
		//reset sectionfound
		var firstitem = true;

		//loop item nodes
		for( var j=0; j<items.length; j++ ) {
			//we have written all items
			if( length == 0 ) break dance;

			if( lineCntr == 250 || lineCntr == 500 ) {
				//add a new page after 25 items
				doc.addPage();
			};

			// NB data-picked is a str, not an int
			if( sectionArr[i] == items[j].getAttribute('data-section') ) {
				if( firstitem === true ) {
					//add section header to pdf
					doc.text(20, lineCntr, sectionArr[i] );
					lineCntr +=10 //add to pdf line format
					//found flag
					firstitem = false // flag first item in this section is found
				}
				//write item to pdf obj
				console.debug('text to add ',items[j].getAttribute('data-itemstr') )
				doc.text(20, lineCntr, items[j].getAttribute('data-itemstr') );
				length--; //reduce item count
				lineCntr += 10;
			}
		}
		lineCntr +=10;
	}
	doc.save('brainbox_groceries.pdf');
}

//######### smart start modal ###########
function openSmartStartModal() {
	
	//toggleClass('main-menu-modal','viz','no-viz');
	document.querySelector('#main-menu-modal').classList.replace("viz","no-viz"); //native method

	//write html
	document.querySelector('#modal-container').innerHTML = createSmartStartModal(); // modals.js
	//add listeners
	document.querySelector('#close-smart-start-modal').addEventListener('click', closeSmartstartModal );
	document.querySelector('#smart-order-btn').addEventListener('click', fetchSmartOrder );

	//warn if user has items in their list which might conflict
	let items = document.querySelectorAll('.grocery-list-item');
	if( items.length > 0 ) {
		let warningElem = document.querySelector('#smart-order-warning')
		warningElem.textContent = "You have items in your order already";
		warningElem.style = "background: yellow; height: 40px; width: 100%";
	}
}
async function fetchSmartOrder() {
		console.log("fetching smart order");
		const serverData = new Object();
		//get days and weeks for window
		let weeks = document.querySelector('#smart-weeks').value;
		let days = document.querySelector('#smart-days').value;	
		let windowDays = weeks * 7  + parseInt( days); //nb don't need parseInt for weeks, but can't use + on value, js treats it as a string operator
		serverData.command = 'get-smart-order';
		serverData.window = windowDays;
		if(groceryDebug) console.log("sending data ", serverData );
		sendToServer( serverData )
		.then( res => {
			try {
				json = JSON.parse( res )
				if( json.errors == 'none' ){
					console.debug('smart order received from server');
					console.log("number of items is ", json.data.length )
					if( json.data ) {
						console.log(" data is ", json.data );
						//append new items and sort writeSpan
						json.data.forEach( item => writeItemSpan(item) );
						sortDisplayedItems('unpicked');
						//clear any messages
						removeChildren( document.querySelector('#grocery-list-messages') );
					} 
					console.debug('fetched a smart order' );
				} else {
					console.debug(res)
					showSnackBar('see log for error',3 )
				}

			} 
			catch (error) {
				console.error( error )
				console.error('got an error ', res)
			}
			//close the modal
		});

		//close smart order modal
		closeSmartstartModal();
}
function closeSmartstartModal() {
	console.log("closing smart start modal");
	//rm listeners (do this first, otherwise elem don't exist)
	document.querySelector('#close-smart-start-modal').removeEventListener('click', closeSmartstartModal );
	document.querySelector('#smart-order-btn').removeEventListener('click', fetchSmartOrder );
	//remove modal html
	removeChildren( document.querySelector('#modal-container') );
}

//###########  main  UI     ###############################
function toggleView(e) {
	if( viewFlag == "picked") {
		//show next view
		console.log("showing unpicked items");
		//show unpicked items using class
		sortDisplayedItems('unpicked');
		//toggle view report ( showing on the shelf or basket )
		document.querySelector('#report-view').textContent = "On the shelf";
		//toggle the navigation buttons for display picked items
		viewFlag = "unpicked";
	} 
	else {
		console.log("showing picked items");
		//show picked items using class
		sortDisplayedItems('picked');
		//toggle view report ( showing on the shelf or basket )
		document.querySelector('#report-view').textContent = "Your basket";
		//toggle the view flag
		viewFlag = "picked";
	}
	closeMainModal();
}

function takePhoto() {
	//make an obj
	let photoData = new Object();
	photoData.command = "capture-image"
	photoData.indexID = itemObj.indexID
	//create a base64 string from the canvas data
	//if we use formData we don't need to set headers...
	photoData.imageData = canvas.toDataURL("image/png");
	console.debug('sending this data', photoData)

	sendToServer( photoData )
	.then( res => {
				try {
					//reply parsed ok
					return JSON.parse( res )
				} 
				catch (error) {
					//oops
					console.error( error )
					//print server reply which can't be parsed
					console.debug('got an error ', res)
				}
	})
	.then( json => {
				if( json.errors == 'none' ){
					//show img, hide canvas elem and video elem
					console.log('image added properly, what you see is the img elem in photo modal');
					//hide the canvas elem
					canvas.style.display = 'none';
					//show the new image
					//imageElem.style.display = 'block'
					//imageElem.src = json.imgurl
					//add new image to to modal img
					document.querySelector('.bb-modal-content img').src = json.imgurl;
					//save the url to itemObj
					itemObj.imgurl = json.imgurl;
					//flag edit
					itemObj.isEdited = 1;
				} else {
					//the server didn't like our data
					console.debug( json );
				}
	})
}

function sendFeedback() {
		showSnackBar(`Supermarkets love your feedback with id ${itemObj.purchaseID}`,4 );
		console.log("need to say which supermarket, barcode and or itemstr, and API ep, or email, tweet, prob needs a modal")
}
async function loveThis() {
		showSnackBar(`you love this, it has order id ${itemObj.purchaseID}`,3 );
		await updateRating( 10 );
		document.querySelector('#current-rating').textContent = "Yum";

}
async function mehThis() {
		showSnackBar(`you are not sure, it has order id ${itemObj.purchaseID}`,3 )
		await updateRating( 5 );
		document.querySelector('#current-rating').textContent = "Err";

}
async function hateThis() {
		showSnackBar(`you HATE this, it has order id ${itemObj.purchaseID}`,3 ) 
		await updateRating( 1 );
		document.querySelector('#current-rating').textContent = "Yuk";

}
async function setNeverAgain() {
		/*
			situation = item has been purchased before AND IT IS ON THE CURRENT LIST
			we must have changed our minds, hmmm, ok see below
			user did not flag it last purchase as yuk
			it has appeared in the list again perhaps after smart list ... generate-list
			user wants to remove it from further search suggestions or smart list
			need to 
				1 flag it in index tb
			 	2 rm from current display
		*/

		//let serverData = new Object();
		serverData.command = "never-again";
		serverData.itemID = itemObj.itemID   
		console.debug("sending this to server ",  serverData )
		sendToServer( serverData )
		.then( res => {
			try {
				json = JSON.parse( res )
				if( json.errors == 'none' ){
					//clear the item span
					deleteItemSpan( itemObj )
					//clear the modal
					document.querySelector('#modal-container').innerHTML = ''
					//re-sort the list, show unpicked
					sortDisplayedItems('unpicked');
					//clear the item data
					itemObj.reset_all();
					showSnackBar('Your wish is my command.', 3 );
				} else {
					console.debug(res)
					showSnackBar('see log for error',3 )
				}
			} 
			catch (error) {
				console.error( error )
				console.debug('got an error ', res)
			}
		})

}
async function getNutritionData() {
		console.log('you want to get some nutriton')
		showSnackBar(`You want to see nutrition data, good boy`, 3 )

}
//document.querySelector('.outer').addEventListener('click', toggleCelebration )
async function toggleCelebration(e) {
	//set celebration date and save to itemObj, based on curr state of slider
	if( e.target.firstElementChild.classList.contains('selected') ) {
		//currently celebration date is set, so unset it
		if(groceryDebug) console.info("setting celebrationdate to null");
		itemObj.celebrationDate = null; 
	} 
	else {
		//curr not set, so set it
		itemObj.celebrationDate = getDateForDateElem(); // eg 2023-04-20
		if(groceryDebug) console.info("setting celebrationdate to ", itemObj.celebrationDate );
	}
	//toggle the switch by changing the class of the child element slider, func now in hs.js
	toggleSlider(e.target.firstElementChild);

	//update core tb
	const serverData = new Object();
	serverData.command = "set-celebration";
	serverData.coreID = itemObj.coreID;
	serverData.celebrationDate = itemObj.celebrationDate;
	const json = await sendFormData( groceriesEP, serverData );
	if( json.errors == 'none' ) {
		//set a flag to show we have edited the item on the server, the browser will update the UI when the modal is closed
		itemObj.isEdited = 1;
		showSnackBar( "item updated", 3 );
	} else {
		showSnackBar( "Item was not updated", 3 );
	}
	console.log(`server returned`, json );

}
// //get ready to take a photo
// async function initVideo( canvasElem, videoElem ) {
// 	// Get access to the camera!
// 	if( navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {

// 		var constraints = { 'audio': false, 'video': true }  
// 		/*
// 			'video': { width: 1280, height: 720 }  
// 			'video': { frameRate: { ideal: 10, max: 15 } } 
// 			'video': { facingMode: "user" / "environment" }

// 		*/
// 		navigator.mediaDevices.getUserMedia( constraints )
// 		.then(function(stream) {
// 			//hide the canvas elem
// 			canvasElem.style.display = 'none'
// 			//show video elem
// 			videoElem.style.display = 'block'
// 			videoElem.srcObject = stream  //don't use the follow any longer, it is going away ...ie  src= window.URL.createObjectURL(stream)
// 			videoElem.onloadedmetadata = function(e) {
//     				videoElem.play();
// 			};
// 		})
// 		.catch(function(err) { 
// 			console.log(err.name + ": " + err.message); 
// 		});
		
// 	} else {
// 		console.log('you do not have a camera which I can access');
// 	}
// }

// function changePmDivs(e) {
// 	if( groceryDebug ) console.info("changing pricing method");
// 	let pm = e.target.value;

// 	//flag the edit
// 	itemObj.isEdited = true;
// 	//change item pm
// 	itemObj.pm = pm;
// 	//reset all values
// 	itemObj.reset_all();

// 	//set isPacked flag
// 	itemObj.isPack = determineIsPack(pm);
// 	//update the explanatory under the select list

// 	//reset what to show
// 	showPricingDivs( itemObj.pm );
// }
