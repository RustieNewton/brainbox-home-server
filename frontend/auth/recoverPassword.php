<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<section class="titleHeader ">
		<i class="fa fa-list"></i> Recover your password
	</section>

	<section class="subTitleHeader">
		<a href="/users/index.php" >Go back</a>
	</section>

	<main id="main" class="inputForm" >

		<p>you won't be signed in</p>

		<section id="question-section" >
			<h2>Step 1 - get your password recovery question</h2>
			<p>enter your Brainbox username and click the button to get your question</p>
			<legend>Brainbox username</legend>
			<input class="bb-input" id="server-user" autocomplete="off" placeholder="your username" />
			<button id="get-question-btn" class="bb-btn block colour2 textcolour5" >Get my question</button>
		</section>

		<section id="answer-section" class="hidden" >
			<h2>Step 2 - give your secret answer</h2>
			<h3 id="question-element" ></h3>
			<input id="recovery-answer" class="bb-input" autocomplete="off" placeholder="your answer here" />
			<button id="recover-password-btn" class="bb-btn block colour2 textcolour5" >Recover password</button>
		</section>

		<!-- snackbar -->
      <div id="snackbar"></div>

	</main>

</section>

<script src="recover.js"></script>

<?php
include $_SERVER['DOCUMENT_ROOT'] ."/footer.php";
?>
