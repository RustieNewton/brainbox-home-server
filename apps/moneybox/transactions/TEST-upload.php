<?php
/*
	we want to upload a csv file with bank transactions
	/apps/homebooks/transaction-import.php

	this will follow the pattern used by NLQprocessing.php
	which looks in a dir and imports all the files it finds

	we need a table of banks, with include filename, and accountID
	we need an includes dir
	fetch list from includes tb

*/

//include header
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot. $libPath . "accountsFunctions.php"; 

//fetch includes for each bank
######################################################################################
#	include parsing rules for each bank
######################################################################################
//bring in include files to deal with each bank type
$includeFiles = glob("{inc/*.inc}",GLOB_BRACE); // rtns arr ... rel path ok, this file is in /apps/homebooks/ the search is in /apps/homebooks/inc/
foreach( $includeFiles as $includeFile ):
	include $webUIRoot . $includeFile;
endforeach;

//set the header
header("Content-Type: application/json");
//set debug
$debug = false;
//no reports please
error_reporting(0);
//set default reply
$json ="{ \"errors\":\"none\" }";
//set the db
$db  = "accounts";
//conn to db
if( !$connection = mysqli_connect( $s, $u, $p, $db ) ):
	echo "{ \"errors\":\"could not connect to db\" }";
	exit;
endif;

//get the raw transactions
$tempFile = $_FILES['bankCsv']['tmp_name']; //ie ["tmp_name"]=> string(14) "/tmp/phprDHfoY 

//get raw transactions into an arr
$input = array_map('str_getcsv', file( $tempFile ) );

//output arr, to receive processed raw transactions
$output = [];
//duplicates arr to report back in JSON form
$duplicates = [];

//loop the input arr and map to the output arr
for( $i=0; $i<count($input); $i++ ):
	//NWB 1st 4 cols are date,type,descr,value 
	$output[$i]['transactionTime'] = $input[$i][0];
	$output[$i]['type'] = $input[$i][1];
	$output[$i]['description'] = $input[$i][2];
	$output[$i]['value'] = $input[$i][3];
endfor;
//get rid of input, prob not really nec
unset($input);

/*
	GET FIXED ACCOUNTS 
*/
//look up misc cash withdrawal account for given set
$cashWithdrawalAccID = getMiscCashExpenseLine( $_REQUEST['setID'] );
//get a bank charges PL account
$bankChargesAccID = getBankMiscChargeExpenseLine( $_REQUEST['setID'] );
//get the accountID for the bank account we are processing
$bankAccountID = $_REQUEST['bankAccountID'];
//look up unallocated bank expenses
$unallocatedBankExpensesAccountID = getUnallocatedExpensesAccountID( $_REQUEST['setID'] );
//look up unallocated bank income account id
$unallocatedBankIncomeAccountID = getUnallocatedIncomeAccountID( $_REQUEST['setID'] );

//get the regular income needles
$sql = "SELECT 
	needle,
	accountID AS debitAccountID, 
	incomeAccountID AS creditAccountID 
FROM accounts.accounts_receivable 
JOIN accounts.accounts USING (accountID)
WHERE needle <>''";
$stmt = mysqli_prepare( $connection, $sql );
$execute = mysqli_stmt_execute( $stmt );
$result = mysqli_stmt_get_result( $stmt );
$regularIncomeNeedles = [];
while( $row = mysqli_fetch_assoc( $result ) ): 
	$regularIncomeNeedles[] = $row;
endwhile;
if($stmt) mysqli_stmt_close( $stmt );

//get regular payment needles
$sql = "SELECT 
	needle,
	accountID AS creditAccountID,
	expenseAccountID AS debitAccountID 
FROM accounts.accounts_payable 
JOIN accounts.accounts USING (accountID)
WHERE needle <>''";
$stmt = mysqli_prepare( $connection, $sql );
$execute = mysqli_stmt_execute( $stmt );
$result = mysqli_stmt_get_result( $stmt );
$regularPaymentNeedles = [];
while( $row = mysqli_fetch_assoc( $result ) ): 
	$regularPaymentNeedles[] = $row;
endwhile;
if($stmt) mysqli_stmt_close( $stmt );

//turn off auto commit
mysqli_autocommit( $connection, false );

