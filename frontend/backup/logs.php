<?php
/*
	log landing page
	show a list of logs to view with the filepath saved somewhere in it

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

