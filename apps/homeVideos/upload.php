<?php
/*
	a form to take user input before uploading a dvd or user video
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

//get an option list  video  albums 
$videoPath = $uploadPath . $_SESSION['serverUserHomeDir'] . $videosDir; //all have trailing /
$videoDirs = getAlbums( $videosDir); //in /lib/homeserverFunctions.php
//if there are user video albums show user that choice
$albumSelectList ="
	<option selected>Choose an album</option>	
	<option value=\"movies\">A DVD, film, movie, streamed stuff</option>	
	<option value=\"newAlbum\">A new album</option>
	$videoDirs";

?>

<div class="titleHeader ">
	<i class="fa fa-film" ></i> Upload videos
</div> 

<div class="w3-small  w3-padding" > 
	How to upload videos <a href="/help/help-videos.php" >Learn more&raquo;</a>
</div>

<div class="inputForm" style=height:100% >

	<form id="videoForm" action="/videosUpload-2.php" method="POST" enctype="multipart/form-data">

	    <legend>Select your video(s)</legend>
	    <input type="file" name="my_file[]" multiple required> 	

	    <legend>Subject:</legend>
	    <input type="text" class="w3-input" name="subject" placeholder="a few words to describe the video ... " required />	 

	   <select name="oldAlbum" class="w3-select" onchange="displayWhat(this);">
		<?= $albumSelectList ?>
	   </select>	

	   <input name="newAlbum" type="text" class="w3-select" style="display: none;" placeholder="enter new album name" />	 

	</form>	

	<button form="videoForm" class="inputBtn colour2 textcolour5" onclick="showSpinner();">+</button>	 
	<a href="/upload.php" ><button class="CnxBtn w3-red textcolour5">x</button></a>

</div>

<!-- spinner -->
<div id="spinner" style="display:none; position:fixed;z-index: 2;top:0; left:0; bottom:0; right:0;background:rgba(0,0,0,.5);">
	<div style="position: absolute;left: 50%;  top: 50%;">
	   <i class="fa fa-circle-o-notch fa-spin" style="color:white;font-size:64px;"></i>
	</div>
</div>

<script>
var videoForm = document.forms['videoForm']
function displayWhat(e) {
	console.log(e.value)
	if(e.value == 'newAlbum') {
		videoForm['newAlbum'].style.display = 'block'
		videoForm['newAlbum'].style.background = 'yellow'

	}
	else {
		videoForm['newAlbum'].style.display = 'none'
		//clear the value
		videoForm['newAlbum'].value = ''
	}
}

function showSpinner() {
	document.getElementById('spinner').style.display = 'block';

}

var fileSelect = document.querySelector('input[type="file"]');
fileSelect.addEventListener('input', function(){

	let subjectInput = document.querySelector('input[name="subject"]');
	let subject = fileSelect.files.item(0).name;
	subject = subject.replace(/[-_]/g," ") //rm underscore and tack,
	subjectInput.value = subject.substring(0, subject.length -4) //remove file extension

});


</script>

<?php 
include './footer.php'; 
?>

