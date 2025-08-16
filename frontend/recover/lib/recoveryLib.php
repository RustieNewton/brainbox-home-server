<?php

function isUsbMounted($mountPath = '/tmp/usb') {
    exec("mountpoint -q " . escapeshellarg($mountPath), $output, $returnCode);
    return $returnCode === 0;
}
function getDatabaseList() {
    global $connection;
    $rows = [];

    // Get all databases
    $query = mysqli_query($connection, "SHOW DATABASES");
    if (!$query) return false;

    // Filter out system databases
    $excluded = ['information_schema', 'performance_schema', 'mysql', 'sys'];
    while ($row = mysqli_fetch_assoc($query)) {
        $dbName = $row['Database'];
        if (!in_array($dbName, $excluded)) {
            $rows[] = $dbName;
        }
    }

    return $rows;
}
function getTableList($db) {
    global $connection;
    $rows = [];

    // Escape database name to prevent SQL injection
    $db = mysqli_real_escape_string($connection, $db);

    $sql = "SELECT TABLE_NAME AS tb 
            FROM information_schema.TABLES 
            WHERE TABLE_SCHEMA = '$db'";

    $query = mysqli_query($connection, $sql);
    if (!$query) return false;

    while ($row = mysqli_fetch_assoc($query)) {
        $rows[] = $row['tb'];
    }

    return $rows;
}

?>