<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<div class="w3-container w3-large colour4 textcolour5">
<p><strong>Where do I start?</strong></p>
<p>Step 1: Export your contacts (addressbook) to a file.</p>
<p>Step 2: Upload the file to homeServer.</p>
<p>Step 3: Have a cup of tea, you're done.</p>
</div>

<div class="w3-padding " >
<h2>In more detail ... </h2>
<h3>Step 1: Get a file of your contacts/addressbook.</h3> 
<p>How you do it depends on what you already use.
<ol> 
<li>Export them from your application.  <br/>
Click your application name <a href="#client">below</a>. If you can't find yours, contact us on live support (chat), or email us.</li>
<li>Export them from your online account.<br/> 
Click your provider's name <a href="#online">below</a></li>
<li>Import them from your smart device. <br/> 
Click your provider's name <a href="#device">below</a></li>
<li>or ... fill in a blank proforma file.  <br/>
This is for you if have your contacts written on paper, in a handwritten addressbook for example.  Follow the instructions <a href="#csv">below</a> </li>
</ol>

<h3 id="stepTwo"">Step 2: Import the file.</h3>
  <ol>
	<li>Open the import page <a href="/filesUpload-1.php" target="_blank">here</a> (opens in a new tab)</li>
	<li>Keep this tab open for instructions.</li>	
	<li>Find 'Upload addressbook'. </li>
	<li>Click the 'browse' button, navigate to the file you just made (desktop, or wherever you saved it)</li> 
	<li>Leave the tickboxes blank.</li>
	<li>Click "Import".  The server will do the rest. </li>
  </ol>
</p>

<!-- navigation -->
<h3 >Select an application</h3>
<p id="client"><a href="#outlook2010">Microsoft Outlook 2010</a></p>
<p><a href="#mozilla">Thunderbird (Mozilla)</a></p>
<p><a href="#apple">(Apple client)</a></p>

<p id="device"><a href="#android">Android phone</a></p>
<p><a href="#iphone">iPhone (Apple)</a></p>

<p id="online"><a href="#google">Google account</a></p>
<p><a href="#yahoo">Yahoo! account</a></p>
<p><a href="#AOL">AOL</a></p>
<p><a href="#AOL">Hotmail</a></p>

</div>


<div id="outlook2010" class="w3-container w3-khaki">
<h3>Exporting from Microsoft Outlook 2010</h3>
<ol>
<li>Select File > Options.</li>
<li>Click Advanced.</li>
<li>In the Export section, click Export. The Import and Export Wizard screen appears.</li>
<li>Select Export to a file and click Next.</li>
<li>Under Create a file of type, select the option to export as a Comma Separated Values (Windows) file and click Next.</li>
<li>Under Select folder to export from, select the contact folder to export and click Next. A screen appears where you can specify where to save the file.</li>
<li>Click Browse and go to where to save the file, and then enter a name for the .CSV file.</li>
<li>Click OK.</li>
<li>Click Next. A screen explains what action will be performed.</li>
<li>Verify the checkbox for Export “Contacts” from the Folder: Contacts is selected, and then click Finish to export the data as a .CSV file.</li>
</ol>
</div>

<div id="outlook2007" class="w3-container colour6">
<h3>Exporting from Microsoft Outlook 2007</h3>
<ol>
<li>On the File menu, click Import and Export.</li>
<li>Select Export to a file, and then click Next.</li>
<li>Select Tab Separated Values (Windows), and then click Next.</li>
<li>Select the Contacts folder that you want to export, and then click Next.</li>
<li>Type a name for the file, using the file name extension .txt.</li>
(NOTE: By default, the file is saved to your default documents folder. [is this true?] If you want to save the file to a different location, click Browse, and then browse to the folder in which you want to save the file.)</li>
<li>On the next page of the wizard, click Finish.</li>
</ol>
</div>

<div id="Access2007" class="w3-container w3-khaki">
<h3>Exporting from Microsoft Access 2007</h3>
<ol>
<li>In the Access Navigation Pane, right-click the table or query that contains the contact information you want to export, point to Export, and then click Text File.</li>
<li>In the Export - Text File dialog box, make a note of the file name and location suggested by Access. You can click OK to accept the default values, or you can click Browse to select a different file location, and then click OK. Do not select any of the check boxes under Specify export options.</li>
<li>In the Export Text Wizard dialog box, ensure that Delimited is selected, and then click Next.</li>
<li>On the next page of the wizard, select the Tab delimiter, and then select the Include Field Names on First Row check box.</li>
<li>On the next page of the wizard, click Finish.</li>
<li>Click Close without saving the export steps, and then close Access.</li>
</ol>
</div>


