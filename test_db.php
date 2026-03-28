<?php
session_start();
require 'includes/config.php';

// Test database connection
echo "=== Database Connection Test ===\n";
if($conn) {
    echo "✓ Database connection OK\n";
} else {
    echo "✗ Database connection FAILED: " . mysqli_connect_error() . "\n";
    exit;
}

// Test if pelaporan table exists
$test_query = "SELECT COUNT(*) as cnt FROM pelaporan LIMIT 1";
$result = mysqli_query($conn, $test_query);
if($result) {
    $row = mysqli_fetch_assoc($result);
    echo "✓ Pelaporan table exists (Total records: " . $row['cnt'] . ")\n";
} else {
    echo "✗ Pelaporan table error: " . mysqli_error($conn) . "\n";
}

// Test if there are any reports to update
$test_query2 = "SELECT id_pelaporan, status, feedback FROM pelaporan LIMIT 1";
$result2 = mysqli_query($conn, $test_query2);
if($result2 && mysqli_num_rows($result2) > 0) {
    $row2 = mysqli_fetch_assoc($result2);
    echo "✓ Sample report found: ID=" . $row2['id_pelaporan'] . ", Status=" . $row2['status'] . "\n";
} else {
    echo "⚠ No reports in database yet\n";
}

echo "\n=== Configuration Test ===\n";
echo "PHP Version: " . phpversion() . "\n";
echo "MySQLi Extension: " . (extension_loaded('mysqli') ? 'Loaded' : 'Not loaded') . "\n";
echo "Error Reporting: " . (error_reporting() > 0 ? 'Enabled' : 'Disabled') . "\n";

echo "\n✓ All tests completed!\n";
?>
