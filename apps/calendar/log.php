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
		<i class="fa fa-cogs"></i> Calendar log
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main class="main bb-container">
		<button id="fetch-log-btn" >View log</button>

		<pre id="log-container" ></pre>
        
	</main>

</section>

<?php
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

<script src="common.js"></script>
<script>
document.querySelector('#fetch-log-btn').addEventListener('click', async function(){
	if(debugging) console.info("trying to fetch log content");
	var serverData = new Object();
	serverData.command = "get-log-content";
	var json = await sendFormData( epUrl, serverData );
	if( json.errors == 'none' ) {
		//the content is in json.data, so write it to log-container
		let decoded = decodeURIComponent(json.data);
		//rm + for space which seems to get left behind
		decodedClean = decoded.replace(/\+/g," ");
		document.querySelector('#log-container').textContent = decodedClean;
	} 
	else {
		console.error(json.errors);
		showSnackBar("Error fetching data", 3);
	}
});
function initApp() {
	if( debugging ) console.info("running init app, not doing anything much here");
}
</script>
