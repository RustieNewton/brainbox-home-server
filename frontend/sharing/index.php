<?php 
/*
	UI to allow a user to change their sharing defaults
	and what writing permissions they give each group 
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
	
<section class="landing">

	<div class="titleHeader">Manage sharing</div>

  <div class="nav-boxes">
	 	<div class="nav-box"> 
	 		<a href="userGroups.php" >
	 			<h3>Who</h3>
	 			<i class="fa fa-users fa-fw"></i>
	 		</a>
	 	</div>
		<div class="nav-box"> 
			<a href="groupNames.php" >
				<h3>Names</h3>
				<i class="fa fa-comment-o fa-fw"></i></a>
		</div>
		<div class="nav-box"> 
			<a href="public.php" >
				<h3>Public</h3>
				<i class="fa fa-handshake-o fa-fw"></i></a>	
		</div>
		<div class="nav-box"> 
			<a href="logs.php" >
				<h3>Logs</h3>
				<i class="fa fa-file-o fa-fw"></i></a>	
		</div>
  </div>

</section>

<?php 
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
