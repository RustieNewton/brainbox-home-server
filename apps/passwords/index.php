<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="landing">

<div class="titleHeader">
    <i class="fa fa-key" ></i> Website password manager
</div>

<div class="nav-boxes">

   <div class="nav-box"> <a href="search.php"  ><h3>Search</h3><i class="fa fa-search"></i></a></div>
   <div class="nav-box"> <a href="add.php"><h3>Add</h3><i class="fa fa-thumb-tack"></i></a></div>
   <div class="nav-box"> <a href="share.php"  ><h3>Share</h3><i class="fa fa-handshake-o"></i></a></div>
   <div class="nav-box"> <a href="upload.php"  ><h3>Manual upload</h3><i class="fa fa-cloud"></i></a></div>
   <div class="nav-box"> <a href="fromClient.php"  ><h3>Import</h3><i class="fa fa-upload"></i></a></div>
   <div class="nav-box"> <a href="help/index.php" ><h3>Learn</h3><i class="fa fa-mortar-board"></i></a></div>

</div>

</section>
<script src="/apps/apps.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
