<?php
/*
	HEADER list of functions 
		getPettyCashAccount( $setID )
		getMiscCashExpenseLine( $setID )	
		getGroceryExpenseLine( $setID )	
		getShareholderFundsAccountID( $setID )
		getRevaluationAccountID( $setID ) 
		singleTransaction( $data )
		doubleTransaction( $data )
		getUnallocatedIncomeAccountID( $setID )
		getUnallocatedExpensesAccountID( $setID )

    accounts db functions

	1 pay an expense on tick  singleTansaction()
            debit the PL account line
            credit the creditor acc
	2 pay an expense with petty cash singleTransaction()
            debit the PL expense acc
            credit the PL misc cash purchases acc
	3 pay an expense by bank/other payment method doubleTransaction( $contract )
		1 book the cost 
		    debit the PL account line
		    credit the creditor acc
		2 make the payment
		    credit the bank account
		    debit the creditor account
	11  book income (salary, gov, one off, hay, michael ) singleTransaction()
		debit BS bank account
		credit PL income acc
	4 book a customer sale on tick singleTransaction()
            debit customer account line
            credit PL line
	5 book a customer sale with cash  singleTransaction()
            debit bank acc
            credit PL sales acc
	6 book a customer sale with payment method  doubleTransaction( $contract )
		1 book the sale 
		    debit the BS customer acc
		    credit PL sales acc
		2 make the payment
		    credit BS customer acc
		    debit bank account
	7 purchase an asset for cash singleTransaction()
		debit BS asset account
		credit BS cash at hand
	purchase an asset with bank/other payment method
		debit BS asset account
		credit BS cash at bank
	purchase an asset on credit
		debit BS asset account
		credit BS creditor acc, accounts payable LT

	8  sell an asset with bank/other payment system 2 transactions, 4 accounts TODO 
		credit BS asset account
		debit BS cash at bank
		debit BS accum depreciation
		debit PL loss on sale, or credit PL profit on sale
 
	8  sell an asset for cash
		credit BS asset account
		debit BS cash in hand
		debit BS accum depreciation
		debit PL loss on sale, or credit PL profit on sale

	write off an asset (recycle, give away, donate )
		credit BS asset account
		debit BS accum depreciation
		debit PL loss on disposal

	9  depr an asset
		debit PL depreciation charge
		credit BS accum depreciation for the asset

	10  revalue an asset up
		debit BS asset account
		credit BS revalation surplus (shareholder funds)

	revalue an asset down, which has prev been revalued UP...! so much that all the prev surplus needs to be reversed

		dr BS curr Revaluation Surplus	20,000	
		dr PL Impairment Losses		7,648	
		cr BS asset acc				20,000
		cr Accumulated Impairment Losses	7,648

TODO
VAT
journal entries
set up entries
closing books
handle trial balance
handle reading a meter, calc a charge, book it to accounts

*/
/* nb transaction function requires setID to fetch user, but is not entered into transactions tb */
function singleTransaction( $data ) {
	/*
		data = 
			debitAccountID
			creditAccountID
			value
			description
			method optional default NULL
			comment optional  default 'none'
			type optional default TRANSACTION
			transactionTime optional default = now
	*/

   global $connection;
	//set optional data
   $transactionTime = ( isset( $data['transactionTime'] ) ) ? $data['transactionTime'] : date("Y-m-d H:i:s");
	$method = ( !empty( $data['method'] ) ) ? $data['method'] : 'NULL' ;
	$comment = ( !empty($data['comment']) ) ? $data['comment'] : 'NULL';
	$type = ( !empty($data['type']) ) ? $data['type'] : "TRANSACTION";

	//get something for enteredBy, get serveruserID if user is signed in, else administrator
	if( isset($_SESSION['serveruserID']) ):
	 	 $enteredBy = $_SESSION['serveruserID'];
	else:
		 $result = mysqli_query($connection, "SELECT `serveruserID` FROM `pwd`.`users` WHERE `serverUser`='administrator'" );
		 $arr = mysqli_fetch_assoc($result);
		 $enteredBy = $arr['serveruserID'];
	endif;

   //prepare the transaction
   $sql = "INSERT INTO accounts.transactions 
   (`debitAccountID`,`creditAccountID`,`enteredBy`,`description`,`transactionTime`,`value`,`comment`,`method`,`type`) 
   VALUES (?,?,?,?,?,?,?,?,?)";
   $stmt = mysqli_prepare( $connection ,$sql );
   mysqli_stmt_bind_param( $stmt, "iiissssss", $data['debitAccountID'], $data['creditAccountID'],
   $enteredBy, $data['description'], $transactionTime, $data['value'], $comment, $method, $type );
   $execute = mysqli_stmt_execute( $stmt );
   $error = mysqli_error($connection);
   mysqli_stmt_close( $stmt );

   if( $execute ):
        return true;
   else:
        return $error;
   endif;
}

