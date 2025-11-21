<?php
/**
 * CRUD Class
 * Handles database operations for certificate management
 * Manages insert/update operations for certificate-related tables
 */

require_once __DIR__ . '/../Config/db.php';
require_once __DIR__ . '/../Config/Logger.php';

class Crud {
    private $db;
    private $logger;
    
    public function __construct() {
        try {
            $this->logger = Logger::getInstance();
            $this->db = new Database();
            $this->logger->info('CRUD class initialized successfully');
        } catch (Exception $e) {
            $this->logger->error('CRUD Constructor Error: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Update certificate management record
     * Maps old https_certificate_mgmt UPDATE query to new structure
     * 
     * @param array $data Data to update
     * @return bool Success status
     */
    public function updateCertificateMgmt($data) {
        try {
            // Required field
            if (empty($data['certificate_id'])) {
                $this->logger->error('certificate_id is required for updateCertificateMgmt');
                return false;
            }
            
            // Build update array from provided data
            $updateData = [];
            
            // Map fields from old query to new structure
            if (isset($data['API_id'])) {
                $updateData['API_id'] = $data['API_id'];
            }
            
            if (isset($data['process_status'])) {
                $updateData['process_status'] = $data['process_status'];
            }
            
            if (isset($data['domain_name'])) {
                $updateData['domain_name'] = $data['domain_name'];
            }
            
            if (isset($data['mFileName'])) {
                $updateData['mFileName'] = $data['mFileName'];
            }
            
            if (isset($data['mFileContents'])) {
                $updateData['mFileContents'] = $data['mFileContents'];
            }
            
            if (isset($data['mUniqueVal'])) {
                $updateData['mUniqueVal'] = $data['mUniqueVal'];
            }
            
            if (isset($data['comd5checkSum'])) {
                $updateData['comd5checkSum'] = $data['comd5checkSum'];
            }
            
            if (isset($data['cosha256checkSum'])) {
                $updateData['cosha256checkSum'] = $data['cosha256checkSum'];
            }
            
            if (isset($data['counqcheckSum'])) {
                $updateData['counqcheckSum'] = $data['counqcheckSum'];
            }
            
            
            // Always update cert_update timestamp
            $updateData['cert_update'] = date('Y-m-d H:i:s');
            
            if (empty($updateData)) {
                $this->logger->warning('No data to update for certificate_id: ' . $data['certificate_id']);
                return false;
            }
            
            // Execute update using Database class
            $pdo = $this->db->getConnection();
            
            // Build SET clause
            $setClauses = [];
            $params = [];
            foreach ($updateData as $field => $value) {
                $setClauses[] = "`{$field}` = ?";
                $params[] = $value;
            }
            $params[] = $data['certificate_id'];
            
            $sql = "UPDATE `https_certificate_mgmt` SET " . implode(', ', $setClauses) . " WHERE `certificate_id` = ?";
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute($params);
            
            if ($result) {
                $this->logger->info('Certificate management updated', [
                    'certificate_id' => $data['certificate_id'],
                    'fields_updated' => array_keys($updateData)
                ]);
            } else {
                $this->logger->error('Failed to update certificate management', [
                    'certificate_id' => $data['certificate_id']
                ]);
            }
            
            return $result;
            
        } catch (Exception $e) {
            $this->logger->error('Error updating certificate management: ' . $e->getMessage(), [
                'certificate_id' => $data['certificate_id'] ?? 'unknown'
            ]);
            return false;
        }
    }
    
    /**
     * Insert API certificate details
     * Maps old https_api_cert_details INSERT query to new structure
     * 
     * @param array $data Data to insert
     * @return bool Success status
     */
    public function insertApiCertDetails($data) {
        try {
            // Required fields
            $requiredFields = ['certificate_id', 'geotrust_order_id', 'domain_name', 'product_code'];
            foreach ($requiredFields as $field) {
                if (empty($data[$field])) {
                    $this->logger->error("Required field '{$field}' missing in insertApiCertDetails");
                    return false;
                }
            }
            
            // Build insert data with defaults
            $insertData = [
                'certificate_id' => $data['certificate_id'],
                'geotrust_order_id' => $data['geotrust_order_id'],
                'domain_name' => $data['domain_name'],
                'order_date' => $data['order_date'] ?? date('Y-m-d H:i:s'),
                'method' => $data['method'] ?? 'RESELLER',
                'order_status_mejor' => $data['order_status_mejor'] ?? 'PENDING',
                'validity' => $data['validity'] ?? 12,
                'servercount' => $data['servercount'] ?? 1,
                'renewal' => $data['renewal'] ?? 'N',
                'product_code' => $data['product_code'],
                'order_state' => $data['order_state'] ?? '',
                'order_status_minor' => $data['order_status_minor'] ?? '',
                'app_email' => $data['app_email'] ?? '',
                'app_ini_date' => $data['app_ini_date'] ?? '',
                'app_comp_date' => $data['app_comp_date'] ?? '',
                'trial_product' => $data['trial_product'] ?? 'N',
                'comodo_webserver' => $data['comodo_webserver'] ?? '',
                'namescope' => $data['namescope'] ?? ''
            ];
            
            $pdo = $this->db->getConnection();
            
            $fields = array_keys($insertData);
            $placeholders = array_fill(0, count($fields), '?');
            
            $sql = "INSERT INTO `https_api_cert_details` (`" . implode('`, `', $fields) . "`) VALUES (" . implode(', ', $placeholders) . ")";
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute(array_values($insertData));
            
            if ($result) {
                $this->logger->info('API certificate details inserted', [
                    'certificate_id' => $data['certificate_id'],
                    'geotrust_order_id' => $data['geotrust_order_id']
                ]);
            } else {
                $this->logger->error('Failed to insert API certificate details', [
                    'certificate_id' => $data['certificate_id']
                ]);
            }
            
            return $result;
            
        } catch (Exception $e) {
            $this->logger->error('Error inserting API cert details: ' . $e->getMessage(), [
                'certificate_id' => $data['certificate_id'] ?? 'unknown'
            ]);
            return false;
        }
    }
    
    /**
     * Insert API organization details
     * Maps old https_api_organization INSERT query to new structure
     * 
     * @param array $data Data to insert
     * @return bool Success status
     */
    public function insertApiOrganization($data) {
        try {
            // Required field
            if (empty($data['certificate_id'])) {
                $this->logger->error('certificate_id is required for insertApiOrganization');
                return false;
            }
            
            // Build insert data with defaults
            $insertData = [
                'certificate_id' => $data['certificate_id'],
                'org_name' => $data['org_name'] ?? '',
                'division' => $data['division'] ?? '',
                'address1' => $data['address1'] ?? '',
                'address2' => $data['address2'] ?? '',
                'city' => $data['city'] ?? '',
                'region' => $data['region'] ?? '',
                'country' => $data['country'] ?? '',
                'postcode' => $data['postcode'] ?? '',
                'phone' => $data['phone'] ?? ''
            ];
            
            $pdo = $this->db->getConnection();
            
            $fields = array_keys($insertData);
            $placeholders = array_fill(0, count($fields), '?');
            
            $sql = "INSERT INTO `https_api_organization` (`" . implode('`, `', $fields) . "`) VALUES (" . implode(', ', $placeholders) . ")";
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute(array_values($insertData));
            
            if ($result) {
                $this->logger->info('API organization inserted', [
                    'certificate_id' => $data['certificate_id'],
                    'org_name' => $data['org_name'] ?? ''
                ]);
            } else {
                $this->logger->error('Failed to insert API organization', [
                    'certificate_id' => $data['certificate_id']
                ]);
            }
            
            return $result;
            
        } catch (Exception $e) {
            $this->logger->error('Error inserting API organization: ' . $e->getMessage(), [
                'certificate_id' => $data['certificate_id'] ?? 'unknown'
            ]);
            return false;
        }
    }
    
    /**
     * Insert API admin contact
     * Maps old https_api_admin_contact INSERT query to new structure
     * 
     * @param array $data Data to insert
     * @return bool Success status
     */
    public function insertApiAdminContact($data) {
        try {
            // Required field
            if (empty($data['certificate_id'])) {
                $this->logger->error('certificate_id is required for insertApiAdminContact');
                return false;
            }
            
            // Build insert data with defaults
            $insertData = [
                'certificate_id' => $data['certificate_id'],
                'fname' => $data['fname'] ?? '',
                'lname' => $data['lname'] ?? '',
                'phone' => $data['phone'] ?? '',
                'email' => $data['email'] ?? '',
                'title' => $data['title'] ?? '',
                'org_name' => $data['org_name'] ?? '',
                'address1' => $data['address1'] ?? '',
                'address2' => $data['address2'] ?? '',
                'city' => $data['city'] ?? '',
                'region' => $data['region'] ?? '',
                'postcode' => $data['postcode'] ?? '',
                'country' => $data['country'] ?? ''
            ];
            
            $pdo = $this->db->getConnection();
            
            $fields = array_keys($insertData);
            $placeholders = array_fill(0, count($fields), '?');
            
            $sql = "INSERT INTO `https_api_admin_contact` (`" . implode('`, `', $fields) . "`) VALUES (" . implode(', ', $placeholders) . ")";
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute(array_values($insertData));
            
            if ($result) {
                $this->logger->info('API admin contact inserted', [
                    'certificate_id' => $data['certificate_id'],
                    'email' => $data['email'] ?? ''
                ]);
            } else {
                $this->logger->error('Failed to insert API admin contact', [
                    'certificate_id' => $data['certificate_id']
                ]);
            }
            
            return $result;
            
        } catch (Exception $e) {
            $this->logger->error('Error inserting API admin contact: ' . $e->getMessage(), [
                'certificate_id' => $data['certificate_id'] ?? 'unknown'
            ]);
            return false;
        }
    }
    
    /**
     * Insert API technical contact
     * Maps old https_api_tech_contact INSERT query to new structure
     * 
     * @param array $data Data to insert
     * @return bool Success status
     */
    public function insertApiTechContact($data) {
        try {
            // Required field
            if (empty($data['certificate_id'])) {
                $this->logger->error('certificate_id is required for insertApiTechContact');
                return false;
            }
            
            // Build insert data with defaults
            $insertData = [
                'certificate_id' => $data['certificate_id'],
                'fname' => $data['fname'] ?? '',
                'lname' => $data['lname'] ?? '',
                'phone' => $data['phone'] ?? '',
                'email' => $data['email'] ?? '',
                'title' => $data['title'] ?? '',
                'org_name' => $data['org_name'] ?? '',
                'address1' => $data['address1'] ?? '',
                'address2' => $data['address2'] ?? '',
                'city' => $data['city'] ?? '',
                'region' => $data['region'] ?? '',
                'postcode' => $data['postcode'] ?? '',
                'country' => $data['country'] ?? ''
            ];
            
            $pdo = $this->db->getConnection();
            
            $fields = array_keys($insertData);
            $placeholders = array_fill(0, count($fields), '?');
            
            $sql = "INSERT INTO `https_api_tech_contact` (`" . implode('`, `', $fields) . "`) VALUES (" . implode(', ', $placeholders) . ")";
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute(array_values($insertData));
            
            if ($result) {
                $this->logger->info('API tech contact inserted', [
                    'certificate_id' => $data['certificate_id'],
                    'email' => $data['email'] ?? ''
                ]);
            } else {
                $this->logger->error('Failed to insert API tech contact', [
                    'certificate_id' => $data['certificate_id']
                ]);
            }
            
            return $result;
            
        } catch (Exception $e) {
            $this->logger->error('Error inserting API tech contact: ' . $e->getMessage(), [
                'certificate_id' => $data['certificate_id'] ?? 'unknown'
            ]);
            return false;
        }
    }
    
    /**
     * Insert multi-domain DCV status records
     * For tracking domain control validation status for multiple domains
     * 
     * @param string $certificateId Certificate ID
     * @param array $domains Array of domain names
     * @param string $status Initial status (default: 'PENDING')
     * @return bool Success status
     */
    public function insertMultiDomainDcvStatus($certificateId, $domains, $status = 'PENDING') {
        try {
            if (empty($certificateId) || empty($domains) || !is_array($domains)) {
                $this->logger->error('certificate_id and domains array required for insertMultiDomainDcvStatus');
                return false;
            }
            
            $pdo = $this->db->getConnection();
            
            // Build batch insert
            $sql = "INSERT INTO `https_api_cert_comodo_md` (`certificate_id`, `domain_name`, `approver_email`, `status`) VALUES ";
            $values = [];
            $params = [];
            
            foreach ($domains as $domain) {
                if (!empty($domain)) {
                    $values[] = "(?, ?, '', ?)";
                    $params[] = $certificateId;
                    $params[] = $domain;
                    $params[] = $status;
                }
            }
            
            if (empty($values)) {
                $this->logger->warning('No valid domains to insert for multi-domain DCV status');
                return false;
            }
            
            $sql .= implode(', ', $values);
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute($params);
            
            if ($result) {
                $this->logger->info('Multi-domain DCV status inserted', [
                    'certificate_id' => $certificateId,
                    'domain_count' => count($values)
                ]);
            } else {
                $this->logger->error('Failed to insert multi-domain DCV status', [
                    'certificate_id' => $certificateId
                ]);
            }
            
            return $result;
            
        } catch (Exception $e) {
            $this->logger->error('Error inserting multi-domain DCV status: ' . $e->getMessage(), [
                'certificate_id' => $certificateId ?? 'unknown'
            ]);
            return false;
        }
    }
    
    /**
     * Check if record exists in a table
     * Helper method to check before insert/update
     * 
     * @param string $table Table name
     * @param array $conditions WHERE conditions as key-value pairs
     * @return bool True if exists, false otherwise
     */
    public function recordExists($table, $conditions) {
        try {
            $result = $this->db->selectSingle($table, $conditions);
            return !empty($result);
        } catch (Exception $e) {
            $this->logger->error('Error checking record existence: ' . $e->getMessage(), [
                'table' => $table,
                'conditions' => $conditions
            ]);
            return false;
        }
    }
    
    /**
     * Update certificate management for reissue
     * Updates process status and domain name when certificate is reissued
     * 
     * @param array $data Data to update
     * @return bool Success status
     */
    public function updateCertificateMgmtReissue($data) {
        try {
            // Required field
            if (empty($data['API_id'])) {
                $this->logger->error('API_id is required for updateCertificateMgmtReissue');
                return false;
            }
            
            // Build update array
            $updateData = [
                'process_status' => 3,
                'order_status' => 0,
                'cert_update' => date('Y-m-d H:i:s')
            ];
            
            // Add optional domain_name if provided
            if (!empty($data['domain_name'])) {
                $updateData['domain_name'] = $data['domain_name'];
            }
            
            // Add DCV file fields if provided
            if (isset($data['mFileName'])) {
                $updateData['mFileName'] = $data['mFileName'];
            }
            
            if (isset($data['mFileContents'])) {
                $updateData['mFileContents'] = $data['mFileContents'];
            }
            
            if (isset($data['mUniqueVal'])) {
                $updateData['mUniqueVal'] = $data['mUniqueVal'];
            }
            
            if (isset($data['comd5checkSum'])) {
                $updateData['comd5checkSum'] = $data['comd5checkSum'];
            }
            
            if (isset($data['cosha256checkSum'])) {
                $updateData['cosha256checkSum'] = $data['cosha256checkSum'];
            }
            
            if (isset($data['counqcheckSum'])) {
                $updateData['counqcheckSum'] = $data['counqcheckSum'];
            }
            
            $pdo = $this->db->getConnection();
            
            // Build SET clause
            $setClauses = [];
            $params = [];
            foreach ($updateData as $field => $value) {
                $setClauses[] = "`{$field}` = ?";
                $params[] = $value;
            }
            $params[] = $data['API_id'];
            
            $sql = "UPDATE `https_certificate_mgmt` SET " . implode(', ', $setClauses) . " WHERE `API_id` = ?";
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute($params);
            
            if ($result) {
                $this->logger->info('Certificate management updated for reissue', [
                    'API_id' => $data['API_id'],
                    'domain_name' => $data['domain_name'] ?? 'not updated'
                ]);
            } else {
                $this->logger->error('Failed to update certificate management for reissue', [
                    'API_id' => $data['API_id']
                ]);
            }
            
            return $result;
            
        } catch (Exception $e) {
            $this->logger->error('Error updating certificate management for reissue: ' . $e->getMessage(), [
                'API_id' => $data['API_id'] ?? 'unknown'
            ]);
            return false;
        }
    }
    
    /**
     * Update API certificate details for reissue
     * Updates domain name and clears app_email and namescope
     * 
     * @param array $data Data to update
     * @return bool Success status
     */
    public function updateApiCertDetailsReissue($data) {
        try {
            // Required field
            if (empty($data['geotrust_order_id'])) {
                $this->logger->error('geotrust_order_id is required for updateApiCertDetailsReissue');
                return false;
            }
            
            // Build update array
            $updateData = [
                'app_email' => '',
                'namescope' => ''
            ];
            
            // Add optional domain_name if provided
            if (!empty($data['domain_name'])) {
                $updateData['domain_name'] = $data['domain_name'];
            }
            
            $pdo = $this->db->getConnection();
            
            // Build SET clause
            $setClauses = [];
            $params = [];
            foreach ($updateData as $field => $value) {
                $setClauses[] = "`{$field}` = ?";
                $params[] = $value;
            }
            $params[] = $data['geotrust_order_id'];
            
            $sql = "UPDATE `https_api_cert_details` SET " . implode(', ', $setClauses) . " WHERE `geotrust_order_id` = ?";
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute($params);
            
            if ($result) {
                $this->logger->info('API cert details updated for reissue', [
                    'geotrust_order_id' => $data['geotrust_order_id'],
                    'domain_name' => $data['domain_name'] ?? 'not updated'
                ]);
            } else {
                $this->logger->error('Failed to update API cert details for reissue', [
                    'geotrust_order_id' => $data['geotrust_order_id']
                ]);
            }
            
            return $result;
            
        } catch (Exception $e) {
            $this->logger->error('Error updating API cert details for reissue: ' . $e->getMessage(), [
                'geotrust_order_id' => $data['geotrust_order_id'] ?? 'unknown'
            ]);
            return false;
        }
    }
    
    /**
     * Update API certificate info status for reissue
     * Sets certificate status to PENDING_REISSUE
     * 
     * @param string $certificateId Certificate ID
     * @return bool Success status
     */
    public function updateApiCertInfoReissue($certificateId) {
        try {
            if (empty($certificateId)) {
                $this->logger->error('certificate_id is required for updateApiCertInfoReissue');
                return false;
            }
            
            $pdo = $this->db->getConnection();
            
            $sql = "UPDATE `https_api_cert_info` SET `CertificateStatus` = ? WHERE `certificate_id` = ?";
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute(['PENDING_REISSUE', $certificateId]);
            
            if ($result) {
                $this->logger->info('API cert info updated for reissue', [
                    'certificate_id' => $certificateId,
                    'status' => 'PENDING_REISSUE'
                ]);
            } else {
                $this->logger->error('Failed to update API cert info for reissue', [
                    'certificate_id' => $certificateId
                ]);
            }
            
            return $result;
            
        } catch (Exception $e) {
            $this->logger->error('Error updating API cert info for reissue: ' . $e->getMessage(), [
                'certificate_id' => $certificateId ?? 'unknown'
            ]);
            return false;
        }
    }
    
    /**
     * Replace multi-domain DCV status records for reissue
     * Deletes existing records and inserts new ones
     * 
     * @param string $certificateId Certificate ID
     * @param array $domains Array of domain data with domain_name, approver_email, status
     * @return bool Success status
     */
    public function replaceMultiDomainDcvStatus($certificateId, $domains) {
        try {
            if (empty($certificateId) || empty($domains) || !is_array($domains)) {
                $this->logger->error('certificate_id and domains array required for replaceMultiDomainDcvStatus');
                return false;
            }
            
            $pdo = $this->db->getConnection();
            
            // Start transaction
            $pdo->beginTransaction();
            
            // Delete existing records
            $deleteSql = "DELETE FROM `https_api_cert_comodo_md` WHERE `certificate_id` = ?";
            $deleteStmt = $pdo->prepare($deleteSql);
            $deleteResult = $deleteStmt->execute([$certificateId]);
            
            if (!$deleteResult) {
                $pdo->rollBack();
                $this->logger->error('Failed to delete existing multi-domain records for reissue', [
                    'certificate_id' => $certificateId
                ]);
                return false;
            }
            
            // Build batch insert
            $sql = "INSERT INTO `https_api_cert_comodo_md` (`certificate_id`, `domain_name`, `approver_email`, `status`) VALUES ";
            $values = [];
            $params = [];
            
            foreach ($domains as $domainData) {
                if (!empty($domainData['domain_name'])) {
                    $values[] = "(?, ?, ?, ?)";
                    $params[] = $certificateId;
                    $params[] = $domainData['domain_name'];
                    $params[] = $domainData['approver_email'] ?? '';
                    $params[] = $domainData['status'] ?? 'PENDING';
                }
            }
            
            if (empty($values)) {
                $pdo->rollBack();
                $this->logger->warning('No valid domains to insert for multi-domain DCV status reissue');
                return false;
            }
            
            $sql .= implode(', ', $values);
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute($params);
            
            if ($result) {
                $pdo->commit();
                $this->logger->info('Multi-domain DCV status replaced for reissue', [
                    'certificate_id' => $certificateId,
                    'domain_count' => count($values)
                ]);
            } else {
                $pdo->rollBack();
                $this->logger->error('Failed to insert multi-domain DCV status for reissue', [
                    'certificate_id' => $certificateId
                ]);
            }
            
            return $result;
            
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->logger->error('Error replacing multi-domain DCV status for reissue: ' . $e->getMessage(), [
                'certificate_id' => $certificateId ?? 'unknown'
            ]);
            return false;
        }
    }
    
    /**
     * Save complete certificate order data
     * Wrapper function to insert/update all certificate-related records in one call
     * 
     * @param array $data Complete certificate data array
     * @return array Result with success status and details
     * 
     * Expected data structure:
     * [
     *   'certificate_mgmt' => [...],  // For updateCertificateMgmt() - optional
     *   'cert_details' => [...],       // For insertApiCertDetails() - required
     *   'organization' => [...],       // For insertApiOrganization() - optional
     *   'admin_contact' => [...],      // For insertApiAdminContact() - optional
     *   'tech_contact' => [...],       // For insertApiTechContact() - optional
     *   'multi_domain' => [            // For insertMultiDomainDcvStatus() - optional
     *       'domains' => [...],
     *       'status' => 'PENDING'
     *   ]
     * ]
     */
    public function saveCertificateOrderData($data) {
        $results = [
            'success' => true,
            'operations' => [],
            'errors' => []
        ];
        
        try {
            $certificateId = $data['cert_details']['certificate_id'] ?? null;
            
            if (empty($certificateId)) {
                $results['success'] = false;
                $results['errors'][] = 'certificate_id is required in cert_details';
                $this->logger->error('saveCertificateOrderData: certificate_id missing');
                return $results;
            }
            
            $this->logger->info('Starting certificate order data save', [
                'certificate_id' => $certificateId,
                'operations_count' => count(array_filter([
                    isset($data['certificate_mgmt']),
                    isset($data['cert_details']),
                    isset($data['organization']),
                    isset($data['admin_contact']),
                    isset($data['tech_contact']),
                    isset($data['multi_domain'])
                ]))
            ]);
            
            // 1. Update certificate management (if provided)
            if (isset($data['certificate_mgmt']) && !empty($data['certificate_mgmt'])) {
                $data['certificate_mgmt']['certificate_id'] = $certificateId;
                $result = $this->updateCertificateMgmt($data['certificate_mgmt']);
                $results['operations']['certificate_mgmt'] = $result;
                if (!$result) {
                    $results['errors'][] = 'Failed to update certificate management';
                    $results['success'] = false;
                }
            }
            
            // 2. Insert API certificate details (required)
            if (isset($data['cert_details']) && !empty($data['cert_details'])) {
                // Check if already exists
                if (!$this->recordExists('https_api_cert_details', ['certificate_id' => $certificateId])) {
                    $result = $this->insertApiCertDetails($data['cert_details']);
                    $results['operations']['cert_details'] = $result;
                    if (!$result) {
                        $results['errors'][] = 'Failed to insert API certificate details';
                        $results['success'] = false;
                    }
                } else {
                    $results['operations']['cert_details'] = 'skipped (already exists)';
                    $this->logger->info('API cert details already exists, skipped insert', [
                        'certificate_id' => $certificateId
                    ]);
                }
            }
            
            // 3. Insert organization (if provided)
            if (isset($data['organization']) && !empty($data['organization'])) {
                $data['organization']['certificate_id'] = $certificateId;
                // Check if already exists
                if (!$this->recordExists('https_api_organization', ['certificate_id' => $certificateId])) {
                    $result = $this->insertApiOrganization($data['organization']);
                    $results['operations']['organization'] = $result;
                    if (!$result) {
                        $results['errors'][] = 'Failed to insert organization';
                        // Don't mark as failure - organization is optional
                    }
                } else {
                    $results['operations']['organization'] = 'skipped (already exists)';
                }
            }
            
            // 4. Insert admin contact (if provided)
            if (isset($data['admin_contact']) && !empty($data['admin_contact'])) {
                $data['admin_contact']['certificate_id'] = $certificateId;
                // Check if already exists
                if (!$this->recordExists('https_api_admin_contact', ['certificate_id' => $certificateId])) {
                    $result = $this->insertApiAdminContact($data['admin_contact']);
                    $results['operations']['admin_contact'] = $result;
                    if (!$result) {
                        $results['errors'][] = 'Failed to insert admin contact';
                        // Don't mark as failure - admin contact is optional
                    }
                } else {
                    $results['operations']['admin_contact'] = 'skipped (already exists)';
                }
            }
            
            // 5. Insert tech contact (if provided)
            if (isset($data['tech_contact']) && !empty($data['tech_contact'])) {
                $data['tech_contact']['certificate_id'] = $certificateId;
                // Check if already exists
                if (!$this->recordExists('https_api_tech_contact', ['certificate_id' => $certificateId])) {
                    $result = $this->insertApiTechContact($data['tech_contact']);
                    $results['operations']['tech_contact'] = $result;
                    if (!$result) {
                        $results['errors'][] = 'Failed to insert tech contact';
                        // Don't mark as failure - tech contact is optional
                    }
                } else {
                    $results['operations']['tech_contact'] = 'skipped (already exists)';
                }
            }
            
            // 6. Insert multi-domain DCV status (if provided)
            if (isset($data['multi_domain']) && !empty($data['multi_domain']['domains'])) {
                $status = $data['multi_domain']['status'] ?? 'PENDING';
                $result = $this->insertMultiDomainDcvStatus($certificateId, $data['multi_domain']['domains'], $status);
                $results['operations']['multi_domain'] = $result;
                if (!$result) {
                    $results['errors'][] = 'Failed to insert multi-domain DCV status';
                    // Don't mark as failure - multi-domain is optional
                }
            }
            
            $this->logger->info('Certificate order data save completed', [
                'certificate_id' => $certificateId,
                'success' => $results['success'],
                'operations' => array_keys($results['operations']),
                'error_count' => count($results['errors'])
            ]);
            
            return $results;
            
        } catch (Exception $e) {
            $this->logger->error('Error in saveCertificateOrderData: ' . $e->getMessage(), [
                'certificate_id' => $certificateId ?? 'unknown'
            ]);
            $results['success'] = false;
            $results['errors'][] = 'Exception: ' . $e->getMessage();
            return $results;
        }
    }
    
    /**
     * Save certificate reissue data
     * Wrapper function to update all certificate-related records for reissue in one call
     * 
     * @param array $data Reissue data array
     * @return array Result with success status and details
     * 
     * Expected data structure:
     * [
     *   'certificate_id' => '...',     // Required - certificate ID
     *   'certificate_mgmt' => [        // For updateCertificateMgmtReissue()
     *       'API_id' => '...',
     *       'domain_name' => '...'     // Optional
     *   ],
     *   'cert_details' => [            // For updateApiCertDetailsReissue()
     *       'geotrust_order_id' => '...',
     *       'domain_name' => '...'     // Optional
     *   ],
     *   'multi_domain' => [            // For replaceMultiDomainDcvStatus() - optional
     *       [
     *           'domain_name' => '...',
     *           'approver_email' => '...',
     *           'status' => 'PENDING'
     *       ],
     *       ...
     *   ]
     * ]
     */
    public function saveCertificateReissueData($data) {
        $results = [
            'success' => true,
            'operations' => [],
            'errors' => []
        ];
        
        try {
            $certificateId = $data['certificate_id'] ?? null;
            
            if (empty($certificateId)) {
                $results['success'] = false;
                $results['errors'][] = 'certificate_id is required';
                $this->logger->error('saveCertificateReissueData: certificate_id missing');
                return $results;
            }
            
            $this->logger->info('Starting certificate reissue data save', [
                'certificate_id' => $certificateId,
                'operations_count' => count(array_filter([
                    isset($data['certificate_mgmt']),
                    isset($data['cert_details']),
                    isset($data['multi_domain'])
                ]))
            ]);
            
            // 1. Update certificate management (if provided)
            if (isset($data['certificate_mgmt']) && !empty($data['certificate_mgmt'])) {
                $result = $this->updateCertificateMgmtReissue($data['certificate_mgmt']);
                $results['operations']['certificate_mgmt'] = $result;
                if (!$result) {
                    $results['errors'][] = 'Failed to update certificate management for reissue';
                    $results['success'] = false;
                }
            }
            
            // 2. Update API certificate details (if provided)
            if (isset($data['cert_details']) && !empty($data['cert_details'])) {
                $result = $this->updateApiCertDetailsReissue($data['cert_details']);
                $results['operations']['cert_details'] = $result;
                if (!$result) {
                    $results['errors'][] = 'Failed to update API certificate details for reissue';
                    $results['success'] = false;
                }
            }
            
            // 3. Update API certificate info status (always execute)
            $result = $this->updateApiCertInfoReissue($certificateId);
            $results['operations']['cert_info'] = $result;
            if (!$result) {
                $results['errors'][] = 'Failed to update API certificate info for reissue';
                // Don't mark as failure - this table might not exist for all certificates
            }
            
            // 4. Replace multi-domain DCV status (if provided)
            if (isset($data['multi_domain']) && !empty($data['multi_domain']) && is_array($data['multi_domain'])) {
                $result = $this->replaceMultiDomainDcvStatus($certificateId, $data['multi_domain']);
                $results['operations']['multi_domain'] = $result;
                if (!$result) {
                    $results['errors'][] = 'Failed to replace multi-domain DCV status for reissue';
                    // Don't mark as failure - multi-domain is optional
                }
            }
            
            $this->logger->info('Certificate reissue data save completed', [
                'certificate_id' => $certificateId,
                'success' => $results['success'],
                'operations' => array_keys($results['operations']),
                'error_count' => count($results['errors'])
            ]);
            
            return $results;
            
        } catch (Exception $e) {
            $this->logger->error('Error in saveCertificateReissueData: ' . $e->getMessage(), [
                'certificate_id' => $certificateId ?? 'unknown'
            ]);
            $results['success'] = false;
            $results['errors'][] = 'Exception: ' . $e->getMessage();
            return $results;
        }
    }
}
