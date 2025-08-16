<?php

/*
	page to tag photos for face recognition training
	user gets a training photo into a canvas element 
		OR just an image element, all we need are the coords CAN I LAYER A CSS over a plain image, or canvas with a BACKGROUND image...

	user selects a face with the mouse, drawing a rectangle around it
	browser captures the rectangle coords x,y,w,h
	user labels the rectangle with a name from the people database
	user sends data to the server
		rectangle coords
		name label
		image path

	I am not sure how the training data works
		prob run first batches of 300 photos
		do we run incremental training data, or run the whole again
 
	the server CGI app
		TODO

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

//write a datalist of peeps from the people db

?>

<!-- 
	nb it is VITAL that the w and h are specified in the html canvas element not in the css  don't ask why ... 
	the image from the Nano camera should be 480x 640 
	style="background-image:url('images/gas_meter_eg_mum_small.png')"
-->
<div class="titleHeader" >
	Tag your photos with a name
</div>

<section id=tagPhotoBtns class="w3-padding colour6 " >

	<button class=meterReaderButtons id="getNextPhoto" >Get next photo</button>
	<button class=meterReaderButtons id="clearLastSelection"  >Clear last rectangle</button>
	<button class=meterReaderButtons id="sendLabels"   >Confirm</button>
	<input name="personID" value="" datalist="peopleList" placeholder="type a name"  style=display:block;width:415px />

</section>

<section class="w3-padding">

	<canvas  id="canvasArea" width="415" height="484"  ></canvas> 

	<p>debug image src is /images/gas_meter_eg_mum_small.png</p>
		<!-- // /images/meter-eg-electric-2.jpg -->

	<p>Brainbox thinks the meter reading is ...</p>
	<div id="readingAppResult">Not run yet</div>
</section>

<script>
//buttons
var 	snapshotBtn = document.querySelector('#getMeterSnapshot')
var 	testSelectionBtn = document.querySelector('#testSelection')
var 	registerNewMeterBtn = document.querySelector('#registerNewMeter')

//define the canvas area
var	canvas = document.getElementById('canvasArea')
var	ctx = canvas.getContext('2d')

//mouse and rectangle coords
var 	last_mousex = last_mousey = 0;
var 	mousex = mousey = 0;
var 	mousedown = false;
var 	w;
var	h;

//define where the image is coming from
var 	sensorUrl = "images/gas_meter_eg_mum_small.png" //"/images/meter-eg-electric-2.jpg" //
var	virtualImage  //a js image element 
var 	imageBlob; //to hold the image blob

console.log('canvas area offsetLeft = ' + canvas.offsetLeft)
console.log('canvas area offsetTop = ' + canvas.offsetTop)

function mouseDown(e) {
	mousedown = true
	last_mousex = parseInt( e.clientX-canvas.offsetLeft )
	last_mousey = parseInt( e.clientY-canvas.offsetTop )
	ctx.restore()
}
function mouseMove(e) {

	mousex = parseInt( e.clientX-canvas.offsetLeft )
	mousey = parseInt( e.clientY-canvas.offsetTop )
	console.log('mouse now x= ' + mousex)
	console.log('mouse now y= ' + mousey)

	ctx.restore()

	if (mousedown) {
		w = mousex - last_mousex
		h = mousey - last_mousey
		ctx.restore()
	}

}

function mouseUp(e) { //e may not be nec

	//ctx.clearRect( 0, 0, canvas.width, canvas.height )
	ctx.beginPath()
	ctx.rect( last_mousex, last_mousey, w, h )
	ctx.strokeStyle = 'red'
	ctx.lineWidth = 1.5
	ctx.stroke()

	mousedown = false;
	console.log('mouse starting posn x= ' + last_mousex)
	console.log('mouse starting posn y= ' + last_mousey)
	console.log('rectangle width = ' + w )
	console.log('rectangle height = ' + h)

}

//send selected corods and image to CGI C++ OCR reader program 
async function testSelection() {

console.log('sending to server ...')

	//create AJAX obj
	var xhr = new XMLHttpRequest()

	xhr.onreadystatechange = function() {

		if (this.readyState == 4 && this.status == 200) {
			
			console.log( this.responseText )
		}
	}

	//add some data if nec
	var data = new FormData()
	data.append("personID", p)  //TODO this will prob be a JSON array of {x,y,w,h,personID,imageName},... 
	data.append("command", "trainingData")
	
	//create the endpoint url
	var endpointUrl = "/XXXXX.php"   //TODO
	//open and send
	xhr.open( "POST", endpointUrl )
	xhr.send( data ) 

}

//get coords of user drawn rectangle
function init() {
  canvas.addEventListener('mousedown', mouseDown, false)
  canvas.addEventListener('mouseup', mouseUp, false)
  canvas.addEventListener('mousemove', mouseMove, false)
  snapshotBtn.addEventListener('click', loadImage, false)
  testSelectionBtn.addEventListener('click', testSelection, false)
  registerNewMeterBtn.addEventListener('click', registerNewMeter, false)

}
init();

async function loadImage( ) {

	//create AJAX obj
	var xhr = new XMLHttpRequest()
	xhr.responseType = 'blob';
	xhr.onreadystatechange = function() {
		console.log(this.status)
		if (this.readyState == 4 && this.status == 200) {

			console.log( "image blob received" )

			//write the blob by converting to a url for img element
			virtualImage = new Image()
			virtualImage.src =  URL.createObjectURL( this.response )  //blob method returns 

			imageBlob = this.response

			//wait for img blob to be turned into 
			virtualImage.onload = function() {
				ctx.drawImage( virtualImage, 0, 0 )
				ctx.save()
			}

		}
	}
	
	//open and send
	xhr.open( "POST", sensorUrl )
	xhr.send() 

}	

</script>

</body>
</html>
