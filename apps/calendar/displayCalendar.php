<?php
//include libraries
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot .  "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

    <div class="return-header">
        <!-- return-header is def in hs.css not calendar.css -->
        <a href="index.php" class="choose-date-btn" >Return to calendar overview</a>
        <div id="choose-a-date-btn" class="choose-date-btn" >Choose another date</div>
        <div id="choose-a-calendar-btn" class="choose-date-btn" >Choose a calendar</div>
    </div>

    <div id="cal-header">
        <span class="left-arrow" >&#9665; Back</span>
        <span id="month-name"></span>&nbsp;
        <span class="right-arrow" >Forward &#9655;</span>
	</div>

    <!-- the dynamic content here -->
    <main id="main" class="bb-container" >
        <!-- a container for the calendar -->
        <div id="calendar-container" ></div>
        <!-- modal containers are rendered here -->
        
    </main>

</section>
<script src="common.js" ></script>
<script src="display.js" ></script>
<script src="modals.js" ></script>