<?php
/*
    documentsApp.php
    search documents, edit metadata, show and delete them
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "/htmlHeader.php";
include $webUIRoot . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		<i class="fa fa-file-o"></i> Documents
	</div>

	<div class="subTitleHeader">
		<a href="/documentsLanding.php" >Go back</a>
	</div>

	<!-- add item -->
	<button id="add" type="button" class="inputBtn colour2 textcolour5" title="add" >&#43;</button>

	<!-- search -->
	<input id="search-input" placeholder="type to search all documents" />

	<!-- select list here -->
	<select id="folders-select"  ></select>

	<!-- list documents here -->
	<div id="items-container"></div>

	<p>Tip: it is easy to add to a document you found on the internet while browsing - use the browser addon (brain button)</p>

	<!-- snackbar container -->
	<div id="snackbar"></div>

	<!-- modal container -->
	<div id="modal-container"></div>

</section>

<script>
//capture any doc id passed by user
<?php  $documentID = ( isset($_REQUEST['documentID']) ) ? $_REQUEST['documentID'] : "" ; ?> 
var documentID = <?= "'$documentID'" ?>;
</script>

<script src="documents.js" ></script>

