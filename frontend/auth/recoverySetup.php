<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<section class="titleHeader ">
		<i class="fa fa-key"></i> Create a password recovery phrase
	</section>

	<section class="subTitleHeader">
		<a href="/users/index.php" >Go back</a>
	</section>

	<main id="main" class="inputForm" >

		<!-- signed out warning -->
		<div id="warning-container"></div>

		<section id="input-container" class="hidden" >

			<legend>Brainbox username</legend>
			<p>I know you are signed in, it is just to help prove who you are</p>
			<input id="username" class="bb-input" type="text" autocomplete="off" />

			<legend>Brainbox password</legend>
			<p>this is the thing we are going to encrypt with your secret answer<p>
			<input id="bbx-password" class="bb-input" type="password" />

			<legend>Recovery question</legend>
			<h4>some examples...</h4>
			<p>something very private, not public knowledge, not public record - PLEASE people</p>
			<p>What is the first name of the person who you lost your virginity to?</p>
			<p>first name of the first person you kissed?</p>
			<p>surname of a teacher you had a crush on?</p>
			<p>surname of your best friend in primary school?</p>
			<input id="recovery-question"  class="bb-input" autocomplete="off" />

			<legend>REALLY secret answer</legend>
			<p>the answer that ONLY you know</p>
			<input id="recovery-answer"  class="bb-input" autocomplete="off" />

			<button id="submit-btn" class="bb-btn block colour2 textcolour5" >Save</button>
		</section>

		<!-- sign in modal -->
		<div id="signin-container"></div>

		<!-- snackbar -->
    <div id="snackbar"></div>

	</main>


</section>

<script src="setup.js"></script>

<?php
include $_SERVER['DOCUMENT_ROOT'] ."/footer.php";
?>
