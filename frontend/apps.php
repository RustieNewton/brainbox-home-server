<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
?>

<div class="app-boxes"></div>

<div id="snackbar" ></div>

<script>
window.addEventListener( 'DOMContentLoaded', async () => {
	
	const ep = "/apps/app-ep.php";
	const obj = new Object();
	obj.command = "fetch-displayed-apps";
	const json = await sendFormData( ep, obj );
	if( json.errors == 'none' ) {
	   	//write html
		var container = document.querySelector(".app-boxes");
		var html = json.data.map( writeAppBoxes ).join('\n');
		container.innerHTML = html;
		//run spatial navigation again
		console.info("running spatial navigation again, after writing app boxes"); //
		initSpatialNavigation(); //func in navigation.js, it is included in header, but I can't make it wait long enough for the fetch and write above to happen
	} else {
		console.info('failed to update app rank')
		console.error(json.errors)
	}

});	
function writeAppBoxes(data) {
	a = 
	`<div class="app-box">
		<h3>${data.title}</h3>
		<a href="${data.linkPage}" >
		<i class="${data.icon}" style="color:${data.colour}" ></i>
		</a>
	</div>`;
	return a;
}

</script>

<?php

include  $_SERVER['DOCUMENT_ROOT'] . '/footer.php';

?>
