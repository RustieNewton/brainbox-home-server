/*
	script location
	/apps/groceries/groceries.js
	edited 9 jan 2021
	FIXME
		groceries.js is far too long, nearly 3000 lines
		divide into more manageable pieces
*/
//nb debugging const is found in common.js

var itemObj={};
var viewFlag = "unpicked"; // a flag for shelf (unpicked) or basket (picked)
//swipes
var startX, startY, startTime;
const allowedTime = 500; //FIXME what should this be
const horizThreshold = 50; //FIXME what should this be
const vertThreshold = 40;

//nb options/main menu listeners set up in initApp() 

//click handler for cost, quantities, weights and measures
document.addEventListener( 'click', async e => {

	//we can dynamically add listeners for items, but we can't test if one is already set, this is the only way
	if( e.target.classList.contains( 'grocery-list-item' ) ) openEditModal(e);  //functions.js
	
	if( e.target.classList.contains( 'change-cost-btn' ) ) changeCost(e);
	if( e.target.classList.contains( 'zero-the-cost' ) ) zeroTheCost(e);	

	if( e.target.classList.contains( 'change-weight-btn' ) ) changeWeight(e);
	if( e.target.classList.contains( 'zero-the-weight' ) ) zeroTheWeight(e);

	if( e.target.classList.contains( 'change-q-btn' ) ) changeQuantity(e);
	if( e.target.classList.contains( 'clear-q' ) ) clearQuantity(e);

	if( e.target.classList.contains( 'change-ipp-btn' ) ) changeIpp(e);
	if( e.target.classList.contains( 'clear-ipp' ) ) clearIpp(e);

	if( e.target.classList.contains( 'change-volume-btn' ) ) changeVolume(e);
	if( e.target.classList.contains( 'zero-the-volume' ) ) zeroTheVolume(e);

	if( e.target.classList.contains( 'change-length-btn' ) ) changeLength(e);
	if( e.target.classList.contains( 'zero-the-length' ) ) zeroTheLength(e);

});

document.addEventListener('touchstart', function(e){

	console.log("starting swipe")
	var touchsurface = e.target //the elem being touched
	let touchobj = e.changedTouches[0];
	startX = touchobj.pageX;

	startTime = new Date().getTime();
	//FIXME preventing scrolling up will be  prob on list page, 
	//touchsurface.addEventListener('touchmove', handleTouchmove, {passive:true} );
	// touchsurface.addEventListener('touchmove', function(e){
	// 	if( e.target.classList.contains("grocery-list-item") ) {
	//         e.preventDefault(); // prevent scrolling when touching 
	// 	}
    // }, false);

	//finger has stopped moving 
	touchsurface.addEventListener('touchend', handleTouchend, {passive: true} );

});

//the event listener for initApp is in common.js
async function initApp() {

	//add css and manifest links
	createCSSlinks( "groceries.css" );
	//change visible page title in tab
	document.title = "Grocery list"
	//grocery app, get list, account sets, pricing,
	if( window.location.href.match(/groceriesApp/) ) {

		//get section data if not on client
		//if( localStorage.getItem('sections') === null ) {
			console.log('fetching section data');
			await fetchSections(); //fetch and save to local storage
		//}
		//turn local storage data into an arr of obj, save to global const
		console.debug( 'creating array of sections called sectionArr' );
		sectionArr = JSON.parse( localStorage.getItem("sections") );
		//sleep 1 sec, don't upset apache
		await sleep(1000)

		//get unconfirmed items from purchase tb
		await fetchAndWriteItems();
		sortDisplayedItems('unpicked');	
		//sleep 1 sec, don't upset apache
		await sleep(1000);

		//get pricing methods if not on client
		//FIXME for dev purposes fetch anew each time
		if( groceryDebug ) console.info('fetching pricing methods from server - on load during dev');
		var pricingMethodsJSON = await fetchPricingMethods();
		pricingMethodsJSON = JSON.stringify( pricingMethodsJSON );
		pricingArr = JSON.parse( pricingMethodsJSON ); //pricingArr is global in common.js
		if( groceryDebug ) console.info('pricing methods in global arr ', pricingArr );
		//nb I added isPack and explanatory, to help I hope
		//for dev purposes rm any existing local storage
		localStorage.removeItem("pricing");
		if( groceryDebug ) console.info("removing pricing methods from storage, during dev");

		if( groceryDebug ) console.info("creating menu event listeners");
		initMenuListeners();  //functions.js

		//FIXME USE this block when pricing methods have settled and won't change
		// store pricing methods to local storage
		// pricingArr = await getPricingMethodsFromStorage(); //rtn arr or false
		// if( pricingArr === false ) {
		// 	//nothing in storage, so fetch it
		// 	var pricingMethods = await fetchPricingMethods();
		//  pricingMethodsJSON = JSON.stringify( pricingMethods );
		// 	storePricingMethods( pricingMethodsJSON );
		// 	pricingArr = JSON.parse( pricingMethodsJSON ); //pricingArr is global in common.js
		// }

	}
}

