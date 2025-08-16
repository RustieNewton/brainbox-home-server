<?php
function getMp4CreationTime(string $filepath): ?string 
{

    $fh = fopen($filepath, 'rb');
    if (!$fh) return null;

    // scan for 'moov' atom
    while (!feof($fh)) {
        $sizeData = fread($fh, 4);
        $typeData = fread($fh, 4);
        if (strlen($sizeData) < 4 || strlen($typeData) < 4) break;

        $size = unpack('N', $sizeData)[1];
        $type = $typeData;

        if ($type === 'moov') {
            // Inside moov, look for mvhd
            $moovData = fread($fh, $size - 8);
            $pos = strpos($moovData, 'mvhd');
            if ($pos !== false) {
                // skip 'mvhd' + version/flags (8 bytes)
                $creationBytes = substr($moovData, $pos + 8, 4);
                $creation1904 = unpack('N', $creationBytes)[1];
                $unixTime = $creation1904; // - 2082844800; // convert from 1904 epoch to 1970 epoch
                fclose($fh);
                return $unixTime;
            }
        } else {
            // skip this atom
            fseek($fh, $size - 8, SEEK_CUR);
        }
    }

    fclose($fh);
    return null;
}
/**
 * Basic extension filter to avoid parsing non-video files.
 */
function isLikelyVideo(string $filepath): bool
{
    static $exts = ['mp4','m4v','mov','mkv','webm','avi','wmv','mpg','mpeg','3gp'];
    $ext = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));
    return in_array($ext, $exts, true);
}

// // Try Composer autoload first, then fallback to manual checkout path.
// if (empty($webUIRoot)) {
//     // If $webUIRoot isn't set in the including script, default to current dir.
//     $webUIRoot = __DIR__;
// }

$autoload = $webUIRoot . 'vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
} else {
    // Manual getID3 clone fallback (git clone into vendor/getid3)
    $manualGetID3 = $webUIRoot . 'vendor/getid3/getid3/getid3.php';
    if (file_exists($manualGetID3)) {
        require_once $manualGetID3;
        // getid3_lib is in the same folder in manual installs
        require_once dirname($manualGetID3) . '/getid3.lib.php';
    }
}



/**
 * Extracts an embedded creation/recording date from a video, if present.
 * Returns a string 'Y-m-d H:i:s' in server timezone, or null if not found.
 */
function getVideoCreationTime(string $filepath): ?string
{
    if (!is_file($filepath) || !class_exists('getID3')) {
        return null;
    }

    $getID3 = new getID3;

    try {
        $info = $getID3->analyze($filepath);

        // normalize tags if possible
        if (class_exists('getid3_lib')) {
            getid3_lib::CopyTagsToComments($info);
        }

        // 1. QuickTime-style tag (older approach)
        if (!empty($info['tags']['quicktime']['creation_date'][0])) {
            return normalizeDateString($info['tags']['quicktime']['creation_date'][0]);
        }

        // 2. Format-level tags (matches ffprobe "format.tags")
        if (!empty($info['format']['tags']['creation_time'])) {
            return normalizeDateString($info['format']['tags']['creation_time']);
        }

        // 3. Stream-level tags (matches ffprobe "streams[*].tags")
        if (!empty($info['streams']) && is_array($info['streams'])) {
            foreach ($info['streams'] as $stream) {
                if (!empty($stream['tags']['creation_time'])) {
                    $parsed = normalizeDateString($stream['tags']['creation_time']);
                    if ($parsed !== null) {
                        return $parsed;
                    }
                }
            }
        }

        // 4. Normalized comments
        if (!empty($info['comments']['creation_time'][0])) {
            return normalizeDateString($info['comments']['creation_time'][0]);
        }

    } catch (Throwable $e) {
        return null;
    }

    return null;
}

/**
 * Converts QuickTime/ISO8601/Unix-style date strings into UNIX
 */
function normalizeDateString($value): ?string
{
    // numeric (unix timestamp)
    if (is_int($value) || (is_string($value) && ctype_digit($value))) {
        $ts = (int)$value;
        return $ts > 0 ? strtotime($ts) : null;
    }

    if (is_string($value)) {
        $clean = trim($value);

        // ffprobe gives: 2014-09-08T09:34:20.000000Z
        // → strtotime understands this directly
        $ts = strtotime($clean);

        if ($ts !== false) {
            return $ts;
        }
    }

    return null;
}
