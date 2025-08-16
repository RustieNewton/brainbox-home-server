<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader">
	   <i class="fa fa-barcode" ></i> Scan a document or invoice
	</div>

	<div class="subTitleHeader" > 
		<a href="/documentsLanding.php" >Back to documents</a>
	</div>

	<div class="inputForm">

		<!-- container for images when captured -->
		<div id="images"></div>
		<img  id="image-preview" src="" style="height:100px;width:162px;border:red 2px solid" />

		<form method="POST" action="/dbProcess.php">

			<button type="submit" class="inputBtn colour2 textcolour5" title="submit" >+</button>

			<legend>Click to add a photo from your phone</legend>
			<p class="small">This won't work on your laptop</p>
			<input id="image-capture" type="file" name="cameraCapture" accept="image/*" capture="camera" multiple required />

			<legend style="margin-top:15px" >Click to add a document already photographed</legend>
			<input type="file" name="fsCapture"  accept="image/*" capture="filesystem" />

		</form>
	</div>
</section>

<script>
//need a counter for image files
var i = 0

document.querySelector('#image-capture').addEventListener('change', e => {

	//let previewElement = document.querySelector('#image-preview')
	let images = document.querySelector('#images')

	//create an image element to display the captured image or photo
	let nextImageElement = document.createElement('img')
	nextImageElement.style.height = '100px'
	//golden section size
	nextImageElement.style.width = '162px'
	nextImageElement.style.border = 'red 1px solid'
	nextImageElement.src='' //this may not be nec
	images.appendChild(nextImageElement)
	
	//get the image data
	let imageData = e.target.files[i];
	var fr = new FileReader();

	fr.addEventListener("load", function () {
		nextImageElement.src = fr.result;
	});

	if(imageData) {
		fr.readAsDataURL(imageData);
		i++
	}

});

console.log('script loaded')
</script>

<?php 
//	include './footer.php'; 
?>

