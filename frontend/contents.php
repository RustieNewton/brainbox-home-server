<?php
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="landing">

	<div class="titleHeader">
		What's on the Brainbox? 
	</div>

	<div class="inputForm">
		<!-- DOCUMENTS -->
		<h1>Documents</h1>
		<h2><i class="fa fa-file-text-o fa-fw"></i> Office document </h2>
			<p><a href="/filesSetup.php" class="one" > Import all documents from hard drive</a>
			<p><a href="/filesUpload-1.php" > Upload documents</a></p>
			<p><a href="/browser.php?url=/srv/usb/documents&type=Documents" > Browse documents</a></p>
			<p><a href="/filesAddnew.php" > Start a new office document or text file</a></p>
			<p><a href="/CMSAddnew.php" >Start a telephone note</a></p>
			<p><a href="/CMSAddnew.php" >Start a meeting note</a></p>
			<p><a href="/CMSAddnew.php" >Start a file note</a></p>

		<h2><i class="fa fa-book fa-fw"></i> Journal</h2>
			<p><a href="/journalAddnew.php"  > Start a journal entry</a></p>
			<p><a href="/journalList.php"  > List journal entries</a></p>

		<!-- MEDIA -->
		<h1>Media</h1>
		<h2><i class="fa fa-camera fa-fw" ></i> Photos and images</h2>
			<p><a href="/photosSetup.php" class="one" > Import photos from hard drive</a></p>
			<p><a href="/photosUpload-1.php" class="one" > Upload a photo or album </a></p>
			<p><a href="/working/mediaCaptureTakePhotoExample.php" class="one" > Take a photograph</a></p>
			<p><a href="/working/webcamTest.php" class="one" > Get a screenshot</a></p>
			<p><a href="/browser.php?url=/srv/usb/graphics&type=Photos" class="one" > Browse photos</a></p>

		<h2><i class="fa fa-music fa-fw"></i> Music and audio</h2>
			<p> <a href="/musicSetup.php" class="one" > Import music on the hard drive</a></p>
			<p><a href="/musicUpload-1.php" > Upload a music album or track </a></p>
			<p><a href="/browser.php?url=/srv/usb/audio&type=Music_&_audio" > Browse music</a></p>
			<p><a href="/audioAddnew.php" > Start a recording</a></p>
			<p><a href="/https://newton.house/media.php#radio" > Stream a radio station </a></p>

		<h2><i class="fa fa-video-camera fa-fw" ></i> Video</h2>
			<p> <a href="/videosSetup.php" class="one" > Import videos on the hard drive</a></p>
			<p><a href="/videosUpload-1.php" class="one" > Upload a video</a></p>
			<p><a href="/working/webcamTest.php" class="one" > Start a video recording</a></p>
			<p><a href="/working/webcamTest.php" class="one" > Video screen capture</a></p>
			<p><a href="/browser.php?url=/srv/usb/videos&type=Video" class="one" > Browse videos</a></p>

		<h2><i class="fa fa-book fa-fw"></i> Books</h2>
			<p> <a href="/booksSetup.php" class="one" > Import books from the hard drive</a></p>
			<p><a href="/booksUpload-1.php" > Upload a book</a></p>
			<p><a href="/browser.php?url=/srv/usb/books&type=Books_and_sheet_music" > Browse books</a></p>

		<!-- DATA -->
		<h1>Data</h1>
		<h2><i class="fa fa-bookmark-o fa-fw"></i> Bookmarks</h2>
			<p><a href="/bookmarkUpload-1.php" class="one" > Upload website bookmarks (favourites)</a></p>
			<p><a href="/bookmarkAddnew.php" class="one" > Add a new bookmark</a></p>

		<h2><i class="fa fa-key fa-fw fa-rotate-90"></i> Website passwords</h2>
			<p><a href="/passwordUpload-1.php" class="one" > Upload passwords</a></p>
			<p><a href="/templates/passwords_Import.csv" class="one" > Get a file to manually insert passwords</a></p>
			<p><a href="/passwordUpload-3.php" class="one" > Add passwords manually in a web page</a></p>
			<p><a href="/passwordFromClient.php" class="one" > Add passwords automatically</a></p>


		<h2><i class="fa fa-calendar fa-fw"></i> Events</h2>
			<p><a href="/calendarUpload-1.php" class="one"  >Import an event (calendar)</a></p>
			<p><a href="/calendarAddnew.php" class="one"  > Add a new calendar event</a></p>
			<p><a href="/calendarList.php" class="one"  > Show calendar events</a></p>
		https://newton.house/indexUI.php?index=calendarName

		<h2><i class="fa fa-list fa-fw" ></i> Lists</h2>
			<p><a href="/listsAddnew.php" class="one" > Add a new list item</a></p>
			<p><a href="/listsList.php" class="one" >Lists</a></p>  
		https://newton.house/indexUI.php?index=listNames

		<h2><i class="fa fa-address-card-o fa-fw"></i> People</h2>
			<p><a href="/addressbookAddnew.php" class="one" > Add a new person to address book</a></p>
			<p><a href="/addressbookUpload-1.php" class="one" > Import people (contacts) into address book</a></p>
		https://newton.house/indexUI.php?index=relationship

		<h2><i class="fa fa-umbrella fa-fw"></i> Inventory</h2>
			<p><a href="/inventoryAddnew.php" class="one" > Add a new inventory item</a></p>
			<p><a href="/inventoryUpload-1.php" class="one" > Upload a household inventory</a></p>
		https://newton.house/indexUI.php?index=inventoryTypes

		<h2><i class="fa fa-money fa-fw" ></i> Money transactions</h2>
			<p><a href="/cashflowUpload-1.php" class="one" > Import money transactions</a></p>
			<p><a href="/cashflowList.php" >Search money transactions</a></p>
			<p><a href="/cashflowSummary.php" >Display cashflow summary</a> </p>
			<p><a href="/cashflowForecast.php" >View cashflow forecast</a> </p>
			<p><a href="/cashflowMemo.php" >Make a cash payment note</a> </p>
			<p><a href="/cashflowUploadSubsUI.php" >Change substitution rules for importing</a> </p>
			<p><a href="/cashflowForecastUI.php" >Change cashflow forecast items</a> </p>
			<p><a href="/indexUI.php?index=cashflowTransTypes" >Change money transaction names</a> </p>
			<p><a href="/indexUI.php?index=cashflowAccName" >Change money account names</a> </p>

		<h2>[icon] Garden plants</h2>
			<p><a href="/plantAddnew.php" class="one" > Garden plant</a></p>
			<p><a  href="/plantManage.php" class="one" > Manage garden plant database</a></p>
			<p><a  href="/plantList.php" class="one" > List all garden plants</a></p>

		<h2><i class="fa fa-shopping-cart fa-fw" ></i> Groceries</h2>
			<p><a href="/groceriesUpload-1.php" class="one" > Import groceries purchased</a></p>

		<h2><i class="fa fa-volume-control-phone fa-fw" ></i> Telephone call records</h2>
			<p><a href="/telephoneCallsUpload-1.php" class="one" > Import telephone calls made</a></p>

		<h2><i class="fa fa-plug fa-fw" ></i> Electricity</h2>
			<p><a href="/electricityMeterUpload-1.php" class="one" > Import electricity used</a></p>

		<h2><i class="fa fa-plug fa-fw" ></i> Heating oil</h2>
			<p><a href="/electricityMeterUpload-1.php" class="one" > Import heating oil used</a></p>

		<!-- COMMUNICATION -->
		<h1>Communication</h1>
		<h2><i class="fa fa-file-text-o fa-fw"></i> Letter</h2>
			<p><a href="/CMSAddnew.php"  class="one"  > Start a letter</a></p>

		<h2><i class="fa fa-envelope fa-fw"></i> Email</h2>
			<p><a href="/emailAddnew.php" class="one" > Start an email</a></p>
			 <p><a href="/userEmailAliases.php" class="one" > Add an email account<a/>
			 <p><a href="/userDefaults.php" class="one" > Change default email account<a/>
		https://newton.house/indexUI.php?index=virtual_users

		https://newton.house/indexUI.php?index=virtual_aliases
		https://newton.house/userEmailAliases.php

		<h2><i class="fa fa-volume-control-phone fa-fw" ></i> Telephone calls</h2>
			<p><a href="https://phone.yay.com/" class="one"  > Telephone call</a></p>

		<h2><i class="fa fa-download fa-fw" ></i> Send a document link</h2>
			<p><a href="/downloadRequest-1.php" class="one" > Send download link</a></p>

		<h2><i class="fa fa-twitter fa-fw" ></i> Social media</h2>
			<p><a href="/tweet.html"  class="one"   > <i class="fa fa-twitter fa-fw" ></i>Twitter post</a></p>
			<p><a href="/tweet.html"  class="one"   ><i class="fa fa-facebook-official fa-fw" ></i> Facebook post</a></p>

		<h2><i class="fa fa-mobile-phone fa-fw" ></i> Text message</h2>
			<p><a href=# onclick="alert('This page is not ready!')" class="one" > SMS text</a></p>

		<h1>Users</h1>

			 <p><a href="/userAddNew.php" 	class="one" ><i class="fa fa-user-plus fa-fw"></i> Add new user</a>
			 <p><a href="/#" 	class="one" onclick="alert('not written yet!')"><i class="fa fa-user-minus fa-fw"></i> Delete user</a>
			 <p><a href="/userResetPassword.php"  class="one" ><i class="fa fa-user-o fa-fw"></i> Reset user password</a>
			 <p><a href="/userEditPassword.php" class="one" ><i class="fa fa-key fa-fw fa-rotate-90"></i> Change user password</a>
			 <p><a href="/userDefaults.php" class="one" ><i class="fa fa-user-o fa-fw"></i> Change user defaults<a/>
		https://newton.house/indexUI.php?index=userDefaults [no functioning]
			 <p><a href="/working/userGroupsUI.php"  class="one" ><i class="fa fa-users fa-fw"></i> Change groups</a>

		<h1>Brainbox</h1>
			<p><i class="fa fa-tag fa-fw fa-rotate-90"></i>	<a href="/indexUI.php?index=virtual_domains" class="one" > Edit domains<a/>
			<p><i class="fa fa-globe fa-fw"></i> 		<a href="/Network.php" class="one" > IT & network links<a/>
			<p><i class="fa fa-tag fa-fw fa-rotate-90"></i>	<a href="/indexUI.php?index=tag1" class="one" > Edit tag 1<a/>
			<p><i class="fa fa-tag fa-fw fa-rotate-90"></i>	<a href="/indexUI.php?index=tag1-tag2Combo" class="one" > Edit tag2<a/>

			<p><i class="fa fa-power-off fa-fw"></i> 	<a href="/restart.php" class="one" > Restart or shut down server</a>
			<p><i class="fa fa-cogs fa-fw"></i>		<a href="/zsystemLog.txt" class="one" target="_blank"> System log</a>
			<p><i class="fa fa-cogs fa-fw"></i>		<a href="/displayConf.php" class="one" target="_blank"> Edit config file</a>
			<p><i class="fa fa-cogs fa-fw"></i>		<a href="/PHP-ini.php" 	class="one" target="_blank"> PHP.ini file</a>	
			<p><i class="fa fa-question fa-fw"></i>		<a href="/help/helpPage.php" class="one" target="_blank"> Help pages</a>	

		<h1>Utilities</h1>
			<p><i class="fa fa-bookmark fa-fw"></i> 	<a href="/working/bookmarkletsLinkEg.php" class="one" > Add bookmarklets<a/>
			<p><i class="fa fa-hourglass-end fa-fw"></i> 	<a href="/timer.php" class="one" target="_blank"> Timer</a></p>
			<p><i class="fa fa-clock-o fa-fw"></i>       	<a href="/stopwatch.php" class="one" target="_blank"> Stopwatch</a></p>
			<p><i class="fa fa-hdd-o fa-fw"></i><a href="/backupRoutine.php" class="one"> Backup routine</a>

	</div>
</section>

<?php 
//include './footer.php'; 
?>

