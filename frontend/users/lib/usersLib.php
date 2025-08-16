<?php
/*
	lib to support users/ep.php
*/
function createHomeDirectoryName($serverUser) {
    if (!$serverUser || empty($serverUser)) {
        return false;
    }

    // Trim leading/trailing whitespace
    $serverUser = trim($serverUser);

    // Validate only letters and whitespace
    if (!preg_match('/^[a-zA-Z\s]+$/', $serverUser)) {
        return false;
    }

    // Replace any whitespace with a single underscore
    $homeDirectory = preg_replace('/\s+/', '_', $serverUser);

    // List of reserved names (case-insensitive, for Windows compatibility)
    $reserved = [
        'con', 'prn', 'aux', 'nul',
        'com1','com2','com3','com4','com5','com6','com7','com8','com9',
        'lpt1','lpt2','lpt3','lpt4','lpt5','lpt6','lpt7','lpt8','lpt9'
    ];

    if (in_array($homeDirectory, $reserved, true)) {
        return false;
    }

    return $homeDirectory;
}

# only used when rolling back fs when adding new user
function cleanupEmptyUserDir($uploadPath, $userDirName){

    // Clean up created subdirectories (if any)
    $userDirPath = $uploadPath . $userDirName . DIRECTORY_SEPARATOR;
    $userSubdirs = glob($userDirPath . '*');

    foreach ($userSubdirs as $createdSubdir) {
        if (is_dir($createdSubdir)) {
            rmdir($createdSubdir);
        }
    }

    // Remove parent user directory via privileged sudo script
    exec("sudo /usr/local/bin/brainbox/remove-user-dir.sh " . escapeshellarg($userDirName));

}

function deleteUserFiles($uploadPath, $userDirName) {
	global $LOG;

    $userDirPath = realpath($uploadPath . DIRECTORY_SEPARATOR . $userDirName);

    // Safety check: ensure path is within allowed upload path
    if (!$userDirPath || strpos($userDirPath, realpath($uploadPath)) !== 0) {
        logIt($LOG,"Unsafe or invalid path: $userDirPath");
        return false;
    }

    // Recursively delete all contents of user dir
    if (!deleteRecursive($userDirPath)) {
        logIt($LOG,"Failed to delete contents of: $userDirPath");
        return false;
    }

	// Now remove the (now empty) parent directory itself
    // remove via privileged script
    exec("sudo /usr/local/bin/brainbox/remove-user-dir.sh " . escapeshellarg($userDirName), $output, $returnCode);

    if ($returnCode !== 0) {
    	# if par dir is not deleted, press on, all files are gone
        logIt($LOG,"Privileged deletion failed: " . implode("\n", $output));
        logIt($LOG, "we deleted all user files, and subdir, but not the parent, we reported it in logs, and completed user deletion.  The parent dir will stay on the system. It should be deleted with SSH and an expert user");
        return false;
    }
    return true;
}

function deleteRecursive($path) {
	global $LOG;

	if (!is_dir($path)) return false;

	$items = scandir($path);
	foreach ($items as $item) {
		if ($item === '.' || $item === '..') continue;

		$itemPath = $path . DIRECTORY_SEPARATOR . $item;

		if (is_dir($itemPath)) {
			if (!deleteRecursive($itemPath)) return false;

			// 🔧 Now remove the emptied subdirectory
			if (!rmdir($itemPath)) {
				logIt($LOG, "Failed to remove directory: $itemPath");
				return false;
			}
		} else {
			if (!unlink($itemPath)) {
				logIt($LOG, "Failed to delete file: $itemPath");
				return false;
			}
		}
	}

	// ⚠ Do not delete $path itself — leave it to the privileged script
	return true;
}
