<?php

/*
	SECURITY
	try and change the session name, but not unset the session, so the id cannot be cloned to another client whilst user is signed in
	//$session_id = uniqid('brainbox_', true);
	session_name($session_id);
*/

/*
	this is to remove new browser issue:
	Cookie “PHPSESSID” has been rejected because a non-HTTPS cookie can’t be set as “secure”, when using http
*/
//added back for security, april 2025, see security notes
ini_set('session.cookie_secure', '1'); // requires HTTPS
ini_set('session.cookie_httponly', '1'); // JS can't access the cookie
ini_set('session.cookie_samesite', 'Strict'); // enforce SameSite=Strict, [none, lax, strict]

session_start();
session_regenerate_id(true); // keep session data, but create new id for data

#redirect if user has not changed default password
if( $_SESSION['adminPassword'] ):
	header( "Location: /auth/password-warning.php");
	exit;
endif;

//get config
$PATH = '/etc/brainbox/brainbox.ini';
$ini = parse_ini_file($PATH);
// WARNING leave this, because it is assumed by all scripts
foreach($ini as $key => $val):
	$$key = $val;  // $ini[foo] = bar,  becomes $foo = bar
endforeach;
 
//if first time user redirect  to setup 
if( $ini['FIRST_TIME'] == true ): 
	header("Location: /setup/setUp-1.php");
	exit;
endif;

//for development try to force browser to reload css and js each time
// rm 27 feb 2025
// header("Cache-Control: no-store"); //The assets are downloaded every time // or "no-cache"
// header("Pragma: no-cache"); // legacy header
// header("Server: Brainbox Microserver");