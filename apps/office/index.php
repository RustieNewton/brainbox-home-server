<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="landing">
	
	<div class="titleHeader"><i class="fa fa-file-o"></i> Documents</div>

	<div class="nav-boxes">
	    <!-- search -->
	    <div class="nav-box"> 
			<a href="documentsApp.php"  > <h3>Search</h3><i class="fa fa-search"></i></a>
	    </div>

	    <!-- browse -->
	    <div class="nav-box"> 
			<a href="/browser.php?scanPath=<?= $uploadPath . $_SESSION['serverUserHomeDir'] . $documentsDir ?>" >
			<h3>Browse</h3><i class="fa fa-folder-open" ></i>
			</a>
	    </div>

	    <!-- add office doc-->
	    <div class="nav-box"> 
			<a href="add.php"><h3>Add office doc</h3><i class="fa fa-thumb-tack"></i></a>
	    </div>

	    <!-- add CMS -->
	    <div class="nav-box"> 
			<a href="CMSAddnew.php"><h3>Letters, memos</h3><i class="fa fa-thumb-tack"></i></a>
	    </div>

	    <!-- scan -->
	    <div class="nav-box"> 
			<a href="scan.php"><h3>Scan in</h3><i class="fa fa-barcode"></i></a>
	    </div>

	    <!-- upload -->
	    <div class="nav-box"> 
		<a href="upload.php" ><h3>Put on the box</h3><i class="fa fa-upload"></i></a>
	    </div>

	    <!-- export -->
	    <div class="nav-box"> 
		<a href="export.php" ><h3>Take off the box</h3><i class="fa fa-download"></i></a>
	    </div>

	    <!-- learn -->
	    <div class="nav-box"> 
		<a href="./help/index.php" ><h3>Learn more</h3><i class="fa fa-mortar-board"></i><p>Find out</p></a>
	    </div>
	</div>

</section>


<script src="/apps/apps.js" ></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
