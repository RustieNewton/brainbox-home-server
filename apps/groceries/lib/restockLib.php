<?php
# sandbox file for learning algo
/*
    Key is daily usage rate DUR
    DUR = quantity/ days between purchases
    DUR is stored in core table as dailyUsageRate DOUBLE(20,16) def = 100.0000000000000000
    DUR has unit usageRateUnits ENUM("g","ml","item")

    restock date = purchase date + purchased quantity/ DUR

    TRAINING
    the idea is to optimise DUR from random starting value
    the training process is to run the function on historic data
    by iterating over the data and using a crude gradient descent model to tweak the value up or down
    
    TESTING 
    1 write the training model and run for a single core item that is used regularly
    2 then run the training model for all core items

    USAGE
    when a user purchases an item the DUR is updated to take account of the latest purchase, 
    on the assumption that the item is purchased because it is low or gone

    SMART START
    the restock date is used in the smart start feature, it collects all items with a restock date in the shopping window

    USER INTERACTION to create new data
        a user could add helpful info such as frequency ...
        I buy this weekly monthly occaisonally never annually (celebration)
        not this week adds a week to the restock date in the core tb

    ON SMART START REQUEST
        query all core items with a restock date NOT NULL && less than curr date + window 
        set restock date NULL if 
        we should add
        so return items which may have PASSED THEIR USE BY DATE
    these items may have run out
    these items may have gone off
    what about choices based on 
        recipes you have saved
        a menu plan for the week
        you liked that => you might like this

    new feature added March 2023
        random choices (tik tok)

*/

