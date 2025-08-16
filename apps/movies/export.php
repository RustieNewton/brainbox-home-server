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
		<i class="fa fa-film" ></i> Export movies
	</div> 

	<div class="subTitleHeader" > 
		<a href="index.php"> &laquo; Back to movies</a> 
	</div>

	<main id="main" class="bb-container" >
	<pre>
    a UI to export films for this user to their current client
    the client must send its IP to the server
    the client must send a rsync path /userid/dvds => maps to /home/user/videos/DVDs
    the client must be running rysnc server
    the server will start rsync 

	</pre>	
	</main>

</section>

<script src="common.js" ></script>
<script src="export.js" ></script>

<?php 
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>