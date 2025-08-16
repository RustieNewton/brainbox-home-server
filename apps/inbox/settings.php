<?php
/*
    settings for email
*/
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
?>

<section class="main-content">

	<div class="titleHeader">
		<i class="fa fa-cogs"></i> Email settings
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main class="main bb-container">
		<!-- default sharing -->
		<section class="bb-container" style="border: 4px solid var(--colour4); margin-bottom:10px">
			<legend class="bb-legend" >Automatically share emails with</legend>
			<select id="share-select" class="bb-select" ></select>
			<button id="change-sharing-btn" class="bb-btn colour4 textcolour5" >Change</button>
		</section>
		<!-- virus scanning -->
		<section class="bb-container"   style="border: 4px solid var(--colour4); margin-bottom:10px">
			<legend class="bb-legend" >Virus protection</legend>
			<p>some words about virus protection for email attachments here</p>
			<p>toggle slider here copy from backups </p>
		</section>

		<!-- Send out of office reply -->
        <section class="bb-container"  style="border: 4px solid var(--colour4); margin-bottom:10px">
			<legend class="bb-legend" >Send out of office reply?</legend>
			<p>some words about out of office here</p>
			<div class="slider-container">
				<span >Off</span>
				<div class="outer">
					<div class="sliderX" id="out-of-office"></div>
				</div>
				<span>On</span>
			</div>
			<input type="date" id="ooo_expiry_date" style="width:" /> <input type="time" id="ooo_expiry_time" /> 

			<textarea id="area52" ></textarea>
			<button id="change-out-of-office-message-btn" class="bb-btn colour4 textclour5" >Change</button>
		</section>
		
		<!-- custom footers -->
        <section class="bb-container" style="border: 4px solid var(--colour4); margin-bottom:10px">
			<legend class="bb-legend" >Add a custom footer to your emails?</legend>
			<p>some words about custom footers, ie name, rank, pronouns, company, links, contact details, public key address</p>
			<div class="slider-container">
				<span >Off</span>
				<div class="outer">
					<div class="sliderX" id="custom-footer"></div>
				</div>
				<span>On</span>
			</div>
			<textarea id="area51" ></textarea>
			<button id="change-footer-btn" class="bb-btn colour4 textclour5 hidden" >Change</button>
			<button id="create-footer-btn" class="bb-btn colour4 textclour5 hidden" >Create</button>
		</section>

       	<!-- blocked emails FIXME the elem height is not flexing to fit the rows -->
        <section class="bb-container"  style="height: 500px; border: 4px solid var(--colour4); margin-bottom:10px">
			<legend class="bb-legend" >Unblock an email sender?</legend>
			<p>These are the emails you are currently blocking</p>
			<p>To block an email sender open an email from them, and click "block this sender"</p>
			<div id="items-container" ></div>
		</section>

		<!-- notify me on email sender or subject -->
        <section class="bb-container"  style="border: 4px solid var(--colour4); margin-bottom:10px">
			<legend class="bb-legend" >Notify me about an email?</legend>
			<p>You can tell brainbox to tell you when an email arrives about something, or from someone</p>
			<p>we need to set the RULES, and store them in a table with serveruserID and handle in postfix handler</p>
			<p>we will use PUSH notifications </p>
		</section>

        <p>special handling - parse groceries, parse invoices, parse other content </p>
        
	</main>

</section>

<?php
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

<script src="common.js"></script>
<script src="settings.js"></script>

<script src="/lib/js/nicEdit.js"></script>
<script >
bkLib.onDomLoaded(
  	function() {
		//custom footer
		new nicEditor().panelInstance('area51');
		document.querySelector('#area51').textContent = '';
		//out of office reply
		new nicEditor().panelInstance('area52');
		document.querySelector('#area52').textContent = '';
	}
);
</script>
