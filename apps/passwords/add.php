<?php
/*
	* NEED TO LOOK AT THIS AGAIN WITH EXTENSION IN MIND AND LAN VS WAN ACCESS
       THE SCRIPT WILL ONLY BE CALLED WHEN USER IS SIGNED IN AND VIA EXTERNAL DOMAIN 

	* input from bkmklet var are 
		1. url
		2. source (bookmarklet, bb )
		3. subject (page title)
	* OS can javascript read the file type in the url input, and autoselect the relevant inputs?
	* OS the groups default is selected for data, but not relevant for say media, or books, needs to reflect the selected url file
	MariaDB [files]> desc bookmarks;
	+-------------+----------------------+------+-----+-------------------+-----------------------------+
	| Field       | Type                 | Null | Key | Default           | Extra                       |
	+-------------+----------------------+------+-----+-------------------+-----------------------------+
	| id          | int(11)              | NO   | PRI | NULL              | auto_increment              |
	| timeCreated | datetime             | YES  |     | CURRENT_TIMESTAMP |                             |
	| timeUpdated | datetime             | YES  |     | CURRENT_TIMESTAMP | on update CURRENT_TIMESTAMP |
	| serveruserID  | varchar(50)          | NO   | MUL | NULL              |                             |
	| groupID       | varchar(100)         | NO   | MUL | NULL              |                             |
	| url         | varchar(500)         | NO   |     | NULL              |                             |
	| userName    | varchar(50)          | NO   |     | NULL              |                             |
	| cryptoPass1 | varchar(512)         | NO   |     | NULL              |                             |
	  hint1
	| cryptoPass2 | varchar(512)         | NO   |     | NULL              |                             |
	  hint2
	| cryptoPass3 | varchar(512)         | NO   |     | NULL              |                             |
	  hint3
	| cryptoPass4 | varchar(512)         | NO   |     | NULL              |                             |
	  hint4
	| cryptoPass5 | varchar(512)         | NO   |     | NULL              |                             |
	  hint5
	| accountID   | varchar(19)          | NO   |     | NULL              |                             |

	| isDeleted   | enum('true','false') | NO   |     | false             |                             |
	| timeDeleted | datetime             | NO   |     | NULL              |                             |
	+-------------+----------------------+------+-----+-------------------+-----------------------------+
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . "htmlHeader.php";
include $webUIRoot . "navBar.php";

?>
<section class="main-content" >

	<section class="titleHeader">
		<i class="fa fa-thumb-tack"></i> Add a password
	</section>

	<section class="subTitleHeader" > 
		<a href="index.php">Go back</a>
	</section>

	<main id="main" class="bb-container">

		<div>
			<legend>Web address</legend>
			<input type="url" id="password-url" class="bb-input" placeholder="include https://" />
		</div>
		<div>
			<legend>User name?</legend>
			<input type="text" id="username-input" class="bb-input" placeholder="may be an email, leave blank if you don't yet know" />
		</div>
		<div>
		 <!-- this is not being used at present, may be useful for searching when the url does not match the web service/company name -->
		   <legend>Name of the site?</legend>
		   <input type="text" id="site-name" class="bb-input" />
		</div>
		<div>
		 <!-- this is not being used at present, may be useful for searching when the url does not match the web service/company name -->
		   <legend>Searchable name?</legend>
		   <input type="text" id="searchable-name" class="bb-input" placeholder="sitename with spaces..." />
		</div>
		<div>
		   <legend>Password?</legend>
		   <input type="text" id="password1-input" placeholder="add your own, or click to generate one" class="bb-input" />
			
				<button class="bb-btn colour2 textcolour5 generate"  >Make one up</button>
				<button class="bb-btn colour3 textcolour5 copy"  >Copy</button>
			
		 <p>Strong passwords: Current UK government advice is that passwords should be based on three random words; be different for each service you use; and never be: any family member's name, a pet's name, place of birth, favourite holiday or anything relating to a favourite sports team. </p>

		   <legend>Leave a hint?</legend>
		   <input type="text" id="hint1-input" placeholder="just to jog your memory" class="bb-input" />
		</div>

		<!-- add optional tags to all -->
		<div>
			<legend>Add more security details? <span onclick="toggleViz('hiddenDiv');"><i class="fa fa-plus-circle moreSmallBtn"></i></a></span></legend>
		</div>

		<div class="hiddenDiv hidden" >
			<div>
			   <legend>Password 2?</legend>
			   <input type="text" id="password2-input" placeholder="add your own" class="bb-input" />
			   <p>this might be a security question or a PIN (personal identification number)
			   <legend>Leave a hint?</legend>
			   <input type="text" id="hint2-input" placeholder="just to jog your memory" class="bb-input" />
			</div>

		</div>
		<!-- btn styled with css to be fixed top right  -->
		<div>	
		   <button id="add-password" class="inputBtn colour2 textcolour5" >+</button>
		</div>
		<!-- snackbar container 
		<div id="snackbar"></div>-->
	</main>

</section>

<script src="common.js"></script>
<script src="add.js"></script>

<?php 
 include $webUIRoot .  "footer.php";
?>