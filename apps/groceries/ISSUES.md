
init app
	pricing methods are in a table groceries.pricing
	async function fetchPricingMethods() // fetch from server ln 1341
	they are stored in memory in pricingArr, defined in common.js
	TODO we will store them when dev has slowed down in local storage,
		the functions are written but commented out
		function storePricingMethods( dataStr ) // store pm as json str in local storage pricing:....
		function getPricingMethodsFromStorage() //rtn an array from local storage if avail

adding item from search
	event onclick button ( add-item-modal-btn)
	opens add search modal what is the function ?
	when searching call command=simple-search 
		the server sends back matching strings, with default pm, default size, 
	default pm is set out in groceries.sections with a ref to groceries.pricing
	it writes to a datalist with the data
		createItemDatalist( data ) ln 1514
	event
	user clicks the datalist 
		handler is oninput ln 15 at the top

		some the data is written somewhere

	user should be able to input pm, and values for unknown inputs on the add item modal
	when the user clicks "add" btn add-to-list-btn 
		the datalist data is read, 
			readDatalist( serverdata obj, option element ref) 

		the data is sent to server
			command add-to-current-order
			get a curr timestamp save locally
			get q from modal
			work out if itemStr has been modified, set serverData.newItem =1 else 0
			serverside
				if new item, add to items tb and get insert id
				add purchase with confirmed=0 default

			if errors none
			a purchaseID insert id is returned and added to itemObj
			written to item span
			writeItemSpan( item obj )
			class =unpicked  grocery-list-item
			sort item spans   sortDisplayedItems( picked/ unpicked )
			hide the add modal toggleVizWithId( add-to-list ) 

	which adds it to purchases table with confirmed=0

add an item with smart start
function
command

open a modal to change item
	a modal is opened
	clear itemObj
	the target element span is read for its data [into itemObj ?]
	a pm select list is written and appended to modal
	the relevant inputs are shown for the pm  function showPricingDivs( pm );
	if the item is in items and core table show a substitutions text input
	showPricingDivs also sets itemObj.isPack to 0/1 which helps calc when something is changed
	data from itemObj is written to modal inputs
	ERROR ln 1105 your item has no price, but it does


change price, weight, volume, ipp in item modal
	itemObj.itemEdited is set to 1, flag for changes
	input events trigger recalc, depending on pm
	calc methods are in itemObj

change pm 
	itemEdited set to 1
	update UI for this pm

change item string
	itemEdited set to 1
	itemStrEdited set to 1  if an item str is updated, we will save the new item as a variation
		of the core item, and save it in the items table, with ref to core table

put item in basket
	click to open item modal
	click in my basket
	update item class to picked
	resort items by class (to show new list of class=unpicked)

closing item modal
	check itemEdited
	if true update server and update spans
	clear itemObj
	ERROR get error when saving changes in modal, dbError: "Column 'isPack' cannot be null" 
	the isPack flag must be read from the itemObj 
ERROR when I close modal after a change then open it again, the celebration is toggled
celebration date
	doc it here
	data-celebrationdate=null in span
online offline checks
	sync
	saving locally 
	FIXME
substitutions
	doc it here

in basket (picked) or on shelf (unpicked)
	FIXME we need a global flag for whether user is viewing basket or shelf
	var view = picked/ unpicked ??
	items on the shelf have class = unpicked
	items in the basket have class= picked

show basket items
	toggle  view=picked
	show icon for basket or "Your basket"
	iter items, add class=hidden if class=unpicked
	remove class=hidden if class=picked

show shelf items
	toggle  view=unpicked
	show icon for shelf or word "Still to find"
	iter items, add class=hidden if class=unpicked
	remove class=hidden if class=picked

show order
	doc

check out basket
	in top menu
	error when checking out and not signed in, can't close sign in modal
	select accounts
	only checks out the basket
	sends confirm-basket command with purchase date, accountid, items arr 
	eg $itemsArray = [ [xx,xx],[yy,yy]... ], purchaseID,coreID, they are pairs of integers
delete order
	from main menu
	confirm()
	show snackbar
	remove all spans
	write nice message in display
	close / hide modal  FIXME does not do this
delivery id
	doc
	this is not doing anything

