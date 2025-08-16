<?php
/*
	* get some server status info and print it out
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

$output = "";
$uptimeOutput = "unknown";
$formatted_restart_time = "unknown";
$load_1min  = "unknown";
$load_5min  = "unknown";
$load_15min = "unknown";

exec("uptime", $output);

if(!empty($output)):

	//we will parse the output 2x, once for uptime time and once for loading data
	preg_match("/up\s(\d{1,}).+(\d{1,}):(\d{2})/",$output[0],$match1);
	$uptime_dys = $match1[1];
	$uptime_hrs = $match1[2];
	$uptime_mn = $match1[3];
	$unixDiff = ($uptime_dys * 86400) + ($uptime_hrs * 3600) + ($uptime_mn * 60);
	$restart_time = time()-$unixDiff;
	$formatted_restart_time = date("H:i l, j F Y", $restart_time);
	$uptimeOutput = "$uptime_dys days $uptime_hrs hours $uptime_mn minutes";
	//get load data
	preg_match("/load\saverage:\s(\d.\d\d),\s(\d.\d\d),\s(\d.\d\d)/", $output[0], $match2);
	$load_1min = $match2[1];
	$load_5min = $match2[2];
	$load_15min = $match2[3];
endif;

//get server time
exec("date", $serverTime); //returns an array of 1

//get HDD free disk space
$freeDiskSpace = disk_free_space("$uploadPath"); //ie /srv/usb/
$freeMb = $freeDiskSpace/ (1024*1024);
$freeMb = number_format($freeMb);

//get HDD total disk space
$totalDiskSpace = disk_total_space("$uploadPath");
$totalMb = $totalDiskSpace/ (1024*1024);
$totalMb = number_format($totalMb);

?>

<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-microchip"></i> Brainbox status ...
	</div>

	<div class="subTitleHeader">
		<a href="index.php" >Go back</a> 
	</div>

	<main id="main" class=inputForm >

			<h3>Server uptime</h3>
			<p><?= "The server uptime is currently: $uptimeOutput" ?></p>
			<p><?= "The server was started at: $formatted_restart_time" ?></p>
			<p><?= "The server average load over 1 minute is: $load_1min" ?></p>
			<p><?= "The server average load over 5 minute is: $load_5min" ?></p>
			<p><?= "The server average load over 15 minute is: $load_15min" ?></p>

			<h3>Date and time</h3>
			<p><?= "The server time and date is: {$serverTime[0]} " ?></p>

			<h3>Network ports open</h3>
			<button id="ports-btn" >View</button>

			<h3>The php.ini file</h3>
			<p><a href="PHP-ini.php" >click</a></p>

			<h3>The Brainbox.ini file</h3>
			<p><a href="brainbox-ini.php" >click</a></p>

		<!-- snackbar -->
		<div id="snackbar" ></div>

	</main>

<?php
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>
</section>

<script>
const ep = "/tweak/tweak-ep.php";
document.addEventListener('click', async e => {
	
	if( e.target.id == 'ports-btn' ) {
		var obj = new Object();
		obj.command = "get-open-ports";
		const json = await sendFormData( ep, obj );
		if( json.errors == 'none' ) {
			var report = decodeURIComponent( json.report )
			var message = `
			<h3>Ports open</h3>
			<pre>${report}</pre>`;
			
			document.querySelector('#main').innerHTML = showWaitMessage(message);
		} else {
			showSnackBar("Could not fetch open ports", 3 );
		}
	}
	if( e.target.id == 'finish' ) {
		//reload
		document.location = document.location.pathname;
	}
});
function showWaitMessage( message ) {
	return  `<div>${message}</div>
			<div><button id="finish" class="bb-btn block colour4 textcolour5" >Finished</button></div>`
}
</script>
