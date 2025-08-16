<?php
/*
    moviesApp.php
    show movies on the server, edit title and delete them
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

    <section class="titleHeader ">
        <i class="fa fa-list"></i> Show my movies
    </section>

    <section class="subTitleHeader">
        <a href="index.php" >Go back</a>
    </section>

    
    <main id="main" class="bb-container">

        <!-- search -->
        <div class="search-container">
            <input type="text" id="search-input" class="arrowNavElement navInitElem" placeholder="type to search all movies" autocomplete="off" />
            <span id="clear-btn">&times;</span>
        </div>
        <!-- list movies here -->
        <div id="items-container"></div>
        
        <div id="snackbar" ></div>

    </main>
    
</section>

<!-- 
    auth tests for signed in status, we don't need it for searching movies
    <script src="auth.js" ></script> -->
<script src="common.js" ></script>
<script src="movies.js" ></script>

<?php
include $webUIRoot . "/footer.php";
?>

