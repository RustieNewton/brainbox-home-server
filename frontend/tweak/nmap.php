<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<div class="main-content" >
	<div class="titleHeader ">
		<i class="fa fa-map fa-fw" ></i> Your home network
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a>
	</div>

	<main class="inputForm">
		<h3>Devices on the network</h3>
		<button id="get-network-devices-btn" class="bb-btn colour2 textcolour5">Show</button>
		<div id="devices-container"></div>
		
	</main>

</div>

<div id="spinner-container" ></div>
<div id="snackbar" ></div>

<script>
const ep = "ep.php";
document.querySelector('#get-network-devices-btn').addEventListener( 'click', async e => {
	//start a spinner
	const spinnerElem = document.querySelector('#spinner-container');
	startSpinner( spinnerElem, "getting info");

	var serverData = new Object();
	serverData.command = "run-nmap";
	const json = await sendFormData( ep, serverData );
	if ( json.errors == 'none' ) {
		console.log( json.data );
		//hide the fetch button
		e.target.classList.add('hidden');
		//write the data
		json.data.forEach( writeOutput );

	} 
	else {
		showSnackBar( json.errors, 3 );
		console.error (json.errors );
	}
	stopSpinner( spinnerElem );


});
function writeOutput(data) {
	//each line of data has host, ip, mac, latency
	var container = document.querySelector('#devices-container');
	var divA = document.createElement('div');
	divA.innerText = `Device: ${data.host}`;
	var divB = document.createElement('div');
	divB.innerText = `IP: ${data.ip}`;
	var divC = document.createElement('div');
	divC.innerText = `MAC: ${data.mac}`;
	var divD = document.createElement('div');
	divD.innerText = `Manufacturer: ${data.manufacturer}`;
	var divE = document.createElement('div');
	divE.innerText = `Latency: ${data.latency}`;

	container.appendChild( divA );
	container.appendChild( divB );
	container.appendChild( divC );
	container.appendChild( divD );
	container.appendChild( divE );
	container.innerHTML += "<hr>";
	//container.appendChild (div );

}

</script>


