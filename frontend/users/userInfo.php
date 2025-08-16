<?php
/*
	/users/userinfo.php
	display and edit data in pwd.userData 
	the keys/labels for user data is in pwd.labels (id tinyint(1), label varchar(100), isCustom [1/0])
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<div class="main-content" >

    <div class="titleHeader ">
		<i class="fa fa-info-circle" ></i> Your personal information
    </div>

    <div class="subTitleHeader">
		<a href="index.php" >Return to users</a>
    </div>

    <div class="inputForm" id="main" >

      <!-- container for labels select list -->
      <select id="labels-select-list" class="bb-select" ></select>

      <!-- container for user data -->
      <div id="items-container" ></div>

      <button class="bb-btn colour2 textcolour5">Update</button>

   </div>

    <!-- snackbar container -->
    <div id="snackbar"></div>
</div>

<script src="common.js"></script>
<script src="userinfo.js"></script>