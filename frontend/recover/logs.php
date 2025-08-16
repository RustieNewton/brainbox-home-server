<?php
/*
	log landing page
	show a list of logs to view with the filepath saved somewhere in it
	logs are created by logrotate and app
	when the a log name is click a click handler will fetch the contents and display it
		perhaps a modal? with a close button
		perhaps a new page with a back button
		perhaps in a div below the log link list
			in a <pre> div, this may not be nec
	no sign in is necessary
	isAdult is prob nec because the logs contain details of the titles ripped or uploaded


*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

    <section class="titleHeader ">
        <i class="fa fa-list"></i> Brainbox server logs
    </section>

    <section class="subTitleHeader">
        <a href="index.php" >Go back</a>
    </section>
    
    <main id="main" class="bb-container">
        <!-- <h2>You can only read the logs if you are signed in as administrator</h2> -->

        <!-- list logs here -->
        <div id="items-container"></div>

        <!-- modal container  there is no modal use at the moment  -->
        <div id="modal-container"></div>

        <!-- snackbar container --> 
        <div id="snackbar" ></div>

    </main>

</section>

<script src="common.js" ></script>
<script src="/lib/js/hs/logs.js" ></script>

<?php
include $webUIRoot . "/footer.php";
?>

