<?php
/*
	set debug expiry 1 hr in the future
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER['DOCUMENT_ROOT'] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

if( $_SERVER['REQUEST_METHOD'] == 'POST'):
	//if debug is off, turn it on
	if( $_SESSION['debug']['status'] < time() ):
		$_SESSION['debug']['expiry'] = time() + 3600; //1 hr grace
	endif;
endif;

//set the display
if( $_SESSION['debug']['expiry'] > time() ):
	$status = "On" ;
	$readableExpiry = date("H:i", $_SESSION['debug']['expiry'] );
else:
	$status = "Off"; 
	$readableExpiry = "";
endif;


?>

<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-bug"></i> Turn debugging on or off
	</div>

	<div class="subTitleHeader" > 
		<a href="/tweakLanding.php" >Go back</a>
	</div>

	<div class="inputForm">

		<h3>Current debug status</h3>
		<h3><?= $status ?></h3>
		<h3>Until : <?= $readableExpiry ?></h3>
		<form action="" method="POST" >
		<button class="w3-btn w3-round-large colour2 textcolour5">Start debugging</button>
		</form>
		<p class="w3-small">If you turn debugging on, it will write errors to the error log for 1 hour.</p>
		<p class="w3-small">Error logs are <a href="/tweak/logs.php" >Here</a></p>

		<pre>
		the debug global variable is set to 0 or 1
		it is held in 
			$_SESSION['debug']['expiry']  seconds since epoch UNIX time

		</pre>
	</div>

</section>

<?php
//	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

