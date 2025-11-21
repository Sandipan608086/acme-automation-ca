# Custom Logger Implementation Guide

## Overview
Replaced `error_log()` with a custom Logger class that:
- ✅ Saves logs to daily files (`logs/app_YYYY-MM-DD.log`)
- ✅ Automatically cleans up logs older than 10 days
- ✅ Supports multiple log levels (ERROR, WARNING, INFO, DEBUG)
- ✅ Thread-safe file writing with file locking

## Files Changed

### New Files Created:
1. **Config/Logger.php** - Custom logger class (singleton pattern)
2. **logs/** - Directory for log files
3. **logs/.gitignore** - Prevents log files from being committed to git
4. **logs/README.md** - Documentation for the logs directory

### Files Updated:
1. **Config/settings.php** - All `error_log()` replaced with `$this->logger->error()`
2. **CA/DigiCert.php** - All `error_log()` replaced with `$this->logger->error()`
3. **CA/Sectigo.php** - All `error_log()` replaced with `$this->logger->error()`

## Usage Examples

### Basic Usage
```php
<?php
require_once 'Config/Logger.php';

$logger = Logger::getInstance();

// Log different levels
$logger->error('This is an error message');
$logger->warning('This is a warning message');
$logger->info('This is an info message');
$logger->debug('This is a debug message');
```

### In Classes (Current Implementation)
```php
class MyClass {
    private $logger;
    
    public function __construct() {
        $this->logger = Logger::getInstance();
    }
    
    public function myMethod() {
        try {
            // Your code here
        } catch (Exception $e) {
            $this->logger->error('MyClass::myMethod Error: ' . $e->getMessage());
        }
    }
}
```

### Log Output Format
```
[2025-11-17 14:30:45] [ERROR] Settings Constructor Error: SECRET_KEY not found in settings
[2025-11-17 14:31:12] [INFO] Certificate order created successfully
[2025-11-17 14:32:01] [WARNING] Decryption attempt with empty data
[2025-11-17 14:33:15] [DEBUG] Processing certificate validation
```

## Logger Methods

| Method | Description | Use Case |
|--------|-------------|----------|
| `error($message)` | Log error messages | Exceptions, critical failures |
| `warning($message)` | Log warning messages | Deprecated features, potential issues |
| `info($message)` | Log informational messages | Successful operations, status updates |
| `debug($message)` | Log debug messages | Development debugging |
| `log($message, $level)` | Generic log method | Custom log levels |

## Configuration

### Change Retention Days
```php
$logger = Logger::getInstance();
$logger->setRetentionDays(15); // Keep logs for 15 days instead of 10
```

### Get Current Log File Path
```php
$logger = Logger::getInstance();
$logFile = $logger->getLogFile();
echo "Logs are being written to: " . $logFile;
// Output: Logs are being written to: /path/to/acme-new/logs/app_2025-11-17.log
```

## Log File Management

### Automatic Cleanup
The Logger class automatically:
- Creates a new log file each day
- Deletes log files older than 10 days
- Runs cleanup on each Logger instantiation (singleton pattern ensures this happens once per request)

### Manual Cleanup
If you need to manually clean old logs:
```php
// Delete logs older than 5 days
$logDirectory = __DIR__ . '/../logs/';
$files = glob($logDirectory . 'app_*.log');
$cutoffTime = strtotime('-5 days');

foreach ($files as $file) {
    if (filemtime($file) < $cutoffTime) {
        unlink($file);
    }
}
```

## Log Locations

### Production Server
```
/path/to/acme-new/logs/app_YYYY-MM-DD.log
```

### XAMPP (Windows)
```
C:\xampp\htdocs\acme-new\logs\app_YYYY-MM-DD.log
```

## Viewing Logs

### Windows PowerShell
```powershell
# View today's log
Get-Content C:\xampp\htdocs\acme-new\logs\app_2025-11-17.log

# Follow log in real-time (like tail -f)
Get-Content C:\xampp\htdocs\acme-new\logs\app_2025-11-17.log -Wait

# Search for errors
Select-String -Path "C:\xampp\htdocs\acme-new\logs\*.log" -Pattern "ERROR"

# View last 50 lines
Get-Content C:\xampp\htdocs\acme-new\logs\app_2025-11-17.log -Tail 50
```

### Linux/Mac
```bash
# View today's log
cat /path/to/acme-new/logs/app_2025-11-17.log

# Follow log in real-time
tail -f /path/to/acme-new/logs/app_2025-11-17.log

# Search for errors
grep "ERROR" /path/to/acme-new/logs/*.log

# View last 50 lines
tail -n 50 /path/to/acme-new/logs/app_2025-11-17.log
```

## Troubleshooting

### Issue: Logs not being created

**Solution 1: Check directory permissions**
```bash
# Linux/Mac
chmod 0755 /path/to/acme-new/logs/

# Windows (run as administrator)
icacls "C:\xampp\htdocs\acme-new\logs" /grant Users:F
```

**Solution 2: Check if directory exists**
```php
$logDir = __DIR__ . '/../logs/';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}
```

### Issue: Permission denied errors

**Check web server user has write permissions:**
```bash
# Linux/Mac - Make logs directory writable by web server
chown -R www-data:www-data /path/to/acme-new/logs/
chmod 0755 /path/to/acme-new/logs/

# Or more permissive (development only)
chmod 0777 /path/to/acme-new/logs/
```

### Issue: Log files growing too large

**Adjust retention days:**
```php
// Keep logs for only 3 days
$logger = Logger::getInstance();
$logger->setRetentionDays(3);
```

## Benefits Over error_log()

| Feature | error_log() | Custom Logger |
|---------|-------------|---------------|
| Daily rotation | ❌ | ✅ |
| Automatic cleanup | ❌ | ✅ |
| Log levels | ❌ | ✅ (ERROR, WARNING, INFO, DEBUG) |
| Consistent format | ❌ | ✅ |
| Centralized location | ❌ | ✅ |
| File locking | ❌ | ✅ (prevents corruption) |
| Easy to search | ❌ | ✅ |

## Migration Summary

### Before:
```php
error_log('Settings Constructor Error: ' . $e->getMessage());
```

### After:
```php
$this->logger->error('Settings Constructor Error: ' . $e->getMessage());
```

## Best Practices

1. **Use appropriate log levels:**
   - `error()` - Exceptions, failures that stop execution
   - `warning()` - Issues that don't stop execution but need attention
   - `info()` - Successful operations, important events
   - `debug()` - Development information (remove in production)

2. **Include context in messages:**
   ```php
   // Good
   $this->logger->error('DigiCert::createOrder failed for order #' . $orderId . ': ' . $e->getMessage());
   
   // Better
   $this->logger->error('DigiCert::createOrder failed for order #' . $orderId . ' (user: ' . $userId . '): ' . $e->getMessage());
   ```

3. **Monitor logs regularly:**
   - Set up daily log review
   - Create alerts for ERROR level logs
   - Track patterns in warnings

4. **Don't log sensitive data:**
   ```php
   // BAD - Don't log passwords or API keys
   $this->logger->error('API key: ' . $apiKey);
   
   // GOOD - Log that it failed without sensitive data
   $this->logger->error('API key validation failed');
   ```

## Testing the Logger

Create a test file to verify logging works:

```php
<?php
require_once 'Config/Logger.php';

$logger = Logger::getInstance();

echo "Testing logger...\n";
echo "Log file: " . $logger->getLogFile() . "\n\n";

$logger->error('Test error message');
$logger->warning('Test warning message');
$logger->info('Test info message');
$logger->debug('Test debug message');

echo "Check the log file to verify entries were written.\n";
```

Save as `test_logger.php` and run:
```bash
php test_logger.php
```
