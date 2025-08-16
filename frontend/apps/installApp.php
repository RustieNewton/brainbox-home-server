<?php 
/*
	fetch an app from datakey.io
	input = POST data from AJAX call
	there are 6 args
		appID
		short_name
		description
		icon_path
		app_category
		theme_colour

	file is a zipped file containing HTML, js, css webapp resources, plus icons and images
		signature file
		manifest.json   // must be called manifest.json
		index.php file  //must be called index.php
		index.css    //call it anything you want
		index.js    //call it anything you want
		sw.js    //any name you like
		images/...   //dir of images and icons, referred to in manifest, incl webapp maskable icons see maskable.app

		sql file  // containing SQL command to run, to create new db and table(s)
		db.php   //helper ep for interacting with sql db 
		data.json  //optional data file for the app
		myshortname.inc   // must match shortname in manifest. include NLQ-file to be added to NLQProcessing.php at runtime
		
	the destination is /var/www/brainbox/apps/appID

	in addition to the html resources devs can and should add
		which lifestyle landingPage they are adding to
		icon, name and colour, 
		NLQ processing block in a prescribed form
		this will be an include in /inc/ to NLQProcessing.php
		SQL query to execute new db and tables

		
	when installing we need a appDir name or code
		create a new dir
		add to db table

	each lifestyle landing page will read from a table, a list of apps write the html and display with links
	MariaDB [apps]> DESC lifestyleApps;
	+--------------+-------------+------+-----+---------+----------------+
	| Field        | Type        | Null | Key | Default | Extra          |
	+--------------+-------------+------+-----+---------+----------------+
	| id           | int(4)      | NO   | PRI | NULL    | auto_increment |
	| serveruserID | int(11)     | YES  | MUL | NULL    |                |
	| groupID      | int(4)      | YES  | MUL | NULL    |                |
	| appID        | varchar(16) | YES  |     | NULL    |                |
	| short_name   | varchar(30) | YES  |     | NULL    |                |
	| description  | varchar(30) | YES  |     | NULL    |                |
	| icon_path    | varchar(50) | YES  |     | NULL    |                |
	| theme_colour | varchar(7)  | YES  |     | NULL    |                |
	| app_category | varchar(30) | YES  |     | NULL    |                |
	+--------------+-------------+------+-----+---------+----------------+

	TODO add to db first, autocommit off, if ok run fs install if ok commit db
	TODO repoPath move to brainbox.ini 
	TODO after mkdir /apps/shortname  chown rshn ?? it is created www-data:www-data 
	TODO after unpacking app.zip run sql to create db and tb for app

*/

include $_SERVER["DOCUMENT_ROOT"] . '/header.php';
include $_SERVER["DOCUMENT_ROOT"] . '/htmlHeader.php';
include $_SERVER["DOCUMENT_ROOT"] . '/navBar.php';

//get a var for each arg
foreach( $_POST as $key => $value ):
	$$key = $value;
endforeach;

/*
echo "<pre>";
var_dump($_POST);
echo "</pre>";
exit;

$sql = "INSERT INTO `$db`.`$tb` 
					(`serveruserID`,`groupID`,`appID`,`developerID`,`version`,`short_name`,`description`,`icon_path`, `theme_colour`,
					`app_category`) VALUES ( '{$_SESSION['serveruserID']}','{$_SESSION['userDefaults']['dataGroupID']}','$appID', '$developer_id',						'$version', '$short_name', '$description','$icon_path','$theme_colour','$app_category' )";
					$query = mysqli_query( $connection, $sql );
					if( $query ):
						$report .="<p>App added to database</p>";
					else:
						$report .="<p>App not added to database. Query was $sql</p>." . mysqli_error( $connection ) ;
						
					endif;
echo $report;
exit;
*/
//recontruct package file name
$packageName = "$appID.zip";
$repoPath = "https://datakey.io/server_apps/";  
$resource = $repoPath . $short_name . DIRECTORY_SEPARATOR . $packageName;
//this script is running on user's brainbox, the public key url is defined when we fetch it
$public_key = "public_key.pem"; // avail at https://datakey.io/server_apps/public_key.pem
$allGood = true;
$report = "";  //container for user report
$db = "apps";  //apps db
$tb = "lifestyleApps";  //apps tb

