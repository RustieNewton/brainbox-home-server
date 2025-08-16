<?php
/*
    collect all movies in batches, nav buttons to fetch the next 20, last 20
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

    <section class="titleHeader ">
        <i class="fa fa-folder-open"></i> Browse movies
    </section>

    <section class="subTitleHeader arrowNavElement">
        <a href="index.php" >Go back</a>
    </section>

    
    <main id="main" >

        <!-- list movies here -->
<!--         <button id="backward" class="arrowNavElement"  >Back</button>
        <button id="forward" class="arrowNavElement navInitElem" >More</button> -->

        
        <div id="items-container"></div>
        <div id="snackbar"></div>
    </main>

</section>
<!-- use auth.js if we want to force sign in -->
<script src="common.js" ></script>
<script src="browse.js" ></script>

<?php
include $webUIRoot . "/footer.php";
?>
