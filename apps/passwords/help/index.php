<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<script>
  //browser detection script
function getBrowser() {
  document.getElementById('browserType').innerHTML = "You are using " + bowser.name + " version " + bowser.version + " on " + bowser.osname;
}
window.onload = getBrowser;

</script>

<div class="w3-container  colour4 textcolour5">
<p><strong>Where do I start?</strong></p>
<p>There are 3 ways to import your passwords.</p>
<p>1: Write them in yourself.  This is for those who have only a paper list.  <strong><a href=#method1>Go</a></strong></p>
<p>2: Get them into a csv file from your browser. You are using <button onclick="displayBrowser()">show me</button> <span id="browserType" ></span>  <strong><a href=#method2>Go</a></strong></p>
<p>3: Use Brainbox to try and get them. <strong><a href=/passwordFromClient.php>Go</a></strong></p>
</div>

<div id="method1" class="w3-container textcolour1">
	<p><strong>Method 1: Write them in by hand.</strong></p> 
	<p>There are 2 ways to do this.</p>

	<p><strong>1: Type them into a ready-made file.</strong></p>
	<ol>
		<li>Open the file by clicking <a href="/templates/passwords_Import.csv" download><strong>here</strong></a> </li> 
		<li>Click Open with LibreOffice Calc (or Microsoft Excel), then 'OK'</li> 
		<li>Click 'Edit file' if you are using LibreOffice. </li> 
		<li>Delete the example</li>
		<li>Fill it in. </li>
		<li>Save it (File > Save a copy), give it a name like myPasswords.csv with the filename ending .csv</li> 
		<li>Choose a location (your Desktop would be a good place) then click 'OK'</li>  
		<li>Note the location you saved the file.  </li>
		<li>Open the Brainbox import page.  <a href="/passwordUpload-1.php" class="one" target="blank">Go</a> </li>
		<li>Click 'Choose a file'.</li>
		<li>Navigate to the file you saved (on your Desktop), select it, and click 'Open'.</li>
		<li>Click the blue plus sign.</li>
		<li>Use your file manager to delete the file.</li>
	</ol>

<p><strong>2: Type them into a Brainbox web page.</strong></p>
  <ol>
	<li>Click <strong><a href=/passwordUpload-3.php>here</a></strong> and type away.</li> 
	<li>Then click the blue button.</li>
  </ol>
</div>

<div id="method2" class="w3-container textcolour1">
	<p><strong>Method 2: Get a file of your passwords.</strong></p> 
	<p>There are 2 ways to do this.</p>

	<p><strong>1: Use your browser to export passwords.</strong></p>
	  <ol>
		<li>Open upload page <a href="/filesUpload-1.php" target="_blank">here</a> (opens in a new tab)</li>
		<li>Find 'Upload passwords' and click the 'browse' button to find your passwords file (desktop, or wherever you saved it)</li> 
		<li>Click "Upload".</li>  
		<li>Delete the passwords file when you have finished.</li>
	  </ol>

<p><strong>2: Use someone's software to do it.</strong></p>
  <ul>
	<li>Third party software.</li>
	<li><a href="http://www.thewindowsclub.com/export-import-passwords-chrome-browser" target="_blank">One here</a></li>
	<li><a href="http://www.nirsoft.net/utils/chromepass.html" target="_blank">Another one</a></li>
	<li><a href="http://securityxploded.com/browser-password-decryptor.php" target="_blank">And another</a></li>
  </ul>
</div>


<div id="chrome" class="w3-container colour6 hidden">
	<h3>Importing passwords from Chrome</h3>
</div>

<div id="firefoxNotQuantum" class="w3-container hidden">
	<h3>Importing passwords from Firefox </h3> 
	<p>You will need to install a firefox add-on.  It is easy. </p>
	<ol><li>click this link <a href="https://addons.mozilla.org/en-US/firefox/addon/password-exporter/" target="_blank">Open in a new tab</a> 
	<li>Click "Add to Firefox".</li>
	<li>Click the hamburger, top right for drop down menu.</li> 
	<li>Select "Preferences", then from left side menu select "Security", then hit the "Import/Export Passwords" button.</li> 
	<li>Click "Export saved passwords to XML or CSV file" do NOT select the tickbox "Obfuscate Usernames/passwords". </li>
	<li>Click "I accept" at the Password Exporter Notice that comes up. </li>
	<li>Navigate to your desktop, or memorable folder or directory of your choice.</li>
	<li>CHANGE the file extension (last three letters in the name box at the top) from xml to csv, for example the name will be <pre>password-export-2018-05-15.csv</pre></li>
	<li> Or try this utility <a href="http://www.nirsoft.net/utils/passwordfox.html" >here</a></li>
</div>

<div id="firefoxQuantum" class="w3-container hidden">
	<h3>Importing passwords from Firefox Quantum</h3> 
	<p>[is there a way?]</p>
	<li>A third party utility.  <a href="http://www.nirsoft.net/utils/passwordfox.html" >here</a></li>
</div>

<div id="safari" class="w3-container colour6 hidden">
	<h3>Importing passwords from Safari</h3>
	<p>If you have a Windows PC you can install this small app to extract your passwords<a href="http://www.nirsoft.net/utils/web_browser_password.html" target="_blank"> here</a></p>
	<p>Here is another one <a href="http://securityxploded.com/browser-password-decryptor.php" target="_blank"> here</a></p>
</div>

<div id="opera" class="w3-container hidden">
<h3>Importing passwords from Opera</h3> 
<p>If you have a Windows PC you can install this small app to extract your passwords<a href="http://www.nirsoft.net/utils/web_browser_password.html" target="_blank"> here</a></p>
<p>Here is another one <a href="http://securityxploded.com/browser-password-decryptor.php" target="_blank"> here</a></p>
</div>

<div id="explorer" class="w3-container colour6 hidden">
<h3>Importing passwords from Internet Explorer/Microsoft Edge</h3> 
<p>If you have a Windows PC you can install this small app to extract your passwords<a href="http://www.nirsoft.net/utils/web_browser_password.html" target="_blank"> here</a></p>
<p>Here is another one <a href="http://securityxploded.com/browser-password-decryptor.php" target="_blank"> here</a></p>
</div>


<?php include '../footer.php'; ?>
