/*
	modal functions to write html for groceries
*/
//write main menu modal
function createMainMenuModal() {
	const html = 
	`<!-- MENU buttons in a modal -->
	<div id="main-menu-modal" class="bb-modal-container no-viz" >

		<div class="nav-modal-content" >

			<span class="close-modal-btn" >&times;</span>

			<!-- Smart start  -->
			<div id="smart-list-modal-btn" >Smart start</div>

			<!-- order summary  -->
			<div id="order-summary-modal-btn" >Order summary</div>

			<!--  confirm the picked items  -->
			<div id="checkout-modal-btn" >Checkout</div> 

			<!-- in the basket/ not in the basket items -->
			<div id="picked-or-unpicked-modal-btn" ></div> 

			<!-- save a copy -->
			<div id="save-copy-btn" >Save a copy</div> 

			<!--  delete whole order  -->
			<div id="delete-order-btn"   >Delete order</div> 

			<!-- INSTRUCTIONS  -->
			<div id="howto-modal-btn"  >How to use</div>

			<!-- scan item btn  
			<div id="scan-menu-btn"  >Scan item</div>-->

		</div>
	</div>`;
	return html;
}
//write item modal (opens from UI list)
function createItemModal( ) {

	return `
	<div id="edit-item-modal" class="bb-modal-container no-viz"  >
	    <div class="bb-modal-content">

			<button id="finished-edit-btn" class="bb-btn colour1 textcolour5 finished-edit-btn"  >Finished?</button>
			<button id="next-week-btn" class="bb-btn colour4 textcolour5" >Not this week</button>
			<button id="in-basket-btn" class="bb-btn colour3  in-basket-btn" >In my basket!</button>
			<button id="delete-item-btn" class="bb-btn colour7  delete-item-btn" >Remove?</button>
			
			<hr>
			<legend>Item</legend>
			<input id="itemStr" type="text" class="bb-input" />

			<!--  
			<div id="substitutes-section" class="hidden" >
				<legend>Or this...</legend>
				<input id="subs" type="text" value=""  />
			</div>-->

			<hr>
			<!-- static contains 
				cost, q, pm but is written programattically  -->
			<section id="static-section" ></section>

			<!-- measures-section contains w,v,l,ipp for either unit or a pack -->
			<section id="measures-section" ></section>

			<!-- for tc, tw, tv, tl 
			<div id="totals-section" ></div>
			-->

			<!--
			<div style="border: 1px solid blue" >
				<h4>Celebration item?</h4>
				<div class="slider-container">
					<span >No</span>
					<div class="outer">
					  <div class="sliderX"></div>
					</div>
					<span>Yes</span>
				</div>
				<small>Something you buy every year about this time</small>
				<small>A festival, public holiday, birthday for example</small>
			</div>
			-->

			<!--
			<div style="border: 1px solid blue" >
				<h4>Rate this item</h4>
				<p>You currently rate this item</p> <span id="current-rating" ></span>
				<div>
					<span id="love-this" class="rate-emoji"  >&#X1F603; Yum </span>
					<span id="meh-this"  class="rate-emoji"  >&#X1F611; Errr... </span>
					<span id="hate-this" class="rate-emoji"  >&#X1F616; Yuk </span> 
				</div>
			</div> 
			-->

			<!--			
			<div id="never-again-section" style="border: 1px solid blue"  >
				<button id="never-again-btn" class="bb-btn colour4 textcolour5" >Never again</button>
				<small >You won't buy this again, and you don't want it suggested any more</small>
			</div>
			-->

			<!--
			<div style="border: 1px solid blue" >
				<h4>Send feedback</h4>
				<button id="feedback-btn" class="bb-btn colour4 textcolour5" >Send</button>
			</div>
			-->

			<!--
			<div style="border: 1px solid blue" >
				<button id="get-nutrition" data-nutritionid="" class="bb-btn colour4 textcolour5" >Nutrition data</button>
			</div>
			-->

			<!-- image 
			<img src="" style="height:150px;width: 100%;border: 1px solid blue" />
			-->

		</div>
	</div>`;
}
//write add modal
function createAddModal( ) {

	return `
	<div id="add-item-modal" class="bb-modal-container no-viz"  >
	    <div class="bb-modal-content" > 
	    	<p>Add to ...</p>
			<button id="add-to-list-btn"  class="bb-btn colour1 textcolour5" >List</button>
			<button id="add-to-basket-btn"  class="bb-btn colour1 textcolour5" >Basket</button>
			<span id="close-add-modal" class="closeModalBtn"  >&times;</span>

			<input id="search-groceries"  type="text" list="datalist-container" class="bb-input" autocomplete="off" placeholder="Type a short description, 'flour', 'nuts' or 'cereal' for example"  /> 
			<span id="clear-search" class="bb-btn colour4 textcolour5">Clear search</span>

			<!-- hide this section until user clicks an item in the datalist -->
			<section id="add-modal-inputs-section" class="hidden" >

				<div id="basic-measures" ></div>

				<button id="add-modal-show-additional" class="bb-btn colour4 textcolour5"  >More details?</button>
				<div id="add-modal-additional" ></div>



			</section>

		</div>
	</div>`;
}
//smart list modal
function createSmartStartModal() {

	return `
	<div class="bb-modal-container" >
		<div class="bb-modal-content" >
			<span id="close-smart-start-modal" class="close-modal-btn" >&times;</span>

			<h3>Let Brainbox start your grocery order</h3> 

			<div id="smart-order-warning"></div>
	
			<!--  generate a list  -->
			<label for=smart-weeks>Weeks</label> <input type="number" id="smart-weeks" value=1 min=0 step=1  />
			<label for=smart-days>Days</label>   <input type="number" id="smart-days"  value=0 min=0 step=1  /> 
			<button id="smart-order-btn" class="bb-btn colour4 textcolour5" >Go</button> 
			<small class="block" >The list is based on your shopping history</small>

		</div>
	</div>

	`;
}
//order summary modal
function createOrderSummaryModal() {
	return `
	<div class="bb-modal-container"  >
		<div class="bb-modal-content"  >
			<span id="close-order-summary-modal" class="close-modal-btn" >&times;</span>
	
			<section id="basket-summary" >
				<h2>Just your basket</h2>
				<div>
					<span style="font-weight:bold">Basket cost?</span> £ <span id="basket-value" ></span> 
					<p>(You must have given a price to each item)</p>
				</div> 
				<div>
					<span style="font-weight:bold">How many items in basket?</span> &nbsp; 
					<span id="basket-number" ></span>
				</div> 
				<div>
					<span style="font-weight:bold">How much does the basket weigh?</span> &nbsp; 
					<span id="basket-weight" ></span>
				</div> 
			</section>

			<section id="whole-list-summary" >
				<h2>Whole list</h2>
				<div>
					<span style="font-weight:bold">List cost?</span> £<span id="list-value" ></span> 
					<p>(You must have given a price to each item)</p>
				</div> 
				<div>
					<span style="font-weight:bold">How many items in list?</span> &nbsp; <span id="list-number" ></span>
				</div> 
				<div>
					<span style="font-weight:bold">How much does it all weigh?</span> &nbsp; 
					<span id="list-weight" ></span>
				</div> 
			</section>
		</div>
	</div>`;
}
//comparison prices
function createRelatedPricingModal() {
	return `
	<div id="related-pricing-modal" class="bb-modal-container  no-viz"  >
		<div class="bb-modal-content"  >
			<span id="close-related-pricing-modal" class="close-modal-btn" >&times;</span>
	
			<h2>Compare prices</h2>
			<h4>For same basic food item</h4>
			<div id="price-comparision-container"></div>

		</div>
	</div>`;
}
//check out modal
function createCheckoutModal() {
	return `
	<div  class="bb-modal-container"  >
		<div class="bb-modal-content"  >
			<span id="close-checkout-modal" class="close-modal-btn" >&times;</span>

			<h3>Check out items in your basket (nothing else!)</h3>

			<legend>Date</legend>
			<!-- this is pop with openCheckoutModal() -->

			<input id="transaction-date" type="date" value="" />

			<section id="use-accounts" class="hidden" >
				<legend>Which accounts?</legend>
				<p>should allow for not adding to accounts, just add to purchases</p>
				<p>use the nice toggle slider I have </p>
				<select id="set-select" class="bb-select" style="width:100%; font-size: 20px" ></select>

				<!-- js will write options to supermarket select list here when user has selected which accounts to use -->
				<legend>Which supermarket</legend>
				<select id="supermarket-select" class="bb-select" style="width:100%; font-size: 20px" ></select>

				<!-- js will write options to bank select list here when user selects accounts -->
				<legend>Which bank?</legend>
				<select id="bank-select" class="bb-select" style="width:100%; font-size: 20px" ></select>
			</section>

			<button id="confirm-basket" class="bb-btn colour4 textcolour5" >Confirm</button> 
		</div>
	</div>`;
}
//save paper copy
function createSavePaperCopyModal() {
	return `
	<div  class="bb-modal-container"  >
		<div class="bb-modal-content" >
			<span id="close-save-copy-modal" class="close-modal-btn" >&times;</span>

			<button id="print-list-btn" class="bb-btn colour4 textcolour5" >Print</button> 
			<small class="block" >Print a hard copy of your list</small>

			<button id="make-pdf-btn" class="bb-btn colour4 textcolour5" >Soft copy</button> 
			<small class="block">Save a file of your list to your downloads folder (pdf format) </small>
		</div>
	</div>`;
}
//delete whole order
function createDeleteOrderModal() {
	return `
	<div class="bb-modal-container" >
		<div class="bb-modal-content" >

			<span id="close-delete-order-modal" class="close-modal-btn" >&times;</span>

			<h3>Do you want to delete the whole order, and start again?</h3>
			<button id="confirm-delete-all-btn"  class="bb-btn colour4 textcolour5" >Delete all</button>

		</div>
	</div>
	`;
}
//how to modal
function createHowToModal() {
	return `
	<div class="bb-modal-container" >
		<div class="bb-modal-content" >
			<span id="close-howto-modal" class="close-modal-btn"  >&times;</span>

			<h3>How to use it</h3>
			<p class="block" ><strong>Tap item once</strong> to make changes</p>
			<p class="block" ><strong>Tap twice</strong> [does what]</p>
			<p class="block" ><strong>Swipe right</strong> it's in the basket!</p>

		</div>
	</div>`;
}

