<?php

include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<div class="main-content" >
	<div class="titleHeader ">
		<i class="fa fa-cogs fa-fw" ></i> Basic settings
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a>
	</div>

	<div class="inputForm">
		
		<fieldset>
			<h4>Auto sign out</h4>
			<p>How many minutes of inactivity <strong>outside your home</strong> before Brainbox makes your device safe?</p>
			<input id="timeout" type=number value=60 class="bb-number-input" min=5 max=1440 />
			<button id="a" class="bb-btn block colour4 textcolour5" >Set timeout</button>
		</fieldset>
		<fieldset>
			<h4>Postcode where Brainbox is?</h4>
			<p>What postcode, address code or ZIP code is your server at?</p>
			<input type="text" class="bb-input" min=5 max=1440 />
			<button id="b" class="bb-btn block colour4 textcolour5" >Set postcode</button>
		</fieldset>

		<fieldset>
			<h4>Latitude and longitude where Brainbox is?</h4>
			<p>What lat and long is your server at?</p>
			<p>Tip: how to find it online?</p>
			<p>Why do I need to put this in?</p>
			<label>Latitude</label><input type="text" id="lat" />
			<label>Longitude</label><input type="text" id="long" />
			<button id="b" class="bb-btn block colour4 textcolour5" >Set position</button>
		</fieldset>

	</div>
	<div id="snackbar" ></div>
</div>

<script>
document.querySelector('#a').addEventListener('click', async () => {
	const ep = "/tweak/tweak-ep.php"
	var obj = new Object();
	obj.command = "set-timeout";
	obj.timeout = document.querySelector('#timeout').value;
	const json = await sendFormData( ep, obj )
	if( json.errors == 'none') {
		showSnackBar("success", 3)
	} else {
		console.log(json.errors)
	}

});
</script>

<?php 
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";