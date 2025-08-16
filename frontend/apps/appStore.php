<?php 
/*
	* UI page for server app repository, navigation and some help
	* it should feature a AJAX search request or navigation of apps
		the user does not leave the page
		when the desired app is found the user
			inputs brainbox administrator password
		sends the request to the server
			password
			url to the app
			may be gpg key checking, see debian .deb packages  https://unix.stackexchange.com/questions/377736/how-does-apt-get-really-work
		the server will fetch the package and 
	* unpack it with a php control script
		unzip
		mv files to required places
		insert to apps 
		create a table 
		add some data
		add an icon
	consider how webapps manifest and java app manifests and browser addon manifests work

	* this will have to be controlled VERY TIGHTLY
	* the packages will be hosted on datakey.io
	* the apps are in categories, the list is in /datakey.io/app_categories.json
		this UI will fetch the categories

*/

include $_SERVER["DOCUMENT_ROOT"] . '/header.php';
include $_SERVER["DOCUMENT_ROOT"] . '/htmlHeader.php';
include $_SERVER["DOCUMENT_ROOT"] . '/navBar.php';

?>
<section class="main-content" >

	<div class="titleHeader">
	   <i class="fa fa-android"></i> Brainbox server apps
	</div>

	<div class="subTitleHeader" >
		<a href="index.php" >Return to apps</a>
	</div>

	<section class="colour6 w3-padding" >

		<p><b>Browse app store</b></p>
		<select id="appsCategorySelector" class="bb-select" ></select>

		<main class="w3-table w3-border w3-striped"></main>

	</section>

</section>

<script src="appStore.js"></script>

<?php 
include $_SERVER["DOCUMENT_ROOT"] . '/footer.php';
?>
