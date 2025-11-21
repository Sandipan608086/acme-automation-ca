<?php
require_once __DIR__ . '/../Config/settings.php';
require_once __DIR__ . '/../Config/Logger.php';

Class DigiCert 
{
    private $apiKey;
    private $apiBaseUrl;
    private $settings;
    private $container;
    private $logger;
    
    public function __construct() 
    {
        try {
            $this->logger = Logger::getInstance();
            $this->settings = new Settings();
            $encryptedKey = $this->settings->getSetting('DI_API_PASSWORD');
            
            if (empty($encryptedKey)) {
                throw new Exception('DigiCert API key not found in settings');
            }
            
            $this->apiKey = $this->settings->decrypt($encryptedKey);
            
            if (empty($this->apiKey)) {
                throw new Exception('Failed to decrypt DigiCert API key');
            }
            
            $this->apiBaseUrl = 'https://www.digicert.com/services/v2';
            $container=370286;
        } catch (Exception $e) {
            $this->logger->error('DigiCert Constructor Error: ' . $e->getMessage());
            throw $e;
        }
        
    }
    
    private function prepareClient ($args, $operation, $method = "POST") {
        try {
            $content = json_encode($args);
            if ($content === false && $args !== null) {
                throw new Exception('JSON encode error: ' . json_last_error_msg());
            }
            
            $this->ch = curl_init($this->apiBaseUrl . $operation);
            if ($this->ch === false) {
                throw new Exception('Failed to initialize cURL');
            }
            
            $curl_opts = array (
                CURLOPT_RETURNTRANSFER => 1, 
                CURLOPT_HEADER         => 0,
                CURLOPT_FOLLOWLOCATION => 0,
                CURLOPT_USERAGENT      => "Mozilla/5.0 (Windows; U; Windows NT 5.1; en-US; rv:x.x.x) Gecko/20041107 Firefox/x.x", // who am i
                CURLOPT_AUTOREFERER    => 0,
                CURLOPT_CONNECTTIMEOUT => 120,
                CURLOPT_TIMEOUT        => 120,
                CURLOPT_MAXREDIRS      => 10, 
                CURLOPT_SSLVERSION	   => 6,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_SSL_VERIFYPEER => 0,
                CURLOPT_HTTPHEADER	   => array("Content-Type: application/json; charset=UTF-8", "X-DC-DEVKEY: ".$this->apiKey)
            );

            if ($method == "GET") {
                $curl_opts[CURLOPT_POST] = 0;
            }
            else if ($method == "PUT") {
                $curl_opts[CURLOPT_CUSTOMREQUEST] = "PUT";
               if($args!=null){ $curl_opts[CURLOPT_POSTFIELDS] = $content; }
            }
            else if ($method == "DELETE") {
                $curl_opts[CURLOPT_CUSTOMREQUEST] = "DELETE";
               if($args!=null){ $curl_opts[CURLOPT_POSTFIELDS] = $content; }
            }
             else {
                $curl_opts[CURLOPT_POST] = 1;
                $curl_opts[CURLOPT_POSTFIELDS] = $content;
            }

            curl_setopt_array($this->ch, $curl_opts);

            if (curl_errno($this->ch)) {
                throw new Exception('cURL error: ' . curl_error($this->ch));
            }
            
            # Disable warnings
            libxml_use_internal_errors(false);
        } catch (Exception $e) {
            $this->logger->error('DigiCert prepareClient Error: ' . $e->getMessage());
            throw $e;
        }
	}
	
	private function sendPOST() 
	 {
        try {
            $result = curl_exec($this->ch);
            
            if ($result === false) {
                $error = curl_error($this->ch);
                $errno = curl_errno($this->ch);
                curl_close($this->ch);
                throw new Exception('cURL execution error (' . $errno . '): ' . $error);
            }
            
            $this->response = curl_getinfo($this->ch);
            curl_close($this->ch);
            return $result;
        } catch (Exception $e) {
            $this->logger->error('DigiCert sendPOST Error: ' . $e->getMessage());
            if (isset($this->ch)) {
                curl_close($this->ch);
            }
            throw $e;
        }
	 }

     function DownloadCert($orderId) {
		$certArr=array();
		$this->prepareClient(null, "/certificate/download/order/".$orderId."/format/pem_all", $method="GET");
		$certs= $this->sendPOST();
		preg_match_all('/(?P<begin>-+[^-]+-+)(?P<body>.*?)(?P<end>-+[^-]+-+)/s', $certs, $m,PREG_PATTERN_ORDER); 
		$certArr['ServerCert']=$m[0][0];
		$certArr['InterCert']=$m[0][1];
		$certArr['RootCert']=$m[0][2];
		return $certArr;
	}

    function getCertificateDetails($certId)
    {
        $this->prepareClient(null, "/order/certificate/".$certId, $method="GET");
        $data=$this->sendPOST();
        return json_decode($data,true);	
    }

    function ValidationStatus($ordID)
    {
        $this->prepareClient(null, "/order/certificate/".$ordID."/validation",$method="GET");
		$data=$this->sendPOST();
		return $data;	  
    }



     function RevokeCert($postArr)
     {
		$data=array('comments'=>'I no longer need this cert.','skip_approval'=>true);
		$this->prepareClient($data, "/order/certificate/".$postArr['API_id']."/revoke",$method="PUT");
		$data=$this->sendPOST();
		$return_data=json_decode($data,true);
        return $return_data;  
     }
    
     function ChangeOrderDCV($postArr)
     {
        $data=array('dcv_method'=>$postArr['dcv_method']);
        $this->prepareClient($data, "/order/certificate/".$postArr['API_id']."/dcv-method",$method="PUT");
        $data=$this->sendPOST();
        $return_data=json_decode($data,true);
        return $return_data;  
     }
     function RequestOrderDCV($postArr)
     {
        $this->prepareClient(null, "/order/certificate/".$postArr['API_id']."/dcv-random-value",$method="PUT");
        $data=$this->sendPOST();
        $return_data=json_decode($data,true);
        return $return_data;
     }
     function CheckOrderDCV($postArr)
     {
        $this->prepareClient(null, "/order/certificate/".$postArr['API_id']."/check-dcv",$method="PUT");
        $data=$this->sendPOST();
        $return_data=json_decode($data,true);
        return $return_data; 
     }
    
    function duplicateCertificate($postArr)
    {
        try {
            // Validate required parameters
            if (empty($postArr['CSRCode']) || empty($postArr['certificate_id'])) {
                $this->logger->error('DigiCert duplicateCertificate: CSRCode and certificate_id are required');
                return ['error' => 'CSRCode and certificate_id are required'];
            }
            
            // Decode and validate CSR
            $csrInfo = $this->decodeAndValidateCSR($postArr['CSRCode']);
            
            // If CSR validation failed, return error
            if (isset($csrInfo['Error'])) {
                $this->logger->error('DigiCert duplicateCertificate CSR validation error: ' . $csrInfo['Error']);
                return ['error' => $csrInfo['Error']];
            }
            $postArr['orgWeb']= $csrInfo['orgWeb'];
            // Prepare SAN domains array
            $dnsArr = $this->prepareDnsNames($postArr);
            $valid=$this->determineValidProduct($postArr['orgWeb'], $dnsArr, $postArr['wildcard_support'], $postArr['san_support']);
            if(!$valid['valid']){
                $this->logger->error('DigiCert duplicateCertificate invalid domain/SAN: ' . $valid['error']);
                return ['error' => $valid['error']];
            }
            $counts=$this->SanCount($valid['sanCount'], $postArr['san_count']);
            if(!$counts['valid']){
                $this->logger->error('DigiCert duplicateCertificate invalid SAN count: ' . $counts['error']);
                return ['error' => $counts['error']];
            }

             
            // Build duplicate data
            $data = $this->buildDuplicateData($postArr, $dnsArr);
            
            // Send duplicate request
            $this->prepareClient($data, "/order/certificate/" . $postArr['certificate_id'] . "/duplicate");
            $result = $this->sendPOST();
            
            $decoded = json_decode($result, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->logger->error('DigiCert duplicateCertificate JSON decode error: ' . json_last_error_msg());
                return ['error' => 'Invalid API response format'];
            }
            
            return $decoded;
        } catch (Exception $e) {
            $this->logger->error('DigiCert duplicateCertificate Error: ' . $e->getMessage());
            return ['error' => 'Duplicate failed: ' . $e->getMessage()];
        }
    } 

    function buildDuplicateData($postArr, $domainArr)
    {
        $certificate = [
            'common_name' => $postArr['orgWeb'],
            'csr' => $postArr['CSRCode'],
            'server_platform' => ['id' => $postArr['webServer']],
            'signature_hash' => 'sha256',
            'ca_cert_id' => $postArr['ca_cert_id']
        ];

        // Add DNS names if SANs are provided
        if (!empty($domainArr)) {
            $certificate['dns_names'] = $domainArr;
        }

        $data = [
            'certificate' => $certificate
        ];

        return $data;
    }

    
    function reissueCertificate($postArr)
    {
        try {
            // Validate required parameters
            if (empty($postArr['CSRCode']) || empty($postArr['certificate_id'])) {
                $this->logger->error('DigiCert reissueCertificate: CSRCode and certificate_id are required');
                return ['error' => 'CSRCode and certificate_id are required'];
            }
            
            // Decode and validate CSR
            $csrInfo = $this->decodeAndValidateCSR($postArr['CSRCode']);
            
            // If CSR validation failed, return error
            if (isset($csrInfo['Error'])) {
                $this->logger->error('DigiCert reissueCertificate CSR validation error: ' . $csrInfo['Error']);
                return ['error' => $csrInfo['Error']];
            }
            $postArr['orgWeb']= $csrInfo['orgWeb'];
            // Prepare SAN domains array
            $dnsArr = $this->prepareDnsNames($postArr);

            $valid=$this->determineValidProduct($postArr['orgWeb'], $dnsArr, $postArr['wildcard_support'], $postArr['san_support']);
            if(!$valid['valid']){
                $this->logger->error('DigiCert reissueCertificate invalid domain/SAN: ' . $valid['error']);
                return ['error' => $valid['error']];
            }

            $counts=$this->SanCount($valid['sanCount'], $postArr['san_count']);
            if(!$counts['valid']){
                $this->logger->error('DigiCert reissueCertificate invalid SAN count: ' . $counts['error']);
                return ['error' => $counts['error']];
            }
            
            
            
            // Use the same DCV determination logic as CreateOrder
            $dcv = $this->determineDcvMethod($postArr);
            
            // Build reissue data
            $data = $this->buildReissueData($postArr, $dnsArr, $dcv);
            
            // Send reissue request
            $this->prepareClient($data, "/order/certificate/" . $postArr['certificate_id'] . "/reissue");
            $result = $this->sendPOST();
            
            $decoded = json_decode($result, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->logger->error('DigiCert reissueCertificate JSON decode error: ' . json_last_error_msg());
                return ['error' => 'Invalid API response format'];
            }
            $decoded['orgWeb']= $csrInfo['orgWeb'];
            return $decoded;
        } catch (Exception $e) {
            $this->logger->error('DigiCert reissueCertificate Error: ' . $e->getMessage());
            return ['error' => 'Reissue failed: ' . $e->getMessage()];
        }
    }

    /**
     * Decode and validate CSR, extract information
     */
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

    

    /**
     * Build reissue data array
     */
    private function buildReissueData($postArr, $domainArr, $dcv)
    {
        $certificate = [
            'common_name' => $postArr['orgWeb'],
            'csr' => $postArr['CSRCode'],
            'server_platform' => ['id' => $postArr['webServer']],
            'signature_hash' => 'sha256',
            'ca_cert_id' => $postArr['ca_cert_id']
        ];

        // Add DNS names if SANs are provided
        if (!empty($domainArr)) {
            $certificate['dns_names'] = $domainArr;
        }

        $data = [
            'certificate' => $certificate,
            'skip_approval' => true,
            'dcv_method' => $dcv
        ];

        return $data;
    }


    function CreateOrder($postArr)
    {
        try {
            // Only process SSL certificate types
            if (!isset($postArr['certType']) || $postArr['certType'] !== 'SSL') {
                $this->logger->error('DigiCert CreateOrder: Invalid certificate type');
                return ['error' => 'Invalid certificate type'];
            }
            
            // Validate required fields
            if (empty($postArr['productCode']) || empty($postArr['CSR'])) {
                $this->logger->error('DigiCert CreateOrder: Missing required parameters - productCode or CSR');
                return ['error' => 'Missing required parameters: productCode or CSR'];
            }
            $csrInfo = $this->decodeAndValidateCSR($postArr['CSR']);
            
            
            // If CSR validation failed, return error
            if (isset($csrInfo['Error'])) {
                $this->logger->error('DigiCert CreateOrder CSR validation error: ' . $csrInfo['Error']);
                return ['error' => $csrInfo['Error']];
            }
            $postArr['orgWeb'] = $csrInfo['orgWeb'];
            
            // Determine DCV method
            $dcv = $this->determineDcvMethod($postArr);
            
            // Prepare DNS names array
            $dnsArr = $this->prepareDnsNames($postArr);

            $valid=$this->determineValidProduct($postArr['orgWeb'], $dnsArr, $postArr['wildcard_support'], $postArr['san_support']);
            if(!$valid['valid']){
                $this->logger->error('DigiCert CreateOrder invalid domain/SAN: ' . $valid['error']);
                return ['error' => $valid['error']];
            }

            $counts=$this->SanCount($valid['sanCount'], $postArr['san_count']);
            if(!$counts['valid']){
                $this->logger->error('DigiCert CreateOrder invalid SAN count: ' . $counts['error']);
                return ['error' => $counts['error']];
            }
            
            // Build order array based on validation type
            $arr = $this->buildOrderArray($postArr, $dcv, $dnsArr);
            
            // Add renewal and CA cert info if provided
            $this->addOptionalOrderParams($arr, $postArr);
            
            // Send the order request and process response
            if (isset($arr)) {
                $this->prepareClient($arr, "/order/certificate/" . $postArr['productCode']);
                $result = $this->sendPOST();
                
                $return_data = json_decode($result, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $this->logger->error('DigiCert CreateOrder JSON decode error: ' . json_last_error_msg());
                    return ['error' => 'Invalid API response format'];
                }
                $return_data['domain']= $postArr['orgWeb'];
                return $return_data;
            }
            
            $this->logger->error('DigiCert CreateOrder: Failed to build order array');
            return ['error' => 'Failed to build order array'];
        } catch (Exception $e) {
            $this->logger->error('DigiCert CreateOrder Error: ' . $e->getMessage());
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
     * Determine the DCV (Domain Control Validation) method
     */
    private function determineDcvMethod($postArr)
    {
        // Check if there's a wildcard domain - force dns-txt-token
        if ($this->hasWildcardDomain($postArr)) {
            return 'dns-txt-token';
        }

        if ($postArr['certvalidation'] === 'DV') {
            return $postArr['dcv_method'];
        }
        return 'http-token';
    }

    /**
     * Check if there's a wildcard domain in the order
     */
    private function hasWildcardDomain($postArr)
    {
        // Check base domain
        if (isset($postArr['orgWeb']) && strpos($postArr['orgWeb'], '*') !== false) {
            return true;
        }

        // Check DNS names array
        if (isset($postArr['dnsNames']) && is_array($postArr['dnsNames'])) {
            foreach ($postArr['dnsNames'] as $dns) {
                if (strpos($dns, '*') !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Prepare DNS names array from post data
     */
    private function prepareDnsNames($postArr)
    {
        $dnsArr = [];
        if (isset($postArr['dnsNames']) && is_array($postArr['dnsNames'])) {
            foreach ($postArr['dnsNames'] as $dns) {
                if (!empty($dns)) {
                    $dnsArr[] = $dns;
                }
            }
        }
        return $dnsArr;
    }

    /**
     * Build the order array based on validation type and DNS configuration
     */
    private function buildOrderArray($postArr, $dcv, $dnsArr)
    {
        $validityArr = ['12' => '1', '24' => '2', '36' => '3'];
        $isDV = ($postArr['certvalidation'] === 'DV');
        $hasMultipleDomains = !empty($dnsArr);

        if ($hasMultipleDomains) {
            // Multi-domain certificate
            return $this->buildMultiDomainOrder($postArr, $dcv, $dnsArr, $isDV, $validityArr);
        } else {
            // Single domain certificate
            return $this->buildSingleDomainOrder($postArr, $dcv, $dnsArr, $isDV, $validityArr);
        }
    }

    /**
     * Build multi-domain certificate order
     */
    private function buildMultiDomainOrder($postArr, $dcv, $dnsArr, $isDV, $validityArr)
    {
        $baseOrder = [
            'certificate' => [
                'common_name' => $postArr['orgWeb'],
                'dns_names' => $dnsArr,
                'csr' => $postArr['CSR'],
                'server_platform' => ['id' => $postArr['webServer']],
                'signature_hash' => 'sha256'
            ],
            'order_validity' => ['years' => $validityArr[$postArr['validity']]],
            'disable_renewal_notifications' => true,
            'dcv_method' => $dcv,
            'locale' => 'en',
            'auto_renew' => 0,
            'payment_method' => 'balance'
        ];

        if ($isDV) {
            // DV multi-domain
            $baseOrder['additional_emails'] = [$postArr['conEmail']];
        } else {
            // OV/EV multi-domain
            $baseOrder['organization'] = ['id' => $postArr['SelectedOrgDigi']];
        }

        return $baseOrder;
    }

    /**
     * Build single domain certificate order
     */
    private function buildSingleDomainOrder($postArr, $dcv, $dnsArr, $isDV, $validityArr)
    {
        $baseOrder = [
            'certificate' => [
                'common_name' => $postArr['orgWeb'],
                'dns_names' => $dnsArr,
                'csr' => $postArr['CSR'],
                'server_platform' => ['id' => $postArr['webServer']],
                'signature_hash' => 'sha256'
            ],
            'order_validity' => ['years' => $validityArr[$postArr['validity']]],
            'disable_renewal_notifications' => true,
            'dcv_method' => $dcv,
            'locale' => 'en',
            'auto_renew' => 0,
            'payment_method' => 'balance'
        ];

        if ($isDV) {
            // DV single domain
            $baseOrder['additional_emails'] = [$postArr['conEmail']];
        } else {
            // OV/EV single domain
            $baseOrder['organization'] = ['id' => $postArr['SelectedOrgDigi']];
        }

        return $baseOrder;
    }

    /**
     * Add optional parameters to order array
     */
    private function addOptionalOrderParams(&$arr, $postArr)
    {
        // Add renewal order ID if provided
        if (isset($postArr['renewal_of_order_id']) && !empty($postArr['renewal_of_order_id'])) {
            $arr['renewal_of_order_id'] = $postArr['renewal_of_order_id'];
        }

        // Add CA certificate ID if provided
        if (isset($postArr['ca_cert_id']) && !empty($postArr['ca_cert_id'])) {
            $arr['certificate']['ca_cert_id'] = $postArr['ca_cert_id'];
        }
    }

    
}
?>  