<div id="google" class="w3-container colour6">
<h3>Exporting from Gmail</h3>
<ol>
<li>Sign into your Gmail account.</li>
<li>Click the list marked Gmail &#9662; on the left side of the page, select Contacts.</li>
<li>Select More actions > Export.</li>
<li>click export from the old version (the new version doesn't support exports)</li>
<li>Near the top and in the middle click the button marked More &#9662;</li>
<li>Follow the instructions on your screen to export your address book.</li>
</ol>
</div>

<div id="yahoo" class="w3-container w3-khaki">
<h3>Exporting from Yahoo!</h3>
<ol>
<li>Sign into your Yahoo! account.</li>
<li>Go to your contacts.</li>
<li>Select More actions > Export.</li>
<li>For Yahoo! CSV, click Export Now.</li>
<li>Follow the instructions on your screen to export your address book.</li>
</ol>
</div>

<div id="mozilla" class="w3-container colour6">
<h3>Exporting contacts from Thunderbird or Netscape</h3> 
<ol>
<li>Select Window | Address Book from the menu.</li>
<li>Highlight the desired address book in the Address Books list.</li> 
<li>If you are not sure which to select, choose Personal Address Book.</li>
<li>Select Tools | Export... from the menu.</li>
<li>Make sure Comma Separated (*.csv) is set under Format:</li>
<li>Choose a location (your Desktop, for example) and file name.</li>
<li>Click Save.</li>
</ol>
</div>

<div id="apple" class="w3-container w3-khaki">
<h3>Exporting contacts from iPad or Apple pcs</h3>
<ol>
<li>Open the Applications menu.</li>
<li>Choose Contacts.</li>
<li>Pick the list you want to export, such as All Contacts.</li>
<li>From the Contacts menu, use the File > Export... Export vCard... menu item.</li>
<li>Name and save the exported list of contacts.</li>
<li>Navigate to <a href="http://labs.brotherli.ch/vcfconvert/" target="_blank">file converter site</a></li> 
<li>Select a file from your computer's local drive for the field "vCard-File"</li>
<li>Choose .csv  from the 'Format' dropdown list.</li>
<li>and 'comma' from the next dropdown list.</li>
<li> tick 'add header line'.</li>
<li> choose unicode utf-8 from the encoding dropdown list.</li>
<li> Click the "convert" button.</li>
</ol>
</div>

<div id="outlook.com" class="w3-container colour6">
<h3>Exporting from Microsoft Outlook.com</h3>
<ol>
<li>To export contact information from Microsoft Outlook.com:</li>
<li>Sign into your Outlook.com account.</li>
<li>Go to your contacts.</li>
<li>From People, select Manage > Export.</li>
<li>Follow the instructions on your screen to export your address book.</li>
</ol>
</div>

<div id="android" class="w3-container w3-khaki">
<h3>Exporting contacts from Android phones (to vCard format)</h3> 
<ol>
<li>will only export to vcard</li>
<li>Open your contacts application</li>
<li>Make sure All contacts are visible, unless you only want to back up certain groups.</li>
<li>Hit the menu button</li>
<li>Hit the Import/Export, export to SD card ("usb storage") card</li>
<li>plug your phone into your pc using its data cable, usb to micro usb.</li>
<li>use online or hostable converter to csv.</li>
</ol>
</div>

<div id="iphone" class="w3-container colour6">
<h3>Exporting contacts from iPhone</h3> 
<ol>
<li>If you have a Windows computer, bad luck, but you can use copytrans contacts. <a href="https://www.copytrans.net/copytranscontacts/" target="_blank">here</a></li>
<li>Run the program, it is free for a while, long enough to never need it again.</li>
<li>plug in your iPhone to your PC</li>
<li>hit on the Export button. </li>
<li>choose Excel or csv as the export format</li>
<li>If you chose Excel, save it in .csv format.</li>
</ol>
</div>

<div id="AOL" class="w3-container w3-khaki">
<h3>Exporting from AOL</h3>
<p>1. instructions O/S</p>
</div>

<div id="csv" class="w3-container colour6">
<h3>Exporting from your handwritten records.</h3>
<ol>
<li>To get the proforma click <a href="/templates/addressbook_Import.csv" download>here.</a></li> 
<li>Save it, noting the location (Downloads folder, or Desktop, for example).  </li>
<li>Open your file manager, locate the file, double click to open.</li>
<li>Fill the table with your contacts. </li>
<li>Put birthday in any of these formats: 1 Oct 1954, 1 October 1954, 1-10-1957 or 1/10/1957. </li>
<li>Save a copy (save as) and close. Go to <a href="#stepTwo">step 2</a>. </li>
</ol>
</div>

<?php include '../footer.php'; ?>
