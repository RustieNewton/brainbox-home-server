<?php
/*
	* UI to print out a users 
	  principal email username for each domain they control
	  any aliases for their username

*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";
include $_SERVER['DOCUMENT_ROOT'] . "/lib/php/dbFunctions.php";
//include $_SERVER['DOCUMENT_ROOT'] . "/lib/php/homeserverFunctions.php";
//debugging
$debug = false;

$db = "mailserver";
$users_tb = "virtual_users";
$alias_tb = "virtual_aliases";
$message = "";

//conn to db
if (!$connection = connectToDb() ):
	printf("Could not connect to database." . mysqli_connect_error());
   	exit;
endif;

if(!empty($_POST['doWhat'])) {

	//sanitize the input for insertion to SQL db
	//$_POST = validateForDb($_POST);
	$edit = "";
	$cols = "";
	$values = "";


	##########################
	# INSERT new alias
	##########################
	if($_POST['doWhat'] == 'insert-alias'):
		//we insert row id, user email id, source (alias), destination(user email) display name
		$sql = "INSERT INTO `$db`.`$alias_tb` (`id`,`user_id`,`source`,`destination`,`displayName`) 
			VALUES (NULL, {$_POST['user_id']},'{$_POST['source']}','{$_POST['destination']}','{$_POST['displayName']}')";
		$result = mysqli_query($connection,$sql);
		if(!$result)
			$message = "<p>Database was not updated for {$_POST['toWhat']}<br>Query was $sql<br>". mysqli_error($connection) . "</p>";
		if(mysqli_affected_rows($connection) == 0)  $message = "<p>{$_POST['toWhat']} NOT updated!$sql</p>";
		if(mysqli_affected_rows($connection) == 1)
			$message = "<p>New alias email added!</p>";
	endif;

	##########################
	# UPDATE user
	##########################
	if($_POST['doWhat'] == 'update-user'):

		foreach($_POST as $key => $value)  {
			if($key == "doWhat" || $key == "user_id") continue;
			$edit .= "`$key`='$value',";
		}
		$edit = substr($edit, 0, -1);
		$sql = "UPDATE `$db`.`$users_tb` SET $edit WHERE `user_id`={$_POST['user_id']} ";
		$result = mysqli_query($connection, $sql);
		if(!$result) 
			$message = "<p>Error updating database. <br>query was $sql <br>". mysqli_error($connection) . "</p>";
		if(mysqli_affected_rows($connection) == 0)  
			$message = "<p>Your principal email NOT updated!$sql</p>";
		if(mysqli_affected_rows($connection) == 1)  
			$message = "<p>Your principal email was updated.</p>";

	endif;

	##########################
	# UPDATE alias
	##########################
	if($_POST['doWhat'] == 'update-alias'):

		foreach($_POST as $key => $value)  {

			if($key == "doWhat" || $key == "id") continue;
			$edit .= "`$key`='$value',";
		}
		$edit = substr($edit, 0, -1);
		$sql = "UPDATE `$db`.`$alias_tb` SET $edit WHERE `id`={$_POST['id']} ";
		$result = mysqli_query($connection, $sql);
		if(!$result) 
			$message = "<p>Error updating database. <br>query was $sql <br>". mysqli_error($connection) . "</p>";
		if(mysqli_affected_rows($connection) == 0)
			$message = "<p>{$_POST['toWhat']} NOT updated!</p><p>$sql</p>";
		if(mysqli_affected_rows($connection) == 1)  
			$message = "<p>{$_POST['toWhat']} was updated.</p>";

	endif;


	##########################
	# DELETE alias, NB no option to delete main user email here
	##########################
	if($_POST['doWhat'] == 'delete-alias'):
		$sql =  "DELETE FROM `$db`.`$alias_tb` WHERE `id`={$_POST['id']}";
		$result = mysqli_multi_query($connection, $sql);
		if(!$result) 
			$message = "<p>{$_POST['toWhat']} not deleted. <br>query was $sql <br>". mysqli_error($connection) . "</p>";
		if(mysqli_affected_rows($connection) == 0)  
			$message = "<p>{$_POST['toWhat']} NOT deleted!$sql</p>";
		if($result)  
			$message = "<p>{$_POST['toWhat']} deleted!</p>";
	endif;

	//do it again button
	echo "
	<div class=\"w3-container w3-center w3-large w3-padding-64\">
		$message
		<p><a href=\"{$_SERVER['PHP_SELF']}\" class=\"w3-btn w3-round-large colour2 textcolour5\">Repeat</a></p>
		<p><a href=\"/index.php\" class=\"w3-btn w3-round-large colour2 textcolour5\">Finish</a></p>
	</div>";

	exit;

} //end if form posted

//container for html rows
$user_email_div = "";
$alias_email_div = "";
$new = "";
$forms = "";
$i = 1;

##########################################
# get user email  
##########################################
/*
	THERE IS ONLY 1 PER BRAINBOX USER
	this needs to be controlled, and related to domain name ownership
*/
$sql = "SELECT * FROM `$db`.`$users_tb` WHERE `serveruserID`='{$_SESSION['serveruserID']}' "; 
$query = mysqli_query($connection,$sql);
if( !$query )
	die("<h4>Could not get user email data: </h4>$sql<br/>" . mysqli_error($connection));
