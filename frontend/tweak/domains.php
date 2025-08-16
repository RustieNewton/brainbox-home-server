<?php
/*
	public internet domain name list
	a user can control one or more domain names
	if > 1 then they must choose one as the brainbox address
	they can't choose a subdomain, at the moment
	brainbox.mydomain.net for the UI is not possible

*/
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";


////include $webUIRoot . $libPath . "homeserverFunctions.php";
//include $webUIRoot . $libPath . "dbFunctions.php";
/*
if( !$connection = connectToDb() ):
	$report = "oh dear no db connection";
	include $webUIRoot . $includePath . "report.php";
	exit;
endif;

$errors = "";
$report = "";
$rows = "";
$forms = "";
$modals = "";
$domainPriority = false;
$domain_id = false;
$origin = $_SERVER['HTTP_REFERER'];
$db = "mailserver";
$tb = "virtual_domains";

#handle user changes
if(isset($_POST['doWhat'])):

	switch($_POST['doWhat']):

		case "changeDomainPriority":
		//reset all domains to secondary
		$sql1 = "UPDATE `$db`.`$tb` SET `domainPriority`='secondary'";
		$result1 = mysqli_query($connection,$sql1);

		if($result1):
			//if reset is ok, change selected domain to primary
			$sql2 =	"UPDATE `$db`.`$tb` SET `domainPriority`='primary' WHERE `id`='{$_POST['id']}'"; 
			$result2 = mysqli_query($connection,$sql2);
			(!$result2) ?
				$errors = "<p>I could not change the domain priority. The query was $query</p>" . mysqli_error($connection):
				$report = "<p>I changed the domain priorities.</p>";
		endif;
		break;

	endswitch;
endif;


$query = "SELECT * FROM `$db`.`$tb` ";
$result = mysqli_query($connection,$query);
(!$result) ?
	$errors .= "<p>I could not get the domain data. Query was $query</p>" . mysqli_error($connection):
	$report .= "<p>Domain details fetched.</p>";
$i = 1;
while($row = mysqli_fetch_assoc($result)):

	$dateExpires = getDateForDisplay($row['dateExpires']);
	( $row['domainPriority'] == 'primary' ) ? $brainboxUI = "yes" : $brainboxUI = 'no';
	$rows .= "
	<tr>
	  <td>{$row['name']}</td>
	  <td><button class=\"w3-btn w3-round-large colour3 textcolour1\" onclick=\"toggleModal($i)\" >...</button></td>
	</tr>\n";

	$modals .="
	<div id=\"$i\" class=\"modal-container\" style=\"display:none\">
	    <div class=\"search-list-modal-content\">
		<span class=\"closeModalBtn\" onclick=\"toggleModal($i)\" data-id=$i >&times;</span>
		<legend>Is it the Brainbox address?</legend>
		$brainboxUI

		<button form=\"changeDomainPriorityForm$i\" >Get Brainbox with this address</button>
		
		<legend>Needs renewing when?</legend>
		$dateExpires

		<legend>Who has registered the name?</legend>
		<a href=\"/searchList.php?tb=people&id={$row['accountID']}\" >Registrar</a>
	
		<legend>Have you created a subdomain?</legend>
		<a href=\"/subdomains.php?d={$row['name']}\">Find out</a>

		<legend>What does the website look like?</legend>
		<a href=\"https://{$row['name']}\" >View the site</a>
	    </div>
	</div>";

	$forms .= "
	<form id=\"changeDomainPriorityForm$i\" action=\"{$_SERVER['PHP_SELF']}\" method=\"POST\" >
	<input name=\"doWhat\" type=\"hidden\" value=\"changeDomainPriority\" />
	<input name=\"id\" type=\"hidden\" value=\"{$row['domainID']}\" />
	</form>\n";
	$i++;
endwhile;
*/
?>
<section  >

	<div class="titleHeader ">
		<i class="fa fa-globe" ></i> Your internet addresses
	</div>

	<div class="subTitleHeader" > 
		<a href="/websitesLanding.php" >Go back</a>
	</div>

	<div id="main" >
		<div>
		You can have a website of your own.  You can use one for your Brainbox, so you can reach it from outside your home,
		or other people can reach you or your business. Woohoo!
		</div>

		<table style=width:100%>
		<!-- 2 columns of joy -->
			<tr>
			<td><b>Domain</b></td>
			<td></td>
			</tr>
				
			<tr>
			<td><a href="getDomainName.php" ><button class="w3-btn colour4 textcolour5" >Get a new domain</button></a></td>
			<td colspan=4></td>
			</tr>
		</table>
		<p>These are address which you rent for a year, you can get to Brainbox from outside your home, or put a website on one</p>

		<!-- print the html forms -->
		

	</div>
</section>

<!-- print the modals -->

<?php
  include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
