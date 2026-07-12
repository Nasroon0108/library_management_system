<?php
// Test script to check server configuration
header('Content-Type: text/plain');

echo "=== Server Information ===\n";
echo "PHP Version: " . phpversion() . "\n";
echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "\n";
echo "Request URI: " . $_SERVER['REQUEST_URI'] . "\n";
echo "Script Name: " . $_SERVER['SCRIPT_NAME'] . "\n";
echo "PHP Self: " . $_SERVER['PHP_SELF'] . "\n";

// Test getBaseUrl()
function getBaseUrl() {
    if (php_sapi_name() === 'cli' || !isset($_SERVER['HTTP_HOST'])) {
        return '';
    }
    
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || 
                (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https')) ? 'https://' : 'http://';
    
    $host = $_SERVER['HTTP_HOST'];
    $script_path = dirname($_SERVER['SCRIPT_NAME']);
    
    // Remove 'library-management-system' if it's duplicated in the path
    $script_path = str_replace('/library-management-system/library-management-system', '/library-management-system', $script_path);
    
    // Ensure we don't have double slashes
    $base_url = rtrim($protocol . $host . $script_path, '/');
    return $base_url;
}

echo "\n=== Base URL Test ===\n";
$base_url = getBaseUrl();
echo "Base URL: " . $base_url . "\n";

// Test if we can access the database
try {
    require_once __DIR__ . '/config/database.php';
    echo "\n=== Database Connection Test ===\n";
    echo "Database connection successful!\n";
    
    // Test if tables exist
    $tables = $conn->query("SHOW TABLES");
    echo "\n=== Database Tables ===\n";
    while ($table = $tables->fetch_array()) {
        echo "- " . $table[0] . "\n";
    }
} catch (Exception $e) {
    echo "\n=== Database Connection Error ===\n";
    echo "Error: " . $e->getMessage() . "\n";
}

// Test file paths
echo "\n=== File Paths ===\n";
$paths = [
    'config/database.php' => file_exists(__DIR__ . '/config/database.php') ? 'Exists' : 'Not found',
    'includes/header.php' => file_exists(__DIR__ . '/includes/header.php') ? 'Exists' : 'Not found',
    'includes/functions.php' => file_exists(__DIR__ . '/includes/functions.php') ? 'Exists' : 'Not found'
];

foreach ($paths as $path => $status) {
    echo "$path: $status\n";
}

echo "\n=== Test Complete ===\n";
echo "Please share this output for debugging purposes.\n";
?>
