<?php
/*

	utility functions
	meter readers

*/
/*

	//I will always pass depth, even if the reading is from a sensor and meas from the top

	//depth in cm
	horizontalCylinder
	verticalCyclinder
	rectangularPrizm
	horizontalOval
	verticalOval
	horizontalCapsule
	verticalCapsule
	     _____________
	    /		  			\
	   /		  			 \ 
	  /		  			  \
	 /		     				\
	|_____________________\	
	|		      			 |
	\		     				/
	 \		    			  /
	  \		   		 /
	   \______________/
	my capsule tank
	//oil vol function assumes the oil tank is 0.9*1.25 at the base, 
	//incr to 1.05*1.5 at h of 0.62m
	https://www.calculatorsoup.com/calculators/construction/tank.php

*/

$diameter = 125;
$length = 124;

//vol of heating oil for given depth
function convertDepthToVol( $fillDepth, $length, $diameter, $shape ) {

	$f= $fillDepth; 
	//tank dimensions
	$r = $diameter/2;  //capsule and cylinder
	$l = $length;  //length of straight edges capsule and cylinder
	//$w = $dimensions['w']; //width rect prizm

	switch($shape):

		case "horizontalCylinder":
			
			if( $f< $r ):
				//fill height is LESS than half full
				//vol = the circular segment
				$m = $r - $f; //m = dist between oil level and half way 
				$theta = 2 * acos ( $m/$r ); // arc cosine (radians) in PHP 
				$vol = 0.5 * ($r**2) * ( $theta - sin( $theta ) ) * $l;  

			else:
				//fill height is MORE than half full

				//vol = vol(whole tank) - vol(top empty segment)
				$m = $f- $r; //m = dist between oil level and half way 
				$theta = 2 * acos ( $m/$r ); // arc cosine (radians) in PHP 
				$V_segment = 0.5 * ($r ** 2) * ( $theta - sin( $theta ) ) * $l;   //sinc() PHP sine function
				$V_tank = M_PI * $l * ($r ** 2);  //pi const $r ** 2 is r squared
				$vol = $V_tank - $V_segment;

			endif;
			break;

		case "verticalCylinder":
			$vol = M_PI * ($r**2) * $f; 

			break;

		case "horizontalCapsule":
			//v(sphere) = 4/3 * pi * r * r * r (r cubed)
			//v(capsule) = pi * r * r * (4/3r + a) a = height of capsule section
			if( $f< $r ):
				//less than half full
				//calc the caps
				$n = $f;
				$V_cap = 1/3 * M_PI * $n**2 * ((3*$r) - $n );
				//https://en.wikipedia.org/wiki/Spherical_cap

				//calc the cylinder
				$m = $r - $f; //m = dist between oil level and half way 
				$theta = 2 * acos ( $m/$r ); // arc cosine (radians) in PHP 
				$V_cylinder = 0.5 * ($r**2) * ( $theta - sin( $theta ) ) * $l;  
				$vol = $V_cap + $V_cylinder;

			else:
				//more than half full
				//calc the end caps
				//need distance from the tank top to the oil level, ie $m
				$n = $h - $f;
				$V_cap = 1/3 * M_PI * $n**2 * ((3*$r) - $n );
				//https://en.wikipedia.org/wiki/Spherical_cap
				$V_sphere = 4/3 * M_PI * $r**3; 
				$V_ends = $V_sphere - $V_cap;

				//add in the horiz cylinder
				$m = $f- $r; //n = dist between oil level and half way 
				$theta = 2 * acos ( $m/$r ); // arc cosine (radians) in PHP 
				//vol = vol(whole tank) - vol(top empty segment)
				$V_segment = 0.5 * ($r ** 2) * ( $theta - sin( $theta ) ) * $l;   //sinc() PHP sine function
				$V_tank = M_PI * $l * ($r ** 2);  //pi const $r ** 2 is r squared
				$V_cylinder = $V_tank - $V_segment;
				
				$vol = $V_cylinder + $V_ends;

			endif;
			break;

		case "verticalCapsule":
			//a = vertical straight edge length
			//r = radius of sphere 
			//d = fill depth
			//if d < r  we are inside the bottom cap, calc a spherical cap only


			//if d > r but less than r+a  ie less than 1/2 full calc whole cap plus vertical cylinder

			//if d > r+a we are in the top cap, calc whole tank less the unfilled cap

			break;

		case "horizontalOval":
			//h=height  r=radius  a = h -w is the straight flat top and bottom
			//if d < r, calc a cylinder segment and add the rectangle

			//if d> r ie more than half full, calc cyclinder section not filled and subtract frm the whole tank

			break;

		case "verticalOval":
			//a = vertical straight edge length
			//r = radius of sphere 
			//d = fill depth
			//if d < r  we are inside the bottom curve, calc a circular segment only


			//if d > r but less than r+a  ie less than 1/2 full calc half a cylinder portion plus vertical rectangular prizm


			//if d > r+a we are in the top curve, calc whole tank less the unfilled circular segment
			
			break;

		case "rectangularPrizm":
			$vol = $l * $w * $f;
			break;

		default:
			return false;
	
	endswitch;

	return $vol * 1000;	
}

function calcGradient($depth1,$depth2,$start,$end, $shape) {

	//create date objects
	$d1 = date_create($start);
	$d2 = date_create($end);

	$interval = date_diff($d1, $d2); //d2 is later date
	$days = $interval->format("%a");
	if($days == 0) 
		//2 readings on 1 day
		return 0;

	$v1 = convertDepthToVol( $depth1, $shape );
	$v2 = convertDepthToVol( $depth2, $shape );

	//nb negative gradient in normal use, + if refill
	return number_format( ($v1-$v2)/$days, 1 );

}

function calcReorderDate( $leadTime, $refillDays ) {
	$n = $refillDays - $leadTime;
	return date("l, j M", strtotime("+$n days") );
}

function calcRefillTime( $volNow, $targetVol, $drainRate ) {
	$refill['days'] = ( $volNow - $targetVol ) * -1 / $drainRate ;
	$refill['days'] = floor( $refill['days'] ); //round down to be safe
	$refill['date'] = date("l, j M", strtotime("+{$refill['days']} days"));
	return $refill;
}

