<?php
require_once 'config.php';
class Database {
    private $conn;
    
    public function __construct() {
        try {
            $this->conn = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
                DB_USER,
                DB_PASS
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
    
    /**
     * Sanitize input data to prevent SQL injection
     * Removes or escapes potentially harmful characters
     * 
     * @param mixed $data Data to sanitize (string, array, or other types)
     * @return mixed Sanitized data in same format as input
     */
    public function sanitize($data) {
        // Handle null values
        if ($data === null) {
            return null;
        }
        
        // Handle arrays recursively
        if (is_array($data)) {
            return array_map([$this, 'sanitize'], $data);
        }
        
        // Handle non-string types
        if (!is_string($data)) {
            return $data;
        }
        
        // Trim whitespace
        $data = trim($data);
        
        // Remove null bytes
        $data = str_replace("\0", '', $data);
        
        // Strip HTML and PHP tags
        $data = strip_tags($data);
        
        // Remove backslashes (if magic quotes is on - deprecated but safe to check)
        if (function_exists('get_magic_quotes_gpc') && get_magic_quotes_gpc()) {
            $data = stripslashes($data);
        }
        
        // Convert special characters to HTML entities
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        
        return $data;
    }
    
    /**
     * Get PDO connection instance
     * Used for direct PDO operations when needed
     * 
     * @return PDO PDO connection object
     */
    public function getConnection() {
        return $this->conn;
    }
    
    // Select all records
    public function select($table, $conditions = [], $orderBy = '') {
        // Sanitize table name (only allow alphanumeric and underscores)
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        
        // Sanitize conditions keys and values
        $sanitizedConditions = [];
        foreach ($conditions as $key => $value) {
            $cleanKey = preg_replace('/[^a-zA-Z0-9_]/', '', $key);
            $sanitizedConditions[$cleanKey] = $this->sanitize($value);
        }
        
        $sql = "SELECT * FROM $table";
        
        if (!empty($sanitizedConditions)) {
            $sql .= " WHERE " . implode(' AND ', array_map(fn($key) => "$key = :$key", array_keys($sanitizedConditions)));
        }
        
        if ($orderBy) {
            // Sanitize ORDER BY clause
            $orderBy = preg_replace('/[^a-zA-Z0-9_,\s]/', '', $orderBy);
            $sql .= " ORDER BY $orderBy";
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($sanitizedConditions);
        return $stmt->fetchAll();
    }
    
    // Select single record
    public function selectSingle($table, $conditions = []) {
        // Sanitize table name (only allow alphanumeric and underscores)
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        
        // Sanitize conditions keys and values
        $sanitizedConditions = [];
        foreach ($conditions as $key => $value) {
            $cleanKey = preg_replace('/[^a-zA-Z0-9_]/', '', $key);
            $sanitizedConditions[$cleanKey] = $this->sanitize($value);
        }
        
        $sql = "SELECT * FROM $table";
        
        if (!empty($sanitizedConditions)) {
            $sql .= " WHERE " . implode(' AND ', array_map(fn($key) => "$key = :$key", array_keys($sanitizedConditions)));
        }
        
        $sql .= " LIMIT 1";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($sanitizedConditions);
        return $stmt->fetch();
    }
    
    // Insert record
    public function insert($table, $data) {
        // Sanitize table name
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        
        // Sanitize data keys and values
        $sanitizedData = [];
        foreach ($data as $key => $value) {
            $cleanKey = preg_replace('/[^a-zA-Z0-9_]/', '', $key);
            $sanitizedData[$cleanKey] = $this->sanitize($value);
        }
        
        $columns = implode(', ', array_keys($sanitizedData));
        $placeholders = ':' . implode(', :', array_keys($sanitizedData));
        
        $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($sanitizedData);
    }
    
    // Update record
    public function update($table, $data, $conditions) {
        // Sanitize table name
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        
        // Sanitize data keys and values
        $sanitizedData = [];
        foreach ($data as $key => $value) {
            $cleanKey = preg_replace('/[^a-zA-Z0-9_]/', '', $key);
            $sanitizedData[$cleanKey] = $this->sanitize($value);
        }
        
        // Sanitize conditions keys and values
        $sanitizedConditions = [];
        foreach ($conditions as $key => $value) {
            $cleanKey = preg_replace('/[^a-zA-Z0-9_]/', '', $key);
            $sanitizedConditions[$cleanKey] = $this->sanitize($value);
        }
        
        $setClause = implode(', ', array_map(fn($key) => "$key = :$key", array_keys($sanitizedData)));
        $whereClause = implode(' AND ', array_map(fn($key) => "$key = :where_$key", array_keys($sanitizedConditions)));
        
        $sql = "UPDATE $table SET $setClause WHERE $whereClause";
        
        $params = $sanitizedData;
        foreach ($sanitizedConditions as $key => $value) {
            $params["where_$key"] = $value;
        }
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }
    
    // Delete record
    public function delete($table, $conditions) {
        // Sanitize table name
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        
        // Sanitize conditions keys and values
        $sanitizedConditions = [];
        foreach ($conditions as $key => $value) {
            $cleanKey = preg_replace('/[^a-zA-Z0-9_]/', '', $key);
            $sanitizedConditions[$cleanKey] = $this->sanitize($value);
        }
        
        $whereClause = implode(' AND ', array_map(fn($key) => "$key = :$key", array_keys($sanitizedConditions)));
        
        $sql = "DELETE FROM $table WHERE $whereClause";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($sanitizedConditions);
    }
    
    // Get last insert ID
    public function lastInsertId() {
        return $this->conn->lastInsertId();
    }
    
    // Close connection
    public function closeConnection() {
        $this->conn = null;
    }
}