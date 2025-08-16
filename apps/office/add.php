<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
include $webUIRoot . $libDir . "homeserverFunctions.php";

/*
	get user input: type ie 
		document, 
		spreadsheet, 
		presentation
		text
		drawing

*/

(isset( $_GET['type'] )) ?
	$type = $_GET['type']:
	$type = '';

$documentTypes = ["Text","OfficeDoc","Spreadsheet","Presentation","Drawing"]; //TODO this may go central
//$typesOptionList = getOptionList( $documentTypes, $type, false );

//print the form
?>
<section class="main-content" >

	<div class="titleHeader">
		Add a new office document
	</div>
	<div class="subTitleHeader" > 
		<a href="/documentsLanding.php" >Back to documents</a>
	</div>

	<div id="main" class="inputForm">

		<legend>File type:</legend> 
		<select id="ext-select" class="bb-select" >
			<option value='Choose' selected >Choose</option>
			<option value="odt" >Open office document</option>
			<option value="docx" >Microsoft office document</option>
			<option value="doc" >Word 97-2003 document</option>
			<option value="txt" >Text document</option>

			<option value="html" >Web page document</option>

			<option value="ods" >Open office spreadsheet</option>
			<option value="xlsx" >Microsoft spreadsheet</option>

			<option value="odp" >Open office presentation</option>
			<option value="pptx" >Microsoft office presentation</option>

			<option value="odg" >Open office drawing</option>

		</select>

		<legend>Subject:</legend> 
		<input id="subject" class="bb-input" type="text"  placeholder="short description of file" required/>

		<legend>Share with whom?</legend>
		<select id="group-select" class="bb-select" ></select>

		<legend>What can they do?</legend>
		<select id="permissions-select" class="bb-select" >
			<option value="r-" selected	>Just read</option>
			<option value="rw" >Read and change</option>
		</select>

		<legend>Hash tags?</legend> 
		<input id="tags" class="bb-input" type="text"  placeholder="you can leave this blank" />

		<button id="new-document" class="inputBtn colour2 textcolour5" >+</button> 

	</div>
	<div id="snackbar" ></div>

</div>

<script src="documents.js" ></script>

<?php 
include $webUIRoot . "footer.php";
?>
