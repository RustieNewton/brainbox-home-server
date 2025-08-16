<?php

##  convert SQL datetime format to iCal format
function SQLtoICAL ($date) {
	$yr = substr($date,0,4); //start at posn 0 for 2 char
	$mt = substr($date,5,2); //ps 5 for 2 char
	$dy = substr($date,8,2);
	$hr = substr($date,11,2);
	$mn = substr($date,14,2);
	$se = substr($date,17,2);

	$iCalDate = $yr.$mt.$dy.'T'.$hr.$mn.$se.'Z';  // NOTE timezone hardcoded

	return $iCalDate;
}

##  convert iCal datetime format to SQL format
function ICALtoSQL ($date) {
	$yr = substr($date,0,4); 
	$mt = substr($date,4,2); 
	$dy = substr($date,6,2);
	$hr = substr($date,9,2);
	$mn = substr($date,11,2);
	$se = substr($date,13,2);
	$tz = substr($date,15,1); //NOTE not curr used

	$sqlDate = $yr.'-'.$mt.'-'.$dy.' '.$hr.':'.$mn.':'.$se;  // NOTE timezone omitted at present

	return $sqlDate;
}

