<?php
/*
	for /tweak/

*/

//set the header
header("Content-Type: application/json");

//include header
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $webUIRoot . $libPath . "epFunctions.php";
include $webUIRoot. $libPath . "logFunctions.php";

$signedIn = checkSignIn(); // bool user can have all results
if(! $signedIn ) {
	echo "{ \"errors\":\"not signed in\" }";
	die();
}

//make sure there is a command
checkForCommand();

//make sure there is a db conn
$db = "services";
$stmt = null;
$connection = checkForDbConnection($ini,$db); //returns conn, or bails with json

//set debug
$debug = false;
#logging 
$LOG = $webUIRoot. $logPath . "brainbox.log";

//err reporting
error_reporting(E_ALL);         // Report all types of errors
ini_set('display_errors', 1);   //  errors in output
ini_set('log_errors', 1);       // Log errors
ini_set('error_log', $LOG);     // Send errors to your defined log file

//set default reply
$json ="{ \"errors\":\"none\" }";

switch( $_REQUEST['command'] ):	
	case "get-services":
	    $query = "SELECT service_name, author, short_description, long_description, link 
	    FROM `service_info`";
	    $result = mysqli_query($connection, $query);

	    if (!$result) {
	        $json = json_encode([
	            "errors" => "query failed",
	            "message" => mysqli_error($connection)
	        ]);
	        break;
	    }

	    $services = [];
	    while ($row = mysqli_fetch_assoc($result)) {
	        $services[] = $row;
	    }

	    $json = json_encode([
	        "errors" => "none",
	        "data" => $services
	    ]);
		break;
	case "invoke-systemd":
		#we expect a service_name and an action
		# each service has a sudoers file allowing www-data to call systemd without pwd
		# status command does not require sudo priv, start,stop, restart do

		#validate
		if( !isset($_REQUEST['service_name']) ):
			$json ="{ \"errors\":\"no service supplied\" }";
			#log it
			logIt($LOG, "Systemd call, no service supplied");
			break;
		endif;
		if( !isset($_REQUEST['action']) ):
			$json ="{ \"errors\":\"no action supplied\" }";
			#log it
			logIt($LOG, "Systemd call, no action supplied");
			break;
		endif;
		# validate the service as well, it will be a core 3P service or bbx daemon
		$sql = "
		SELECT 1 
		FROM `services`.`service_info` 
		WHERE `service_name` = '{$_REQUEST['service_name']}'";
		$res = mysqli_query($connection, $sql);
		$numOfRows = mysqli_num_rows($res);
		if($numOfRows == 0 ):
			$json ="{ \"errors\":\"no matching service\" }";
			#log it
			logIt($LOG, "Systemd call, no matching service");
			break;			
		endif;
		# validate the action
		$allowed = ["start","stop","restart","status"];
		if( !in_array($_REQUEST["action"], $allowed ) ):
			$json ="{ \"errors\":\"malformed action\" }";
			#log it
			logIt($LOG, "Systemd action requested ({$_REQUEST["action"]}) not allowed");	
			break;			
		endif;
		# complete service name before passing to systemd (prob not req)
		$service_name = "{$_REQUEST['service_name']}.service"; # complete filename

		# all ok, pass to systemd
		if( $_REQUEST['action'] == "status"):
			# status does not req sudo
			exec( "/bin/systemctl {$_REQUEST['action']} $service_name", $output );
			$report = implode("<br/>", $output);
			$json = "{ \"errors\":\"none\",  \"report\":\"$report\" }";	
		else:
			#log it
			logIt($LOG, "Systemd action requested ({$_REQUEST["action"]}) for $service_name");
			# sudoers file permits no password
			exec( "sudo /bin/systemctl {$_REQUEST['action']} $service_name");
		endif;
		break;
	case "system-control":
		//action // "shutdown" or "reboot"
		# check the user is admin
		if( strtolower($_SESSION['serverUser']) != "administrator" ):
		    $json = json_encode([
		        "errors" => "unauthorized"
		    ]);			
			#log it
			logIt($LOG, "System action requested without action - BEWARE");	
			break;
		endif;
		# validate
		if( !isset($_REQUEST["action"]) ):
		    $json = json_encode([
		        "errors" => "malformed action"
		    ]);
			#log it
			logIt($LOG, "System action requested without action - BEWARE");	
			break;
		endif;		
		$allowed = ["shutdown","reboot"];
		if( !in_array($_REQUEST["action"], $allowed ) ):
			$json = json_encode([
		        "errors" => "malformed action"
		    ]);
			#log it
			logIt($LOG, "System action requested ({$_REQUEST["action"]}) not allowed");	
			break;			
		endif;
		# start logging
		logIt($LOG, "~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~");
		
		# capture the serverUser for logging before we destroy the SESSION
		$serverUser = $_SESSION['serverUser'];

		# rm session files from /var/lib/php/sessions
		# they are all owned by www-data, perm 600
		logIt($LOG, "destroying all PHP SESSION files before system call to shutdown or reboot");
		$session_path = session_save_path();
		logIt($LOG, "session files should be in $session_path");
		if (!$session_path) {
		    $session_path = sys_get_temp_dir(); // fallback
		}
		$files = glob("$session_path/*"); //paths I assume
		foreach ($files as $file) {
		    if (is_file($file)) {
		        unlink($file);
		    }
		}

		// Clear session variables and destroy session
		$_SESSION = [];
		session_destroy();

		// Delete the session cookie server-side
		if (ini_get("session.use_cookies")) {
		    $params = session_get_cookie_params();
		    setcookie(
		        session_name(),
		        '',
		        time() - 42000,
		        $params["path"],
		        $params["domain"],
		        $params["secure"],
		        $params["httponly"]
		    );
		}

		# note - clientside PHPSESSIONID cookie cannot be destryed by js, for sec reasons
		
		# handle system request here
		if ( $_REQUEST["action"] === "shutdown") {
			$cmd = "sudo /sbin/shutdown -h now";
		} 
		elseif ( $_REQUEST["action"] === "reboot") {
			$cmd = "sudo /sbin/reboot";
		}

		$output = [];
		$return_var = 0;
		# we gave apache2 permission in /etc/sudoers.d/ see notes on server security
		exec($cmd . " > /dev/null 2>&1 &", $output, $return_var); // & puts it in background

		if ($return_var === 0) {
			#log it
			logIt($LOG, "System action {$_REQUEST["action"]} executed by $serverUser");	
		} else {
			$return = implode("\n", $output);
			$json = json_encode( ["errors" => "failed", "message" => $return ] );
			logIt($LOG, "System action {$_REQUEST["action"]} requested by $serverUser and FAILED. $return");
		}
		
		break;
	case "set-timeout":
		// timeout data recd will be in minutes
		if( !isset($_REQUEST['timeout']) || !$_REQUEST['timeout'] || $_REQUEST['timeout'] < 5 ):
			$json ="{ \"errors\":\"data error\" }";
			break;
		endif;
		//nb path is def in header.php
		$lines = file($PATH);
		foreach( $lines as &$line ):
			if( stripos( $line, "timeoutMinutes" ) !== false ):
				$line = "timeoutMinutes\t=\t{$_REQUEST['timeout']}\n";
			endif;
		endforeach;
		$content = implode("", $lines);
		//clear the file contents
		if( !file_put_contents( $PATH, $content ) ):
			$json ="{ \"errors\":\"could not write new config file after changing timeout\" }";
		endif;
		break;	
	case "run-nmap":
		/*
			Or worth trying:
			// Start output buffering
			ob_start();
			// Flush COMPLETE output of nmap
			fpassthru('/usr/bin/nmap -p 586 -sU xx.xx.xx.xx');
			// Capture output buffer contents
			$output = ob_get_contents();
			// Shutdown output buffers
			ob_end_clean();
		*/
		//if nmap is run as sudo it returns a MAC address and manufacturer, which is useful
		//nov 2022 I added apache nopasswd for /usr/bin/nmap

		//"192.168.0.1"; //FIXME should not be hardcoded, it will change
		$search_space ="255";
		$searchStr = "$routerIP-$search_space"; // $routerIP is stored in brainbox.ini the searchStr is in the form "xxx.xxx.xxx.xxx-255"
		//exec( "sudo nmap -sP $searchStr", $output );
		$stream = popen( "sudo /usr/bin/nmap -sP $searchStr", "r" );
	
		$lines = [];
		while ( !feof( $stream ) ) {
			$lines[] = fread( $stream, 1024 );
		}
		pclose($stream);

		$data =[];
		$rowIndx=0; 
		foreach( $lines as $line ) {

			if(!$line) continue;
			if(strpos($line,"Starting Nmap") !==false) continue;
			if(strpos($line,"Nmap done:") !==false) continue;

			//hostname and ip
			if( strpos( $line, "Nmap scan report for" ) !== false ):
				//echo "found nmap scan report\n";
				//ip is inside () 
				preg_match("/\d{1,3}\.\d{1,3}\.\d{1,3}.\d{1,3}/", $line, $match);
				$ip = $match[0];
				$data[$rowIndx]["ip"] = $ip;

				$host = str_replace( "Nmap scan report for ", "", $line );
				$host = str_replace( "($ip)", "", $host );
				$host = str_replace ( "\n", "", $host );
				$host = trim( $host );
				$data[$rowIndx]["host"] = $host;

			endif;

			//latency, mac, manufacturer
			if( strpos( $line, "Host is up" ) !== false):
				//there are several new lines poss
				preg_replace( "/\\n/", "<br>", $line );

				//Host is up (0.00071s latency) MAC Address: 00:0B:82:B6:55:03 (Grandstream Networks)
				preg_match("/0\.(\d)+s/", $line, $match ); // eg 0.004s 
				$latency = "Unknown latency"; #default
				if( isset($match[0]) ){
					$latency = $match[0]; #set if found
					//rm the str found, because the manfr is ALSO in (), it's easier to find this way
					$line = str_replace( "($latency latency)", "", $line );
					$data[$rowIndx]["latency"] = $latency;
				}
				
				//manufacturer
				preg_match("/\(.+\)/", $line, $match ); //next and remaining str inside ()
				$manufacturer = $match[0];
				$cleanManu = str_replace( "(", "", $manufacturer );
				$cleanManu = str_replace( ")", "", $cleanManu ); // abit clumsy, could use preg_replace()
				$data[$rowIndx]["manufacturer"] = $cleanManu;

				//mac
				preg_match("/(([0-9]|[A-F]|[a-f]){2}:){5}([0-9]|[A-F]|[a-f]){2}/", $line, $match );
				$mac = "Unknown MAC";
				if(isset($match[0])) {
					$mac = $match[0];
				}
				$data[$rowIndx]["mac"] = $mac;
				//we have collected all data for this device, adv data arr to next row
				$rowIndx++;
			endif;

		}

		//$data[] = ["host"=> "$host","ip"=> "$ip", "latency"=> $latency, "mac"=> $mac, "manufacturer"=> $manufacturer ];
		$dataJsonStr = json_encode( $data );
		$json ="{ \"errors\":\"none\", \"data\": $dataJsonStr }";

		break;
	case "get-open-ports":
		exec("sudo netstat -lntup", $output ); //perm for apache to use sudo w/out pass in sudoers
		$str = urlencode( implode("\n", $output ) );
		//return the results to client
		$json ="{ \"errors\":\"none\", \"report\":\"$str\" }";
		break;
	case "check-device":
		$sql = "SELECT 1 FROM `devices`.`devices` 
		WHERE deviceStr=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "s", $_REQUEST['deviceStr'] );
		$execute = mysqli_stmt_execute( $stmt );
		$res = mysqli_stmt_get_result( $stmt );
		if( !$res ):
			$json = jsonDbError();
		else:
			$json = parseData( $res ); 	
		endif;
		break;
	case "add-device":
		// generate db query
		$sql = "INSERT INTO `devices`.`devices`
		( `description`,`maker`,`model`,`deviceStr` ) 
		VALUES ( ?,?,?,? )";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "ssss",  $_REQUEST['description'], $_REQUEST['maker'], 
		$_REQUEST['model'], $_REQUEST['deviceStr'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$sqlError = jsonDbError();
		endif;
		break;
	case "delete-device":
		$sql = "DELETE FROM `devices`.`devices` WHERE deviceStr=?";
		$stmt = mysqli_prepare( $connection ,$sql );
		mysqli_stmt_bind_param( $stmt, "s", $_REQUEST['deviceStr'] );
		$execute = mysqli_stmt_execute( $stmt );
		if( !$execute ):
			$json = jsonDbError();
		endif;
		break;
	//logs
	case "get-log-list":
		//use scandir
		//rtn an JSON list of log paths
		$logs = array_slice( scandir("./logs"), 2 ); //list of file names only
		//numbered 1 dim arr of file names
		$data = json_encode($logs);
		$json = "{ \"errors\": \"none\", \"data\": $data }";
		break;
	case "get-log-content":
		//data recd = log filename of the log

		# allow only admin user to view
		checkForAdminUser(); //exit if not administrator with json err "unauth"

		//validate logPath
		if( !$_REQUEST['filename'] ):
			$json = "{ \"errors\": \"no log filename supplied\"}";
			break;
		endif;
		
		//create relative real filepath
		$realpath = "./logs/{$_REQUEST['filename']}";
		//get log contents
		$contents = file_get_contents($realpath);
		//check for empty file
		if( strlen($contents) < 10 ):
			$json = "{ \"errors\":\"empty file\" }";
		else:
			//URL encode, nb must use rawurlencode() not urlencode, otherwise space char handling goes awry and does not work with javascript decodeURIComponent()
			$encodedContents = rawurlencode( $contents ); 
			//write file contents to JSON data str
			$json = "{ \"errors\":\"none\", \"data\":\"$encodedContents\" }";
		endif;
		break;
	default:
		# we could log unexpected req IP
		die();

endswitch;

if($stmt) mysqli_stmt_close( $stmt );
//close the connection
if( $connection ) mysqli_close( $connection );
//return the result
echo $json;
