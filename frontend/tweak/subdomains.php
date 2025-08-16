<?php
/*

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

#handle user changes
if(isset($_REQUEST['doWhat'])):
	switch($_REQUEST['doWhat']):
		case "insert":
		$query = "INSERT INTO  `mailserver`.`virtual_subdomains` (`subdomain`,`domain_id`,`serverUser`) 
			VALUES ('{$_REQUEST['subdomain']}','{$_REQUEST['domain_id']}','$serverUser')";
		$result = mysqli_query($connection,$query);
		(!$result) ?
			$errors = "<p>I could not create the new domain $query</p>" . mysqli_error($connection):
			$report = "<p>I created the new subdomain.</p>";

		break;
		case "delete":
		$query = "DELETE FROM `mailserver`.`virtual_subdomains` WHERE `id`='{$_REQUEST['id']}'";
		$result = mysqli_query($connection,$query);
		(!$result) ?
			$errors .= "I could not delete the domain $query<br/>" . mysqli_error($connection):
			$report .= "<p>I deleted the subdomain.</p>";
		break;
	endswitch;
endif;

#get db results
if(isset($_REQUEST['d'])):

	$domainToView = $_REQUEST['d'];
	$query = "
	SELECT `A`.`id`,`A`.`subdomain`,`B`.`name`,`B`.`domainPriority`,`domain_id` 
	FROM `mailserver`.`virtual_subdomains` A 
	JOIN `mailserver`.`virtual_domains` B 
	ON (`domain_id`) 
	WHERE `A`.`domain_id` =`B`.`id` 
	AND  `B`.`name` = '$domainToView'
	AND `A`.`serverUser`='$serverUser'";
	$result = mysqli_query($connection,$query);
	(!$result) ?
		$errors .= "<p>I could not create get the domain data. Query was $query</p>" . mysqli_error($connection):
		$report .= "<p>Subdomain details fetched.</p>";
	$n = 1;
	while($row = mysqli_fetch_assoc($result)):
		$rows .= "<tr><td>{$row['subdomain']}</td><td>{$row['name']}</td><td>{$row['domainPriority']}</td><td><a href=\"https://{$row['subdomain']}.{$row['name']}\">link</a></td><td><button type=\"submit\" form=\"deleteForm$n\" class=\"w3-btn colour4 textcolour5\">Delete</button></td></tr>\n";
		if(!$domainPriority) $domainPriority = $row['domainPriority'];
		if(!$domain_id) $domain_id = $row['domain_id'];

		$forms .= <<<FORM
		<form id="deleteForm$n" action="" method="GET" >
		<input name="doWhat" type="hidden" value="delete" />
		<input name="d" type="hidden" value="{$row['name']}" />
		<input name="id" type="hidden" value="{$row['id']}" />
		</form>\n
FORM;
	$n++;
	endwhile;

else:
	die('oops, you must specify a domain to get a subdomain list');
endif;


?>
<div class="titleHeader ">
	Your subdomains
</div>

<div class="subTitleHeader">
	<span onclick="window.history.back()">Go back</span> 
</div>


<div class="inputForm">
	<table style=width:100%>
	<tr>
		<td><b>subdomain</b></td>
		<td><b>domain name</b></td>
		<td><b>domain Priority</b></td>
	</tr>
	 <?= $rows ?>	
	<tr>
		<td><input form=subdomainForm name=subdomain  placeholder="new subdom"/></td>
		<td><?= $domainToView ?></td><td><?= $domainPriority ?></td>
		<td>-</td>
	</tr>
	<tr>
		<td><button type="submit" form="subdomainForm" class="w3-btn colour4 textcolour5">Submit</button></td>
		<td colspan=2></td>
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

