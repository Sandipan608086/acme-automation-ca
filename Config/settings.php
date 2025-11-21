<?php
require_once 'db.php';
require_once 'Logger.php';

class Settings {
    private $db;
    private $secretKey;
    private $logger;
    
    public function __construct() {
        try {
            $this->logger = Logger::getInstance();
            $this->db = new Database();
            // Retrieve the secret key from settings table
            $this->secretKey = $this->getSetting('SECRET_KEY');
            
            if (empty($this->secretKey)) {
                throw new Exception('SECRET_KEY not found in settings');
            }
        } catch (Exception $e) {
            $this->logger->error('Settings Constructor Error: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Retrieve setting value from adw_setting_mgmt table by name
     * @param string $name - The setting name to retrieve
     * @return string|null - The setting value or null if not found
     */
    public function getSetting($name) {
        try {
            $name = $this->sanitize($name);
            $result = $this->db->selectSingle('https_setting_mgmt', ['name' => $name]);
            return $result ? $result['value'] : null;
        } catch (Exception $e) {
            if (isset($this->logger)) {
                $this->logger->error('getSetting Error for ' . $name . ': ' . $e->getMessage());
            }
            return null;
        }
    }
    
    /**
     * Encrypt data using AES-256-CBC method
     * @param string $data - The data to encrypt
     * @return string - Base64 encoded encrypted data
     */
    public function encrypt($data) {
        try {
            if (empty($data)) {
                return '';
            }
            
            $method = 'AES-256-CBC';
            $key = hash('sha256', $this->secretKey);
            $ivSize = openssl_cipher_iv_length($method);
            
            if ($ivSize === false) {
                throw new Exception('Invalid cipher method');
            }
            
            $iv = openssl_random_pseudo_bytes($ivSize);
            $encrypted = openssl_encrypt($data, $method, $key, OPENSSL_RAW_DATA, $iv);
            
            if ($encrypted === false) {
                throw new Exception('Encryption failed');
            }
            
            $encrypted = $iv . $encrypted;
            return base64_encode($encrypted);
        } catch (Exception $e) {
            $this->logger->error('Encryption Error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Decrypt data using AES-256-CBC method
     * @param string $data - Base64 encoded encrypted data
     * @return string|false - Decrypted data or false on failure
     */
    public function decrypt($data) {
        try {
            if (empty($data)) {
                return '';
            }
            
            $method = 'AES-256-CBC';
            $key = hash('sha256', $this->secretKey);
            $data = base64_decode($data, true);
            
            if ($data === false) {
                throw new Exception('Invalid base64 data');
            }
            
            $ivSize = openssl_cipher_iv_length($method);
            if ($ivSize === false) {
                throw new Exception('Invalid cipher method');
            }
            
            if (strlen($data) < $ivSize) {
                throw new Exception('Encrypted data too short');
            }
            
            $iv = substr($data, 0, $ivSize);
            $decrypted = openssl_decrypt(substr($data, $ivSize), $method, $key, OPENSSL_RAW_DATA, $iv);
            
            if ($decrypted === false) {
                throw new Exception('Decryption failed');
            }
            
            return $decrypted;
        } catch (Exception $e) {
            $this->logger->error('Decryption Error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Sanitize/filter input data to prevent SQL injection and XSS attacks
     * @param string $data - The data to sanitize
     * @return string - Sanitized data
     */
    public function sanitize($data) {
        // Remove whitespace from beginning and end
        $data = trim($data);
        // Remove backslashes
        $data = stripslashes($data);
        // Convert special characters to HTML entities
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }
    
    /**
     * Alternative method to sanitize data for database queries
     * Uses prepared statements through the Database class
     * @param string $data - The data to filter
     * @return string - Filtered data
     */
    public function filterInput($data) {
        if (is_array($data)) {
            return array_map([$this, 'filterInput'], $data);
        }
        
        // Remove null bytes
        $data = str_replace(chr(0), '', $data);
        // Trim whitespace
        $data = trim($data);
        // Remove backslashes
        $data = stripslashes($data);
        
        return $data;
    }

    function decodeCSR($csrCode)
	 {
        try {
            $arr = openssl_csr_get_subject($csrCode);
            
            if (empty($arr)) {
                return '-1' . PHP_EOL . 'Error In CSR';
            }
            
            $string = '0' . PHP_EOL;
            $string .= 'CN=' . ($arr['CN'] ?? '') . PHP_EOL;
            $string .= 'OU=' . ($arr['OU'] ?? '') . PHP_EOL;
            $string .= 'O=' . ($arr['O'] ?? '') . PHP_EOL;
            $string .= 'C=' . ($arr['C'] ?? '') . PHP_EOL;
            $string .= 'L=' . ($arr['L'] ?? '') . PHP_EOL;
            $string .= 'S=' . ($arr['ST'] ?? '') . PHP_EOL;
            
            if (!defined('HOST_PATH')) {
                throw new Exception('HOST_PATH not defined');
            }
            
            $path = HOST_PATH . 'uploads/csrs/';
            
            // Ensure directory exists
            if (!is_dir($path)) {
                if (!mkdir($path, 0755, true)) {
                    throw new Exception('Failed to create directory: ' . $path);
                }
            }
            
            $file = time() . '.csr';
            $darfile = time() . '.der';
            
            if (file_put_contents($path . $file, $csrCode) === false) {
                throw new Exception('Failed to write CSR file');
            }
            
            if (file_exists($path . $file)) {
                exec("openssl req -in " . escapeshellarg($path . $file) . " -noout -text", $output);
                
                if (isset($output) && count($output)) {
                    foreach ($output as $csrd) {
                        if (strpos(trim($csrd), 'Public Key Algorithm:') !== false) {
                            $string .= 'PubKey=' . trim(str_replace('Public Key Algorithm:', '', $csrd)) . PHP_EOL;
                        }
                        if (strpos(trim($csrd), 'Signature Algorithm:') !== false) {
                            $string .= 'sigalg=' . trim(str_replace('Signature Algorithm:', '', $csrd)) . PHP_EOL;
                        }
                        if (strpos(trim($csrd), 'Public-Key:') !== false) {
                            $string .= 'Key Size=' . trim(str_replace('bit)', '', str_replace('(', '', trim(str_replace('Public-Key:', '', $csrd))))) . PHP_EOL;
                        }
                    }
                    
                    exec("openssl req -in " . escapeshellarg($path . $file) . " -out " . escapeshellarg($path . $darfile) . " -outform DER", $output);
                    
                    if (file_exists($path . $darfile)) {
                        exec("openssl dgst -md5 " . escapeshellarg($path . $darfile), $op, $r);
                        if (isset($op[0])) {
                            $string .= 'md5=' . strtoupper(trim(str_replace('MD5(' . $path . $darfile . ')=', '', $op[0]))) . PHP_EOL;
                        }
                        
                        exec("openssl dgst -sha256 " . escapeshellarg($path . $darfile), $op1, $r);
                        if (isset($op1[0])) {
                            $string .= 'sha256=' . strtoupper(trim(str_replace('SHA256(' . $path . $darfile . ')=', '', $op1[0]))) . PHP_EOL;
                        }
                        
                        unlink($path . $darfile);
                    }
                }
                
                unlink($path . $file);
            }
            
            return $string;
        } catch (Exception $e) {
            $this->logger->error('decodeCSR Error: ' . $e->getMessage());
            
            // Clean up files if they exist
            if (isset($path, $file) && file_exists($path . $file)) {
                @unlink($path . $file);
            }
            if (isset($path, $darfile) && file_exists($path . $darfile)) {
                @unlink($path . $darfile);
            }
            
            return '-1' . PHP_EOL . 'Error In CSR: ' . $e->getMessage();
        }
	 } 
}
