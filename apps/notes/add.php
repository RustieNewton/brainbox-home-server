<?php
/*
	a UI page as a form for journal entry, to populate files.journal table in db
	can take data from browser extension 
		$_POST['browserExtensionData'] 	which will be selected text from the browser
		$_POST[url]
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "htmlHeader.php";
include $webUIRoot . "navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-pencil"></i> New note
	</div>
	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<div id="main">
		<!-- signed out warning -->
		<div id="warning-container"></div>

		<div class="inputForm" >
			<legend>Subject?</legend>
			<input id="title" type="text" class="bb-input" placeholder="for example blockchain research" />
		</div>

		<!-- textarea rte is outside of inputForm div because it messes with the styling -->
		<div id="area49" rows="5" style="margin-left: 5px;width: 100%; min-height: 100px; border: 1px solid #000;" ></div>

		<div class="inputForm">
			<legend>Add more detail? <span class="moreSmallBtn" onclick="toggleViz('form-detail');"><i class="fa fa-plus-circle"></i></a></span></legend>

			<div class="form-detail" style="display:none">
				<legend>A website link?</legend> 
				<input type="url" id="url" value="<?= $url ?>" placeholder="website address" />

				<legend>Tags?</legend> 
				<input id="tags" class="bb-input" type="text" placeholder="optional, ie family,holiday,Devon" />

				<legend>Share with?</legend>
				<select id="groups-select" class="bb-select">
					<?= $groups ?>
				</select>

				<legend>Permissions?</legend>
				<select id="permissions-select" class="bb-select">
					<option value="r-" selected >Just read</option>
					<option value="rw" >Read and change</option>			
				</select>
			</div>
			<button id="add-note" class="inputBtn colour2 textcolour5">+</button>
		</div>

		<!-- snackbar container -->
		<div id="snackbar"></div>

		<!-- sign in modal -->
		<div id="signin-container"></div>

	</div>

</section>

<!--
<script  src="http://js.nicedit.com/nicEdit-latest.js"></script>
-->  
<script src="/lib/js/nicEdit.js" ></script>
<script src="common.js" ></script>
<script src="add.js" ></script>

<?php
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>