// get current order and display it used in => initApp()
async function fetchAndWriteItems() {
	const res = await fetch(`${groceriesEP}?command=get-current-order`)
	if( res.ok ) {
		const json = await res.json(); 
		if( json.errors == 'none' ) {
			if( json.data.length > 0 ) {
				if( groceryDebug ) console.info('got list from the backend', json.data );
				json.data.forEach( item => writeItemSpan(item) );
				removeChildren( document.querySelector('#grocery-list-messages') );
			} else {
				//nothing in smart list, 
				writeMessage("No items.");
			}
		} else {
			console.error( 'Error fetching current order ',json.errors )
		}
	} else {
		console.error('failed to fetch order, reply was ', res )
	}
}

//~~~~~~~~~~~~~~~~~~~~~~~~~~~  sections ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
//fetch a list of sections if not already stored
async function fetchSections() {

	//we don't have a client copy of section names
	const res = await fetch(`${groceriesEP}?command=get-sections`);
	if( res.ok ) {

		const json = await res.json(); 
		if( json.errors == 'none' ) {
			//collect the data, it arrives as an array of obj in JSON form, sectionArr is global at script head
			localStorage.setItem('sections', JSON.stringify( json.data ) )
			console.log('section names fetched and saved to client')
		} else {
			console.error( 'Error fetching section name list ',json.errors )
		}
	} else {
		console.error('failed to fetch ailename list, reply was ', res )
	}
}

//~~~~~~~~~~~~~~~~~~~~~~~~~~pricing methods ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
async function fetchPricingMethods() {

	//we don't have a client copy of section names
	const res = await fetch(`${groceriesEP}?command=get-pricing-methods`);
	if( res.ok ) {
		const json = await res.json(); 
		if( json.errors == 'none' ) {
			//rtn the JSON data
			return json.data;
		} else {
			if( groceryDebug ) console.error( 'Error fetching pricing methods ',json.errors )
		}
	} else {
		console.error('failed to fetch pricing methods, reply was ', res )
	}
}
//FIXME write pricing methods to storage and reuse, when dev has slowed down
// function storePricingMethods( dataStr ) {
// 	localStorage.setItem('pricing',  dataStr );
// 	if( groceryDebug ) console.info('pricing methods saved to client');
// }
// function getPricingMethodsFromStorage() {
// 	//returns false or arr of pricing methods
// 	const pmJSON = localStorage.getItem("pricing");
// 	if( pmJSON === null ) return false;

// 	var arr = JSON.parse( pmJSON );
// 	return arr;
// }