lastchanged value
	doc here
	this is for sync purposes in case 2 users are using the same list from diff devices at diff times
	we could have a file lock idea here, if 1 user has opened the webapp, lock other users from
	making changes until the user has closed the app, nav away, or sim

rating
	doc here
	rating is held in core and items as coreRating and itemRating
	it is fetched as `rating` combining both
	core table coreRating INT 1-5 default 5
	items table itemRating INT 1-5 default 5
	it is held as data-rating in span
	it is displayed in item modal in words and with icons representing faces happy, meh, or sad
	click a face to change your rating
	on click it updates the server
	FIXME update itemObj.rating only, and itemEdited flag then update correct table when modal closed

never again
	never again is held in items table,
	user cannot flag a core item as never again
	FIXME is this ok?
	the data is fetched how
	it is stored as data-what?
	is is displayed in an item modal as a button called never again
	FIXME need some text explanation
indexing
	there is a k1 and k2 col fields in core
	i hoped to use them for indexing
	FIXME use it or lose it

nutrition data
	nutrition id col key is held in core table
	it is not linked yet to nutrition table so all rows are null
	it is linked to nutrition table
	FIXME there is a lot we can do with this

feedback
	there is a send feedback button, it shows a snackbar only
	FIXME send feedback to where 
frequency property
	core and items table has a freq col both called "freq"
	it should be incremented when a purchase is confirmed
	FIXME what happens to confirm purch of item, do we increment both tables?
		at the moment we just incr core
	should it be in core table only?
	the search should return higher freq items first, ie order by freq
	freq should be used in SMART START
default size
	core items have a default size col
	it is there for items which normally have no weight, such as fruit item veg item eggs
	sections 1 2 3  48 eggs
restocking
	there is a restock date
	ep confirm-basket, function setRestockParameters( item data )
	when an item is confirmed we update restock date in core table with this function
	it uses a gradient descent model to refine a usage rate between 0 and 100, 
	and then calc expected out of stock date from purchase quantity and new usage rate
usebydays
	FIXME use it or lose it
smart start
	fetches core items with restock date in the window
	plus random items
	plus high freq purchases not recently purchased
	plus celebration items in current window
	take account of never again flag
	take account of rating core and items ranked 1-5

images
	image path is in groceries.core(imgUrl) 
	default is images/itemDefault.png
	image dir is in the app root /images
	in the item modal image can be captured
	FIXME this is bollocks
	I need to pop the /images dir with items perhaps /images/core-44.jpg
	they should be thumbnails

~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
Items with weight
1	single item, packet, jar, punnet, box, tin, bag with weight
		bag of potatoes, baked beans, receipe packet, cereal box, packet of nuts, bag of rice, punnet of berries
		jar of pickled gerkins
		input ic,iw,q
		isPack=0
		calc  tc,icbw,tq,tw

2	pack or bag of weighed items
		4 pack of baked beans, bag of 12 packets of crisps
		input pc, iw, ipp, q
		isPack =1
		calc  ic, tc, pw, tw, tq

3	pack of items with total weight 
		4 chicken thighs, 2 salmon fillets, 2 steaks 10 bacon rashers, 5 ham slices
		input pc, pw, ipp, q
		calc ic, tc, iw, tw, tq

4	food item, no weight
		apple, grapefruit, kiwi, cabbage pepper
		input ic, q
		calc  tc, iw, tw [use default weight], tq

5	pack of food items no weight
		6 apples, 5 bananas, 6 tomatoes 4 kiwis 3 courgettes
		input pc, ipp, q
		calc  ic, tc, iw = use default iw, pw, tq


~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
items with volume
6	single item with volume
		bottle of beer wine mixer water
		input ic, q, iv
		calc tc, tv, tq

7	pack of those
		shrink wrappped back of water bottles, case of wine
		input pc, q, iv, ipp
		calc ic, tc, tq, pv, tv
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
items with no measure
8	single item with no measure
		DVD newspaper battery 
		input ic, q
		calc tc

9	pack of those
		pack of 10 AAA batteries
		input pc, ipp, q
		calc ic, tc, tq
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
items by length
10	single item with known length
		tin foil, 10m  
		input ic, q, length
		calc tc, tq, tl

11	pack single items with known length
		pack of 20m toilet rolls
		input pc, ipp, q, length
		calc ic, tc, tq
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~