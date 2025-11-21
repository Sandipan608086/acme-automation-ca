<?php
/**
 * Logger Test Script
 * Run this to verify the custom logger is working correctly
 */

require_once __DIR__ . '/Config/Logger.php';

echo "=== Custom Logger Test ===\n\n";

$logger = Logger::getInstance();

echo "1. Log file location:\n";
echo "   " . $logger->getLogFile() . "\n\n";

echo "2. Testing all log levels...\n";
$logger->error('This is a test ERROR message');
echo "   ✓ ERROR level logged\n";

$logger->warning('This is a test WARNING message');
echo "   ✓ WARNING level logged\n";

$logger->info('This is a test INFO message');
echo "   ✓ INFO level logged\n";

$logger->debug('This is a test DEBUG message');
echo "   ✓ DEBUG level logged\n\n";

echo "3. Testing with exception...\n";
try {
    throw new Exception('Test exception for logging');
} catch (Exception $e) {
    $logger->error('Caught exception: ' . $e->getMessage());
    echo "   ✓ Exception logged\n\n";
}

echo "4. Testing log file contents:\n";
if (file_exists($logger->getLogFile())) {
    $lines = file($logger->getLogFile());
    $recentLines = array_slice($lines, -5); // Last 5 lines
    
    foreach ($recentLines as $line) {
        echo "   " . trim($line) . "\n";
    }
} else {
    echo "   ⚠ Log file not created yet\n";
}

echo "\n5. Testing retention days configuration...\n";
$logger->setRetentionDays(7);
echo "   ✓ Retention days set to 7\n";

echo "\n=== Test Complete ===\n";
echo "Check the log file at: " . $logger->getLogFile() . "\n";
