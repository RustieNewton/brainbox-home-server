<?php
/*
	* a front end script, the backend is an application which generates a grocery list from grocery data 
	TODO the backend is job #5
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";


?>
<section class="main-content" >

	<div class="titleHeader">
		Send grocery order
	</div>

	<div class="w3-padding">
		<a href="groceriesLanding.php" >Return to groceries</a>  > <a href="groceriesApp.php" >Return to grocery list</a>
	</div>

	<main>

		<h3>1 Choose a supermarket to fill your order</h3>
		<div class=" ">
			<button class="colour2" style="width:120px;height:40px;border:none" >Morrisons</button>
			<button class="colour6"  style="width:120px;height:40px;border:none" >Pickup</button>
			<button class="colour6  "  style="width:120px;height:40px;border:none" >Deliver</button>
			<input type=checkbox name=a />
		</div>
		<div>
			<button class="colour2"  style="width:120px;height:40px;border:none" >Sainsburys</button>
			<button class="  " 	style="width:180px;height:40px;border:none"  >Pickup</button>
			<button class="  "  	style="width:120px;height:40px;border:none" >Deliver</button>
			<input type=checkbox name=b />
		</div>
		<div>
			<button class="colour2  "  style="width:120px;height:40px;border:none" >Tesco</button>
			<button class="colour7  "  style="width:180px;height:40px;border:none" >No</button>
			<button class="colour7  " style="width:120px;height:40px;border:none" >No</button>
			<input type=checkbox name=c  />
		</div>
		<div>
			<button class="colour2  " style="width:120px;height:40px;border:none"  >Iceland</button>
			<button class="  "  style="width:180px;height:40px;border:none" >Pickup</button>
			<button class="colour7  "  style="width:120px;height:40px;border:none" >No</button>
			<input type=checkbox name=d />
		</div>
		<button onclick="selectAll()" >Select all</button>

		<h3>2 Choose how your order will be completed</h3>
			<select name=completeMethod >
			<option value="deliver">Delivery</option>
			<option value="Pickup">Pickup</option>
			</select>
		<h3>3 Choose your delivery or pickup windows</h3>
			<div>slot 1<input type=date ><input type=time ></div>
			<div>slot 2<input type=date ><input type=time ></div>
			<div>
			Slot: <input 
				type="text" 
				name="deliveryWindowDescription" 
				placeholder="or describe it, for example 'between 5 and 7 in the evening before next Wednesay but not Monday" 
				class="w3-input"
			/>
			Maximum delivery cost: <input type="number" name="maxDeliveryCost" value="5" step="0.5" />
			</div>
		<h3>4 Confirm your substitution policy</h3>
			<select name="substitutionPolicy" onchange="subsChoice(this.value)" >
			<option value="all">I trust you - you choose for me</option>
			<option value="none">I'm picky - Don't substitute anything</option>
			<option value="userFreeformSubPolicy">I want to write some notes</option>
			<option value="itemByItemSubs">I've already decided - my choices are in the list</option>
			</select>
			<textarea id="freeform" style="display:none"></textarea>

		<p>5 order policy = bag policy, other s ?</p>
			<select name="otherDeliveryPolicy" >
			<option value="bags">Bags please</option>
			<option value="noBags" selected >No bags please</option>
			</select>

		<div>	
			<button class="w3-btn w3-round-large colour2 ">Send my order</button>
		</div>
		<p>supermarket response would be 1 ok, 2 these substitutions, 3 this cost 4 this delivery datetime, conf of order policy </p>
	</main>

</section>

<script src="groceries.js" ></script>
<script>
function selectAll() {
	console.log('trying to check all checkboxes')

	var inputs = document.querySelectorAll("input[type='checkbox']")
	console.log('number of checkboxes found is ' + inputs.length )

	for( var i=0; i < inputs.length; i++ ) {
		inputs[i].checked = true
		console.log('changing checkbox ... ' + inputs[i].name )
	}

}
function subsChoice(e) {
	if( e == 'userFreeformSubPolicy' ) {
		document.getElementById('freeform').style.display = 'block'
	} else {
		document.getElementById('freeform').style.display = 'none'
	}
}
</script>

<?php
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
