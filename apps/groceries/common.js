//initialise an arr of items in app memory
//	var listArr =[]

//window.localStorage.groceryList is the final resting place of the list on closing

//arr of supermarkets

var sectionArr = [] 
var pricingArr =[]

//grocery PL expenses template line 
var expenseAccountID;

//debugging
const groceryDebug = true;

//the endpoint
const groceriesEP = "ep.php";
const accountsEP = "/apps/moneybox/ep.php"
const defaultImage = "images/itemDefault.png";	
// const dbStructure = {
// 	purchaseID: 	null,
// 	coreID: 		null,
// 	itemID: 		null,
// 	newItem:		false,  //a flag for a new item
// 	defaultSize: 	0, 
// 	sectionID:		null,  //this is needed to write to span, but not for db
// 	itemStr:		'',
// 	pm:				null, //pricing method 1-10
// 	q:				1,  //quantity of items or packs of items
// 	isPack: 		0, 
// 	ipp:			1,  //items per pack
// 	ic:				0, //item cost
// 	pc:				0, // cost, say for a pack of 4
// 	iw:				0,  // item w
// 	pw:				0,  //pack w, when packed
// 	iv:				0,  //item vol
// 	pv:				0,  //pack vol, calculated, never seen it given on the pack
// 	il: 			0,  //item len
// 	pl: 			0   //pack len
// }
/* ############################## itemObj   ################################ */
//itemObj is the obj holding item data, read from span and written to modal when modal is opened,
//written to span and destroyed when modal close, actually it is not destroyed it is changed and saved here
const itemStructure = {
	purchaseID: 	null,
	coreID: 		null,
	itemID: 		null,
	sectionID:		null,  //ie cheese, wines & spirits, frozen fish
	itemStr:		"", 
	itemStrNew: 	"", //pop if user changes item str
	pm:				null, //pricing method 1-11
	q:				1,  //quantity of items or packs of items
	isPack:			0,
	ipp:			0,  //items per pack, input
	ic:				0, //item cost, either input or calc
	pc:				0, // cost, say for a pack of 4, calc
	iw:				0,  // item w, either input, or calc
	pw:				0,  //pack w, when packed, calculated
	iv:				0,  //item vol
	pv:				0,  //pack vol, calculated, never seen it given on the pack
	il:  			0,
	pl: 			0,
	defaultSize: 	0, 
	newItem: 		0,
	isEdited: 		0, //flag for pm, cost, q, measures change 
	itemStrChanged: 0,  //flag for item str change, may trigger new item insert
	hasAdditionalInputs: 0, //flag needed when changing pm
	calc_tc: 	function () {

		//nb js doesn't care if the number is a string or int (or float?) ie 0.34
		// if(this.q==0) return;
		if( this.isPack == "true" ) {
			var tc = this.pc * this.q;
			return tc.toFixed(2);;
		} else {
			var ic = this.ic * this.q; 
			return ic.toFixed(2);
		}
	},
	calc_ic:	function () {
		//we have a pack, calc an ic
		if( this.isPack && this.ipp > 0 ) {
			var ic  = this.pc / this.ipp; //we have a pack, recalc
			this.ic = ic;
			return ic.toFixed(2);
		}
		return false;
	},
	calc_tq:	function () {
		if( this.isPack == "true" ) {
			return this.ipp * this.q
		} else {
			return this.q
		}
	},
	calc_tw:	function () {
		if( this.isPack == "true" ) {
			var tw;
			tw = this.iw * this.ipp * this.q;
			return tw.toFixed(2);
		} else {
			tw = this.iw * this.q;
			return tw.toFixed(2);
		}
	},
	calc_pw:	function () {
		// if(this.q==0) return 0;
		if( this.isPack == "true" && this.ipp > 1 ) {
			var pw = this.iw * this.ipp;
			this.pw = pw;
			return pw.toFixed(2);
		}
	},
	calc_iw:	function () {
		// if( this.q==0 ) return 0;
		if( this.ipp > 0 && this.isPack == "true" ) {
			var iw = this.pw / this.ipp;
			this.iw = iw;
			return iw.toFixed(2);
		}
	},
	calc_tv:	function () {
		if( this.isPack == "true" ) {
			//nb iv is never going to be a float, all vols are rounded, by item, and multiplied to packs
			return this.iv * this.ipp * this.q; //nb no pv to use, items are always in measured bottles
		} else {
			return this.iv * this.q;
		}
	},
	calc_pv:	function () {
		// if(this.q==0) return 0;
		if( this.isPack  == "true" ) {
			var pv =  this.iv * this.ipp;
			this.pv = pv;
			return pv;
		}
	},
	//nb no calc of iv iv, packs of liq are always measured at the bottle level, not the pack	
	reset_all:  function () {
		this.purchaseID= 	null;
		this.coreID= 		null;
		this.itemID= 		null;
		this.sectionID=		null;
		this.itemStr=		"";
		this.itemStrNew= 	"";
		this.pm=			null; 
		this.q=				1;  
		this.isPack=		0;
		this.ipp=			0; 
		this.ic=			0;
		this.pc=			0;
		this.iw=			0;
		this.pw=			0; 
		this.iv=			0;  
		this.pv=			0; 
		this.il= 			0;
		this.pl = 			0;
		this.defaultSize =  0;
		this.newItem= 		0;
		this.isEdited	= 	0; 
		this.itemStrChanged	= 0; 
		this.hasAdditionalInputs= 0; 
	}
}
 
if ( 'indexedDB' in window ) {
	console.debug('you have an indexedDB to work with')
} 
//dom content loaded
window.addEventListener('DOMContentLoaded', async () => {

	console.info("running initDevice()");
	await initDevice(); // hs.js
	//groceries are not secret, nor confidential, nor of national importance, we don't need to enforce signin
	await initApp();

});

//unload handler
window.addEventListener("unload", () => { 

	//save list to local storage when quitting
	console.log('quitting page, on reload or leaving')
	//writeToStorage( listArr, 'groceryList' )

});

