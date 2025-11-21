<?php
/**
 * Custom Logger Class
 * Logs messages to daily files with automatic cleanup of old logs
 */
class Logger {
    private static $instance = null;
    private $logDirectory;
    private $maxRetainDays = 10;
    private $logFile;
    
    private function __construct() {
        // Set log directory
        $this->logDirectory = __DIR__ . '/../logs/';
        
        // Create log directory if it doesn't exist
        if (!is_dir($this->logDirectory)) {
            mkdir($this->logDirectory, 0755, true);
        }
        
        // Set today's log file
        $this->logFile = $this->logDirectory . 'app_' . date('Y-m-d') . '.log';
        
        // Clean up old log files
        $this->cleanOldLogs();
    }
    
    /**
     * Get singleton instance
     * @return Logger
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Write log message to file
     * @param string $message - The message to log
     * @param string $level - Log level (INFO, WARNING, ERROR, DEBUG)
     * @param array $context - Optional context data to log
     */
    public function log($message, $level = 'INFO', $context = []) {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] [{$level}] {$message}";
        
        // Add context data if provided
        if (!empty($context)) {
            $logEntry .= PHP_EOL . print_r($context, true);
        }
        
        $logEntry .= PHP_EOL;
        
        // Write to file
        file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Log info message
     * @param string $message
     * @param array $context - Optional context data
     */
    public function info($message, $context = []) {
        $this->log($message, 'INFO', $context);
    }
    
    /**
     * Log warning message
     * @param string $message
     * @param array $context - Optional context data
     */
    public function warning($message, $context = []) {
        $this->log($message, 'WARNING', $context);
    }
    
    /**
     * Log error message
     * @param string $message
     * @param array $context - Optional context data
     */
    public function error($message, $context = []) {
        $this->log($message, 'ERROR', $context);
    }
    
    /**
     * Log debug message
     * @param string $message
     * @param array $context - Optional context data
     */
    public function debug($message, $context = []) {
        $this->log($message, 'DEBUG', $context);
    }
    
    /**
     * Clean up log files older than retention period
     */
    private function cleanOldLogs() {
        $files = glob($this->logDirectory . 'app_*.log');
        $cutoffTime = strtotime("-{$this->maxRetainDays} days");
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoffTime) {
                @unlink($file);
            }
        }
    }
    
    /**
     * Set custom retention days
     * @param int $days
     */
    public function setRetentionDays($days) {
        $this->maxRetainDays = (int)$days;
    }
    
    /**
     * Get current log file path
     * @return string
     */
    public function getLogFile() {
        return $this->logFile;
    }
}
