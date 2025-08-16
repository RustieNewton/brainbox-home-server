<?php
/*
    fallback page when user is offline and trying to fetch something they haven't got
*/

include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section >
    <h2>That's a boob!</h2>
    <h3>You are offline</h3>
    <button onclick="window.history.back()" class="bb-btn block colour4 textcolour5" >Go back</button>
    <img src="/images/boob.jpg" width="100%" />

</section>
