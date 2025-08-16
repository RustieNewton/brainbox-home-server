<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<div class="w3-container w3-large colour6 textcolour5">
<h3 >Where do I start?</h3>
<p>Step 1: <a href=#step1>Get</a> a file of your calendar.</p>
<p>Step 2: <a href=#step2>Import</a> the file.</p>
<p>Step 3: Relax, you're done.</p>
</div>

<div class="w3-container w3-large colour2 textcolour5">
<h3 id="step1" >Step 1: Get a file of your calendar.</h3> 
<p>There are 2 ways to do this.
<ol> 
<li>Export it from your PC/Mac application or website to your PC/Mac.  Find it in the list <a href=#selectBrowser >below</a>.</li>

<li>You can manually create events.  This is for you if have only a few events to enter or a repeating series like a timetable.  Click <a href="/templates/calendar_import_example.csv" download >here</a>. </li>
</ol>
</div>

<!-- navigation -->
<h3 id="selectBrowser">Select an application</h3>
<a href="#2">Google account</a></br>
<a href="#1">Thunderbird (Mozilla)</a></br>
<a href="#3">Apple Mac (Apple)</a></br>
<a href="#4">Yahoo</a></br>
<a href="#5">Outlook (Microsoft)</a></br>
<a href="#6">Manually</a></br>


<div id="1" class="w3-grey">
	<a href="#step1">Back</a>
	<h3>Thunderbird</h3>
	<p>Instructions <a href="https://support.mozilla.org/en-US/kb/exporting-and-sharing-a-calendar" target="_blank" style="font-weight:bold;color:red">here</a></p>
</div>

<div id="2" class="w3-khaki">
	<a href="#step1">Back</a>
	<h3>Google</h3>
	<p>Easy peasy instructions <a href="https://support.google.com/calendar/answer/37111?hl=en" target="_blank" style="font-weight:bold;color:red">here</a></p>
	<ol>    
		<li>On your computer, open Google Calendar in your browser (Firefox, Chrome, Safari, Opera...)&nbsp; 
			<a href="https://www.google.com/calendar" target=blank style="font-weight:bold;color:red">Open it</a></li> 
		<li>At the top right, click Settings <i class="fa fa-cog" ></i> (a cog wheel) then "Settings"</li>
		<li>On the middle left, click "Import & export"</li>
		<li>Under “Export," click Export.  A ZIP file downloads to your computer.</li>
	</ol>
</div>

<div id="3" class="w3-lime">
	<a href="#step1">Back</a>
	<h3>Apple</h3>
	<p>Instructions <a href="https://support.apple.com/kb/PH11524?locale=en_US" target="_blank">here</a></p>
	<p>Using iExplorer <a href="https://macroplant.com/iexplorer/tutorials/how-to-access-calendars-on-iphone-ipad-ipod" target="_blank" style="font-weight:bold;color:red">here</a></p>
</div>

<div id="4" class="w3-grey">
	<a href="#step1">Back</a>
	<h3>Yahoo</h3>
	<p>Instructions <a href="https://help.yahoo.com/kb/SLN3725.html" target="_blank" style="font-weight:bold;color:red">here</a></p>
</div>

<div id="5" class="w3-khaki">
	<a href="#step1">Back</a>
	<p>Outlook 2016, 2013: Instructions <a href="https://support.office.com/en-us/article/Export-an-Outlook-calendar-to-Google-Calendar-662FA3BB-0794-4B18-ADD8-9968B665F4E6" target="_blank" style="font-weight:bold;color:red">here</a></p>
	<p>For Windows Live Mail (incl Hotmail?) you will have to export the calendar to Outlook first then create a file as above.  Instructions <a href="https://support.microsoft.com/en-us/help/980534/export-windows-live-mail-email--contacts--and-calendar-data-to-outlook" target="_blank" style="font-weight:bold;color:red"> here </a></p>
</div>

<div id="6" class="w3-grey">
	<a href="#step1">Back</a>
	<p>Creating calendar events manually</p>
	<ol>
	<li>Save the file to your device, noting the location.</li>
	<li>Open your file manager.</li>
	<li>Locate the file, double click to open.</li> 
	<li>Delete the example and fill it in. </li>
	<li>Save and close. </li>
	</ol>
</div>

<div class="colour1 textcolour5">
	<a href="#step1">Back</a>
	<h3 id="step2">Step 2: Import the file.</h3> 
	  <ol>
		<li>Open import manager <a href="/calendarUpload-1.php" target="_blank" style="font-weight:bold;color:red">here</a> (opens in a new tab)</li>
		<li>Click 'browse' button to find your calendar file (in "Downloads", "Desktop", or wherever you saved it)</li> 
		<li>Click "Upload".</li>  
		<li>Finished!</li>  
	  </ol>

</div>

<?php 
include '../footer.php'; 
?>

</body>
</html>
