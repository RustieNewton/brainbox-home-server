<?php
/*
    a UI to export films for this user to their current client
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";


?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-film" ></i> Movie help
	</div> 

	<div class="subTitleHeader" > 
		<a href="../index.php"> &laquo; Back to movies</a> 
	</div>

	<main id="main" class="bb-container" >

	<h2>help pages (click to reveal)</h2>

	<h4 class="clickHeader" style="cursor: pointer">Copying DVDs</h4> 
	<div class="hidden" id="law">
	can I copy my DVD? yes, its ok if it's yours
	You can't sell copy it and sell it so someone.
	You can sell your original to someone else. 
	You can copy your original for yourself and then sell the original.
	</div>

	<h4 class="clickHeader" style="cursor: pointer">How to rip</h4>
	<div class="hidden" id="rip">
	 rip one on your pc, upload it, add data 
	 see which are most popular, when last seen, who is in it, 
	 plot etc 
	</div>
	<h4 class="clickHeader" style="cursor: pointer">How to reduce movie size</h4>
	<div class="hidden" id="rip">
	 try to keep the movie size to less than 1Gb, around 700 Mb is fine for a movie of 1 hr 30min.
	 Open a terminal and cd to where your movie is
	 Then use this command<br>
	 <p style="border: 1px solid blue; padding: 10px">ffmpeg -i input_file.mp4 -vcodec libx264 -crf 20 output_file.mp4</p>
	 you can use m4v format as well
	  
	</div>
	<h4  class="clickHeader" style="cursor: pointer">ratings</h4> 
	<div id="ratings" class="hidden" >
	<pre>
	BBFC British Board of Film Classification
	U
	PG
	12
	15
	18
	R18 (sex shops)

	u Universal, suitable for all.
	PG All ages admitted, but Parental Guidance is recommended. It is the board's policy that movies rated "PG" should not disturb a child of about 8 years of age or older; however, "parents are advised to consider whether the content may upset young or more sensitive children."
	18 Suitable only for adults. No one under 18 years of age may see an "18" film or rent or buy an "18" video.

	American Motion Picture Assoc
	G general
	PG parental guidance 
	PG-13 parental guidance for children under 13
	R no one under 17 without a parent
	NC-17 no-one under 17, no exceptions

	U
	G
	PG
	12
	PG-13 parental guidance for children under 13
	15
	R no one under 17 without a parent
	NC-17 no-one under 17, no exceptions
	18
	R18 (sex shops)

	</pre>
	</div>

	<h4 class="clickHeader">How are film results filtered for children?</h4>
	<div class="hidden" id="children" >
	 set rating filter for your children
	</div>
	</main>

</section>

<script>
document.addEventListener('click', e => {
	if( e.target.classList.contains('clickHeader')) {
		if( e.target.nextElementSibling.classList.contains('hidden') ) {
			e.target.nextElementSibling.classList.remove('hidden');
		} else {
			e.target.nextElementSibling.classList.add('hidden');
		}
	}
})
</script>

<?php 
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