//fetch the package
if( $fileContents = file_get_contents( $resource ) ):

	//unpack dir is /apps, we will unpack the app.zip into /apps/shortname/ if signature verif= ok
	$unpackDir = $webUIRoot . $appsPath; // has trailing /  ie /var/www/brainbox/apps/
	$zipPackage = $unpackDir . $packageName;

	if( file_put_contents( $zipPackage, $fileContents ) ): 

		$package = new ZipArchive();

		//check the signature
		if ( $package->open( $zipPackage ) ===true ): 

			//reconstruct the zip file name we expect to find
			$appZipName = "$short_name.zip";

			//unzip the package into /apps
			$package->extractTo( $unpackDir );
			if( is_file( $unpackDir . $appZipName ) ):
				//get the zipfile into a str
				$data = file_get_contents( $unpackDir . $appZipName );  //eg /apps/brainwave.zip
			endif;

			//recontruct the expected signature filename
			$sigFile = "signature-$short_name.dat";

			if( is_file( $unpackDir . $sigFile ) ):
				//if ok get the file into a var
				$signature = file_get_contents( $unpackDir . $sigFile );
			endif;

			//fetch the datakey.io public key
			if( !$pk = file_get_contents( $repoPath . $public_key ) ):
				$allGood = false;
				$report .="<p>I could not fetch the public key</p>";
			endif;

			if( $allGood ):
				//verify signature
				$r = openssl_verify( $data, $signature, $pk, "sha256WithRSAEncryption");
				//returns 1 for ok, 0 for not ok, -1 for error
				switch( $r ):
					case '0':
						$report .= "<p>app NOT verified</p>";
						break;
					case '1':
						$report .= "<p>app signature verified</p>";
						break;
					case '-1':
						$report .= "<p>There was an error while trying to verify the app signature</p>";
				endswitch;
			endif;

		else:
			//log the problem
			$allGood = false;
			$report .="<p>I couldn't open the webapp zip file</p>";

		endif;

		//create db connection
		if( $allGood ):
			if( !$connection = mysqli_connect( $s, $u, $p ) ) $allGood = false;
		endif;

		//unpack the app.zip now we have proved the signature
		if( $allGood ):

			//create a new app parent dir name, NB this is referenced in the manifest, the browser uses it, hence not using appID which is gen by datakey
			$installDir = $unpackDir. $short_name . DIRECTORY_SEPARATOR;

			//create an app dir if not exists
			if( !is_dir( $installDir ) ):
				$report .="<p>making a new dir for the app</p>";
				if( !mkdir($installDir, 0770 ) ):
					$report .="<p>I couldn't make a new directory for your install.</p>";
					$allGood = false;
				endif;
			endif;

			if( $allGood ):

				//create a second zip obj for the app files
				$app = new ZipArchive();

				$report .= "<p>unzipping $unpackDir$appZipName </p>";
				if( $app->open( $unpackDir . $appZipName ) === true ):
					$app->extractTo( $installDir );
					$app->close();
					$report .= "<p>unzip finished</p>";	
				else:
					$allGood = false;
					$report .= "<p>unzip failed</p>";
				endif;

				if( $allGood ):

					//add to lifestyleApps table
					$sql = "INSERT INTO `$db`.`$tb` 
					(`serveruserID`,`groupID`,`appID`,`developerID`,`version`,`short_name`,`description`,`icon_path`, `theme_colour`,
					`app_category`) VALUES ( '{$_SESSION['serveruserID']}','{$_SESSION['userDefaults']['dataGroupID']}','$appID', '$developer_id',						'$version', '$short_name', '$description','$icon_path','$theme_colour','$app_category' )";
					$query = mysqli_query( $connection, $sql );
					if( $query ):
						$report .="<p>App added to database</p>";
					else:
						$report .="<p>App not added to database. Query was $sql</p>." . mysqli_error( $connection ) ;
						
					endif;

					//mv include file to /inc/
					$src = $installDir . "$short_name.inc"; 
					$dest = "$webUIRoot . $includePath" . "$short_name.inc";
					if( rename( $src, $dest ) ):  //copy(src, dest)
						$report .="<p>Include file moved to /inc dir</p>";
					else:
						$report .="<p>Include file NOT moved to /inc dir</p>";
					endif;

					//add a line to /inc/listOfIncludeFiles
					$newline = "$short_name.inc" . PHP_EOL;  //an include filename
					$includeList = $webUIRoot . $includePath . $includeIndex;  // a flat file
					if( file_put_contents( $includeList, $newline, FILE_APPEND ) ):
						$report .="<p>Include file added to include list</p>";
					else:
						$report .="<p>Include file NOT added to include list</p>";
					endif;

					//if ok rtn thanks
					$report .="<p>App install finished, check the reports above to see if it worked.</p>";

				endif;
			else:
				$report .= "<p>could not make a new directory to unzip the package from</p>";
			endif;

			//destroy the zipped app file
			if( !unlink( $unpackDir . $appZipName ) ):
				 $report .="<p>I did not remove the zipped app file</p>";
			else:
				$report .="<p>Zipped app file removed successfully</p>";
			endif;

			//destroy the signature file
			if( !unlink( $unpackDir . $sigFile ) ):
				 $report .="<p>I did not remove the signature file</p>";
			else:
				$report .="<p>Signature file removed successfully</p>";
			endif;

			//destroy package zip file
			if( !unlink( $zipPackage ) ):
				 $report .="<p>I did not remove the install package</p>";
			else:
				$report .="<p>Install package removed successfully</p>";
			endif;
		endif;

	else:
		$report .= "<p>could not save the file to /apps dir</p>";
	endif;

else:
	$report .= "<p>could not fetch the file</p>";
endif;

//print a report
echo "<div style=\"margin-left:auto;margin-right:auto; padding-top:32px;\">$report</div>";

include $_SERVER["DOCUMENT_ROOT"] . '/footer.php';

