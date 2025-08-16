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

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

    <section class="titleHeader ">
        <i class="fa fa-list"></i> User logs
    </section>

    <section class="subTitleHeader">
        <a href="index.php" >Go back</a>
    </section>
    
    <main id="main" class="bb-container">

        <!-- list logs here -->
        <div id="items-container"></div>

        <!-- modal container  there is no modal use at the moment  -->
        <div id="modal-container"></div>

        <!-- snackbar container --> 
        <div id="snackbar" ></div>

    </main>

</section>

<script src="common.js" ></script>
<script src="logs.js" ></script>

<?php
include $webUIRoot . "/footer.php";
?>

