<?php

//set the output format, nb must be here, as functions below may return json and exit
header( 'Content-Type: application/json' );

require_once $_SERVER['DOCUMENT_ROOT'] . "/header.php";
require_once $webUIRoot . $libPath . "accountsFunctions.php";
require_once $webUIRoot . $libPath . "epFunctions.php";
require_once $webUIRoot. $libPath . "dbFunctions.php";
require_once $webUIRoot . $libPath . "defuse/defuse-crypto.phar"; //for debit and credit cards
use Defuse\Crypto\Key; 
use Defuse\Crypto\Crypto;

session_start();
//make sure there is a command
checkForCommand(); //returns a json err and bails if no command parameter key or value
checkSignIn(); //returns json err and bails if no session set
//confirm not timed out
checkTimeout($ini); //returns json error and bails if timed out
//no reports please
error_reporting(0);
//set default reply data
$json ="{ \"errors\":\"none\" }";
//set debug
$debug = false;
//try to connect to db
$db  = "accounts";
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json
//if request is POST, validate for json data in the body of the request
if( count($_POST) > 0 && checkForJsonBody() ) {
	$_REQUEST = convertRequestJsonBody();
}

switch( $_REQUEST['command'] ):

//accounts
	/*list all accounts with their related data
	SELECT accountID,setName,schemeName,report,header,line1,line2,accountName 
	FROM accounts 
	JOIN sets USING (setID) 
	JOIN templates USING (schemeID)
	JOIN schemes USING (schemeID)
	WHERE accounts.templateID = templates.templateID AND accounts.setID=2;
	*/
	case "search-account-by-name":
		$name = "%{$_REQUEST['accountName']}%";
		$sql = "SELECT * FROM accounts WHERE accountName LIKE ?";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "s", $name );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$json ="{ \"errors\":\"cannot fetch account names\" }";		
		else:
			$json = parseData( $result );
		endif;
		break;

	case "get-accounts-by-header":
		$sql = "SELECT accountID,line1,line2  
		FROM accounts  
		JOIN templates USING (templateID)
		WHERE setID=?
		AND header=?
		ORDER BY line1,line2";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "is", $_REQUEST['setID'], $_REQUEST['header'] );
		mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result($stmt);
		if( !$result ):
			$json ="{ \"errors\":\"cannot fetch accounts by header\" }";	
		else:
			$json = parseData( $result );
		endif;
		break;	

	case "get-accounts-by-line1":
		//TODO nb use ANY before subquery to avoid the error 'subquery returns more than 1 row' I have never used this before!!!
		//2 args
		$sql = "SELECT accountID, accountName FROM accounts JOIN templates USING (templateID) WHERE setID=? AND line1=?";
		//		$sql = "SELECT accountID, accountName 
		//		FROM accounts 
		//		WHERE templateID = ANY (
		//			SELECT templateID 
		//			FROM templates 
		//			JOIN `sets` USING (schemeID) 
		//			WHERE setID=? AND line1=?
		//		)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "is", $_REQUEST['setID'], $_REQUEST['line1'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot get accounts for {$_REQUEST['line1']}\" }";
		else:
			$json = parseData( $result );
		endif;
		break;

	case "get-accounts-by-line2":
		//3 args
		$sql = "
		SELECT accountID,accountName 
		FROM accounts
		JOIN templates USING (templateID)
		WHERE setID=? AND line1=? AND line2=? ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iss", $_REQUEST['setID'], $_REQUEST['line1'], $_REQUEST['line2'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot get inventory accounts for this line2\" }";
		else:
			$json = parseData( $result );
		endif;
		break;
	case "add-account":
		$sql = "INSERT INTO `accounts` ( setID, templateID, accountName ) VALUES (?,?,?)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iis", $_REQUEST['setID'], $_REQUEST['templateID'], $_REQUEST['accountName'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot add account\" }";
		else:
			//get id of insert
			$accountID = mysqli_insert_id( $connection );
			$json ="{ \"errors\": \"none\", \"accountID\": $accountID }";			
		endif;
		break;

//accounts payable (suppliers, people we pay more than once)
	case "add-account-payable":
		mysqli_autocommit($connection, false );

		//insert new person data if provided, NB string null in POST data is not bool null...
		if( $_REQUEST['personID'] == 'null' 
			&& (!empty($_REQUEST['Email'])||!empty($_REQUEST['Telephone'])||!empty($_REQUEST['Address'])||!empty($_REQUEST['Website']) ) ):
			//process new person
			$sql = "INSERT INTO `people`.`people`( `personName`,`relationshipID` ) VALUES (?,?)";
			$stmt = mysqli_prepare( $connection, $sql );
			$relID = 2; // hardcoded here, TODO read it as "People I pay" from relationships tb
			mysqli_stmt_bind_param( $stmt, "si", $_REQUEST['accountName'], $relID );
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				$_REQUEST['personID'] = NULL;
			else:
				$_REQUEST['personID'] = mysqli_insert_id( $connection );		
			endif;
			mysqli_stmt_close( $stmt );
			if( $_REQUEST['personID'] != NULL ):
				//add the address data
				$sql = "INSERT INTO `people`.`data`( `personID`,`addressLabel`,`addressValue` ) 
				VALUES (?,?,?)";
				$stmt = mysqli_prepare( $connection, $sql );
				mysqli_stmt_bind_param( $stmt, "iss", $personID, $label, $value );
				$personID = $_REQUEST['personID'];
				$label = "Website";
				$value = $_REQUEST['Website'];
				mysqli_stmt_execute( $stmt );
				$label = "Address";
				$value = $_REQUEST['Address'];
				mysqli_stmt_execute( $stmt );
				$label = "Email";
				$value = $_REQUEST['Email'];
				mysqli_stmt_execute( $stmt );
				$label = "Telephone";
				$value = $_REQUEST['Telephone'];
				mysqli_stmt_execute( $stmt );

			endif;
		else:
			$_REQUEST['personID'] = NULL;
		endif;
		//add protected website data if provided
		if( $_REQUEST['passwordID'] == 'null' && !empty($_REQUEST['cryptoPass1']) ):
			//process new protected website
			$sql = "INSERT INTO `bookmarks`.`protectedWebsites` (`serveruserID`,`url`, `siteName`,`userName`,`cryptoPass1`,`hint1` ) 
			VALUES ( ?,?,?,?,?,? )";
			#get key
			$clearKey = Key::loadFromAsciiSafeString($_SESSION['serverUserKey']);
			//encode the password
			$cryptoPass1 = Crypto::encrypt( $_REQUEST['cryptoPass1'], $clearKey );
			//insert the data
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "isssss", $_SESSION['serveruserID'], $_REQUEST['passwordUrl'],
			$_REQUEST['accountName'], $_REQUEST['userName'], $cryptoPass1, $_REQUEST['hint1']  );
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				$_REQUEST['passwordID'] = NULL;
			else:
				$_REQUEST['passwordID'] = mysqli_insert_id( $connection );			
			endif;
		else:
			$_REQUEST['passwordID'] = NULL;
		endif;		
		//add API data if provided
		if( $_REQUEST['apiID'] == 'null' && !empty($_REQUEST['token']) ):
			//process new protected website TODO this is not supported yet
			$_REQUEST['apiID'] = NULL;
		else:
			$_REQUEST['apiID'] = NULL;
		endif;	
		//accounts tb
		$sql = "INSERT INTO `accounts` ( setID, templateID, accountName ) VALUES (?,?,?)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iis", $_REQUEST['setID'], $_REQUEST['templateID'], $_REQUEST['accountName'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot add account\" }";
			mysqli_rollback( $connection );
			break;
		else:
			$_REQUEST['accountID'] = mysqli_insert_id( $connection );		
		endif;
		//accounts payable tb
		$sql = "INSERT INTO `accounts_payable` 
		( `accountID`,`expenseAccountID`,`personID`,`passwordID`,`apiID`,`theirAccNumber`,`needle`,`replaceNeedle` ) 
		VALUES (?,?,?,?,?,?,?,?)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iiiiisss", $_REQUEST['accountID'], $_REQUEST['expenseAccountID'], $_REQUEST['personID'],
		$_REQUEST['passwordID'], $_REQUEST['apiID'], $_REQUEST['theirAccNumber'], $_REQUEST['needle'], $_REQUEST['replaceNeedle'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$dbError = mysqli_error($connection);
			$json ="{ \"errors\":\"cannot add supplier details, $dbError\" }";
			mysqli_rollback( $connection );
			break;
		else:
			//get id of insert
			$_REQUEST['supplierID'] = mysqli_insert_id( $connection );			
		endif;
		//add contract data if avail
		if( !empty( $_REQUEST['contractStart'] ) ):
			//num of monthly payments is null for open-ended, or one of these int 3,6,12,18.24,36
			if( $_REQUEST['numOfMnthlyPayments'] == 'null' ) $_REQUEST['numOfMnthlyPayments'] = NULL;
			$sql = "INSERT INTO `contracts_payable` ( `supplierID`,`bankAccountID`,`firstPayment`,`description`,`contractStart`,
			`numOfMnthlyPayments` ) VALUES (?,?,?,?,?,?)";
			$stmt = mysqli_prepare( $connection ,$sql );
			mysqli_stmt_bind_param( $stmt, "iisssi", $_REQUEST['supplierID'], $_REQUEST['bankAccountID'], $_REQUEST['firstPayment'],
			$_REQUEST['description'], $_REQUEST['contractStart'], $_REQUEST['numOfMnthlyPayments'] );
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				$dbError = mysqli_error($connection);
				$json ="{ \"errors\":\"cannot add accounts payable contract, $dbError\" }";
				mysqli_rollback( $connection );
				break;
			else:
				//get id of insert
				$_REQUEST['contractID'] = mysqli_insert_id( $connection );		
			endif;
		endif;

		//add tariff data if avail
		if( !empty($_REQUEST['monthlyCharge']) || !empty($_REQUEST['dailyCharge']) ):
			$sql = "INSERT INTO `tariffs_payable` ( `contractID`, `monthlyCharge`,`dailyCharge`,`usageRate`,`usageUnits`,`taxRate` ) 
			VALUES (?,?,?,?,?,?)";
			$stmt = mysqli_prepare( $connection ,$sql );
			mysqli_stmt_bind_param( $stmt, "idddsi", $_REQUEST['contractID'], $_REQUEST['monthlyCharge'],
			$_REQUEST['dailyCharge'], $_REQUEST['usageRate'],$_REQUEST['usageUnits'], $_REQUEST['taxRate'] );
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				$json ="{ \"errors\":\"cannot add the tariff, rolling back on all\" }";
				mysqli_rollback($connection);
			endif;
		endif;
		//finished!
		mysqli_autocommit($connection, true );
		
		break;

	case "add-contract-payable":
		//from list payables page
		$sql = "INSERT INTO `contracts_payable` ( `supplierID`,`bankAccountID`,`firstPayment`,`description`,`contractStart`,`numOfMnthlyPayments`,`paymentAmount` ) 
		VALUES (?,?,?,?,?,?,?)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iiisssd", $_REQUEST['supplierID'], $_REQUEST['bankAccountID'], $_REQUEST['firstPayment'],
		$_REQUEST['description'], $_REQUEST['contractStart'], $_REQUEST['numOfMnthlyPayments'], $_REQUEST['paymentAmount'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$dbError = mysqli_error($connection);
			$json ="{ \"errors\":\"cannot add accounts payable contract, $dbError\" }";
		else:
			//get id of insert
			$contractID = mysqli_insert_id( $connection );
			$json ="{ \"errors\": \"none\", \"contractID\": $contractID }";			
		endif;
		break;

	case "get-accounts-payable":
		$sql="SELECT supplierID,accountID,accountName,line2 
		FROM accounts_payable 
		LEFT JOIN accounts USING (accountID)
		LEFT JOIN templates USING (templateID)
		WHERE setID=?
		ORDER BY line2";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['setID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$dbError = mysqli_error($connection);
			$json ="{ \"errors\":\"cannot fetch account payable details, $dbError\" }";
		else:
			$json = parseData( $result );		
		endif;		
		break;
	case "get-account-payable-by-id":
		$sql="SELECT * FROM accounts_payable 
		LEFT JOIN contracts_payable USING (supplierID) 
		LEFT JOIN tariffs_payable USING(contractID) 
		WHERE accountID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['accountID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$dbError = mysqli_error($connection);
			$json ="{ \"errors\":\"cannot fetch account details, $dbError\" }";
		else:
			$json = parseData( $result );		
		endif;
		break;
	case "get-accounts-payable-by-expense-line":
		//find accounts payable matching an expense account or null ( department store retailers )
		$sql = "SELECT accountID,accountName 
		FROM accounts_payable
		JOIN accounts USING (accountID)
		WHERE expenseAccountID=? OR expenseAccountID IS NULL  
		ORDER BY expenseAccountID DESC";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['expenseAccountID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$dbError = mysqli_error($connection);
			$json ="{ \"errors\":\"cannot fetch account details, $dbError\" }";
		else:
			$json = parseData( $result );		
		endif;
		break;
	case "get-accounts-payable-by-line":
		$sql = "SELECT accountID,accountName 
		FROM accounts 
		WHERE templateID=? AND setID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ii", $_REQUEST['templateID'],$_REQUEST['setID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$dbError = mysqli_error($connection);
			$json ="{ \"errors\":\"cannot fetch accounts payable by line, $dbError\" }";
		else:
			$json = parseData( $result );		
		endif;
		break;
	case "update-accounts-payable":
		//turn off auto commit
		mysqli_autocommit( $connection, false );

		$sql = "UPDATE accounts_payable 
		SET theirAccNumber=?,expenseAccountID=?, needle=?, replaceNeedle=? 
		WHERE supplierID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "sissi", $_REQUEST['theirAccNumber'], $_REQUEST['expenseAccountID'],
		$_REQUEST['needle'],$_REQUEST['replaceNeedle'],$_REQUEST['supplierID']);
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$dbError = mysqli_error($connection);
			$json ="{ \"errors\":\"cannot update supplier details, $dbError\" }";
			break;
		endif;
		mysqli_stmt_close( $stmt );
		//commit and quit if no contract data
		if( $_REQUEST['contractID'] == 'null' && $_REQUEST['numOfMnthlyPayments'] == 'null' ):
			mysqli_commit( $connection );
			break;
		endif;
		//update OR insert to contracts tb
		if( $_REQUEST['contractID'] != 'null' ):  //TIL json null evaluates to a string not bool
			//existing contract, update it
			$sql = "UPDATE contracts_payable 
			SET `description`=?, bankAccountID=?, contractStart=?, numOfMnthlyPayments=?, firstPayment=?
			WHERE contractID=?";
			$stmt = mysqli_prepare( $connection, $sql );
			mysqli_stmt_bind_param( $stmt, "sisisi", $_REQUEST['description'], $_REQUEST['bankAccountID'], $_REQUEST['contractStart'],
			$_REQUEST['numOfMnthlyPayments'], $_REQUEST['firstPayment'], $_REQUEST['contractID']);

		elseif( $_REQUEST['contractID'] == 'null' ):
			//we have a new contract to create
			$sql="INSERT INTO contracts_payable (`supplierID`,`description`,`bankAccountID`,`contractStart`,`numOfMnthlyPayments`,
			`firstPayment` ) 
			VALUES (?,?,?,?,?,?)";
			$stmt = mysqli_prepare( $connection ,$sql );
			mysqli_stmt_bind_param( $stmt, "isisis", $_REQUEST['supplierID'], $_REQUEST['description'], $_REQUEST['bankAccountID'],
			$_REQUEST['contractStart'], $_REQUEST['numOfMnthlyPayments'],$_REQUEST['firstPayment'] );
		endif;
		//execute whichever statement we prepared, if we prepared one
		if( $stmt ) :
			$execute = mysqli_stmt_execute( $stmt );		
			if( !$execute ):
				$dbError = mysqli_error($connection);
				mysqli_rollback( $connection );
				$json ="{ \"errors\":\"cannot update or insert contract details, $dbError\" }";
				break;
			endif;
		endif;
		if( mysqli_insert_id( $connection ) ):
			//get the insert id, we will be needing it
			$_REQUEST['contractID'] = mysqli_insert_id( $connection );
		endif;
		//close so we can create another one
		mysqli_stmt_close( $stmt );

		//update tariffs
		//commit and quit if no tariff data
		if( $_REQUEST['tariffID'] == 'null' && $_REQUEST['monthlyCharge'] == 'null' && $_REQUEST['dailyCharge'] == 'null' && $_REQUEST['usageUnits'] == 'null'):
			mysqli_commit( $connection );
			break;
		endif;
		if( $_REQUEST['tariffID'] != 'null' ):
			//we have an existing tariff
			$sql = "UPDATE tariffs_payable 
			SET monthlyCharge=?, dailyCharge=?, usageRate=?, usageUnits=?, taxRate=? 
			WHERE tariffID=?";
			$stmt = mysqli_prepare( $connection ,$sql );
			mysqli_stmt_bind_param( $stmt, "dddsii", $_REQUEST['monthlyCharge'], $_REQUEST['dailyCharge'], $_REQUEST['usageRate'],
			$_REQUEST['usageUnits'], $_REQUEST['taxRate'], $_REQUEST['tariffID']);
		elseif( $_REQUEST['tariffID'] == 'null' ):
			//we have a new tariff to insert
			$sql ="INSERT INTO tariffs_payable (`contractID`,`monthlyCharge`, `dailyCharge`, `usageRate`, `usageUnits`, `taxRate` )
			VALUES (?,?,?,?,?,?)";
			$stmt = mysqli_prepare( $connection ,$sql );
			mysqli_stmt_bind_param( $stmt, "idddsi", $_REQUEST['contractID'], $_REQUEST['monthlyCharge'], $_REQUEST['dailyCharge'],
			$_REQUEST['usageRate'], $_REQUEST['usageUnits'], $_REQUEST['taxRate'] );
		endif;
		if( $stmt ):
			//execute whichever statment we prepared
			$execute = mysqli_stmt_execute( $stmt );
			if( !$execute ):
				$dbError = mysqli_error($connection);
				mysqli_rollback( $connection );
				$json ="{ \"errors\":\"cannot update or insert tariff details, $dbError\" }";
				break;
			endif;
		endif;
		//COMMIT ALL THE ABOVE
		mysqli_commit( $connection );
		break;
//accounts receivable, people who pay us more than once
	case "add-account-receivable":
		$sql = "INSERT INTO `accounts_receivable` ( `accountID`,`incomeAccountID`,`personID`,`passwordID`,`theirAccNumber`,`needle`,`replaceNeedle` ) 
		VALUES (?,?,?,?,?,?,?)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iiiisss", $_REQUEST['accountID'], $_REQUEST['incomeAccountID'], $_REQUEST['personID'],
		$_REQUEST['passwordID'], $_REQUEST['theirAccNumber'], $_REQUEST['needle'], $_REQUEST['replaceNeedle'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$dbError = mysqli_error($connection);
			$json ="{ \"errors\":\"cannot add account receivable details, $dbError\" }";
		else:
			//get id of insert
			$debtorID = mysqli_insert_id( $connection );
			$json ="{ \"errors\": \"none\", \"debtorID\": $debtorID }";			
		endif;
		break;
	case "add-contract-receivable":
		$sql = "INSERT INTO `contracts_receivable` ( `debtorID`,`bankAccountID`,`firstPayment`,`description`,`contractStart`,`numOfMnthlyPayments` ) 
		VALUES (?,?,?,?,?,?)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iiisss", $_REQUEST['debtorID'], $_REQUEST['bankAccountID'], $_REQUEST['firstPayment'],
		$_REQUEST['description'], $_REQUEST['contractStart'], $_REQUEST['numOfMnthlyPayments'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot add account receivable contract\" }";
		else:
			//get id of insert
			$contractID = mysqli_insert_id( $connection );
			$json ="{ \"errors\": \"none\", \"contractID\": $contractID }";			
		endif;
		break;
	case "get-accounts-receivable":
		$sql="SELECT debtorID AS id,accountName FROM accounts_receivable LEFT JOIN accounts USING (accountID) WHERE setID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['setID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$dbError = mysqli_error($connection);
			$json ="{ \"errors\":\"cannot fetch account receivable details, $dbError\" }";
		else:
			$json = parseData( $result );		
		endif;		
		break;
	case "get-account-receivable-by-id":
		$sql="SELECT * FROM accounts_receivable LEFT JOIN accounts USING(accountID) WHERE debtorID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['debtorID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$dbError = mysqli_error($connection);
			$json ="{ \"errors\":\"cannot fetch account details, $dbError\" }";
		else:
			$json = parseData( $result );		
		endif;
		break;

//tariffs table for both accounts receivable and payable contracts
	case "add-tariff-payable":
		$sql = "INSERT INTO `tariffs_payable` ( `contractID`, `monthlyCharge`,`dailyCharge`,`usageRate`,`usageUnits`,`taxRate` ) 
		VALUES (?,?,?,?,?,?)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "idddsi", $_REQUEST['contractID'], $_REQUEST['monthlyCharge'],
		$_REQUEST['dailyCharge'], $_REQUEST['usageRate'],$_REQUEST['usageUnits'], $_REQUEST['taxRate'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot add the tariff\" }";
		else:
			//get id of insert
			$tariffID = mysqli_insert_id( $connection );
			$json ="{ \"errors\": \"none\", \"tariffID\": $tariffID }";			
		endif;
		break;
	case "get-payment-tariffs":
		$sql = "SELECT tariffID,`description`,accountName 
		FROM tariffs_payable
		LEFT JOIN contracts_payable USING(contractID) 
		LEFT JOIN accounts_payable USING(supplierID) 
		LEFT JOIN accounts USING(accountID)";
		$stmt = mysqli_prepare( $connection ,$sql );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$execute ):
			$dbError = mysqli_error($connection);			
			$json ="{ \"errors\":\"cannot fetch payment tariffs, $dbError\" }";
		else:
			$json = parseData( $result );
		endif;
		break;
	case "get-income-tariffs":
		$sql = "SELECT tariffID,`description`,accountName 
		FROM tariffs_receivable
		LEFT JOIN contracts_receivable USING(contractID) 
		LEFT JOIN accounts_receivable USING(supplierID) 
		LEFT JOIN accounts USING(accountID)";
		$stmt = mysqli_prepare( $connection ,$sql );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$execute ):
			$dbError = mysqli_error($connection);			
			$json ="{ \"errors\":\"cannot fetch regular income data, $dbError\" }";
		else:
			$json = parseData( $result );
		endif;
		break;
//nb smart meters is in /apps/meters/meters-ep.php	
//bank accounts
	case "add-bank":
		if( !empty($_REQUEST['bankName']) ):
			//user has supplied a name, no existing contact found
			$sql = "INSERT INTO `people`.`people` (`personName`,`relationshipID`) VALUES (?,1)"; //1=none
			$stmt = mysqli_prepare( $connection ,$sql );
			mysqli_stmt_bind_param( $stmt, "s", $_REQUEST['bankName'] );
			$execute = mysqli_stmt_execute( $stmt );
			if( $execute ):
				$personID = mysqli_insert_id($connection);
			endif;
		else:
			$personID = $_REQUEST['personID'];
		endif;
		if( !empty($_REQUEST['managerName']) ):
			//user has supplied a manager name, no existing contact found
			$sql = "INSERT INTO `people`.`people` (`personName`,`relationshipID`) VALUES (?,1)"; //1=none
			$stmt = mysqli_prepare( $connection ,$sql );
			mysqli_stmt_bind_param( $stmt, "s", $_REQUEST['managerName'] );
			$execute = mysqli_stmt_execute( $stmt );
			if( $execute ):
				$managerID = mysqli_insert_id($connection);
			endif;
		else:
			$managerID = $_REQUEST['managerID'];
		endif;
		$sql = "INSERT INTO `banks` ( personID,managerID,iban,swift ) VALUES (?,?,?,?)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iiss", $personID, $managerID, $_REQUEST['iban'], $_REQUEST['swift'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json ="{ \"errors\":\"cannot add bank\" }";
		else:
			//get id of insert
			$bankID = mysqli_insert_id( $connection );
			$json = "{ \"errors\":\"none\",\"bankID\":\"$bankID\" }";
		endif;
		break;
	case "add-bank-account":
		// Turn autocommit off
		mysqli_autocommit( $connection, false );
		//get the templateID for banks
		$sql ="SELECT `templateID` FROM `templates` JOIN `sets` USING (`schemeID`) WHERE `setID`=? AND `line2`='cash at bank'";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['setID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		$row = mysqli_fetch_assoc($result);
		if( !$result ):
			$json ="{ \"errors\":\"cannot fetch templateID for new bank account\" }";
			break;
		else:
			//get id of insert
			$templateID = $row['templateID'];
		endif;
		//create an account, and get its ID
		$sql = "INSERT INTO `accounts` ( `setID`, `templateID`, `accountName` ) VALUES (?,?,?)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iis", $_REQUEST['setID'], $templateID, $_REQUEST['myAccName'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$dbError = mysqli_error($connection);
			$json ="{ \"errors\":\"cannot create new account for the new bank account, $dbError\" }";
			break;
		else:
			//get id of insert
			$accountID = mysqli_insert_id( $connection );
		endif;
		mysqli_stmt_close( $stmt );
		//create new bank account
		//if($_REQUEST['passwordID'] == 'null' ) $_REQUEST['passwordID'] = null;
		$sql = "INSERT INTO `bankAccounts` ( accountID, bankID, theirAccNumber, sortCode, theirAccName, apiKey, passwordID ) 
		VALUES (?,?,?,?,?,?,?)";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "iissssi", $accountID, $_REQUEST['bankID'], $_REQUEST['theirAccNumber'], 
		$_REQUEST['sortCode'], $_REQUEST['theirAccName'], $_REQUEST['apiKey'], $_REQUEST['passwordID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$dbError = mysqli_error($connection);
			mysqli_rollback($connection);
			$json ="{ \"errors\":\"cannot add bank account details, $dbError\" }";
		else:
			mysqli_commit($connection);
			//get the new bank account id and return it
			$bankAccountID = mysqli_insert_id($connection);
			$json = "{ \"errors\":\"none\",\"bankAccountID\":\"$bankAccountID\" }";
		endif;
		break;
	case "get-bank-accounts":
		//NB joining sets and using serveruserID displays only auth data to user
		$sql = "SELECT `accountID`, `bankAccountID`, `accountName` 
		FROM `bankAccounts` 
		JOIN `accounts` USING(`accountID`)
		JOIN `sets` USING (`setID`)
		WHERE setID=?"; //{$_SESSION["groupsQuery"]}
		
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['setID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$dbErr = mysqli_error( $connection );
			$json ="{ \"errors\":\"cannot fetch bank accounts\",\"dbError\":\"$dbErr\" }";	
		else:
			$json = parseData( $result );
		endif;	
		break;
	case "get-banks":
		//the banks, not the bank accounts!
		//nb there are no privacy issues selecting bank names therefore no ownership test
		$sql = "SELECT bankID, personName 
		FROM banks 
		JOIN people.people USING(personID)";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['setID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$json ="{ \"errors\":\"cannot fetch bank accounts\" }";	
		else:
			$json = parseData( $result );
		endif;	
		break;
//debit cards
	case "add-debit-card":
		#get users private key for insert, update and select to print results
		$clearKey = Key::loadFromAsciiSafeString($_SESSION['serverUserKey']);

		//encrypt with defuse
		$cryptoCardNumber 	= Crypto::encrypt($_REQUEST['cardNumber'], $clearKey); //card number, cvc ,pin
		$cryptocvc 	= Crypto::encrypt($_REQUEST['cvc'], $clearKey); //card number, cvc ,pin
		$cryptopin 		= Crypto::encrypt($_REQUEST['pin'], $clearKey); //card number, cvc ,pin
		$sql ="INSERT INTO `accounts`.`debitCards` 
		(serveruserID, bankAccountID, nameOnCard, cardType, cardNumber, expiryMonth, expiryYear, cvc, pin )
		VALUES (?,?,?,?,?,?,?,?,?) "; // ({$_SESSION['serveruserID']}, {$_REQUEST['bankAccountID']}, '{$_REQUEST['nameOnCard']}','{$_REQUEST['cardType']}', '$cryptoCardNumber','{$_REQUEST['expiryMonth']}', '{$_REQUEST['expiryYear']}','$cryptocvc', '$cryptopin')
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_bind_param( $stmt, "iisssssss", 
		$_SESSION['serveruserID'], $_REQUEST['bankAccountID'], $_REQUEST['nameOnCard'],
		$_REQUEST['cardType'], $cryptoCardNumber,
		$_REQUEST['expiryMonth'], $_REQUEST['expiryYear'],
		$cryptocvc, $cryptopin );
		if($stmt == false ) { 
			$json ="{ \"errors\":\"cannot prepare prepared statement\" }"; 
			break;
		}
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$dbErr = mysqli_error( $connection );
			$json ="{ \"errors\":\"cannot add debit card\", \"dbError\":\"$dbErr\" }";
		else:
			$cardID = mysqli_insert_id( $connection );
			$json ="{ \"errors\":\"none\", \"cardID\": $cardID }";
		endif;				
		break;
		
	case "get-debit-cards": //nb basic data
		$sql = "SELECT cardID,cardType,accountName
		FROM `debitCards`
		JOIN bankAccounts USING (bankAccountID)
		JOIN `accounts` USING (accountID)
		WHERE `serveruserID`={$_SESSION['serveruserID']}
		AND `debitCards`.`isDeleted`= 0 ";
		$stmt = mysqli_prepare( $connection ,$sql );
		//mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['setID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$dbErr = mysqli_error( $connection );
			$json ="{ \"errors\":\"cannot fetch debit cards data\", \"dbError\": \"$dbErr\" }";
		else:
			$json = parseData( $result );
		endif;	
		break;
	case "get-debit-card-by-id":
		//data = pass (brainbox password + cardID )
		//check existence of pass
		if ( empty( $_REQUEST['pass'] ) ):
			$json ="{ \"errors\":\"No password supplied\" }";
			break;
		endif;
		//check pass valid

		$ok = checkServerPassword( $_REQUEST['pass'] ); //rtns t or f
		if ( !$ok ):
			echo "{ \"errors\":\"not signed in\" }";
			exit;
		endif;

		$sql = "SELECT bankAccountID,cardID,cardNumber,cardType,cvc,expiryMonth,expiryYear,nameOnCard,
		pin, accountName AS `provider`
		FROM debitCards
		JOIN bankAccounts USING (bankAccountID)
		JOIN accounts USING (accountID)
		WHERE cardID = ?
		AND `debitCards`.`serveruserID` = {$_SESSION['serveruserID']} ";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['cardID'] );
		$execute = mysqli_stmt_execute( $stmt );
		$result = mysqli_stmt_get_result( $stmt );
		if( !$result ):
			$json ="{ \"errors\":\"cannot fetch debit cards data\" }";
		else:
			$data = mysqli_fetch_assoc( $result );
			//decrypt with defuse
			#get users private key from session data
			$clearKey = Key::loadFromAsciiSafeString($_SESSION['serverUserKey']);
			$data['cardNumber'] = Crypto::decrypt( $data['cardNumber'], $clearKey );
			$data['cvc']  = Crypto::decrypt($data['cvc'], $clearKey);
			$data['pin']  = Crypto::decrypt($data['pin'], $clearKey);
			//stringify arr for json
			$data = json_encode( $data );
			$json ="{\"data\":$data,\"errors\":\"none\"}";
		endif;	
		break;

	case "update-debit-card":
		#get users private key for insert, update and select to print results
		$clearKey = Key::loadFromAsciiSafeString($_SESSION['serverUserKey']);
		//encrypt with defuse
		$cryptoCardNumber = Crypto::encrypt($_REQUEST['cardNumber'], $clearKey); //card number, cvc ,pin
		$cryptocvc = Crypto::encrypt($_REQUEST['cvc'], $clearKey); //card number, cvc ,pin
		$cryptopin = Crypto::encrypt($_REQUEST['pin'], $clearKey); //card number, cvc ,pin

		$sql = "UPDATE debitCards 
		SET nameOnCard=?,cardNumber=?,expiryMonth=?,expiryYear=?,cvc=?,pin=? WHERE cardID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ssssssi", $_REQUEST['nameOnCard'],$cryptoCardNumber,$_REQUEST['expiryMonth'],$_REQUEST['expiryYear'],
		$cryptocvc, $cryptopin, $_REQUEST['cardID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$dbErr = mysqli_error( $connection );
			$json ="{ \"errors\":\"cannot update debit card\", \"dbError\":\"$dbErr\" }";
		endif;		
		break;
	case "delete-debit-card":
		$sql = "DELETE FROM debitCards WHERE cardID=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "i", $_REQUEST['cardID'] );
		$execute = mysqli_stmt_execute( $stmt );
		if