//loop the output arr
$allGood = true;
for( $i=0; $i<count($output); $i++ ):
	/*
	input is a standard formatted arr of date,type,narrative,value
		nwb decode type
		C/L cash widthdrawal
		CHG bank charge
		
		D/D regular payment
		SO ?? standing order  see 10 feb to Ronaldsons
		DPC app payment
		POS card purchase

		BAC income paid electronic
		NB
			need to consider using substitution description strings, ie Sainsbury54549hhg9 => Sainsburys grocery shop
		NB2
			I don't think we need to format the value to float with 2 dec places, the input may be 123 or 123.45 but mysql will deal
		*/	
	//skip and rm empty lines
	if( empty( $output[$i]['transactionTime'] ) ):
		unset( $output[$i] );
		continue;
	endif;
	//skip and rm the header lines, look at the date for the word 'date'
	if( preg_match( "/date|time|dtg/i", $output[$i]['transactionTime'] ) ):
		unset( $output[$i] );
		continue;
	endif;

	//prepare date and value as search terms for duplicates in trans tb
	$date = date('Y-m-d', $output[$i]['transactionTime'] ); //format the search date in mysql speak
	$value = floor($output[$i]['value']); //clean up search value

	//first look for cash withdrawal
	if( $output[$i]['type'] == 'C/L' ):
		//look for duplicate in transactions tb
		$sql = "SELECT 1 
		FROM accounts.transactions 
		WHERE DATE(transactionTime)='$date' 
		AND FLOOR(`value`)=$value 
		AND debitAccountID=$cashWithdrawalAccID";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_execute( $stmt );
		mysqli_stmt_store_result( $stmt );
		if( mysqli_stmt_num_rows( $stmt )==1 ):
			//duplicate found, report it and continue
			$duplicates[] = "cash w/d duplicate: $date, $value, {$output[$i]['description']}";
			continue;
		endif;

		//else, process a cash withdrawal
		$data =[];
		$data['transactionTime'] = $output[$i]['transactionTime'];
		$data['debitAccountID'] = $cashWithdrawalAccID;
		$data['creditAccountID'] = $bankAccountID;
		$data['description'] = $output[$i]['description'];
		$data['method'] = "debit card";
		$data['value'] =  $output[$i]['value'];
		$addIt = singleTransaction( $data ); //rtns true or false
		if( $addIt ):
			//rm the row 
			unset( $output[$i] );
			continue;
		else:
			//rollback db
			mysqli_rollback( $connection );
			$allGood = false;
			$json ="{ \"errors\":\"a transaction failed, bailed on the whole lot\" }";
			break;
		endif;
		continue;
	endif;
	//next look for bank charges
	if( $output[$i]['type'] == 'CHG' ):
		//look for duplicate in transactions tb
		$sql = "SELECT 1 
		FROM accounts.transactions 
		WHERE DATE(transactionTime)='$date' 
		AND FLOOR(`value`)=$value 
		AND debitAccountID=$bankChargesAccID";
		$stmt = mysqli_prepare( $connection, $sql );
		mysqli_stmt_execute( $stmt );
		mysqli_stmt_store_result( $stmt );
		if( mysqli_stmt_num_rows( $stmt )==1 ):
			//duplicate found, report it and continue
			$duplicates[] = "bank charge duplicate: $date, $value, {$output[$i]['description']}";
			unset( $output[$i]);
			continue;
		endif;

		//process a bank charge
		$data =[];
		$data['transactionTime'] = $output[$i]['transactionTime'];
		$data['debitAccountID'] = $bankChargesAccID;
		$data['creditAccountID'] = $bankAccountID;
		$data['description'] = "Bank charge";
		$data['method'] = "EFT";
		$data['value'] =  $output[$i]['value'];
		$addIt = singleTransaction( $data );
		if( $addIt ):
			//rm the row
			unset( $output[$i] );
			continue;
		else:
			//rollback db
			mysqli_rollback( $connection );
			$allGood = false;
			$json ="{ \"errors\":\"a transaction failed, bailed on the whole lot\" }";
			break;
		endif;
	endif;

	//check income 
	if( $output[$i]['value'] > 0 ):
		//these will all have 2 transactions, 1 thro the BS, the other BS + PL	
		foreach( $regularIncomeNeedles as $regularIncomeNeedle ): 
			if( preg_match("/{$regularIncomeNeedle['needle']}/", $output['description'] ) ): 
				//we look for a needle match first because the date and value are irregular even if similar
				//look for duplicate in transactions tb
				//for income need to match +/- a few days, NSIB for example pay days differs (weekends, bh etc )
				$sql = "SELECT 1 
				FROM accounts.transactions 
				WHERE DATE(transactionTime) BETWEEN DATE_SUB('$date', INTERVAL 2 DAY) AND DATE_ADD('$date', INTERVAL 2 DAY ) 
				AND creditAccountID={$regularIncomeNeedle['creditAccountID']}
				AND debitAccountID={$regularIncomeNeedle['debitAccountID']}";
				$stmt = mysqli_prepare( $connection, $sql );
				mysqli_stmt_execute( $stmt );
				mysqli_stmt_store_result( $stmt );
				if( mysqli_stmt_num_rows( $stmt )==1 ):
					//duplicate found, report it and continue
					unset( $output[$i]);
					$duplicates[] = "regular income duplicate: $date, $value, {$output[$i]['description']}";
					continue;
				endif;

				//our needle was found in the transaction description
				$data = [];
				$data['debitAccount1ID']  = $regularIncomeNeedle['debitAccountID']; 	//BS debtors acc
				$data['creditAccount1ID'] = $regularIncomeNeedle['creditAccountID'];  //PL income
				$data['debitAccount2ID']  =	$bankAccountID;	//bank account
				$data['creditAccount2ID'] =	$regularIncomeNeedle['debitAccountID']; //reverse BS debtors acc
				$data['transactionTime']  = $output[$i]['transactionTime'];
				$data['method'] = "EFT";
				$data['value'] =  $output[$i]['value'];
				$addIt = doubleTransaction( $data );
				if( $addIt ):
					//rm the row
					unset( $output[$i] );
					continue;
				else:
					//rollback db
					mysqli_rollback( $connection );
					$allGood = false;
					$json ="{ \"errors\":\"a transaction failed, bailed on the whole lot\" }";
					break;
				endif;
			endif;
		endforeach;
		//we have an undetermined income
		$data = [];
		$data['debitAccountID']  = $unallocatedBankIncomeAccountID; //PL unalloc income acc
		$data['creditAccountID'] =	$bankAccountID; //bank account
		$data['transactionTime']  = $output[$i]['transactionTime'];
		$data['method'] = $output[$i]['type']; //TODO need to clarify what we are doing with method description ...
		$data['value'] =  $output[$i]['value'];
		$addIt = singleTransaction( $data );
		if( $addIt ):
			//rm the row
			unset( $output[$i] );
			continue;
		else:
			//rollback db
			mysqli_rollback( $connection );
			$allGood = false;
			$json ="{ \"errors\":\"a transaction failed, bailed on the whole lot\" }";
			break;
		endif;	
	endif;

	//check for reg expenses
	if( $output[$i]['value'] < 0 ):
		//loop the regular payment needles
		foreach( $regularPaymentNeedles as $regularPaymentNeedle ): 
			if( preg_match("/{$regularPaymentNeedle['needle']}/", $output['description'] ) ): 
				//look for duplicate in transactions tb
				//we look for a needle match first because the date and value are irregular even if similar
				//match +/- a few days, DD for example pay days differs (weekends, bh etc )
				$sql = "SELECT 1 
				FROM accounts.transactions 
				WHERE DATE(transactionTime) BETWEEN DATE_SUB('$date', INTERVAL 2 DAY) AND DATE_ADD('$date', INTERVAL 2 DAY ) 
				AND creditAccountID={$regularPaymentNeedle['creditAccountID']}
				AND debitAccountID={$regularPaymentNeedle['debitAccountID']}";
				$stmt = mysqli_prepare( $connection, $sql );
				mysqli_stmt_execute( $stmt );
				mysqli_stmt_store_result( $stmt );
				if( mysqli_stmt_num_rows( $stmt )==1 ):
					//duplicate found, report it and continue
					$duplicates[] = "regular payment duplicate: $date, $value, {$output[$i]['description']}";
					continue;
				endif;

				//no duplicate found, add to trans
				$data = [];
				$data['debitAccount1ID']  = $regularPaymentNeedle['debitAccountID']; 	//PL expenses acc
				$data['creditAccount1ID'] = $regularPaymentNeedle['creditAccountID'];  //BS creditors acc
				$data['debitAccount2ID']  =	$regularPaymentNeedle['debitAccountID'];	//reverse BS creditors acc
				$data['creditAccount2ID'] =	$bankAccountID; //bank account
				$data['transactionTime']  = $output[$i]['transactionTime'];
				$data['method'] = "EFT";
				$data['value'] =  $output[$i]['value'];
				$addIt = doubleTransaction( $data );
				if( $addIt ):
					//rm the row
					unset( $output[$i] );
					continue;
				else:
					//rollback db
					mysqli_rollback( $connection );
					$allGood = false;
					$json ="{ \"errors\":\"a transaction failed, bailed on the whole lot\" }";
					break;
				endif;
			endif;
		endforeach;	
		//we have an undetermined outgoing
		$data = [];
		$data['debitAccountID']  = $unallocatedBankExpensesAccountID; 	//PL unalloc expenses acc
		$data['creditAccountID'] =	$bankAccountID; //bank account
		$data['transactionTime']  = $output[$i]['transactionTime'];
		$data['method'] = $output[$i]['type']; //TODO need to clarify what we are doing with method description ...
		$data['value'] =  $output[$i]['value'];
		$addIt = singleTransaction( $data );
		if( $addIt ):
			//rm the row
			unset( $output[$i] );
		else:
			//rollback db
			mysqli_rollback( $connection );
			$allGood = false;
			$json ="{ \"errors\":\"a transaction failed, bailed on the whole lot\" }";
			break;
		endif;

	endif;

	//at this point we should have no elem in our $output arr 
	if( count($output)==0 ):
		$json ="{ \"errors\":\"there was some data not handled, bailed on the whole lot\" }";
		$allGood = false;
		mysqli_rollback( $connection );
	endif;

endfor;

// commit
if( $allGood ) mysqli_commit( $connection );

//close the connection
mysqli_close( $connection );

//return the result
echo $json;
