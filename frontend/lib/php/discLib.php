<?php
/*
	disc functions for ODD
	
*/
function checkDiscMount( $mountPath ) {
	//check if disc is mounted
	exec("df -aTh | grep $mountPath", $out ); //rtns a string if mounted or empty string if unmounted
	if( $out[0] ) return 1;
	return 0;
}
function getDeviceId() {
	//get the device
	exec("lsblk | sed -n '/rom/p' | cut -c -3", $out );
	$deviceID = $out[0];
	return $deviceID;
}
function mountDisc( $devicePath, $mountPath ) {

	//nb to make sudo mount command work, /bin/mount added to sudoers file
	$command = "sudo mount $devicePath $mountPath";
	//nb to make sudo mount command work, /bin/mount added to sudoers file
	exec( $command, $report ); //rtn empty str on success, err str on err
	if( empty( $report[0] ) ):
		return 1;
	else:
		return 0;
	endif;

}
?>