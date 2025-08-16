<?php
/*
	SOURCE could be
		browser extension, 'email the link'
		   url, subject, not email
		emailInbox.php  or
		searchList.php   or
		searchProcess.php
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content">

	<div class="titleHeader">
		<i class="fa fa-envelope"></i> New email
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main class="inputForm">
		
		<legend>To email:</legend>
		<input id="to-email" type="email" class="bb-input"  list="datalist-container"  placeholder="start typing here" autocomplete="off" />
		<legend>To name:</legend>
		<input id="to-name" type="text" class="bb-input"   />

		<legend>From email:</legend>
		<select id="from-email" class="bb-select" ></select>
		<legend>From name:</legend>
		<input id="from-name" class="bb-input" />

		<legend>Add copies? <span onclick="toggleViz('copies');"><i class="fa fa-plus-circle moreSmallBtn"></i></span></legend>
		<div class="copies" style="display:none">

			<legend>cc:</legend>
			<input id="cc" type="email" class="bb-select"  list="datalist" onkeyup="getAddressData(this.value,'email');" />

			<legend>bcc:</legend>
			<input id="bcc" type="email" class="bb-select"  list="datalist" onkeyup="getAddressData(this.value,'email');" />

		</div>

		<legend>Subject:</legend>
		<input id="subject" type="text" class="bb-input" placeholder="your subject here..." value="" />

		<legend>Message:</legend>
		 <!-- end inputform div and restart after text area, else gives formatting problems-->
		<textarea id="area51"  style="width:100%;border: 2px solid black" rows="5"  ></textarea>

		<legend>Share with whom?</legend>
		<select id="groups-select" class="bb-select" ></select>

		<legend>Does it have a label?</legend>
		<select id="labels-select" class="bb-select" ></select>
			

		<legend>Add more detail? <span onclick="toggleViz('furtherOptions');"><i class="fa fa-plus-circle moreSmallBtn"></i></span></legend>
		<div class="furtherOptions" style="display:none">
			<legend>Tags?</legend>
			<input id="tags" type="text" class="bb-input" placeholder="freeform tags here..." value="" />
			
			<div>
				<legend><i class="fa fa-paperclip"></i> Add attachments from your device:</legend>
				<input type="file" id="email_attach[]" multiple>
			</div>
			<div>
				<legend><i class="fa fa-paperclip"></i> Add attachments from Brainbox:</legend>
				<input id="server-email-attach" type="text" list="document-datalist" class="bb-input"  placeholder="type to find the document on your brainBox" />
			</div>
		</div>

		<button id="send" class="inputBtn colour2 textcolour5" >+</button>

	</main>

	<div id="snackbar" ></div>


	<?php
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
	?>
</section>

<script src="/lib/js/nicEdit.js"></script>
<script src="common.js"></script>
<script src="add.js"></script>