/* nb transaction function requires setID to fetch user, but is not entered into transactions tb */
function doubleTransaction( $data ) {
	/*
		data = 
			debitAccount1ID
			creditAccount1ID
			debitAccount2ID
			creditAccount2ID
			value
			description
			method optional default NULL
			comment optional  default 'none'
			type optional default TRANSACTION
			transactionTime optional default = now
	*/
   global $connection;
	//nb don't set auto commit off in this function, it may be called as part of a script doing its own conn thing
	
	//set optional data
   $transactionTime = ( !empty( $data['transactionTime'] ) ) ? $data['transactionTime'] : date("Y-m-d H:i:s");
	$method = ( !empty( $data['method'] ) ) ? $data['method'] : 'NULL' ;
	$comment = ( !empty($data['comment']) ) ? $data['comment'] : 'NULL';
	$type = ( !empty($data['type']) ) ? $data['type'] : "TRANSACTION";
	
	//get something for enteredBy, get serveruserID if user is signed in, else administrator
	if( isset($_SESSION['serveruserID']) ):
	 	 $enteredBy = $_SESSION['serveruserID'];
	else:
		 $result = mysqli_query($connection, "SELECT `serveruserID` FROM `pwd`.`users` WHERE `serverUser`='administrator'" );
		 $arr = mysqli_fetch_assoc($result);
		 $enteredBy = $arr['serveruserID'];
	endif;

	 
   $sql = "INSERT INTO `accounts`.`transactions` 
   (`debitAccountID`,`creditAccountID`,`enteredBy`,`value`,`description`,`transactionTime`,`comment`,`method`,`type`) 
   VALUES (?,?,?,?,?,?,?,?,?)";
   $stmt = mysqli_prepare( $connection ,$sql );
    
   //book 1st transaction
   mysqli_stmt_bind_param( $stmt, "iiidsssss", $data['debitAccount1ID'], $data['creditAccount1ID'], $enteredBy, 
   $data['value'], $data['description'], $transactionTime, $comment, $method, $type );
   $executeA = mysqli_stmt_execute( $stmt );
	if( !$executeA ):
	   $error = mysqli_error($connection);
	   mysqli_stmt_close( $stmt );
	 	return $error;
	endif;
	 
   //book 2nd trans
	mysqli_stmt_bind_param( $stmt, "iiidsssss", $data['debitAccount2ID'], $data['creditAccount2ID'], $enteredBy, 
	$data['value'], $data['description'], $transactionTime, $comment, $method, $type );  
   $executeB = mysqli_stmt_execute( $stmt );
	if( !$executeB ):
		//get the db error
	   $error = mysqli_error($connection);
	   mysqli_stmt_close( $stmt );		
	 	return $error;
   endif;

   mysqli_stmt_close( $stmt );
	return true;
	
}

function getRevaluationAccountID( $setID ) {

   global $connection;
   $line1= "household equity";
   $line2 = "funds";
	$sql ="SELECT accountID 
	FROM accounts.accounts 
	JOIN accounts.templates USING(templateID) 
	WHERE 
		line1='$line1' 
		AND line2='$line2' 
		AND setID=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, "i", $setID );
	$execute = mysqli_stmt_execute( $stmt );
	$res = mysqli_stmt_get_result( $stmt );
	$row = mysqli_fetch_assoc($res);

	if($row) return $row['accountID'];
	return false;

}
function getShareholderFundsAccountID( $setID ) {

   global $connection;
   $line1= "household equity";
   $line2 = "funds";
	$sql ="SELECT accountID 
	FROM accounts.accounts 
	JOIN accounts.templates USING(templateID) 
	WHERE 
		line1='$line1' 
		AND line2='$line2' 
		AND setID=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, "i", $setID );
	$execute = mysqli_stmt_execute( $stmt );
	$res = mysqli_stmt_get_result( $stmt );
	$row = mysqli_fetch_assoc($res);

	if($row) return $row['accountID'];
	return false;

}