// ~~~~~~~~~~~~ main UI  ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
//swipes
function handleTouchend(e) {
	//e.preventDefault();
	console.log("ending swipe")
	let touchobj = e.changedTouches[0];
	// get total dist traveled by finger while in contact with surface
	var dist = touchobj.pageX - startX ;

	// get time elapsed
	elapsedTime = new Date().getTime() - startTime;
	console.log("time was ", elapsedTime)

	//TODO vert dist can be the px height of an item span elem
	// check that 
	// 1) elapsed time is within time threshold +
	// 2) horizontal dist traveled >= mvt threshold +
	// 3) vertical dist traveled <= 100
	//rtn true or f
	let verticalTest = (Math.abs(touchobj.pageY - startY) <= vertThreshold);
	let horizontalTest = (dist >= horizThreshold );
	let timeTest = (elapsedTime <= allowedTime );
	console.log("vertical test is ", verticalTest)
	console.log("horiz start is ", touchobj.pageX )
	console.log(" start x is ", startX )
	console.log("the dist is therefore ", dist)
	console.log("horizonal test is ", horizontalTest)
	console.log("time test is ", timeTest )

	if( timeTest && horizontalTest ) handleRightSwipe(e);
}
async function handleRightSwipe(e) {

	//if the basket is the view, do nothing
	if( viewFlag == "picked") return;

	//validation
	let isOk = validateMeasuresWithoutUI(e); //returns bool
	if( !isOk ){
		return;
	}
	//read all values from the elem into an obj
	setItemObj(e);

	//if item is edited update server first
	if( itemObj.isEdited ) { 

		//nb this code is repeated in finishedEdit() better code would not repeat
		// also now in this function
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
	//putting item in the basket
	purchaseID = e.target.dataset.purchaseid;
	setPickedClass(purchaseID, "unpicked", "picked"); //id, from class, to class
	sortDisplayedItems('unpicked');
	showSnackBar("Item in your basket", 2 );
}

//add grocery item to HTML output to lovingly display all
function updateSpan( itemObj ){
	var spans = document.querySelectorAll('.grocery-list-item')
	for( var i=0; i<spans.length; i++ ) {
		if( spans[i].dataset.purchaseid == itemObj.purchaseID ) {
			//found a matching span - remove it
			spans[i].remove( spans[i] )
			//append new span with changed data
			writeItemSpan( itemObj ); // uses createElement()
			break;
		}
	}		
}
function writeItemSpan( serverObj ) {
	//this has to handle 3 events
	// 1 smart start data inserted programattically
	// 2 user adding item
	// 3 user editing item

	//create the new div   I DON'T KNOW WHY IT IS CALLED SPAN, I think I used spans before
	let span = document.createElement('div');

	span.classList.add('grocery-list-item');
	span.classList.add('unpicked'); // add a flag in the classlist

	//7 datapoints sent by default when no pricing or w&meas are provided
	//ie smart start, or user added item at home, no pricing and sizes available to them
	span.textContent = serverObj.itemStr
	span.dataset.purchaseid = serverObj.purchaseID
	span.dataset.coreid = serverObj.coreID
	span.dataset.itemid = serverObj.itemID
	span.dataset.sectionid = serverObj.sectionID
	span.dataset.pm = serverObj.pm
	span.dataset.defaultsize = serverObj.defaultSize

	//the follow may be omitted, and therefore not defined, if so use defaults of 0
	span.dataset.q 		= ( typeof serverObj.q == 'undefined' ) ? 1 : serverObj.q
	span.dataset.ipp 	= ( typeof serverObj.ipp == 'undefined' ) ? 0 : serverObj.ipp
	span.dataset.ic 	= ( typeof serverObj.ic == 'undefined' ) ? 0.00 : serverObj.ic; 
	span.dataset.pc 	= ( typeof serverObj.pc == 'undefined' ) ? 0.00 : serverObj.pc;
	span.dataset.iw 	=  ( typeof serverObj.iw == 'undefined' ) ? 0 : serverObj.iw;
	span.dataset.pw 	= ( typeof serverObj.pw == 'undefined' ) ? 0 : serverObj.pw;
	span.dataset.iv 	= ( typeof serverObj.iv == 'undefined' ) ? 0 : serverObj.iv;
	span.dataset.pv 	= ( typeof serverObj.pv == 'undefined' ) ? 0 : serverObj.pv;
	span.dataset.il 	= ( typeof serverObj.il == 'undefined' ) ? 0 : serverObj.il;
	span.dataset.pl 	= ( typeof serverObj.pl == 'undefined' ) ? 0 : serverObj.pl;

	if( document.querySelector('#grocery-list-output') ) document.querySelector('#grocery-list-output').appendChild(span)
}
function setPickedClass(purchaseID, fromThis, toThis ) {
	console.log( `setting picked class for item with purchase id of ${purchaseID} from ${fromThis} to ${toThis}` );
	//get all the items
	var spans = document.querySelectorAll('.grocery-list-item')
	for( var i=0; i<spans.length; i++ ) {
		//id the span we need with purchase id
		if( spans[i].dataset.purchaseid == purchaseID ) {
			//set class to picked
			spans[i].classList.remove(`${fromThis}`);
			spans[i].classList.add(`${toThis}`);
			console.log("found it, and changed classes");
			break;
		}
	}		
}
//delete item span
function deleteItemSpan( itemObj ) {					
	console.debug('trying to delete from list, using purchaseid ', itemObj.purchaseID )
	let spans = document.querySelectorAll('.grocery-list-item');
	for( var i=0; i<spans.length; i++ ) {
		if(spans[i].dataset.purchaseid == itemObj.purchaseID ) {
			spans[i].remove( spans[i] ); //bulletproof = parentNode.removeChild( spans[i] )
			console.info('item span deleted from client grocery list')
			break;
		}
	}
}
//reorder displayed list and include section headers
function sortDisplayedItems( pickedFlag ) {
	var items;
	if( pickedFlag == 'picked' ) {
		//get picked items
		items = document.querySelectorAll('.picked');
		console.log(`found ${items.length} picked items`);
	} else {
		//get unpicked items
		items = document.querySelectorAll('.unpicked');
		console.log(`found ${items.length} unpicked items`);
	}
	//get all items, so we can iterate
	let spans = document.querySelectorAll('.grocery-list-item');
	console.debug('running sort displayed items, deleting it')
	//try empty container before sorting and writing
	removeChildren( document.querySelector('#grocery-list-output') );
	//loop over section names using sectionArr which was created on load
	for( var i=0; i<sectionArr.length; i++ ) {
		//console.log(`chekcing ${sectionArr[i].sectionName}`)
		//reset sectionfound
		var firstitem = true;
		//loop all spans, write section headers, and display or hide
		for( var j=0; j<spans.length; j++ ) {
			if( sectionArr[i].sectionID == spans[j].dataset.sectionid ) {

				//console.info(`found section id match, `)
				if( spans[j].classList.contains(pickedFlag) ) {
					//we have a item to display
					//nb orders tb rtns .section, sections tb rtns sectionName
					if( firstitem === true ) {
						//add section header to container
						writeSectionHeader( sectionArr[i].sectionName );
						//found flag
						firstitem = false          
					}
					//display this item 
					spans[j].classList.remove('hidden');
				} else {
					spans[j].classList.add('hidden');
				}
				//add it to list, whether it is hidden or not
				document.querySelector('#grocery-list-output').appendChild(spans[j]);
			} 
		}
	}
	if( items.length == 0 ) {
		if(pickedFlag == 'picked' ) {
			writeMessage("No items in your basket. You are just right.");	
		}
		else {
			writeMessage("No items in your grocery list..");
		}
	} else {
		writeMessage('');//clear the message panel
	}

	function writeSectionHeader( section ) {
		let newspan = document.createElement('div')
		newspan.classList.add("sectionHeader")
		newspan.textContent = section
		//we need to prepend the section header to the current div
		document.querySelector('#grocery-list-output').appendChild( newspan )
	}
}

//modal weights and measure
function writeCostSection( divToAddTo ){
	const html = `
		<h2>Item cost?</h2> 
		<input  type="number" disabled min=0 step=0.01  pattern="[0-9]*" />
		<br/>
		<span class="zero-the-cost colour4 textcolour5" >Clear</span>
		<span class="change-cost-btn" data-c="500">£5</span>
		<span class="change-cost-btn" data-c="100">£1</span>
		<span class="change-cost-btn" data-c="50">50p</span>
		<span class="change-cost-btn" data-c="10">10p</span>
		<span class="change-cost-btn" data-c="5">5p</span>
		<span class="change-cost-btn" data-c="4">4p</span>
		<span class="change-cost-btn" data-c="1">1p</span>

		<!-- item cost per unit, w, v or l -->
		<span>Item cost per unit</span> &nbsp; <span id="icpu" style="font-size: x-large" ></span> &nbsp; <span id="icpu-units"></span>
		<button id="get-related-pricing" style="height: 30px; " class="colour6 textcolour5" >Compare</button>
	`;
	let newDiv = document.createElement('SECTION');
	newDiv.id = "cost-section";
	newDiv.innerHTML = html;
	divToAddTo.appendChild( newDiv );
}
function writeQuantitySection(divToAddTo) {
	const html = `
	<!-- q -->
	<h2>How many items?</h2>
	<input type="number" disabled step="1" min="1" value="1" pattern="[0-9]*" />
	<button class="change-q-btn" data-q="1" >+</button>
	<button class="change-q-btn" data-q=-1" >-</button>
	`;
	var elem = document.createElement('DIV');
	elem.id = "quantity-section";
	elem.innerHTML = html;
	divToAddTo.appendChild( elem );
}
function writePricingMethodsOptionList( divToWriteTo, pricingArr ) {
	//this is the expected output

	//<h2>How is it priced?</h2>
	//<p id="pricing-explanatory" ></p>
	// <select id="dino-select" class="bb-select" >
	//     <optgroup label="Theropods">
	//         <option>Tyrannosaurus</option>
	//         <option>Velociraptor</option>
	//         <option>Deinonychus</option>
	//     </optgroup>
	//     <optgroup label="Sauropods">
	//         <option>Diplodocus</option>
	//         <option>Saltasaurus</option>
	//         <option>Apatosaurus</option>
	//     </optgroup>
	// </select>


	if( typeof divToWriteTo === 'object' ) console.log( "div to write to is an obj");
	if( 'appendChild' in divToWriteTo ) console.log( " appendChild is avail ");
	console.log("writing to this div ", divToWriteTo )
	//create header
	let header = document.createElement('h2');
	header.textContent = "How is it priced?";
	//append to supplied parent elem
	divToWriteTo.appendChild( header );

	//pricing explan
	let explan = document.createElement('P');
	explan.id = "pricing-explanatory";
	//append to supplied parent elem
	divToWriteTo.appendChild( explan );

	//create the select elem
	let selectElem = document.createElement('select');
	selectElem.id = "pricing-method-select";
	selectElem.classList.add("bb-select");

	//write a choose line
	let option = document.createElement('option');
	option.textContent = "Choose";
	option.value = 0;
	selectElem.appendChild(option);	

	//prove the pricing arr is avail
	console.log("using pricing arr ", pricingArr );
	//get our first optgroup
	let optgrpName = pricingArr[0].optgroup;
	//write the optgrp and options 
	for( var i=0; i<pricingArr.length; i++ ) {
		//select an optgrp label if opt group changes or is first one
		if( pricingArr[i].optgroup != optgrpName || i == 0 ) {
			optgrpName = pricingArr[i].optgroup;
			//create a new optgroup element
			let optgrpElem = document.createElement('optgroup');
			optgrpElem.label = optgrpName;
			//add it
			selectElem.appendChild( optgrpElem );
		}
		let option = document.createElement('option');
		option.textContent = `${pricingArr[i].optgroup} ${pricingArr[i].method}`;
		option.value = pricingArr[i].methodID;
		selectElem.appendChild(option);

	}
	//append to supplied parent elem
	divToWriteTo.appendChild( selectElem );

}
function setPmExplanatoryText( divToWriteTo, itemObj, pricingArr ) {
	//expect divToWriteTo = #pricing-explanatory
	var pmIndex = itemObj.pm - 1; // pricing method 5 has index 4 in arr
	divToWriteTo.textContent = pricingArr[ pmIndex ]['explanatory'];
}
function writeWeightSection( divToAddTo ){
	const html = `
		<h2>Item weight?</h2>
		<input type="number" disabled min=0  step=1  />  &nbsp <span>g</span>
		<br/>
		<span class="zero-the-weight colour4 textcolour5">Clear</span>
		<span class="change-weight-btn" data-q="500">+500</span>
		<span class="change-weight-btn" data-q="100">+100</span>
		<span class="change-weight-btn" data-q="50">+50</span>
		<span class="change-weight-btn" data-q="10">+10</span>
		<span class="change-weight-btn" data-q="1">+1</span>
		`;
	let newDiv = document.createElement('SECTION');
	newDiv.id = "weight-section";
	newDiv.innerHTML = html;
	divToAddTo.appendChild( newDiv );
}
function writeVolumeSection( divToAddTo ){
	const html = `
		<h2>Item volume?</h2>
		<input  type="number" disabled min=0  step=1 /> &nbsp <span>ml</span>
		<br/>
		<span class="zero-the-volume colour4 textcolour5" >Clear</span>
		<span class="change-volume-btn" data-q="500">+500</span>
		<span class="change-volume-btn" data-q="100">+100</span>
		<span class="change-volume-btn" data-q="50">+50</span>
		<span class="change-volume-btn" data-q="10">+10</span>
		<span class="change-volume-btn" data-q="568">+1 pint</span>
	`;
	let newDiv = document.createElement('SECTION');
	newDiv.id = "volume-section";
	newDiv.innerHTML = html;
	divToAddTo.appendChild( newDiv );
}
function writeLengthSection( divToAddTo ){
	const html = `
		<h2>Item length?</h2>
		<input  type="number" disabled min=0  step=1 /> &nbsp <span>metres</span>
		<br/>
		<span class="zero-the-length colour4 textcolour5" >Clear</span>
		<span class="change-length-btn" data-q="100">+100</span>
		<span class="change-length-btn" data-q="50">+50</span>
		<span class="change-length-btn" data-q="10">+10</span>
		<span class="change-length-btn" data-q="1">+1</span>
	`;
	let newDiv = document.createElement('SECTION');
	newDiv.id = "length-section";
	newDiv.innerHTML = html;
	divToAddTo.appendChild( newDiv );
}
function writeIppSection( divToAddTo ){
	const html = `
		<h2>Items in the pack?</h2>
		<input type="number" disabled min=0  pattern="[0-9]*" />
		<br/>
		<span class="clear-ipp colour4 textcolour5"  >Clear</span>
		<span class="change-ipp-btn" data-q="5">+5</span>
		<span class="change-ipp-btn" data-q="1">+1</span>
	`;
	let newDiv = document.createElement('SECTION');
	newDiv.id = "ipp-section";
	newDiv.innerHTML = html;
	divToAddTo.appendChild( newDiv );
}

//utilities
function writeMessage( text ) {
	if( text =='' ) {
		//we have a blank message ...
		console.debug('removing message')
		removeChildren(document.querySelector('#grocery-list-messages'));
		return;
	}
	//void rtn
	let messageElem = document.createElement('div');
	messageElem.classList.add('grocery-list-message');
	messageElem.textContent = text;
	if( document.querySelector('#grocery-list-messages').childNodes.length >0 ) document.querySelector('#grocery-list-messages').removeChild( document.querySelector('#grocery-list-messages').childNodes[0] );
	document.querySelector('#grocery-list-messages').appendChild(messageElem);
} 
function sendToServer( dataObj ) {

	/*
		generic function to send data in obj form
		returns responseText JSON str if status = 200
	*/
	return new Promise(function (resolve, reject) {

		let xhr = new XMLHttpRequest()

		xhr.onload = function() {

			if (xhr.status == 200) {
				//console.debug( "server reply was this => ", xhr.responseText )
				resolve( xhr.responseText );
			} 
		};

		xhr.onerror = function () {
			reject( {status: xhr.status, statusText: xhr.statusText} );
		};

		let formData = new FormData()
		objectToFormData( formData, dataObj )
		xhr.open("POST", groceriesEP ) 
		xhr.send( formData )

	}); //end promise 
}
function createOptionList(value,name) {
	return `<option value="${value}" >${name}</option>`
}
function addUpCosts(basket){
	var spans;
	var cum = 0;
  	var cost;
	if( basket == null ) spans = document.querySelectorAll(".grocery-list-item"); //select all items
	if( basket == "basket" ) spans = document.querySelectorAll(".grocery-list-item.picked");

	for( var i=0; i< spans.length; i++ ) {
	  	//is it a pack?
  		let pm = spans[i].dataset.pm;
  		let isPack = determineIsPack(pm);
  		if( isPack ) {
    		cost = spans[i].dataset.pc * spans[i].dataset.q ;
  		} else {
  			//not a pack
  			cost = spans[i].dataset.ic * spans[i].dataset.q ;
  		}
  		console.debug( `${spans[i].textContent} £${cost} (cum ${cum})` );
  		cum += cost;
  	}


  	return cum.toFixed(2);  
}
function addUpQuantities(basket){
 	var spans;
	var cum = 0;
  	var q;
	if( basket == null ) spans = document.querySelectorAll(".grocery-list-item"); //select all items
	if( basket == "basket" ) spans = document.querySelectorAll(".grocery-list-item.picked");

  	for( var i=0; i< spans.length; i++ ) {
    	q = parseInt( spans[i].dataset.q );
    	cum += q;
  	}
  	return cum;  
}
function addUpWeights(basket){

	var spans;
	var cum = 0;
  	var w;
	if( basket == null ) spans = document.querySelectorAll(".grocery-list-item"); //select all items
	if( basket == "basket" ) spans = document.querySelectorAll(".grocery-list-item.picked");
  	for( var i=0; i< spans.length; i++ ) {

	  	//is it a pack?
  		let pm = spans[i].dataset.pm;
  		let isPack = determineIsPack(pm);
  		//js oddity, must conv to INT for if() test, but not for multiplying !
  		if( parseInt(spans[i].dataset.il) > 0 ) {
  			//we have an item with length, assume default size
	  		w = spans[i].dataset.defaultsize * spans[i].ipp * spans[i].dataset.q ;
  		} 
  		else if ( parseInt (spans[i].dataset.iv) > 0 ) {
  			//we have an liq
  			if( isPack ) {
  				//assume 1000ml = 1kg
  				w = spans[i].dataset.pv * spans[i].dataset.q ;
  			} else {
  				w = spans[i].dataset.iv * spans[i].dataset.q ;
  			}
  		} 
  		else if ( parseInt(spans[i].dataset.iw) > 0 ) {
  			//we have a weighed item
	  		if( isPack ) {
	  			 //check if we should use default pm 4 and 5 have no weights ie single or bag of apples
		  		if( pm == 4 || pm == 5 ) {
		  			w = spans[i].dataset.defaultsize * spans[i].ipp * spans[i].dataset.q ;
		  		} else {
		    		w = spans[i].dataset.pw * spans[i].dataset.q ;
		  		}
	  		} else {
	  			//not a pack
		  		if( pm == 4 || pm == 5 ) {
	  				w = spans[i].dataset.defaultsize * spans[i].dataset.q ;
		  		} else {
		  			w = spans[i].dataset.iw * spans[i].dataset.q ;
		  		}
	  		}
  		} 
  		else {
  			//we have an item with no w, no v, no len
  			//assume 300g
  			w = 300;
  		}
  		console.debug( `${spans[i].textContent} weight: ${w} (cum ${cum})` );
  		cum += w;
  	}
	return cum;  
}

//STORAGE and LIST ARRAY FUNCTIONS
/*
function writeToStorage( srcArr, storageName ) {
//		we write to storage when 
//			1 before unloading
//			2 going offline

	//reset storage first
	resetStorage( storageName );

	//save to storage
	console.debug('Saving list to storage, list arr has length ', listArr.length)
	if( srcArr.length > 0 ){
		//we have something in the list
		window.localStorage.setItem( storageName , JSON.stringify( srcArr ) )
	} 

	//reset prog mem
	resetListArr( srcArr )
}
function readFromStorage( storageName ) {
	
	//	we read from storage into progmem
	//	1 on loading
	//	2 coming online

	var arr;
	if( window.localStorage.getItem( storageName ) === undefined ) {
		arr = "[]" //i think the php ep wants an empty arr, not empty str
		console.debug('no stored grocery list found, creating an empty one')
	} else {
		arr = JSON.parse( window.localStorage.getItem( storageName ) )
		console.debug(`reading data from storage`, arr )	
	}
	return arr;
}
function resetStorage( storageName ) {

	if( localStorage.setItem(storageName, "[]") ) {
		console.debug(`resetting ${storageName} in local storage`)
		return true;
	} 
	return false;
}
function delFromListArr( itemObj, listArr ) {
	for( var i=0; i< listArr.length; i++ ) {
		//console.debug('item obj order id ', itemObj.purchaseID )
		//console.debug('grocery list order id ', listArr[i].purchaseid )
		if( itemObj.purchaseID === listArr[i].purchaseid ) {
			console.debug('unsetting this item ', itemObj )
			listArr.splice( i, 1 );
			return true;
		}
	}
	return false;
}
function updateListArr( itemObj, listArr ) {
	//write new data to listArr => unset elem then write whole itemObj in
	let deleteThing = delFromListArr( itemObj, listArr )
	if( deleteThing ) {
		listArr.push( itemObj )
		return true
	}
	return false;	
}
function resetListArr( listArr ) {

	//unset prog memory
	listArr =[]
	if( listArr.length > 0 ) {
		console.log('error clearing app memory')
		return false
	}
	return true
}
*/

