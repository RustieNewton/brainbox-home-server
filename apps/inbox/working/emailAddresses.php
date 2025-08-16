<?php
/*
	show a user's primary email addresses for each domain they control
	show a user's aliases for each primary email address
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

$serverUser = $_SESSION['serverUser'];
$connection = connectToDb();
$errors = "";
$report = "";
$rows = "";
$forms = "";
$domainPriority = false;
$domain_id = false;
$origin = $_SERVER['HTTP_REFERER'];

#handle user changes
if(isset($_REQUEST['doWhat'])):
	switch($_REQUEST['doWhat']):
		case "insert":
		$query = "INSERT INTO  `mailserver`.`virtual_domains` (`name`,`domainPriority`,`serverUser`) 
			VALUES ('{$_REQUEST['name']}','secondary','$serverUser')";
		$result = mysqli_query($connection,$query);
		(!$result) ?
			$errors = "<p>I could not create the new domain $query</p>mysql errors is " . mysqli_error($connection):
			$report = "<p>I created the new domain.</p>";

		break;

		case "delete":
		$query = "DELETE FROM `mailserver`.`virtual_domains` WHERE `id`='{$_REQUEST['id']}'";
		$result = mysqli_query($connection,$query);
		(!$result) ?
			$errors .= "I could not delete the domain $query<br/>" . mysqli_error($connection):
			$report .= "<p>I deleted the domain.</p>";
		break;

		case "changeDomainPriority":
		$sql1 = "UPDATE `mailserver`.`virtual_domains` SET `domainPriority`='secondary'";
		$result1 = mysqli_query($connection,$sql1);
		if($result1):
			$sql2 =	"UPDATE `mailserver`.`virtual_domains` SET `domainPriority`='primary' WHERE `id`='{$_REQUEST['id']}'"; 
			$result2 = mysqli_query($connection,$sql2);
			(!$result2) ?
				$errors = "<p>I could not change the domain priority. The query was $query</p>" . mysqli_error($connection):
				$report = "<p>I changed the domain priorities.</p>";
			//mysqli_store_result($result);		
		endif;
		break;
	endswitch;
endif;

#get db results
//if(isset($_REQUEST['d'])):
//SELECT email,source,displayName FROM virtual_users a JOIN virtual_aliases b USING(user_id) WHERE a.serverUser='Russell Newton';
$query = "SELECT `name`,`email`,`displayName` FROM `mailserver`.`virtual_users` 
	JOIN `mailserver`.`virtual_domains` USING (`id`) WHERE `serverUser`='$serverUser'";
//WHERE `serverUser`='$serverUser'
$result = mysqli_query($connection,$query);
(!$result) ?
	$errors .= "<p>I could not get the domain data. Query was $query</p>" . mysqli_error($connection):
	$report .= "<p>Domain details fetched.</p>";
$n = 1;
while($row = mysqli_fetch_assoc($result)):
	$rows .= "<tr>
	<td>{$row['name']}</td>
	<td>{$row['domainPriority']}</td>
	<td><a href=\"/subdomains.php?d={$row['name']}\"><button>Subdomains</button></a></td>
	<td><button type=\"submit\" form=\"changeDomainPriorityForm$n\" class=\"w3-btn colour4 textcolour5\">&#10004;</button></td>
	<td><a href=\"https://{$row['name']}\">link</a></td>
	<td><button type=\"submit\" form=\"deleteForm$n\" class=\"w3-btn colour4 textcolour5\">Delete</button></td>
	</tr>\n";
//		if(!$domainPriority) $domainPriority = $row['domainPriority'];
//		if(!$domain_id) $domain_id = $row['domain_id'];

	$forms .= <<<FORM
	<form id="deleteForm$n" action="" method="GET" >
	<input name="doWhat" type="hidden" value="delete" />
	<input name="d" type="hidden" value="{$row['name']}" />
	<input name="id" type="hidden" value="{$row['id']}" />
	</form>\n
	<form id="changeDomainPriorityForm$n" action="" method="GET" >
	<input name="doWhat" type="hidden" value="changeDomainPriority" />
	<input name="id" type="hidden" value="{$row['id']}" />
	</form>\n
FORM;
	$n++;
	endwhile;



?>
<div class="titleHeader ">
	Your email addresses
</div>

<div class="w3-padding ">
	<a href="<?= $origin ?>" >Return to where you came from</a>
</div>

<div class="inputForm">
	<table style=width:100%>
	<!-- 2 columns of joy -->
		<tr>
			<td><b>Domain</b></td>
			<td><b>Delete?</b></td>
		</tr>
		 <?= $rows ?>	
		<tr>
			<td><input form="domainForm" name="name"  placeholder="new domain"/></td>
			<td><button type="submit" form="subdomainForm" class="w3-btn colour4 textcolour5">Submit</button></td>
			<td colspan=4></td>
		</tr>
	</table>

	<form id="subdomainForm" action="" method="GET" >
	<input name="doWhat" type="hidden" value="insert"/> 
	<input name="d" type="hidden" value="<?= $domainToView ?>"/> 
	<input name="domain_id" type="hidden" value="<?= $domain_id ?>"/> 
	</form>

	<div>Report: <?= $report ?></div>
	<div>Errors: <?= $errors ?></div>

	<?= $forms ?>

</div>