function getUnallocatedExpensesAccountID( $setID ) {

   global $connection;
   $header = "expenses";
   $line1= "misc";
   $line2 = "unallocated bank transactions";
	$sql ="SELECT accountID 
	FROM accounts.accounts 
	JOIN accounts.templates USING(templateID) 
	WHERE 
		header='$header' 
		AND line1='$line1' 
		AND line2='$line2' 
		AND setID=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, "i", $setID );
	$execute = mysqli_stmt_execute( $stmt );
	$res = mysqli_stmt_get_result( $stmt );
	$row = mysqli_fetch_assoc($res);

	if($row) return $row['accountID'];
	return false;

}
function getUnallocatedIncomeAccountID( $setID ) {

   global $connection;
   $header = "income";
   $line1= "misc";
   $line2 = "unallocated bank transactions";
	$sql ="SELECT accountID 
	FROM accounts.accounts 
	JOIN accounts.templates USING(templateID) 
	WHERE 
		header='$header' 
		AND line1='$line1' 
		AND line2='$line2' 
		AND setID=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, "i", $setID );
	$execute = mysqli_stmt_execute( $stmt );
	$res = mysqli_stmt_get_result( $stmt );
	$row = mysqli_fetch_assoc($res);

	if($row) return $row['accountID'];
	return false;

}

function getGroceryExpenseLine( $setID ) {

   global $connection;
	$line1 = 'food and drink';
	$line2 = 'groceries';
	$sql ="SELECT accountID 
	FROM accounts.accounts 
	JOIN accounts.templates USING(templateID) 
		WHERE line1='$line1' 
		AND line2='$line2' 
		AND setID=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, "i", $setID );
	$execute = mysqli_stmt_execute( $stmt );
	$res = mysqli_stmt_get_result( $stmt );
	$row = mysqli_fetch_assoc($res);

	if($row) return $row['accountID'];
	return false;

}
//PL cash expenses - write off cash withdrawals here
function getMiscCashExpenseLine( $setID ) {

   global $connection;
	$line1 = 'misc';
	$line2 = 'unallocated cash payments';
	$sql ="
		SELECT accountID
		FROM accounts.accounts 
		JOIN accounts.templates USING(templateID) 
		WHERE line1='$line1' 
		AND line2='$line2' 
		AND setID=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, "i", $setID );
	$execute = mysqli_stmt_execute( $stmt );
	$res = mysqli_stmt_get_result( $stmt );
	$row = mysqli_fetch_assoc($res);

	if($row) return $row['accountID'];
	return false;

}
//PL misc bank charges
function getBankMiscChargeExpenseLine( $setID ) {

   global $connection;
	$line1 = 'banking';
	$line2 = 'misc charge';
	$sql ="
		SELECT accountID
		FROM accounts.accounts 
		JOIN accounts.templates USING(templateID) 
		WHERE line1='$line1' 
		AND line2='$line2' 
		AND setID=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, "i", $setID );
	$execute = mysqli_stmt_execute( $stmt );
	$res = mysqli_stmt_get_result( $stmt );
	$row = mysqli_fetch_assoc($res);

	if($row) return $row['accountID'];
	return false;

}
//BS cash in hand
function getPettyCashAccount( $setID ) {

   global $connection;
   $line1 = 'cash';
   $line2 = 'cash at hand';
	$sql ="SELECT accountID,line1,line2 
	FROM accounts.accounts 
	JOIN accounts.templates USING (templateID) 
	WHERE line1='$line1' 
	AND line2='$line2' 
	AND setID=?";
	$stmt = mysqli_prepare( $connection, $sql );
	mysqli_stmt_bind_param( $stmt, "i", $setID );
	$execute = mysqli_stmt_execute( $stmt );
	$res = mysqli_stmt_get_result( $stmt );
	$row = mysqli_fetch_assoc($res);

	if($row) return $row['accountID'];
	return false;
}
