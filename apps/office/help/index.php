<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<div class="w3-container w3-large w3-margin w3-yellow">
<h3>Importing documents - Where do I start?</h3>
<p>Step 1: Organise your files for uploading.</p>
<p>Step 2: Import them.</p>
<p>Step 3: Relax, you're done.</p>
</div>

<div class="w3-container w3-large w3-margin w3-grey">
<h3>Step 1:</h3>
<p>Separate your documents (textual documents) from your photos, music, videos, and graphics files.  You can include a few graphic files if they are part of your filing system, but if you have a lot, put them in a separate place and upload from <a href="#">here</a></p>
<p>The import wizard will categorise your documents according to the name of the folder they are in.  You will be able to search your documents by folder name, by filename, and the text content.</p>
<p>Office documents (Microsoft or LibreOffice) cannot be searched internally.  These are stored in binary format and cannot be searched.  If you want to search the contents of these documents (and why wouldn't you?) save a .pdf copy of it when you have finished drafting, as pdfs can be searched. Hooray! [what about rtf?]</p>

<h3>Step 2:</h3> 
<p>Use the import manager <a href="/filesCreate.php" target="_blank">here</a> (opens in a new tab) to upload your documents.  A database will be updated with a record of each document, so that you can retrieve it easily.  The search box is at the top of each homeServer page.  Good luck and thanks for all the fish.</p>
</div>

<?php include '../footer.php'; ?>

</body>
</html>
