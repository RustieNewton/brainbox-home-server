<?php
/*
    wishlist.php
    a list of films to see
    add a new film
    list movies
    del a movie
    links to search the net
    links to buy
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

    <section class="titleHeader ">
        <i class="fa fa-heart-o textcolour2"></i> Movie wishlist
    </section>

    <section class="subTitleHeader">
        <a href="index.php" >Return</a>
    </section>
    
    <main id="main" class="bb-container">
		<!-- add item -->
		<button id="open-add-wish-modal" type="button" class="inputBtn colour2 textcolour5" title="add" >&#43;</button> 

        <!-- list movies here -->
        <div id="items-container"></div>

    </main>

</section>
<script src="auth.js" ></script>
<script src="common.js" ></script>
<script src="/lib/js/nicEdit.js" ></script>
<script src="wishlist.js" ></script>

<?php
include $webUIRoot . "/footer.php";
?>