//MODALS INSIDE MODALS (open a modal while a modal is open)
// photograph item
function createPhotographItemModal() {
	return `
	<div id="take-photo" class="bb-modal-container" style="display:none;z-index:3" >
		<div class="bb-modal-content" >
			<span class="close-modal-btn" onclick="toggleVizWithId('take-photo')">&times;</span>

			<h3>Click take photo when read, then save</h3>
			<video  id="video"  style="width: 200px; height: 200px; border: 1px black solid; display:block;margin-left:auto;margin-right:auto"  ></video>
			<canvas id="canvas" style="width: 200px; height: 200px; border: 1px black solid; display:nonemargin-left:auto;margin-right:auto" ></canvas>
			<img    src="" 	  style="width: 200px; height: 200px; border: 1px black solid; display:none;margin-left:auto;margin-right:auto"/>
			<button id="snap-photo"  class="bb-btn" >Take photo</button>
			<button id="retry-photo" class="bb-btn" >Retry</button>
			<button id="save-photo"  class="bb-btn" >Save</button>

			</div>
	</div>`;
}
//scan item
function createScanItemModal() {
	return `
	<div id="scan-item" class="bb-modal-container" style="display:none;z-index:2" >
		<div class="bb-modal-content" >
			<span class="close-modal-btn" onclick="toggleVizWithId('scan-item')" >&times;</span>

			<p style="font-size:50px;">Scan barcode</p> 
			<video  id="video-scan"  style="width:200px; height:200px; border: 1px black solid; display:block; margin-left:auto;margin-right:auto" ></video>
			<canvas id="canvas-scan" style="width:200px; height:200px; border: 1px black solid; display:none; margin-left:auto;margin-right:auto" ></canvas>
			<img    src="" 	       style="width:200px; height:200px; border: 1px black solid; display:none; margin-left:auto;margin-right:auto" />
			<button id="snap-scan"  class="bb-btn" >Scan</button>
			<button id="save-scan"  class="bb-btn" >Add to list</button>
			<button id="retry-scan" class="bb-btn" >Retry</button>

			</div>
	</div>`;
}