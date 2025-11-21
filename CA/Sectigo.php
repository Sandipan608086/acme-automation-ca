<?php
require_once __DIR__ . '/../Config/settings.php';
require_once __DIR__ . '/../Config/Logger.php';

Class Sectigo {

    private $username;
    private $apiBaseUrl;
    private $settings;
    private $password;
    private $logger;

    public function __construct() {
        try {
            $this->logger = Logger::getInstance();
            $this->settings = new Settings();
            $encryptedUsername = $this->settings->getSetting('CO_API_USERNAME');
            $encryptedPassword = $this->settings->getSetting('CO_API_PASSWORD');
            
            if (empty($encryptedUsername) || empty($encryptedPassword)) {
                throw new Exception('Sectigo API credentials not found in settings');
            }
            
            $this->username = $this->settings->decrypt($encryptedUsername);
            $this->password = $this->settings->decrypt($encryptedPassword);
            
            if (empty($this->username) || empty($this->password)) {
                throw new Exception('Failed to decrypt Sectigo API credentials');
            }
            
            $this->apiBaseUrl = 'https://secure.trust-provider.com/';
        } catch (Exception $e) {
            $this->logger->error('Sectigo Constructor Error: ' . $e->getMessage());
            throw $e;
        }
    }

    function executeAPI($url,$content)
    {
        try
        { 	
            $ch = curl_init();
            if ($ch === false) {
                throw new Exception('Failed to initialize cURL');
            }
            
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, Array("Content-Type: text/xml; charset=utf-8"));
            curl_setopt($ch, CURLOPT_HEADER, 0);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $content);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
            
            $response = curl_exec($ch);
            
            if ($response === false) {
                $error = curl_error($ch);
                curl_close($ch);
                throw new Exception('cURL error: ' . $error);
            }
            
            curl_close($ch);   
            return $response;
        }
        catch(Exception $e)
        {		
            $this->logger->error('Sectigo API Error: ' . $e->getMessage());
            return 'Error: ' . $e->getMessage();	
        } 
    }
    private function decodeAndValidateCSR($csrCode)
    {
        $returnParam = [];
        $settings = new Settings();
        $decode = $settings->DecodeCSR($csrCode);
        $return_data = explode(PHP_EOL, trim($decode));

        if (!isset($return_data) || !count($return_data)) {
            $returnParam['Error'] = 'Error In CSR';
            return $returnParam;
        }

        if ($return_data[0] == 0) {
            $validityresult = [];
            for ($i = 1; $i < count($return_data); $i++) {
                $temp = explode('=', $return_data[$i]);
                if (count($temp) == 2) {
                    $validityresult[$temp[0]] = $temp[1];
                }
            }

            $returnParam['orgName'] = $validityresult['O'] ?? '';
            $returnParam['orgCountry'] = $validityresult['C'] ?? '';
            $returnParam['orgCity'] = $validityresult['L'] ?? '';
            $returnParam['orgState'] = $validityresult['S'] ?? '';
            $returnParam['orgWeb'] = $validityresult['CN'] ?? '';
            $returnParam['md5Hash'] = $validityresult['md5'] ?? '';
            $returnParam['sha256Hash'] = $validityresult['sha256'] ?? '';
        } else {
            $returnParam['Error'] = $return_data[1];
        }

        return $returnParam;
    }
    
    function CheckOrderStatus($postArr)
    {
        $endPoint=$this->apiBaseUrl.'products/!GetDetailedOrderStatus';
        $content=http_build_query(array('loginName'=>$this->username,'loginPassword'=>$this->password,'orderNumber'=>$postArr['orderId'],'queryType'=>1));      
        $data= $this->executeAPI($endPoint,$content); 
        $return_data=explode(PHP_EOL,trim($data));
        return $return_data;           
    }

    function RevokeCert($postArr)
    {
        $endPoint=$this->apiBaseUrl.'products/!AutoRevokeSSL';
        $content=http_build_query(array('loginName'=>$this->username,'loginPassword'=>$this->password,'orderNumber'=>$postArr['orderId'],'revocationReason'=>'Want to cancel SSL certificates'));      
        $data= $this->executeAPI($endPoint,$content); 
        
        $return_data=explode(PHP_EOL,trim($data));
        return $return_data;           
    }


   function UpdateDCVInfo($postArr)
    { 
       $endPoint=$this->apiBaseUrl.'products/!AutoUpdateDCV'; 
       $content=http_build_query(array('loginName'=>$this->username,'loginPassword'=>$this->password,'orderNumber'=>$postArr['OrderNumber'],'domainName'=>$postArr['domainName'],'newMethod'=>$postArr['dcvMethod'])); 
        $alert=$this->executeAPI($endPoint,$content);
        parse_str($alert, $return_data);
        return $return_data;
    }

    function reissueCertificate($postArr)
    {
        try {
            // Validate required parameters
            if (empty($postArr['CSRCode']) || empty($postArr['certificate_id'])) {
                $this->logger->error('Sectigo reissueCertificate: CSRCode and orderid are required');
                return ['error' => 'Missing required parameters: CSRCode or orderid'];
            }
            
            // Decode and validate CSR
            $csrInfo = $this->decodeAndValidateCSR($postArr['CSRCode']);
            
            // If CSR validation failed, return error
            if (isset($csrInfo['Error'])) {
                $this->logger->error('Sectigo reissueCertificate CSR validation error: ' . $csrInfo['Error']);
                return ['error' => $csrInfo['Error']];
            }
            
            $postArr['orgWeb'] = $csrInfo['orgWeb'];

            $endPoint = $this->apiBaseUrl . 'products/!AutoReplaceSSL';
            
            // Get DNS names array directly
            $dnsArr = $postArr['dnsNames'] ?? [];
            
            // Validate product compatibility
            $valid = $this->determineValidProduct($postArr['orgWeb'], $dnsArr, $postArr['wildcard_support'], $postArr['san_support']);
            if (!$valid['valid']) {
                $this->logger->error('Sectigo reissueCertificate invalid domain/SAN: ' . $valid['error']);
                return ['error' => $valid['error']];
            }
            
            // Validate SAN count
            $counts = $this->SanCount($valid['sanCount'], $postArr['san_count']);
            if (!$counts['valid']) {
                $this->logger->error('Sectigo reissueCertificate invalid SAN count: ' . $counts['error']);
                return ['error' => $counts['error']];
            }
            
            // Prepare domain data for API
            $domainData = $this->prepareDomainNames($postArr);
            
            // Determine DCV token
            $dcvToken = $this->determineDcvToken($postArr, $dnsArr);
            
            // Build reissue parameters
            $params = $this->buildReissueParams($postArr, $domainData, $dcvToken);
            
            // Execute API call
             $content = http_build_query($params);
             $data = $this->executeAPI($endPoint, $content);
            
             // Check for API errors
             if (strpos($data, 'Error:') === 0) {
                 $this->logger->error('Sectigo reissueCertificate API error: ' . $data);
                 return ['error' => $data];
             }
            
            // // Parse and return response
            return $this->parseApiResponse($data,$csrInfo);;
        } catch (Exception $e) {
            $this->logger->error('Sectigo reissueCertificate Error: ' . $e->getMessage());
            return ['error' => 'Reissue failed: ' . $e->getMessage()];
        }
    }

    /**
     * Prepare domain names - shared by both createOrder and reissue
     */
    private function prepareDomainNames($postArr)
    {
        $domainNames = '';
        $primaryDomainName = '';
        $dnsArray = [];
        
        if (isset($postArr['dnsNames']) && count($postArr['dnsNames'])) {
            $i = 0;
            foreach ($postArr['dnsNames'] as $dns) {
                if (!empty($dns)) {
                    if ($i == 0) {
                        $primaryDomainName = $dns;
                    }
                    $domainNames .= $dns . ',';
                    $dnsArray[] = $dns;
                    $i++;
                }
            }
        }
        
        return [
            'domainNames' => rtrim($domainNames, ','),
            'primaryDomainName' => $primaryDomainName,
            'dnsArray' => $dnsArray
        ];
    }

    /**
     * Build reissue parameters
     */
    private function buildReissueParams($postArr, $domainData, $dcvToken)
    {
        $isMultiDomain = (count($domainData['dnsArray']) > 1);
        
        // Base parameters
        $params = [
            'loginName' => $this->username,
            'loginPassword' => $this->password,
            'orderNumber' => $postArr['certificate_id'],
            'csr' => $postArr['CSRCode'],
            'isCustomerValidated' => 'N',
            'validationTokens' => $dcvToken,
        ];
        
        // Add domain parameters for multi-domain
        if ($isMultiDomain) {
            $params['domainNames'] = $domainData['domainNames'];
            $params['primaryDomainName'] = $domainData['primaryDomainName'];
        }
        
        // Add organization details if not DV - reuse same logic
        if ($postArr['certvalidation'] !== 'DV') {
            $this->addOrganizationParams($params, $postArr, true);
        }
        
        return $params;
    }

    function createOrder($postArr)
    {
        try {
            // Validate required parameters
            if (empty($postArr['productCode']) || empty($postArr['CSR'])) {
                $this->logger->error('Sectigo createOrder: Missing required parameters - productCode or CSR');
                return ['error' => 'Missing required parameters: productCode or CSR'];
            }

            // Decode and validate CSR
            $csrInfo = $this->decodeAndValidateCSR($postArr['CSR']);
            
            // If CSR validation failed, return error
            if (isset($csrInfo['Error'])) {
                $this->logger->error('Sectigo createOrder CSR validation error: ' . $csrInfo['Error']);
                return ['error' => $csrInfo['Error']];
            }
            
            $postArr['orgWeb'] = $csrInfo['orgWeb'];
            
            $endPoint = $this->apiBaseUrl . 'products/!AutoApplySSL';
            
            // Get DNS names array directly
            $dnsArr = $postArr['dnsNames'] ?? [];
            // Validate product compatibility
            $valid = $this->determineValidProduct($postArr['orgWeb'], $dnsArr, $postArr['wildcard_support'], $postArr['san_support']);
            if (!$valid['valid']) {
                $this->logger->error('Sectigo createOrder invalid domain/SAN: ' . $valid['error']);
                return ['error' => $valid['error']];
            }
            
            // Validate SAN count
            $counts = $this->SanCount($valid['sanCount'], $postArr['san_count']);
            if (!$counts['valid']) {
                $this->logger->error('Sectigo createOrder invalid SAN count: ' . $counts['error']);
                return ['error' => $counts['error']];
            }
            
             $domainData = $this->prepareDomainNames($postArr);

            // Determine DCV method/token
            $dcvToken = $this->determineDcvToken($postArr, $dnsArr);
            
            // Build base parameters
            $params = $this->buildBaseParams($postArr);
            
            // Add domain-specific parameters
            if (count($dnsArr) > 1) {
                $this->addMultiDomainParams($params, $postArr, $dcvToken);
            } else {
                $this->addSingleDomainParams($params, $dcvToken);
            }
            
            // Add organization details if not DV
            if (isset($postArr['certvalidation']) && $postArr['certvalidation'] !== 'DV') {
                $this->addOrganizationParams($params, $postArr);
            }
            
            // Add prevalidation and contact details if provided
            $this->addPrevalidationParams($params, $postArr);
            
           
            // Execute API call
            $content = http_build_query($params);
            $data = $this->executeAPI($endPoint, $content);
            
            // Check for API errors
            if (strpos($data, 'Error:') === 0) {
                $this->logger->error('Sectigo createOrder API error: ' . $data);
                return ['error' => $data];
            }
            
            // Parse and return response
            return $this->parseApiResponse($data,$csrInfo);
        } catch (Exception $e) {
            $this->logger->error('Sectigo createOrder Error: ' . $e->getMessage());
            return ['error' => 'Order creation failed: ' . $e->getMessage()];
        }
    }

    /**
     * Determine the valid product based on SAN support & Wildcard support
     */
    private function determineValidProduct($mainDomain, $dnsArr, $wildcardSupport, $sanSupport)
    {
        // Convert string values to boolean
        $wildcardSupport = (strtolower($wildcardSupport) === 'yes');
        $sanSupport = (strtolower($sanSupport) === 'yes');
        
        // Check if main domain is wildcard
        $hasWildcard = (strpos($mainDomain, '*') !== false);
        
        // Extract base domain from main domain (remove www. or *. if present)
        $baseDomain = preg_replace('/^(www\.|\\*\.)/', '', $mainDomain);
        $wwwDomain = 'www.' . $baseDomain;
        $wildcardDomain = '*.' . $baseDomain;
        
        // Check if any SAN domains have wildcards
        $hasWildcardInDns = false;
        if (!empty($dnsArr)) {
            foreach ($dnsArr as $domain) {
                if (strpos($domain, '*') !== false) {
                    $hasWildcardInDns = true;
                    break;
                }
            }
        }
        
        // CASE 1: Both wildcard and SAN NOT supported
        if (!$sanSupport && !$wildcardSupport) {
            // No wildcard allowed at all
            if ($hasWildcard || $hasWildcardInDns) {
                return [
                    'valid' => false,
                    'error' => 'Wildcard domains are not supported for this product',
                    'sanCount' => 0
                ];
            }
            
            // Only single domain with optional www variant allowed
            if (!empty($dnsArr)) {
                // Check if dnsArr only contains mainDomain and/or www.mainDomain variants
                foreach ($dnsArr as $dns) {
                    if ($dns !== $mainDomain && $dns !== $baseDomain && $dns !== $wwwDomain) {
                        return [
                            'valid' => false,
                            'error' => 'Only ' . $mainDomain . ' and ' . $wwwDomain . ' are allowed for this product',
                            'sanCount' => 0
                        ];
                    }
                }
            }
        }
        
        // CASE 2: Wildcard supported, SAN NOT supported
        if ($wildcardSupport && !$sanSupport) {
            // Main domain MUST have wildcard
            if (!$hasWildcard) {
                return [
                    'valid' => false,
                    'error' => 'Main domain must be a wildcard domain (e.g., *.example.com) for this product',
                    'sanCount' => 0
                ];
            }
            
            // dnsArr should only contain mainDomain without * (base domain)
            if (!empty($dnsArr)) {
                foreach ($dnsArr as $dns) {
                    // Only allow the base domain (mainDomain without *)
                    if ($dns !== $baseDomain) {
                        return [
                            'valid' => false,
                            'error' => 'For wildcard-only product, dnsArr can only contain ' . $baseDomain . ' (mainDomain without *)',
                            'sanCount' => 0
                        ];
                    }
                }
            }
        }
        
        // CASE 3: Wildcard NOT supported, SAN supported
        if (!$wildcardSupport && $sanSupport) {
            // No wildcard allowed anywhere
            if ($hasWildcard || $hasWildcardInDns) {
                return [
                    'valid' => false,
                    'error' => 'Wildcard domains are not supported for this product',
                    'sanCount' => 0
                ];
            }
            // Multiple domains allowed, validation passes
        }
        
        // CASE 4: Both wildcard and SAN supported
        // Wildcard allowed in mainDomain and dnsArr but not mandatory
        // No additional validation needed - most flexible case
        
        // Calculate unique SAN count (exclude mainDomain, www.mainDomain, *.mainDomain)
        $sanCount = 0;
        $excludeDomains = [$mainDomain, $baseDomain, $wwwDomain, $wildcardDomain];
        
        if (!empty($dnsArr)) {
            foreach ($dnsArr as $dns) {
                if (!in_array($dns, $excludeDomains)) {
                    $sanCount++;
                }
            }
        }
        
        // Determine product type
        $productType = 'single';
        if ($hasWildcard || $hasWildcardInDns) {
            $productType = 'wildcard';
        } elseif ($sanCount > 0 || (!empty($dnsArr) && count($dnsArr) > 0)) {
            $productType = 'multi-domain';
        }
        
        return [
            'valid' => true,
            'productType' => $productType,
            'hasWildcard' => ($hasWildcard || $hasWildcardInDns),
            'sanCount' => $sanCount
        ];
    }

    /**
     * Validate SAN count against maximum allowed
     */
    private function SanCount($calculatedSans, $mxSans)
    {
        if ($mxSans < $calculatedSans) {
            return [
                'valid'=> false,
                'error' => 'The number of SANs exceeds the maximum allowed for the selected product. Maximum SANs allowed: ' . $mxSans . ', SANs provided: ' . $calculatedSans
            ];
        }
        return ['valid' => true];
    }

    /**
     * Determine DCV token based on validation type and domains
     */
    private function determineDcvToken($postArr, $dnsArr)
    {
        $isMultiDomain = (count($dnsArr) > 1);
        $validationType = $postArr['validation_type'] ?? 'HTTP_CSR_HASH';
        
        // Check for wildcard domains - force CNAME validation
        if ($this->hasWildcardInOrder($postArr, $dnsArr)) {
            return $isMultiDomain ? 'ALLCNAMECSRHASH' : 'CNAME_CSR_HASH';
        }
        
        // Determine token based on validation_type
        if ($validationType === 'HTTPS_CSR_HASH') {
            return $isMultiDomain ? 'ALLHTTPSCSRHASH' : 'HTTPS_CSR_HASH';
        } elseif ($validationType === 'CNAME_CSR_HASH') {
            return $isMultiDomain ? 'ALLCNAMECSRHASH' : 'CNAME_CSR_HASH';
        } else {
            // Default to HTTP_CSR_HASH
            return $isMultiDomain ? 'ALLHTTPCSRHASH' : 'HTTP_CSR_HASH';
        }
    }

    /**
     * Check if order contains wildcard domains
     */
    private function hasWildcardInOrder($postArr, $dnsArr)
    {
        // Check orgWeb (common name)
        if (isset($postArr['orgWeb']) && strpos($postArr['orgWeb'], '*') !== false) {
            return true;
        }
        
        // Check DNS names array
        if (!empty($dnsArr)) {
            foreach ($dnsArr as $dns) {
                if (!empty($dns) && strpos($dns, '*') !== false) {
                    return true;
                }
            }
        }
        
        return false;
    }

    /**
     * Build base parameters common to all orders
     */
    private function buildBaseParams($postArr)
    {
        $validityArr = ['12' => '365', '24' => '730', '36' => '1095'];
        
        return [
            'loginName' => $this->username,
            'loginPassword' => $this->password,
            'product' => $postArr['productCode'],
            'days' => $validityArr[$postArr['validity']],
            'serverSoftware' => $postArr['webServer'],
            'csr' => $postArr['CSR'],
            'prioritiseCSRValues' => 'N',
            'emailAddress' => $postArr['conEmail'],
            'validationEmailAddress' => $postArr['conEmail'],
            'contactEmailAddress' => $postArr['conEmail'],
            'isCustomerValidated' => 'N',
            'showCertificateID' => 'Y',
            'showCertificateState' => 'Y',
            'test' => 'N'
        ];
    }

    /**
     * Add multi-domain specific parameters
     */
    private function addMultiDomainParams(&$params, $postArr, $dcvToken)
    {
        $domainData = $this->prepareDomainNames($postArr);
        
        $params['domainNames'] = $domainData['domainNames'];
        $params['primaryDomainName'] = $domainData['primaryDomainName'];
        $params['validationTokens'] = $dcvToken;
    }

    /**
     * Add single domain specific parameters
     */
    private function addSingleDomainParams(&$params, $dcvToken)
    {
        $params['dcvMethod'] = $dcvToken;
    }

    /**
     * Add organization parameters for OV/EV certificates
     * Supports both createOrder and reissue
     */
    private function addOrganizationParams(&$params, $postArr, $isReissue = false)
    {
        $params['organizationName'] = str_replace('&', '&amp;', $postArr['orgName'] ?? '');
        $params['streetAddress1'] = str_replace('&', '&amp;', $postArr['AddressLine1'] ?? '');
        
        // Add streetAddress2 if provided
        if (!empty($postArr['AddressLine2'])) {
            $params['streetAddress2'] = str_replace('&', '&amp;', $postArr['AddressLine2']);
        }
        
        $params['localityName'] = $postArr['City'] ?? '';
        $params['stateOrProvinceName'] = $postArr['Region'] ?? '';
        $params['postalCode'] = $postArr['PostalCode'] ?? '';
        $params['countryName'] = $postArr['Country'] ?? '';
        $params['joiCountryName'] = $postArr['Country'] ?? '';
        
        // Add optional flag for reissue
        if ($isReissue && isset($postArr['ignoreLateOrgDetailsChanges']) && $postArr['ignoreLateOrgDetailsChanges']) {
            $params['ignoreLateOrgDetailsChanges'] = 'Y';
        }
    }

    /**
     * Add prevalidation and contact parameters if provided
     */
    private function addPrevalidationParams(&$params, $postArr)
    {
        if (!empty($postArr['prevalidationOrderNumber'])) {
            $params['prevalidationOrderNumber'] = $postArr['prevalidationOrderNumber'];
        }
        
        // Add authorized representative if provided
        if (!empty($postArr['appRepForename'])) {
            $params['appRepForename'] = $postArr['appRepForename'];
            $params['appRepSurname'] = $postArr['appRepSurname'] ?? '';
            $params['appRepEmailAddress'] = $postArr['appRepEmailAddress'] ?? '';
            $params['appRepTelephone'] = $postArr['appRepTelephone'] ?? '';
        }
        
        // Add signer if provided
        if (!empty($postArr['signerForename'])) {
            $params['signerTitle'] = $postArr['signerTitle'] ?? '';
            $params['signerForename'] = $postArr['signerForename'];
            $params['signerSurname'] = $postArr['signerSurname'] ?? '';
            $params['signerEmailAddress'] = $postArr['signerEmailAddress'] ?? '';
        }
    }

    /**
     * Parse API response into array
     */
    private function parseApiResponse($data, $csrInfo)
    {
        $ret_mixed= [];
        $NEWLINE_RE = '/(\r\n)|\r|\n/';
        $data = preg_replace($NEWLINE_RE, '|', trim($data));
        $ret= explode('|', trim($data));
        $ret_mixed['response'] = $ret;
        $ret_mixed['csrInfo'] = $csrInfo;
        return $ret_mixed;
    }
}
?>