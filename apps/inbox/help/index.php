<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<div class="w3-padding w3-large colour4 textcolour5">
<h3>Where do I start?</h3>
<p>Step 1: Create a file of your bookmarks. Click your browser name <a href="#nav">below</a>.</p>
<p>Step 2: Import the file <a href="/bookmarkUpload.php" target="_blank">here</a></p>
<p>Step 3: Relax, you're done.</p>
</div>

<!-- navigation -->
<div id="nav" class="w3-padding w3-large colour1 textcolour5">
<h3>In more detail.</h3>
<strong>Step 1. Follow the instructions for your own browser.</strong>
<p><a href="#chrome">Chrome, Chromium (Google)</a></p>
<p><a href="#firefox">Firefox (Mozilla)</a></p>
<p><a href="#safari">Safari (Apple)</a></p>
<p><a href="#opera">Opera</a></p>
<p><a href="#explorer">IE, Explorer (Microsoft)</a></p>
<p><a href="#edge">Edge (Microsoft)</a></p>
</div>


<div id="chrome" class="w3-container  w3-grey">
<h3>Chrome</h3>
<p>Full instructions <a href="https://support.google.com/chrome/answer/96816?hl=en" target="_blank">here</a></p>
</div>

<div id="firefox" class="w3-container  colour6">
<h3>Firefox </h3> 
<p>Full instructions <a href="http://mzl.la/1BAQB3f" target="_blank">here</a></p>
</div>

<div id="safari" class="w3-container w3-lime">
<h3>Safari</h3>
<p>Full instructions <a href="https://support.apple.com/en-gb/HT204055#bookmarks" target="_blank">here</a></p>
</div>

<div id="opera" class="w3-container  w3-grey">
<h3>Opera</h3> 
<ol>
<li>Click the heart icon in the left hand menu bar (hover your mouse over to see the label 'bookmarks')</li>
<li>Click 'Export bookmarks' in the left hand menu list</li>
<li>Give your file a name or leave the default name as it is ('bookmarks_date').</li>
<li>Select a destination (your desktop or downloads folder/directory).</li>
</ol>
</div>

<div id="explorer" class="w3-container colour6">
<h3>Internet Explorer</h3> 
<ol>
<li>Click on File menu and select Import and Export. In IE8, click on Add Bookmarks button or press Alt key to reveal classic menu bar in order to select Import and Export option.</li>
<li>In the Import/Export Wizard, click on Next (In IE 8, click on radio button for Import/Export form a File or Address, then click Next).</li>
<li>Select Import Favorites action and then Next.</li>
<li>Click on radio button for Import from a File or Address, and then Browse button to locate the saved Firefox bookmarks HTML file. Once the bookmarks.html is selected, click Next.</li>
<li>Select a Favorites folder as the Import Favorites Destination Folder.</li>
<li>Click Finish button to start and complete the import process.</li>
</ol>
</div>

<div id="edge" class="w3-container  w3-lime">
<h3>Microsoft Edge</h3> 
<p><strong>Edge does not allow bookmark exporting (!). Here is a workaround.</strong></p>
<ol>
<li>Go to the top right hand side where you see the 3 dots (...) labelled "More". Then choose "Open with Internet Explorer". You Follow the steps above for Internet Explorer.</li>
</ol>
</div>

<?php include '../footer.php'; ?>

</body>
</html>