$user_email = mysqli_fetch_assoc( $query );
//write some HTML table  we want to see email + display name so we can 
$user_email_div .= "
	<div class=\"dbTr\">
	    <div class=\"dbTd\"><input type=text name=email value='{$user_email['email']}' form=user-form$i /></div>
	    <div class=\"dbTd\"><input type=text name=displayName value='{$user_email['displayName']}' form=user-form$i  /></div>
	    <div class=\"dbTd\"><button class='w3-btn w3-round-large colour2 textcolour5' form=user-form$i >Edit</button></div>
	    <div class=\"dbTd\">No delete</div>
	</div>\n";
//add form html
$forms .="
	<form method=\"POST\" action=\"{$_SERVER['PHP_SELF']}\" id=\"user-form$i\" >
	<input type=\"hidden\" name=\"doWhat\" value=\"update-user\" />
	<input type=\"hidden\" name=\"user_id\" value=\"{$user_email['user_id']}\" />
	</form>\n";

mysqli_free_result( $query );

##########################################
# get alias emails
##########################################
$sql = "
SELECT `id`, `source`,`displayName` 
FROM `$db`.`$alias_tb` 
WHERE `destination`='{$user_email['email']}' "; 
$query = mysqli_query( $connection,$sql );
if( !$query )
	die("<h4>Could not get aliases data: </h4>$sql<br/>" . mysqli_error($connection));

while( $aliases = mysqli_fetch_assoc( $query ) ):

	//adv cntr
	$i++;
	//loop aliases
	$alias_email_div .= "
		<div class=\"dbTr\">
			<div class=\"dbTd\"><input type=text name=source value='{$aliases['source']}' form=edit-form$i /></div>
			<div class=\"dbTd\"><input type=text name=displayName value='{$aliases['displayName']}'  form=edit-form$i /></div>
			<div class=\"dbTd\"><button class='w3-btn w3-round-large colour2 textcolour5'  form=edit-form$i >Edit</button></div>
			<div class=\"dbTd\"><button class='w3-btn w3-round-large colour7 textcolour5' form=delete-form$i >Delete</button></div>
		</div>\n";
	//add form html
	$forms .="
		<form method=\"POST\" action=\"{$_SERVER['PHP_SELF']}\" id=\"edit-form$i\" >
		<input type=\"hidden\" name=\"doWhat\" value=\"update-alias\" />
		<input type=\"hidden\" name=\"id\" value=\"{$aliases['id']}\" />
		</form>\n";
	$forms .="
		<form method=\"POST\" action=\"{$_SERVER['PHP_SELF']}\" id=\"delete-form$i\" >
		<input type=\"hidden\" name=\"doWhat\" value=\"delete-alias\" />
		<input type=\"hidden\" name=\"id\" value=\"{$aliases['id']}\" />
		</form>\n";
		
endwhile;

mysqli_free_result( $query );

$i++;
//print a button to add a new label/index ie new contact relationship or inventory categories
//source, destination, serveruserID,user_id, displayName

$new = "
	<div class=\"dbTr\">
	    <div class=\"dbTd\">
		<input type=\"email\" name=\"source\" placeholder=\"new email alias\"  form=\"new-form$i\" />
	    </div>
	    <div class=\"dbTd\">
		<input type=\"text\" name=\"displayName\" placeholder=\"readable name to display in email\"  form=\"new-form$i\" />
	    </div>
	    <div class=\"dbTd\">
		<button class=\"w3-btn w3-round-large colour4 textcolour5\"  form=\"new-form$i\" >Add new alias</button>
	    </div>
	</div>\n";

$forms .="
	<form method=\"POST\" action=\"{$_SERVER['PHP_SELF']}\" id=\"new-form$i\" >
	<input type=\"hidden\" name=\"doWhat\" value=\"insert-alias\" />
	<input type=\"hidden\" name=\"destination\" value=\"{$user_email['email']}\" />
	<input type=\"hidden\" name=\"user_id\" value=\"{$user_email['user_id']}\" />
	</form>\n";

?>
<section class="main-content">

	<div class="titleHeader" > 
		Email accounts 
	</div>
	
	<div class="subTitleHeader">
		<a href="index.php" >Go back</a>
	</div>

	<main class="w3-container dbtb">

		<!-- the results  -->
		<h2>Your main email account</h2>
		<?= $user_email_div ?>
		<div>
			 <p>You have 1 principal email account for each public internet address you have.</p> 
			 <p>You can't delete these accounts, but you can change the name, this is your main account</p>
		</div>
		<hr>

		<h2>Your email aliases</h2>
		<?= $alias_email_div ?>
		<div>
			 <p>You can have as many aliases as you like, ie my_alias@yourdomain.net, enquiries@yourdomain.net</p> 
			 <p>You can delete or add at will.  These are your emails, you do not share them, unless you want to.</p>
		</div>
		<hr>

		<h2>Add an email alias</h2>
		<!-- a new entry  -->
		<?= $new ?>
		<!-- the html forms  -->
		<?= $forms ?>

	</main>

</section>

<script src="email.js"></script>

<?php 
 include $webUIRoot .  "footer.php";
?>
