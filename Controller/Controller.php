<?php
/**
 * Controller Class
 * Wrapper class to handle CA operations and database interactions
 * Manages ACME certificate operations for DigiCert and Sectigo
 */

require_once __DIR__ . '/../Config/db.php';
require_once __DIR__ . '/../Config/settings.php';
require_once __DIR__ . '/../Config/Logger.php';
require_once __DIR__ . '/../CA/DigiCert.php';
require_once __DIR__ . '/../CA/Sectigo.php';
require_once __DIR__ . '/Crud.php';

class Controller {
    private $db;
    private $logger;
    private $digiCert;
    private $sectigo;
    private $crud;
    
    public function __construct() {
        try {
            $this->logger = Logger::getInstance();
            $this->db = new Database();
            $this->digiCert = new DigiCert();
            $this->sectigo = new Sectigo();
            $this->crud = new Crud();
            
            $this->logger->info('Controller initialized successfully');
        } catch (Exception $e) {
            $this->logger->error('Controller Constructor Error: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Retrieve ACME account and process certificate order/reissue
     * Routes to appropriate CA based on brand and acme_type
     * 
     * @param string $acmeDirectoryUrl ACME directory URL
     * @param string $acmeEabKey External Account Binding key
     * @param string $acmeHmacKey HMAC key for EAB
     * @param string $csr Certificate Signing Request (PEM format)
     * @param array $domains Array of domain names (first element is common name)
     * @param string $dcvType DCV method: 'http', 'https', or 'dns'
     * @return array API response from CA or error array
     */
    public function getAcmeAccount($acmeDirectoryUrl, $acmeEabKey, $acmeHmacKey, $csr, $domains, $dcvType) {
        try {
            // Validate input parameters
            if (empty($acmeDirectoryUrl) || empty($acmeEabKey) || empty($acmeHmacKey)) {
                return ['error' => 'ACME credentials (directory URL, EAB key, HMAC key) are required'];
            }
            
            if (empty($csr)) {
                return ['error' => 'CSR is required'];
            }
            
            if (empty($domains) || !is_array($domains)) {
                return ['error' => 'Domains array is required'];
            }
            
            if (!in_array($dcvType, ['http', 'https', 'dns'])) {
                return ['error' => 'Invalid dcvType. Must be: http, https, or dns'];
            }
            
            $this->logger->info('Processing ACME certificate request', [
                'domains_count' => count($domains),
                'dcv_type' => $dcvType
            ]);
            
            // Query database for active account
            $account = $this->db->selectSingle('https_acme_accounts', [
                'acme_directory_url' => $acmeDirectoryUrl,
                'acme_eab_key' => $acmeEabKey,
                'acme_hmac_key' => $acmeHmacKey,
                'current_status' => 'active'
            ]);
            
            if (!$account) {
                $this->logger->warning('ACME account not found');
                return ['error' => 'ACME account not found or inactive'];
            }
            
            // Extract account details
            $brand = strtolower($account['brand'] ?? '');
            $acmeType = strtolower($account['acme_type'] ?? 'new');
            $certValidation = strtoupper($account['certvalidation'] ?? 'DV');
            
            $this->logger->info('ACME account retrieved', [
                'account_id' => $account['ID'],
                'brand' => $brand,
                'acme_type' => $acmeType,
                'certvalidation' => $certValidation
            ]);
            
            // Fetch prevalidation data if available and not DV
            $prevalidationContact = null;
            $prevalidationStatus = null;
            
            if (!empty($account['prevalidation_id']) && $certValidation !== 'DV') {
                // Fetch prevalidation contact
                $prevalidationContact = $this->db->selectSingle('https_acme_prevalidation_contact', [
                    'prevalidation_id' => $account['prevalidation_id'],
                    'organization_status' => 'active'
                ]);
                
                if ($prevalidationContact) {
                    $this->logger->info('Prevalidation contact found', ['prevalidation_id' => $account['prevalidation_id']]);
                } else {
                    $this->logger->warning('No active prevalidation contact found', ['prevalidation_id' => $account['prevalidation_id']]);
                }
                
                // Fetch prevalidation status records (multiple possible)
                $prevalidationStatuses = $this->db->select('https_acme_prevalidation_status', [
                    'prevalidation_id' => $account['prevalidation_id']
                ]);
                
                if ($prevalidationStatuses && count($prevalidationStatuses) > 0) {
                    // Validate and filter for matching certvalidation
                    $prevalidationStatus = $this->validatePrevalidationStatus($prevalidationStatuses, $certValidation);
                    
                    if (!$prevalidationStatus) {
                        $this->logger->error('No valid prevalidation status found for ' . $certValidation);
                        return ['error' => 'Valid prevalidation status not found for ' . $certValidation . ' certificate'];
                    }
                    
                    $this->logger->info('Valid prevalidation status found', [
                        'validation_type' => $prevalidationStatus['validation_type']
                    ]);
                } else {
                    $this->logger->error('No prevalidation status records found for OV/EV certificate');
                    return ['error' => 'Prevalidation status required for ' . $certValidation . ' certificate'];
                }
            }
            
            // Add prevalidation data to account
            $account['prevalidation_contact'] = $prevalidationContact;
            $account['prevalidation_status'] = $prevalidationStatus;
            
            // Route to appropriate CA and operation
            if ($brand === 'digicert') {
                return $this->processDigiCert($account, $csr, $domains, $dcvType, $acmeType);
            } elseif ($brand === 'sectigo') {
                return $this->processSectigo($account, $csr, $domains, $dcvType, $acmeType);
            } else {
                return ['error' => 'Unsupported CA brand: ' . $brand];
            }
            
        } catch (Exception $e) {
            $this->logger->error('Error processing ACME account: ' . $e->getMessage());
            return ['error' => 'Processing failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Validate prevalidation status records
     * Check for active validation status with valid_till >= current date + 2 days
     * Match validation_type with certvalidation (ov/ev)
     * 
     * @param array $statuses Array of prevalidation status records
     * @param string $certValidation Certification validation type (DV/OV/EV)
     * @return array|null Valid prevalidation status or null
     */
    private function validatePrevalidationStatus($statuses, $certValidation) {
        $currentDate = date('Y-m-d H:i:s');
        $minValidDate = date('Y-m-d H:i:s', strtotime('+2 days'));
        
        foreach ($statuses as $status) {
            // Check if validation_type matches certvalidation (ov/ev - lowercase in DB)
            $dbValidationType = strtoupper($status['validation_type'] ?? '');
            if ($dbValidationType !== $certValidation) {
                $this->logger->debug('Skipping status - validation_type mismatch', [
                    'expected' => $certValidation,
                    'got' => $dbValidationType
                ]);
                continue;
            }
            
            // Check validation_status is active
            if (strtolower($status['validation_status'] ?? '') !== 'active') {
                $this->logger->debug('Skipping status - validation_status not active', [
                    'status_id' => $status['ID'] ?? 'unknown',
                    'validation_status' => $status['validation_status'] ?? 'unknown'
                ]);
                continue;
            }
            
            // Check valid_till is at least 2 days from now
            if (empty($status['valid_till'])) {
                $this->logger->debug('Skipping status - valid_till is empty', [
                    'status_id' => $status['ID'] ?? 'unknown'
                ]);
                continue;
            }
            
            $validTill = $status['valid_till'];
            if ($validTill < $minValidDate) {
                $this->logger->debug('Skipping status - valid_till is too soon', [
                    'status_id' => $status['ID'] ?? 'unknown',
                    'valid_till' => $validTill,
                    'min_required' => $minValidDate
                ]);
                continue;
            }
            
            // All checks passed
            $this->logger->info('Valid prevalidation status found', [
                'status_id' => $status['ID'],
                'validation_type' => $status['validation_type'],
                'valid_till' => $validTill
            ]);
            return $status;
        }
        
        return null;
    }
    
    /**
     * Extract DCV tokens from DigiCert API response
     * 
     * @param string $dcvMethod DCV method (http-token, dns-txt-token)
     * @param array $api_response API response containing dcv_random_value
     * @return array Associative array with fileName, fileContent, comd5checkSum, cosha256checkSum
     */
    private function extractDigiCertDcvTokens($dcvMethod, $api_response) {
        $fileName = '';
        $fileContent = '';
        $comd5checkSum = '';
        $cosha256checkSum = '';
        
        if ($dcvMethod == 'http-token') {
            $fileName = $comd5checkSum = 'fileauth';
            $fileContent = $cosha256checkSum = $api_response['dcv_random_value'] ?? '';
        } elseif ($dcvMethod == 'dns-txt-token') {
            $fileName = $comd5checkSum = 'DNS-TXT';
            $fileContent = $cosha256checkSum = $api_response['dcv_random_value'] ?? '';
        }
        
        return [
            'fileName' => $fileName,
            'fileContent' => $fileContent,
            'comd5checkSum' => $comd5checkSum,
            'cosha256checkSum' => $cosha256checkSum
        ];
    }
    
    /**
     * Extract DCV tokens from Sectigo API response
     * 
     * @param string $validationType Validation type (HTTP_CSR_HASH, HTTPS_CSR_HASH, CNAME_CSR_HASH)
     * @param array $api_response API response containing csrInfo and response array
     * @param bool $isReissue Whether this is a reissue operation (uniqueVal at different index)
     * @return array Associative array with DCV token details
     */
    private function extractSectigoDcvTokens($validationType, $api_response, $isReissue = false) {
        $fileName = '';
        $fileContent = '';
        $comd5checkSum = '';
        $cosha256checkSum = '';
        $uniqueVal = '';
        $counqcheckSum = '';
        
        if ($validationType == 'HTTP_CSR_HASH' || $validationType == 'HTTPS_CSR_HASH') {
            $fileName = $comd5checkSum = $api_response['csrInfo']['md5Hash'];
            $fileContent = $cosha256checkSum = $api_response['csrInfo']['sha256Hash'];
            // Reissue uses response[2], CreateOrder uses response[6]
            $uniqueValIndex = $isReissue ? 2 : 6;
            if (isset($api_response['response'][$uniqueValIndex]) && $api_response['response'][$uniqueValIndex] != '') {
                $uniqueVal = $counqcheckSum = $api_response['response'][$uniqueValIndex];
            }
        } elseif ($validationType == 'CNAME_CSR_HASH') {
            $fileName = $comd5checkSum = $api_response['csrInfo']['md5Hash'];
            $fileName = '_' . $fileName;
            $fileContent = $cosha256checkSum = $api_response['csrInfo']['sha256Hash'];
            $uniqueValIndex = $isReissue ? 2 : 6;
            if (isset($api_response['response'][$uniqueValIndex]) && $api_response['response'][$uniqueValIndex] != '') {
                $uniqueVal = $counqcheckSum = $api_response['response'][$uniqueValIndex];
            }
        }
        
        return [
            'fileName' => $fileName,
            'fileContent' => $fileContent,
            'comd5checkSum' => $comd5checkSum,
            'cosha256checkSum' => $cosha256checkSum,
            'uniqueVal' => $uniqueVal,
            'counqcheckSum' => $counqcheckSum
        ];
    }
    
    /**
     * Build common certificate data arrays for database storage
     * 
     * @param array $account ACME account details
     * @param array $dcvTokens DCV token details
     * @param string $domainName Primary domain name
     * @param string $orderId CA order ID
     * @return array Associative array with certificate_mgmt and cert_details
     */
    private function buildCertificateData($account, $dcvTokens, $domainName, $orderId) {
        $data = [
            'certificate_mgmt' => [
                'certificate_id' => $account['https_cert_id'],
                'API_id' => $orderId,
                'process_status' => 3,
                'domain_name' => $domainName,
                'mFileName' => $dcvTokens['fileName'],
                'mFileContents' => $dcvTokens['fileContent'],
                'comd5checkSum' => $dcvTokens['comd5checkSum'],
                'cosha256checkSum' => $dcvTokens['cosha256checkSum']
            ],
            'cert_details' => [
                'certificate_id' => $account['https_cert_id'],
                'geotrust_order_id' => $orderId,
                'domain_name' => $domainName,
                'order_date' => date('Y-m-d H:i:s'),
                'method' => 'RESELLER',
                'order_status_mejor' => 'PENDING',
                'validity' => $account['product_validity'],
                'servercount' => 1,
                'renewal' => 'N',
                'product_code' => $account['product_code'],
                'app_email' => '',
                'comodo_webserver' => $account['web_server'] ?? -1
            ]
        ];
        
        // Add Sectigo-specific fields if present
        if (isset($dcvTokens['uniqueVal'])) {
            $data['certificate_mgmt']['mUniqueVal'] = $dcvTokens['uniqueVal'];
            $data['certificate_mgmt']['counqcheckSum'] = $dcvTokens['counqcheckSum'];
        }
        
        return $data;
    }
    
    /**
     * Add organization and contact data for OV/EV certificates
     * 
     * @param array $saveData Existing save data array
     * @param array $account ACME account details
     * @param string $certValidation Certificate validation type (DV/OV/EV)
     * @return array Updated save data with organization and contact info
     */
    private function addOrganizationData($saveData, $account, $certValidation) {
        if ($certValidation !== 'DV' && !empty($account['prevalidation_contact'])) {
            $contact = $account['prevalidation_contact'];
            $saveData['organization'] = [
                'certificate_id' => $account['https_cert_id'],
                'org_name' => $contact['organization_name'] ?? '',
                'address1' => $contact['address_line1'] ?? '',
                'address2' => $contact['address_line2'] ?? '',
                'city' => $contact['city'] ?? '',
                'region' => $contact['state'] ?? '',
                'country' => $contact['country'] ?? '',
                'postcode' => $contact['zip'] ?? '',
                'phone' => $contact['organization_phone'] ?? ''
            ];
            
            $saveData['admin_contact'] = [
                'certificate_id' => $account['https_cert_id'],
                'fname' => $contact['org_contact_fname'] ?? '',
                'lname' => $contact['org_contact_lname'] ?? '',
                'phone' => $contact['org_contact_phone'] ?? '',
                'email' => $contact['org_contact_email'] ?? '',
                'title' => $contact['org_contact_title'] ?? ''
            ];
        } else {
            $saveData['admin_contact'] = [
                'certificate_id' => $account['https_cert_id'],
                'email' => $account['notification_email'] ?? ''
            ];
        }
        
        return $saveData;
    }
    
    /**
     * Add multi-domain (SAN) entries to save data
     * 
     * @param array $saveData Existing save data array
     * @param array $domains Array of domain names
     * @param string $certificateId Certificate ID
     * @return array Updated save data with multi_domain entries
     */
    private function addMultiDomainData($saveData, $domains, $certificateId) {
        if (count($domains) > 1) {
            $saveData['multi_domain'] = [];
            // Skip first domain (common name) and add remaining domains
            for ($i = 1; $i < count($domains); $i++) {
                $saveData['multi_domain'][] = [
                    'certificate_id' => $certificateId,
                    'domain_name' => $domains[$i],
                    'dcv_status' => 'pending'
                ];
            }
        }
        
        return $saveData;
    }
    
    /**
     * Build DigiCert API payload for CreateOrder or Reissue
     * 
     * @param array $account ACME account details
     * @param string $csr Certificate Signing Request
     * @param array $domains Array of domain names
     * @param string $dcvMethod DCV method
     * @param string $certValidation Certificate validation type
     * @param bool $isReissue Whether this is a reissue operation
     * @return array API payload array
     */
    private function buildDigiCertPayload($account, $csr, $domains, $dcvMethod, $certValidation, $isReissue = false) {
        if ($isReissue) {
            return [
                'certificate_id' => $account['ca_id'],
                'CSRCode' => $csr,
                'certvalidation' => $certValidation,
                'dcv_method' => $dcvMethod,
                'webServer' => $account['web_server'] ?? -1,
                'ca_cert_id' => $account['ca_cert_id'],
                'dnsNames' => $domains,
                'san_support' => $account['san_support'] ?? 'no',
                'wildcard_support' => $account['wildcard_support'] ?? 'no',
                'san_count' => $account['san_count'] ?? 0
            ];
        }
        
        $payload = [
            'certType' => 'SSL',
            'productCode' => $account['product_code'],
            'CSR' => $csr,
            'certvalidation' => $certValidation,
            'validity' => $account['product_validity'],
            'webServer' => $account['web_server'] ?? -1,
            'dcv_method' => $dcvMethod,
            'dnsNames' => $domains,
            'conEmail' => $account['notification_email'],
            'san_support' => $account['san_support'] ?? 'no',
            'wildcard_support' => $account['wildcard_support'] ?? 'no',
            'san_count' => $account['san_count'] ?? 0
        ];
        
        // Add optional parameters
        if (!empty($account['ca_cert_id'])) {
            $payload['ca_cert_id'] = $account['ca_cert_id'];
        }
        
        // Add prevalidation for OV/EV
        if ($certValidation !== 'DV' && !empty($account['prevalidation_id'])) {
            $payload['SelectedOrgDigi'] = $account['prevalidation_id'];
            $this->logger->info('Added DigiCert prevalidation', ['prevalidation_id' => $account['prevalidation_id']]);
        }
        
        return $payload;
    }
    
    /**
     * Build Sectigo API payload for CreateOrder or Reissue
     * 
     * @param array $account ACME account details
     * @param string $csr Certificate Signing Request
     * @param array $domains Array of domain names
     * @param string $validationType Validation type (HTTP_CSR_HASH, etc.)
     * @param string $certValidation Certificate validation type
     * @param bool $isReissue Whether this is a reissue operation
     * @return array API payload array
     */
    private function buildSectigoPayload($account, $csr, $domains, $validationType, $certValidation, $isReissue = false) {
        $payload = [
            'productCode' => $account['product_code'],
            'CSR' => $isReissue ? null : $csr,
            'CSRCode' => $isReissue ? $csr : null,
            'certvalidation' => $certValidation,
            'dnsNames' => $domains,
            'validation_type' => $validationType,
            'validity' => $account['product_validity'],
            'webServer' => $account['web_server'] ?? -1,
            'conEmail' => $account['notification_email'] ?? '',
            'san_support' => $account['san_support'] ?? 'no',
            'wildcard_support' => $account['wildcard_support'] ?? 'no',
            'san_count' => $account['san_count'] ?? 0
        ];
        
        if ($isReissue) {
            $payload['certificate_id'] = $account['ca_id'];
            $payload['ignoreLateOrgDetailsChanges'] = true;
            unset($payload['CSR']); // Remove null CSR key
        } else {
            unset($payload['CSRCode']); // Remove null CSRCode key
        }
        
        // Add OV/EV prevalidation and contact details
        if ($certValidation !== 'DV') {
            if (!empty($account['prevalidation_id']) && !empty($account['prevalidation_status']) && !$isReissue) {
                $payload['prevalidationOrderNumber'] = $account['prevalidation_id'];
                $this->logger->info('Added Sectigo prevalidation', ['prevalidation_id' => $account['prevalidation_id']]);
            }
            
            if (!empty($account['prevalidation_contact'])) {
                $contact = $account['prevalidation_contact'];
                $payload['orgName'] = $contact['organization_name'];
                $payload['Country'] = $contact['country'];
                $payload['City'] = $contact['city'];
                $payload['Region'] = $contact['state'];
                $payload['AddressLine1'] = $contact['address_line1'] ?? '';
                $payload['AddressLine2'] = $contact['address_line2'] ?? '';
                $payload['PostalCode'] = $contact['zip'] ?? '';
                
                if (!empty($contact['org_contact_fname'])) {
                    $payload['appRepForename'] = $contact['org_contact_fname'];
                    $payload['appRepSurname'] = $contact['org_contact_lname'] ?? '';
                    $payload['appRepEmailAddress'] = $contact['org_contact_email'] ?? '';
                    $payload['appRepTelephone'] = $contact['org_contact_phone'] ?? '';
                    $payload['signerTitle'] = $contact['org_contact_title'];
                    $payload['signerForename'] = $contact['org_contact_fname'];
                    $payload['signerSurname'] = $contact['org_contact_lname'];
                    $payload['signerEmailAddress'] = $contact['org_contact_email'];
                }
            } else {
                $this->logger->warning('No prevalidation contact found for OV/EV ' . ($isReissue ? 'reissue' : 'order'));
            }
        }
        
        return $payload;
    }
    
    /**
     * Process DigiCert certificate order or reissue
     */
    private function processDigiCert($account, $csr, $domains, $dcvType, $acmeType) {
        try {
            // Map dcvType to DigiCert dcv_method
            $dcvMethodMap = [
                'http' => 'http-token',
                'https' => 'https-token',
                'dns' => 'dns-txt-token'
            ];
            $dcvMethod = $dcvMethodMap[$dcvType] ?? 'http-token';
            
            // Prepare common parameters
            $certValidation = $account['certvalidation'] ?? 'DV';

              
            
            if ($acmeType === 'new') {
                // Build CreateOrder payload
                $postArr = $this->buildDigiCertPayload($account, $csr, $domains, $dcvMethod, $certValidation, false);
                
                $this->logger->info('Calling DigiCert CreateOrder', ['domains' => count($domains)]);
                $api_response = $this->digiCert->CreateOrder($postArr);
                
                // Check for API errors
                if (isset($api_response['errors'])) {
                    $errorMessage = $api_response['errors'][0]['message'] ?? 'Unknown error occurred';
                    $this->logger->error('DigiCert CreateOrder failed', [
                        'certificate_id' => $account['https_cert_id'],
                        'error' => $errorMessage
                    ]);
                    return [
                        'success' => false,
                        'error' => $errorMessage,
                        'details' => $api_response
                    ];
                }
                
                // Extract DCV tokens and build certificate data
                $dcvTokens = $this->extractDigiCertDcvTokens($dcvMethod, $api_response);
                $saveData = $this->buildCertificateData($account, $dcvTokens, $api_response['domain'], $api_response['id']);
                
                // Add organization and contact data
                $saveData = $this->addOrganizationData($saveData, $account, $certValidation);
                
                
                
                // Save to database
                $saveResult = $this->crud->saveCertificateOrderData($saveData);
                
                if (!$saveResult['success']) {
                    $this->logger->error('Failed to save certificate data', [
                        'certificate_id' => $account['https_cert_id'],
                        'errors' => $saveResult['errors']
                    ]);
                }
                
                // Return combined response
                return [
                    'success' => true,
                    'api_response' => $api_response,
                    'save_result' => $saveResult
                ];
                
            } elseif ($acmeType === 'reissue') {
                // Build reissueCertificate payload
                $postArr = $this->buildDigiCertPayload($account, $csr, $domains, $dcvMethod, $certValidation, true);
                
                if (empty($postArr['certificate_id'])) {
                    return ['error' => 'Certificate ID required for reissue'];
                }
                
                $this->logger->info('Calling DigiCert reissueCertificate', ['cert_id' => $postArr['certificate_id']]);
                $api_response = $this->digiCert->reissueCertificate($postArr);
                
                // Check for API errors
                if (isset($api_response['errors'])) {
                    $errorMessage = $api_response['errors'][0]['message'] ?? 'Unknown error occurred';
                    $this->logger->error('DigiCert reissueCertificate failed', [
                        'certificate_id' => $account['https_cert_id'],
                        'error' => $errorMessage
                    ]);
                    return [
                        'success' => false,
                        'error' => $errorMessage,
                        'details' => $api_response
                    ];
                }
                
                // Extract DCV tokens
                $dcvTokens = $this->extractDigiCertDcvTokens($dcvMethod, $api_response);
                
                // Prepare data for saveCertificateReissueData
                $reissueData = [
                    'certificate_id' => $account['https_cert_id'],
                    'certificate_mgmt' => array_merge(
                        ['API_id' => $account['ca_id'], 'domain_name' => $api_response['orgWeb'] ?? ''],
                        array_diff_key($dcvTokens, ['fileName' => '', 'fileContent' => ''])
                    ),
                    'cert_details' => [
                        'geotrust_order_id' => $account['ca_id'],
                        'domain_name' => $api_response['orgWeb'] ?? ''
                    ]
                ];
                
                // Map DCV tokens to certificate_mgmt keys
                $reissueData['certificate_mgmt']['mFileName'] = $dcvTokens['fileName'];
                $reissueData['certificate_mgmt']['mFileContents'] = $dcvTokens['fileContent'];
                
                
                // Save to database
                $saveResult = $this->crud->saveCertificateReissueData($reissueData);
                
                if (!$saveResult['success']) {
                    $this->logger->error('Failed to save certificate reissue data', [
                        'certificate_id' => $account['https_cert_id'],
                        'errors' => $saveResult['errors']
                    ]);
                }
                
                // Return combined response
                return [
                    'success' => true,
                    'api_response' => $api_response,
                    'save_result' => $saveResult
                ];
                
            } else {
                return ['error' => 'Unsupported acme_type for DigiCert: ' . $acmeType];
            }
            
        } catch (Exception $e) {
            $this->logger->error('DigiCert processing error: ' . $e->getMessage());
            return ['error' => 'DigiCert processing failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Process Sectigo certificate order or reissue
     */
    private function processSectigo($account, $csr, $domains, $dcvType, $acmeType) {
        try {
            
            $validationTypeMap = [
                'http' => 'HTTP_CSR_HASH',
                'https' => 'HTTPS_CSR_HASH',
                'dns' => 'CNAME_CSR_HASH'
            ];
            $validationType = $validationTypeMap[$dcvType] ?? 'HTTP_CSR_HASH';
            
            // Calculate SAN count (excluding common name)
            $sanValue = count($domains) - 1;
            
            // Get certification validation type
            $certValidation = $account['certvalidation'] ?? 'DV';
            
            if ($acmeType === 'new') {
                // Build createOrder payload
                $postArr = $this->buildSectigoPayload($account, $csr, $domains, $validationType, $certValidation, false);
                
                $this->logger->info('Calling Sectigo createOrder', ['domains' => count($domains), 'validation' => $certValidation]);
                $api_response = $this->sectigo->createOrder($postArr);

                // Check for API errors - response[0] = 0 means success, any other value is error code
                if (isset($api_response['response'][0]) && $api_response['response'][0] != 0) {
                    $errorMessage = $api_response['response'][1] ?? 'Unknown error occurred';
                    $this->logger->error('Sectigo CreateOrder failed', [
                        'certificate_id' => $account['https_cert_id'],
                        'error' => $errorMessage
                    ]);
                    return [
                        'success' => false,
                        'error' => $errorMessage,
                        'details' => $api_response['response'][1]
                    ];
                }
                
                // Extract DCV tokens and build certificate data
                $dcvTokens = $this->extractSectigoDcvTokens($validationType, $api_response, false);
                $saveData = $this->buildCertificateData($account, $dcvTokens, $api_response['csrInfo']['orgWeb'], $api_response['response'][1]);
                
                // Add organization and contact data
                $saveData = $this->addOrganizationData($saveData, $account, $certValidation);
                
                // Add multi-domain entries
                $saveData = $this->addMultiDomainData($saveData, $domains, $account['https_cert_id']);
                
                // Save to database
                $saveResult = $this->crud->saveCertificateOrderData($saveData);
                
                if (!$saveResult['success']) {
                    $this->logger->error('Failed to save certificate data', [
                        'certificate_id' => $account['https_cert_id'],
                        'errors' => $saveResult['errors']
                    ]);
                }
                
                // Return combined response
                return [
                    'success' => true,
                    'api_response' => $api_response,
                    'save_result' => $saveResult
                ];

                
            } elseif ($acmeType === 'reissue') {
                // Build reissueCertificate payload
                $postArr = $this->buildSectigoPayload($account, $csr, $domains, $validationType, $certValidation, true);
                
                $this->logger->info('Calling Sectigo reissueCertificate', ['order_id' => $account['ca_id']]);
                $api_response = $this->sectigo->reissueCertificate($postArr);

                if (isset($api_response['response'][0]) && $api_response['response'][0] != 0) {
                    $errorMessage = $api_response['response'][1] ?? 'Unknown error occurred';
                    $this->logger->error('Sectigo Reissue failed', [
                        'certificate_id' => $account['https_cert_id'],
                        'error' => $errorMessage
                    ]);
                    return [
                        'success' => false,
                        'error' => $errorMessage,
                        'details' => $api_response['response'][1]
                    ];
                }
                
                // Extract DCV tokens
                $dcvTokens = $this->extractSectigoDcvTokens($validationType, $api_response, true);
                
                // Prepare data for saveCertificateReissueData
                $reissueData = [
                    'certificate_id' => $account['https_cert_id'],
                    'certificate_mgmt' => array_merge(
                        ['API_id' => $account['ca_id'], 'domain_name' => $api_response['csrInfo']['orgWeb'] ?? ''],
                        [
                            'mFileName' => $dcvTokens['fileName'],
                            'mFileContents' => $dcvTokens['fileContent'],
                            'comd5checkSum' => $dcvTokens['comd5checkSum'],
                            'cosha256checkSum' => $dcvTokens['cosha256checkSum'],
                            'counqcheckSum' => $dcvTokens['counqcheckSum'],
                            'mUniqueVal' => $dcvTokens['uniqueVal']
                        ]
                    ),
                    'cert_details' => [
                        'geotrust_order_id' => $account['ca_id'],
                        'domain_name' => $api_response['csrInfo']['orgWeb'] ?? ''
                    ]
                ];
                
                // Add multi-domain entries
                $reissueData = $this->addMultiDomainData($reissueData, $domains, $account['https_cert_id']);
                
                // Save to database
                $saveResult = $this->crud->saveCertificateReissueData($reissueData);
                
                if (!$saveResult['success']) {
                    $this->logger->error('Failed to save certificate reissue data', [
                        'certificate_id' => $account['https_cert_id'],
                        'errors' => $saveResult['errors']
                    ]);
                }
                
                // Return combined response
                return [
                    'success' => true,
                    'api_response' => $api_response,
                    'save_result' => $saveResult
                ];   
                

                
            } else {
                return ['error' => 'Unsupported acme_type for Sectigo: ' . $acmeType];
            }
            
        } catch (Exception $e) {
            $this->logger->error('Sectigo processing error: ' . $e->getMessage());
            return ['error' => 'Sectigo processing failed: ' . $e->getMessage()];
        }
    }
}