//THE REAL MCCOY
function setRestockParams( $item ) {

    //$item is an array of 2 ints, the first is purchaseID, the second is coreID

    global $connection, $debugging, $LOG;
    if( $debugging ) logIt( $LOG, "setRestockParams() running ");

    //get the current purchase data
    $currentPurchase = getPurchaseData( $item[0] );

    //get last purchase data for this core item
    $previousPurchase = getLastCorePurchase( $item[1] );
    if( $previousPurchase == false ):
        logIt( $LOG, "there is no previous purchase for item with core id {$item[1]}" );
        return false; //no prev purchase
     endif;

    //get restock data for this core item
    $restockData = getRestockData( $item[1] ); 
    /*
     { 
        ["dailyUsageRate"]=> float(14.74940301263) 
        ["defaultSize"]=> int(120)
        ["restockDate"] => str(2023-04-01)
     }
    */
    //get the trained/saved usage rate
    $oldDUR = $restockData['dailyUsageRate'];
    if( $debugging ) logIt( $LOG,  "old dur = $oldDUR" );

    $defaultSize = $restockData['defaultSize'];

    //get usage rate implied by this purchase
    $currentDUR = calcLatestUsageRate( $previousPurchase, $currentPurchase, $defaultSize );
    if( $debugging ) logIt( $LOG,  "newest dur is $currentDUR" );

    $relativeDistance = getRelativeDistance( $currentDUR, $oldDUR );
    if( $debugging ) logIt( $LOG,  "relative distance in % (0-1) between old and new DUR is $relativeDistance" );

    $direction = getDirection( $oldDUR, $currentDUR );
    if( $debugging ) logIt( $LOG,  "direction to nudge old DUR is $direction" );

    $absDistance = getAbsoluteDistance( $currentDUR, $oldDUR );
    if( $debugging ) logIt( $LOG,  "absolute diff between old and new DUR is $absDistance ");

    $factor = getGradientDescFactor( $relativeDistance );
    if( $debugging ) logIt( $LOG,  "factor to nudge the old dur by is $factor" );

    //calc new daily rate using grad desc factor and old daily rate
    $newDUR = calcNewDUR( $oldDUR, $absDistance, $direction, $factor );
    if( $debugging ) logIt( $LOG,  " new DUR using grad desc (nudge) factor,size and dir of nudge and old daily rate is $newDUR" );

    //calc new restock date using new rate and current purch quantity
    $newRestockDate = calculateRestockDate( $currentPurchase, $newDUR, $defaultSize );
    if( $debugging ) logIt( $LOG,  " new restock date is $newRestockDate " );

    // //save the new DUR and restock date
    $save = updateCoreTable( $newDUR, $newRestockDate, $item[1] );
    if( $save ):
        logIt( $LOG, "new DUR calculated and saved");
        return true;
    else:
        logIt( $LOG, "core tb not updated for new DUR and restock date");
        return false;
    endif;
}
function getPurchaseData( $purchaseID ) {
    global $connection, $debugging, $LOG;

    if( $debugging ) logIt( $LOG, "getting current purchase measures");

    //return an arr
    $sql = "SELECT `purchaseID`, `coreID`,`itemID`,`purchaseDate`,`isPack`,`q`,`ipp`,`iw`,`iv`,`il`,
    `core`.`defaultSize`,`sections`.`methodID` as `pm` 
    FROM `purchases` 
    JOIN `core` USING (`coreID`)
    JOIN `sections` USING (`sectionID`)
    WHERE `purchaseID` =?";
    $stmt = mysqli_prepare( $connection, $sql );
    mysqli_stmt_bind_param( $stmt, "i", $purchaseID );
    mysqli_stmt_execute( $stmt );
    $result = mysqli_stmt_get_result( $stmt );
    $row = mysqli_fetch_assoc( $result );
    return $row;
}
function getLastCorePurchase( $coreID ) {

    global $connection, $debugging, $LOG;

    if( $debugging ) logIt( $LOG, "getting last purchase with same core item");
    //nb we have already confirmed the curr purchase, we need the prev purchase, use LIMIT 1 OFFSET 1 (ie start at 2 for 1 row) 
    $sql = "SELECT `purchaseID`, `coreID`,`itemID`,`purchaseDate`,`isPack`,`q`,`ipp`,`iw`,`iv`,`il`,
    `core`.`defaultSize`,`sections`.`methodID` as `pm` 
    FROM `purchases` 
    JOIN `core` USING (`coreID`)
    JOIN `sections` USING (`sectionID`)
    WHERE `core`.`coreID` =?
    ORDER BY `purchaseDate` DESC 
    LIMIT 1 OFFSET 1";
    $stmt = mysqli_prepare( $connection, $sql );
    mysqli_stmt_bind_param( $stmt, "i", $coreID );
    mysqli_stmt_execute( $stmt );
    $result = mysqli_stmt_get_result( $stmt );
    $row = mysqli_fetch_assoc( $result );
    //null result
    if( $row === null ) return false;
    //no results
    if( count($row) == 0 ) return false;
    //else
    return $row;   
}
function getRestockData($coreID) {
    global $connection, $debugging, $LOG;

    if( $debugging ) logIt( $LOG, "getting restock data, DUR, defaultSize, restock date from core tb");

    $sql = "SELECT `dailyUsageRate`,`defaultSize`,`restockDate` FROM `core` WHERE `coreID` =?";
    $stmt = mysqli_prepare( $connection, $sql );
    mysqli_stmt_bind_param( $stmt, "i", $coreID );
    mysqli_stmt_execute( $stmt );
    $result = mysqli_stmt_get_result( $stmt );
    $row = mysqli_fetch_assoc( $result );
    return $row;
}
function calcLatestUsageRate( $previousPurchase, $currentPurchase, $defaultSize ) {
    global  $debugging, $LOG;

    if( $debugging ) logIt( $LOG, "calclating new DUR using quantity of previous purchase, and how long since that purchase ");

    //calc total quat of the purchase, default size is in case
    $tq = calcTotalQuantity( $previousPurchase, $defaultSize );
    if( $debugging ) logIt($LOG, "prev purchase total quantity was $tq ");

    //days = current purchase date - last purchase date
    $days = calculateDateInterval( $previousPurchase['purchaseDate'], $currentPurchase['purchaseDate'] );
    if( $debugging ) logIt($LOG," days since last purchase is $days");

    //return err if days =0
    if( $days == 0 ) return false;

    // latest usage rate = q / days
    $latestDUR = $tq / $days;

    return $latestDUR;
}
function calcTotalQuantity( $purchaseData, $defaultSize ) {
    global $debugging, $LOG;

    if( $debugging ) logIt( $LOG, "calclating total quantity of purchase");

    //default size is fallback item weight or volume if the tb doesn't record one
    // eg => we have bought a bag of 6 apples and not recorded the weight
    $q = $purchaseData['q']; 
    $iw = $purchaseData['iw'];
    $iv = $purchaseData['iv'];
    $il = $purchaseData['il'];
    $ipp = $purchaseData['ipp'];
    $isPack = $purchaseData['isPack'];
    $pm = $purchaseData['pm'];

    //$q * $iw  or $q * $iv  or $q * $pw  or 
    if( $pm == 4 || $pm == 5 ):
        //measure is w, no given w, use default weight
        if( $isPack ):
            return $q * $ipp * $defaultSize;
        else:
            return $q * $defaultSize;
        endif;
    elseif( $pm == 8 || $pm == 9 ):
        //we have items with no measures, such as newspaper, sunglasses, flowers
        if( $isPack ):
            return $q * $ipp;
        else:
            return $q ; //ie x 1
        endif;
    elseif( $iw ):
        if( $isPack ):
            return $q * $ipp * $iw;
        else:
            return $q * $iw;
        endif;
    elseif( $iv ):
        if( $isPack ):
            return $q * $ipp * $iv;
        else:
            return $q * $iv;
        endif;
    elseif( $il ):
        if( $isPack ):
            return $q * $ipp * $il;
        else:
            return $q * $il;
        endif;
    else:
        return false; //we ran out of options
    endif;
}
function calculateDateInterval( $previousPurchase, $currentPurchase ) {
    global $debugging, $LOG;
    if( $debugging ) logIt($LOG, "getting date interval between current and last purchase");

    //get some date obj    
    $previousObj = date_create( $previousPurchase );
    $currentObj  = date_create( $currentPurchase ); // eg YYYY-MM-DD, or YYYY-MM-DD HH:MM:SS
    //calc diff
    $intervalObj = date_diff( $previousObj, $currentObj );
    //format the diff
    $interval = $intervalObj->format('%a');
    if( $debugging ) logIt($LOG, "result is $interval");
    return $interval;
}
function getDirection( $oldDUR, $currentDUR ) {
    global $debugging, $LOG;
    //get the direction we need to nudge the old DUR
    if( $debugging ) logIt($LOG, "getting the direction to nudge");
    if( $currentDUR > $oldDUR ) return 1;
    return -1;
}
function getRelativeDistance( $currentDUR, $oldDUR ) {
    global $debugging, $LOG;
    //return a percentage diff
    if( $debugging ) logIt($LOG, "getting the relative distance between old and new DUR");
    return abs( $currentDUR - $oldDUR  ) / $oldDUR ;
}
function getAbsoluteDistance( $currentDUR, $oldDUR ) {

    global $debugging, $LOG;
    if( $debugging ) logIt($LOG, "getting the absolute distance between old and new DUR");
    $abs = abs( $currentDUR - $oldDUR );
    if( $debugging ) logIt($LOG, "it is $abs");

	return $abs;
}
function getGradientDescFactor( $relativeDistance ) {
    global $debugging, $LOG;
    if( $debugging ) logIt($LOG, "getting the relevant gradient desc factor");

    $defaultFactor = 0.5;

    //an array of percentage abs diff, with corresponding nudge factor
    $factors = [ 
        [0.05, 0.10], 
        [0.10, 0.10], 
        [0.15, 0.20],
        [0.20, 0.25], 
        [0.30, 0.25], 
        [0.40, 0.30], 
        [0.50, 0.35], 
        [0.70, 0.40], 
        [0.90, 0.45] 
    ];
    for( $i=0; $i<COUNT( $factors ); $i++ ){
        if( $relativeDistance < $factors[$i][0] ) {
            //return the corresp factor
            if( $debugging ) logIt( $LOG, "using this gradient desc factor, {$factors[$i][1]}" );
            return $factors[$i][1];
        }
    }
    //if the abs diff is greater than or equal to 100%, let's just adj by 50% of the difference in all cases
    if( $debugging ) logIt( $LOG, "abs diff is greater than or equal to 100%; using default factor of $defaultFactor" );
    return $defaultFactor;
}
function calcNewDUR( $oldDUR, $absDistance, $direction, $factor ) {
    global $debugging, $LOG;

    //new rate = old rate + ( factor * abs distance * direction )
    if( $debugging ) logIt($LOG, "calculating new DUR");
    $newDUR = $oldDUR + ( $factor * $absDistance * $direction );

    if( $debugging ) logIt($LOG, "it is $newDUR");
    return $newDUR;
}
function calculateRestockDate( $currentPurchase, $newDUR, $defaultSize ) {

    global $debugging, $LOG;
    if( $debugging ) logIt($LOG, "calculating restock date");

    $currentPurchaseDateObj = date_create( $currentPurchase['purchaseDate'] );
    $tq = calcTotalQuantity( $currentPurchase, $defaultSize );
    if( $debugging ) logIt($LOG, "total purchase quantity is $tq");

    $daysInteger = round( $tq / $newDUR );
    if( $debugging ) logIt( $LOG, "the purchased quantity will last $daysInteger days at a daily usage rate of $newDUR");

    $intervalObj = date_interval_create_from_date_string("$daysInteger days");
    //can do it with date("YYYY-MM-DD", datetostr("+))
    $restockDateObj = date_add( $currentPurchaseDateObj, $intervalObj );
    $restockDate = $restockDateObj->format("Y-m-d");
    if( $debugging ) logIt( $LOG, "it will run out on $restockDate at the new DUR ");

    return $restockDate;
}
function updateCoreTable( $DUR, $restockDate, $coreID ) {
    global $connection, $debugging, $LOG;

    if( $debugging ) logIt( $LOG, "updating core tb for new DUR and restock date");
    $sql = "UPDATE `core` 
    SET `dailyUsageRate`=?, 
    `restockDate`=? 
    WHERE `coreID`=?";
    $stmt = mysqli_prepare( $connection, $sql );
    mysqli_stmt_bind_param( $stmt, "dsi", $DUR, $restockDate, $coreID );
    $execute = mysqli_stmt_execute( $stmt );
    if( $execute ) return true;
    return false;
}
