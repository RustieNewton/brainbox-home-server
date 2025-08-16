<?php
/*
	lib for backup ep.php
*/
	###################################################
# functions 
###################################################

function deleteRsyncModule( $pattern ) {
	//this should be ok as apache has write perm 
	//bbx@brainbox:/$ ls -l /etc/rsyncd.conf 
	//-rw-rw-r-- 1 root www-data 2902 Jun 14 22:51 /etc/rsyncd.conf
	//sed near equivalent     sed -i '/<module id>/,+nd'

	$filepath = "/etc/rsyncd.conf"; 
	$text = file_get_contents( $filepath );
	$lines = explode( "\n", $text ); //nb this also removes \n char 
	$start = false; 
	foreach( $lines as $key => $line ):
		if( $start && preg_match("/^$/", $line ) ):
			//we found our first line and now an empty line
			unset( $lines[$key] );
			break;
		endif;

		if( strpos( $line, $pattern ) !== false ):
			unset( $lines[$key] ); //delete
			$start = true;
		endif;
	endforeach;
	//serialise the arr
	$editedContent = implode( "\n", $lines );
	//write edited lines back to src file
	$writeback = file_put_contents( $editedContent, $filepath );
	if( $writeback ):
		return true;
	else:
		return false;
	endif;

}
function addRsyncModule( $rsyncID, $moduleName, $syncPath, $hostsAllow ) {
	$filepath = "/etc/rsyncd.conf";
	$timeout = 300;
	$log = $webUIRoot . $logPath . $fafLog;  #read from ini

	$fh = fopen( $filepath, "a" );  //append mode, ie pointer starts at EOF 
	if( !$fh ) return false;
	$line1  =   "[$rsyncID_$moduleName]\n";
	$line2  =   "\t path=$syncPath\n";
	$line3  =   "\t list=false\n";
	$line4  =   "\t read only=false\n";
	$line5  =   "\t write only=true\n";
	$line6  =   "\t hosts allow=$hostsAllow\n";
	$line7  =   "\t timeout=$timeout\n";
	$line8  =   "\t log=$log\n";
	$line9  =   "\n";
	fwrite( $fh, $line1 );
	fwrite( $fh, $line2 );
	fwrite( $fh, $line3 );
	fwrite( $fh, $line4 );
	fwrite( $fh, $line5 );
	fwrite( $fh, $line6 );
	fwrite( $fh, $line7 );
	fwrite( $fh, $line8 );
	fwrite( $fh, $line9 );
	fclose( $fh );
	return true;
}
function createRsyncMirrorDir() {
    #reads local faf (friends and family) dir and creates a new dir in a sequence mirror1, mirror2, etc, returns the dir name
    $directory = "/srv/faf";
    $mirrorNum = 0;
    $mirrors = array_diff( scandir($directory), array('..', '.'));
    if( !$mirrors ) return false;
    
    #get mirror dir num
    if( count($mirrors) == 0 ):
        #no existing mirror dir
        $newMirrorDir =1; 
    else:
        #pop the last elem
        $last = array_pop( $mirrors );
        #get the last char from the dir name (mirror2 for instance)
        $num = substr( $last, 0, -1 );
        #add 1
        $mirrorNum = $num++;
    endif;

    #write a dir name
	$newMirrorDir ="mirror$newMirrorNum";
	if( mkdir("$directory/$newMirrorDir") ):
		#chown and chmod ??
		return $newMirrorDir;
	endif;

    return false;
}
function confirmWithAlice( $aliceDomain, $token, $rsyncID, $bobDomain ) {

    #hard coded var
    $aliceEp = "backup/backup-ep.php";
    $scheme = "https";
    $command= "add-faf";

    // Initializing curl
    $curl = curl_init();
        
    // Sending GET request to reqres.in server to get JSON data
    $url = "$scheme/$aliceDomain/$aliceEp?command=$command&token=$token&domain=$bobDomain&rsyncID=$rsyncID";
    curl_setopt( $curl, CURLOPT_URL, $url );
    // don't dump res to stdout, dump to var 
    curl_setopt( $curl, CURLOPT_RETURNTRANSFER, true ); 
    // Executing curl
    $response = curl_exec( $curl );
    //handle errors or ok during request or not
    if( $e = curl_error( $curl ) ) {
        echo $e;
    } else {   
        // Decoding JSON data
        $decodedData = json_decode( $response, true );  # true = array form 
    }
    
    // Closing curl
    curl_close( $curl );
    return $decodedData;
}
function insertDbSync ( $firstrun, $period, $isScrambled ) {
    global $connection;
    $sql = "INSERT INTO sync.sync ( serveruserID, firstrun, `period`, `isScrambled`, usingFaF ) 
	VALUES (?,?,?,?,?)";
    $stmt = mysqli_stmt_prepare( $connection, $sql );
    mysqli_stmt_bind( $stmt, "isiii", $_SESSION['serveruserID'], $firstrun, $period, $isScrambled, 1 );
    $execute = mysqli_stmt_exectute($stmt);
    if( !$execute ):
        return false;
    else:
        $syncID = mysqli_insert_id( $connection );
		return $syncID;
	endif;     
}
function generateAuthToken ( $len, $days ) {
    global $connection;
    $userToken = random_str( $len );
    $expiry = time() + $days * 86400; #unix
    $expiryDate = date("Y-m-d H:i:s", $expiry );
    $sql = "INSERT INTO `public`.`tokens` ( `expiryDate`, `userToken` ) VALUES (?,?)";
    $stmt = mysqli_stmt_prepare( $connection, $sql );
    mysqli_stmt_bind( $stmt, "ss", $expiryDate, $userToken );
    $execute = mysqli_stmt_exectute($stmt);
    if( !$execute ):
        return false;
    else:
		return $userToken ;
	endif;
}
function initDbFaF( $syncID, $opts ) {
    //alice can only init with a syncID from the sync.sync table, which links to her suID and her choice of rsync options 
    ##get some opts from alice, parse from a list of post var
    # $opts should be a continuous series  of valid rsync options ie "vptw";

    global $connection;
    $sql = "INSERT INTO sync.FaF ( `syncID`, `opts` ) VALUES (?,?)";
    $stmt = mysqli_stmt_prepare( $connection, $sql );
    mysqli_stmt_bind( $stmt, "is", $syncID, $opts );
    $execute = mysqli_stmt_exectute($stmt);
    if( !$execute ):
        return false;
    else:
        return true;
	endif;
}
function sendFaFRequest( $toEmail, $toName, $token ) {
	# Alice end
    global $connection;  #is this nec?
    $subject = "Alice wants to join you in intimate congress";
    $a = getArrayFromDb("SELECT `name` FROM mailserver.virtual_domains WHERE domainPriority='primary'");
    $aliceDomain = $a['name'];
    $b = getArrayFromDb("SELECT `email`,`displayName` FROM mailserver.virtual_users WHERE serveruserID={$_SESSION['serveruserID']}" );
    $fromEmail = $b['email']; #alice primary email  
    $fromName = $b['displayName']; # alice displayed name

    $emailBody ="<h3>$fromName wants to backup to your Brainbox</h3>
    <p>Click the link below</p>
    <p>For security you can only do this <strong>when you are inside your own home</strong></p>
    <p>
      <a href=\"https://brainbox/backup/confirmFaF.php?command=confirm-faf&token=$token&aliceDomain=$aliceDomain\" >
          <button>Click to accept</button>
      </a>
    </p>";

	// Now create a message
	$mail = new PHPMailer;
    #alice details
	$mail->setFrom( $fromEmail, $fromName ); # address, name 
    #bob details
	$mail->addAddress( $toEmail, $fromEmail );  # address, name 
	$mail->Subject = $subject;
	$mail->isHTML(true);
	$mail->Body = $emailBody;
	$mail->send();
	return true;
}