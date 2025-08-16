<?php
/*
	takes data argument
		subject
		album
		filePath

	creates an array of filepaths with selected filePath first using array_merge()

	SLIDESHOW
	https://www.w3schools.com/w3css/tryit.asp?filename=tryw3css_slideshow_auto
	TODO other camera metadata with lookup explan ie flash, scene etc
	TODO thumb gallery, then fetch the full image ?
	TODO add metadata? such as 
	TODO display existing metadata in a modal
	TODO  tag faces?
	TODO  share the photo.... 
		fb , 
		instagram, 
		twitter, 
		email,  
		IM,  
	TODO	SHARE with another Brainbox 
	TODO  STOCK PHOTOS ONLINE DISTRIBUTED DATABASE .. to replace shutterstock, speak to Anna Navarro, the cost of 1 photo was £300
	TODO   print the image ?
	TODO   edit the photo ?
		rotate
		crop, 
	
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

//set up var
(isset($_REQUEST['subject']))	?
	$subject = urldecode($_REQUEST['subject']):
	$subject = "";
(isset($_REQUEST['album'])) ?
	$album = urldecode($_REQUEST['album']):
	$album = "";
$filePath	= urldecode($_REQUEST['filePath']);
$imageList 	= "";
$modals 	= "";

if(!$connection = connectToDb())
	die("Connect failed:" .mysqli_connect_error());

$sql = "SELECT * FROM `media`.`photos` WHERE `album`=(SELECT `album` FROM `media`.`photos` WHERE `filePath`='$filePath' OR `url`='$filePath')";
$result = mysqli_query($connection, $sql);
if(!$result)
	die('Could not get photo album: ' . mysqli_error($connection)); 

$pictures = [];
$firstImage = [];
while ($a = mysqli_fetch_assoc($result)):

	//isolate the image selected by user and passed in url
	if($a['filePath'] == $filePath ):
		$firstImage[] = $a;
		continue;
	endif;
	if($a['url'] == $filePath ):
		$firstImage[] = $a;
		continue;
	endif;
	$pictures[] = $a;

endwhile;

//add firstImage and then pictures array, so first image is first !
$sortedPictures = array_merge($firstImage,$pictures);
//$array = $sortedPictures;
//include $_SERVER['DOCUMENT_ROOT'] . '/inc/debug.php';

#############################################  
# set up following images from the album
#############################################
foreach($sortedPictures as $row):

	#try to get exifData
	$imagePath = str_replace($aliasPath,$uploadPath,$row['filePath']);
	//$exifData = @exif_read_data($imagePath, 0, true);
	$unix = strtotime( $row['timeCreated'] );
	$date = date( "l, j M Y", $unix );
	$time = date( "H:i T", $unix );
	$imageList .= "
		<div class=\"mySlides hidden\" >
		  <img src=\"{$row['filePath']}\" >
		  <div class=\"w3-display-bottomleft w3-container w3-padding-16 colour4 textcolour5\">{$row['subject']}  ($time  $date)
		    <button onclick=\"toggleModal({$row['id']})\">More</button>
		  </div>
		</div>";

	//get geo location data if it is present
	(isset($exifData['EXIF']['ExposureTime'])) ? 
		$exposure = $exifData['EXIF']['ExposureTime'] : $exposure = "";

	(isset($exifData['EXIF']['ExposureMode'])) ? 
		$exposureMode = $exifData['EXIF']['ExposureMode'] : $exposureMode = "";//EXIF. : 0
	(isset($exifData['EXIF']['WhiteBalance'])) ? 
		$whiteBalance = $exifData['EXIF']['WhiteBalance'] : $whiteBalance = "";//EXIF. : 0

	$modals .= "
	<div id=\"{$row['id']}\" class=\"modal-container\" style=\"display:none\">
		<div class=\"search-list-modal-content\">
			<span class=\"closeModalBtn\" onclick=toggleModal({$row['id']}) >&times;</span>

			<p>camera make and model: {$row['cameraMake']}</p>
			<p>Shutter speed: {$row['shutterSpeed']}</p>
			<p>F Number: {$row['fNumber']}</p> 
			<p>ISO speed: {$row['isoSpeed']}</p>
			<p>Focal length: {$row['focalLength']}</p>
			<p>Exposure mode: $exposureMode</p>
			<p>White balance: $whiteBalance</p>
			<p>File size: {$row['size']}</p>	
			<p>Image width (pixels): {$row['width']}</p> 
			<p>Image height (pixels): {$row['height']}</p>
			<p>geolocation: {$row['geoLocation']}</p>
		</div>
	</div>\n";

endforeach;

?>

<div class="w3-content w3-display-container">
<!-- the w3-content w3-display work to position the pointers <  >  should probably amend it. ... -->
	<div class="w3-display-container">
		<?= $imageList ?>
	</div>

	<button class="w3-button w3-green w3-display-left" onclick="nextImage(-1)">&#10094;</button>
	<button class="w3-button w3-green w3-display-right" onclick="nextImage(1)">&#10095;</button>

	<!-- timed slide show-->
	<button onclick="slideShow()" >Slideshow</button> 
	<button onclick="deleteImage()" >Delete</button> 
	<button onclick="shareImage()" >Share</button> 
	<button onclick="printImage()" >Print</button> 
	<legend>Edit image subject</legend>
	   <input name="subject" value="<?= $subject ?>" />
	   <button onclick="editSubject();" >tick</button> 
	<button onclick="editImage()" >Edit image</button>
	<button onclick="tagFaces()" >Tag faces</button> 
</div>

<!-- print the exif data in a modal -->
<?= $modals ?>

<script src="/lib/js/hs/homeServer.js" ></script>

<script>
function deleteImage() {
	alert('you want to delete the image using AJAX');
}
function shareImage() {
	alert('you want to send the image using javascript');
}

function printImage() {
	alert('you want to print the image using javascript');
}
function editSubject() {
	alert('you want to change the subject using javascript');
}
function editImage() {
	alert('you want to edit the image using javascript');
}
function tagFaces() {
	alert('you want to faces in the image using javascript');
}

//set the index 
var slideIndex = 0
//get all image divs
var slides = document.querySelectorAll(".mySlides")
//slide divs are hidden by default, show the first one
slides[0].classList.remove('hidden')

function nextImage(num) {
	//num = 1 or -1

	//hide current slide
	slides[slideIndex].classList.add('hidden')

	var n = slides.length
	slideIndex = ( slideIndex + num ) % n

	//add or subtr from slideIndex and show that slide
	console.log("after incrementing ... "+slideIndex)

/*	//restart if the next slide 'n' is beyond the last slide
	if (n > slides.length) {
		slideIndex = 0;
	}
	//go to the last slide, if we are going backwards from slide 1
	if (n == -1) {
		slideIndex = slides.length;
	}
*/
	//show current slide	
	slides[slideIndex].classList.remove('hidden')  

}


function slideShow() {

	    for (var i = 0; i < x.length; i++) {
	      x[i].style.display = "none";
	    }
	    slideIndex++;
	    if (slideIndex > x.length) {slideIndex = 1}
	    x[slideIndex-1].style.display = "block";
	    
	setTimeout(carousel, 2000); // this can be turned on or off
}

</script>

</body>
</html>
