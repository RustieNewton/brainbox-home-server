<?php
/*
	TODO close the page after 1 min of no activity, redirect to index
	ie prevent this
		To display this page, Firefox must send information that will repeat any action (such as a search or order confirmation) that was performed earlier.
	* was used as a working page to test the idea of a stand-alone app 
	migrated to a regular page Aug 2019
	to hold credit card details encrypted in a table
	* I USED THIS AS AN EXAMPLE OF HOW A DEV COULD ADD A NEW APP TO BRAINBOX
	* db pwd
	* tb cardSecurity
		MariaDB [pwd]> desc cardSecurity;
		+-------------+--------------+------+-----+---------+----------------+
		| Field       | Type         | Null | Key | Default | Extra          |
		+-------------+--------------+------+-----+---------+----------------+
		| id          | int(11)      | NO   | PRI | NULL    | auto_increment |
		| serverUser  | varchar(50)  | NO   |     | NULL    |               
		   nameOnCard    varchar(100)
		| cardType    | varchar(25)  | NO   |     | NULL    |                |
		| cardNumber  | varchar(256) | NO   |     | NULL    |                |
		| expiryMonth | varchar(2)   | NO   |     | NULL    |                |
		| expiryYear  | varchar(4)   | NO   |     | NULL    |                |
	encrypt	| cvc    | varchar(256) | NO   |     | NULL    |                |
	encrypt	| pin     | varchar(256) | NO   |     | NULL    |                |
		+-------------+--------------+------+-----+---------+----------------+
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER['DOCUMENT_ROOT'] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

//use Defuse\Crypto\Key;
//use Defuse\Crypto\Crypto;
//use Defuse\Crypto\KeyProtectedByPassword;

#get users private key for insert, update and select to print results
//$clearKey = Key::loadFromAsciiSafeString($_SESSION['serverUserKey']);

/*
			//decrypt with defuse
			$cardNumber = Crypto::decrypt($row['cardNumber'], $clearKey);
			$cardNumber1= substr($cardNumber, 0,4);
			$cardNumber2= substr($cardNumber, 4,4);
			$cardNumber3= substr($cardNumber, 8,4);
			$cardNumber4= substr($cardNumber, 12,4);
			$cvc = Crypto::decrypt($row['cvc'], $clearKey);
			$pin = Crypto::decrypt($row['pin'], $clearKey);

*/

?>

<section class="main-content" >

	<!-- print the UI -->
	<div class="titleHeader">
		Debit cards
	</div>
	<div class="subTitleHeader">
		<span onclick="window.history.back()" >Back</span> | <span onclick="window.close()" >Close</span>
	</div>

	<button id="open-add-modal" class="inputBtn" >+</button>

	<!-- cards in rows  -->
	<div id="main" class="cards-list"></div>

	<!-- modals -->
	<div id="edit-modal" ></div>
	<div id="add-modal"  ></div>

	<!-- snackbar -->
	<div id="snackbar" ></div>

</section>

<script src="common.js" ></script>
<script src="cards.js" ></script>