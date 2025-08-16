<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="landing">

  <div class="titleHeader">
	  <i class="fa fa-bookmark-o"></i> Website bookmarks and history
  </div>

  <div class="nav-boxes">

    <div class="nav-box"> 
	    <a href="bookmarksApp.php"><h3>Search websites</h3><i class="fa fa-search"></i></a>
    </div>

    <div class="nav-box"> 
	    <a href="add.php"><h3>Add website</h3><i class="fa fa-thumb-tack"></i></a>
    </div>

    <div class="nav-box"> 
	    <a href="historyApp.php"><h3>Search history</h3><i class="fa fa-search"></i></a>
    </div>

    <div class="nav-box"> 
	    <a href="upload.php"  ><h3>Put on the box</h3><i class="fa fa-upload"></i></a>
    </div>
    
    <div class="nav-box"> 
	    <a href="settings.php"><h3>Settings</h3><i class="fa fa-cogs"></i></a>
    </div>
    <div class="nav-box"> 
	    <a href="export.php" ><h3>Take away</h3><i class="fa fa-download"></i></a>
    </div>
    <div class="nav-box"> <a href="logs.php" ><h3>Logs</h3><i class="fa fa-file-o"></i></a></div>
    <div class="nav-box"> 
	    <a href="help/index.php"  ><h3>Learn more</h3><i class="fa fa-mortar-board"></i></a>
    </div>
  </div>

</section>

<script src="/apps/apps.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
