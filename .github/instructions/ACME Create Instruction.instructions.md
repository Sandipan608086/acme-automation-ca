---
applyTo: '**'
---

# ACME SSL Certificate Management System

## Project Overview
This is a comprehensive SSL certificate management system that automates certificate ordering, reissuing, and tracking through ACME (Automated Certificate Management Environment) protocol with two major Certificate Authorities: **DigiCert** and **Sectigo**. Designed for resellers/hosting providers to manage certificates at scale.

## System Architecture

### Directory Structure
```
acme-new/
├── Config/              # Configuration & utilities
│   ├── db.php          # Database PDO wrapper with automatic sanitization
│   ├── settings.php    # Encrypted settings management (AES-256-CBC)
│   ├── Logger.php      # Daily rotating logs (10-day retention)
│   └── config.php      # Database credentials
├── CA/                 # Certificate Authority integrations
│   ├── DigiCert.php   # DigiCert API v2 client
│   └── Sectigo.php    # Sectigo API client
├── Controller/         # Business logic layer
│   ├── Controller.php # Main orchestrator (ACME routing)
│   └── Crud.php       # Database operations wrapper
└── logs/              # Application logs (auto-cleanup)
```

## Core Components

### 1. Controller.php
**Purpose:** Main orchestrator that manages ACME account lookup, CA routing, and database persistence.

**Key Method:** `getAcmeAccount($acmeDirectoryUrl, $acmeEabKey, $acmeHmacKey, $csr, $domains, $dcvType)`

**Flow:**
1. Validates input parameters (ACME credentials, CSR, domains, dcvType)
2. Queries `https_acme_accounts` table for active account matching ACME credentials
3. Extracts: brand (digicert/sectigo), acme_type (new/reissue), certvalidation (DV/OV/EV)
4. For OV/EV: Fetches and validates prevalidation data (organization + contact)
5. Routes to appropriate CA processor:
   - `processDigiCert()` for DigiCert operations
   - `processSectigo()` for Sectigo operations
6. Returns combined response with API result and database save status

### 2. Crud.php
**Purpose:** Handles all database operations for certificate lifecycle management.

**Order Creation Functions:**
- `updateCertificateMgmt()` - Updates certificate management table with order details
- `insertApiCertDetails()` - Inserts order details
- `insertApiOrganization()` - Inserts organization data (OV/EV only)
- `insertApiAdminContact()` - Inserts admin contact
- `insertApiTechContact()` - Inserts technical contact
- `insertMultiDomainDcvStatus()` - Batch inserts SAN domains
- `saveCertificateOrderData($data)` - **Wrapper** that calls all order functions

**Reissue Functions:**
- `updateCertificateMgmtReissue()` - Updates mgmt table (sets process_status=3, order_status=0)
- `updateApiCertDetailsReissue()` - Updates cert details (clears app_email/namescope)
- `updateApiCertInfoReissue()` - Sets CertificateStatus='PENDING_REISSUE'
- `replaceMultiDomainDcvStatus()` - Deletes and re-inserts SAN domains with transaction
- `saveCertificateReissueData($data)` - **Wrapper** that calls all reissue functions

### 3. DigiCert.php
**Purpose:** DigiCert API v2 integration (JSON REST API).

**Key Methods:**
- `CreateOrder($postArr)` - Creates new certificate order
  - Returns: `id` (order ID), `domain`, `dcv_random_value`
- `reissueCertificate($postArr)` - Reissues existing certificate
  - Returns: `orgWeb` (domain from CSR), `dcv_random_value`
- Both validate CSR, domain compatibility, SAN counts

### 4. Sectigo.php
**Purpose:** Sectigo API integration (form-encoded API).

**Key Methods:**
- `createOrder($postArr)` - Creates new certificate order
  - Returns: `response` array, `csrInfo` (orgWeb, md5Hash, sha256Hash)
  - response[0]=0 means success, response[1]=order ID, response[6]=uniqueVal
- `reissueCertificate($postArr)` - Reissues existing certificate
  - Returns: Same structure but response[2]=uniqueVal (different index)
- `parseApiResponse()` - Parses pipe-delimited response into arrays

## Database Schema

### Primary Tables

#### https_acme_accounts
Stores ACME account configurations and credentials.
- **Primary Key:** ID
- **Unique Keys:** acme_directory_url, acme_eab_key, acme_hmac_key (used for lookup)
- **Key Fields:**
  - `https_cert_id` - Internal certificate tracking ID
  - `ca_id` - CA provider's order ID (for reissues)
  - `brand` - ENUM('digicert','sectigo')
  - `acme_type` - ENUM('new','reissue','duplicate')
  - `certvalidation` - VARCHAR (DV/OV/EV)
  - `product_code`, `product_validity`
  - `san_support`, `san_count`, `wildcard_support`
  - `prevalidation_id` - For OV/EV certificates
  - `current_status` - ENUM('active','inactive','delete')

#### https_certificate_mgmt
Certificate lifecycle and DCV token management.
- **Primary Key:** certificate_id
- **Key Fields:**
  - `API_id` - CA order ID (NEW for orders, EXISTING for reissues)
  - `process_status`, `order_status`
  - `domain_name`
  - DCV fields: `mFileName`, `mFileContents`, `mUniqueVal`
  - Checksums: `comd5checkSum`, `cosha256checkSum`, `counqcheckSum`

#### https_api_cert_details
Order details and metadata.
- **Primary Key:** ID
- **Key Fields:**
  - `certificate_id`
  - `geotrust_order_id` - CA order ID
  - `domain_name`, `order_date`
  - `validity`, `product_code`
  - `method` - Always 'RESELLER'
  - `order_status_mejor` - Default 'PENDING'

#### https_api_organization
Organization details for OV/EV certificates.
- Stores: org_name, address, city, region, country, postcode, phone

#### https_api_admin_contact / https_api_tech_contact
Contact information for certificate orders.
- Stores: fname, lname, phone, email, title

#### https_api_cert_comodo_md
Multi-domain (SAN) tracking.
- Stores each SAN domain with dcv_status='pending'

#### https_api_cert_info
Certificate status tracking.
- `CertificateStatus` - Updated to 'PENDING_REISSUE' during reissue

#### https_acme_prevalidation_contact
Organization prevalidation data for OV/EV.
- **Filter:** organization_status='active'

#### https_acme_prevalidation_status
Prevalidation status records.
- **Validation Rules:**
  - validation_status='active'
  - validation_type matches certvalidation (OV/EV)
  - valid_till >= current_date + 2 days

## Certificate Order Flows

### DigiCert New Order (CreateOrder)
1. Build API payload with certificate details, DCV method, domains
2. Call `DigiCert->CreateOrder()`
3. Extract DCV tokens based on dcv_method:
   - `http-token`: fileName='fileauth', fileContent=dcv_random_value
   - `dns-txt-token`: fileName='DNS-TXT', fileContent=dcv_random_value
4. Build $saveData array with:
   - certificate_mgmt: **API_id=$api_response['id']** (NEW order ID)
   - cert_details: **geotrust_order_id=$api_response['id']** (NEW order ID)
   - domain_name: $api_response['domain']
   - DCV fields, checksums
5. Call `Crud->saveCertificateOrderData($saveData)`
6. Return combined response

### DigiCert Reissue (reissueCertificate)
1. Build API payload with **certificate_id=$account['ca_id']** (EXISTING order ID)
2. Call `DigiCert->reissueCertificate()`
3. Extract DCV tokens (same logic as CreateOrder)
4. Build $reissueData array with:
   - certificate_mgmt: **API_id=$account['ca_id']** (EXISTING order ID)
   - cert_details: **geotrust_order_id=$account['ca_id']** (EXISTING order ID)
   - domain_name: $api_response['orgWeb']
   - DCV fields, checksums
5. Call `Crud->saveCertificateReissueData($reissueData)`
6. **Updates** existing records, does NOT create new

### Sectigo New Order (createOrder)
1. Build API payload with validation_type (HTTP_CSR_HASH/HTTPS_CSR_HASH/CNAME_CSR_HASH)
2. Call `Sectigo->createOrder()`
3. Check response[0]==0 for success
4. Extract DCV tokens based on validation_type:
   - `HTTP_CSR_HASH/HTTPS_CSR_HASH`: fileName=md5Hash, fileContent=sha256Hash, uniqueVal=response[6]
   - `CNAME_CSR_HASH`: fileName='_'+md5Hash, fileContent=sha256Hash, uniqueVal=response[6]
5. Build $saveData array with:
   - certificate_mgmt: **API_id=$api_response['response'][1]** (NEW order ID)
   - cert_details: **geotrust_order_id=$api_response['response'][1]** (NEW order ID)
   - domain_name: $api_response['csrInfo']['orgWeb']
   - DCV fields including mUniqueVal, counqcheckSum
6. Call `Crud->saveCertificateOrderData($saveData)`

### Sectigo Reissue (reissueCertificate)
1. Build API payload with **certificate_id=$account['ca_id']** (EXISTING order ID)
2. Set ignoreLateOrgDetailsChanges=true
3. Call `Sectigo->reissueCertificate()`
4. Extract DCV tokens (uniqueVal from **response[2]** not response[6])
5. Build $reissueData array with:
   - certificate_mgmt: **API_id=$account['ca_id']** (EXISTING order ID)
   - cert_details: **geotrust_order_id=$account['ca_id']** (EXISTING order ID)
   - domain_name: $api_response['csrInfo']['orgWeb']
6. Call `Crud->saveCertificateReissueData($reissueData)`

## DCV (Domain Control Validation) Methods

### DigiCert DCV Methods
- `http-token` → Place dcv_random_value in /.well-known/pki-validation/fileauth.txt
- `dns-txt-token` → Create DNS TXT record with dcv_random_value
- **Note:** CNAME validation not supported per requirements

### Sectigo DCV Methods
- `HTTP_CSR_HASH` → Place sha256Hash in file named md5Hash.txt
- `HTTPS_CSR_HASH` → Same as HTTP but via HTTPS
- `CNAME_CSR_HASH` → Create DNS CNAME: _md5Hash pointing to validation domain
- **Note:** CNAME validation exists but not actively used

### DCV Variable Initialization Pattern
**Always initialize before conditionals to prevent undefined variables:**
```php
$fileName = '';
$fileContent = '';
$comd5checkSum = '';
$cosha256checkSum = '';
$uniqueVal = ''; // Sectigo only
$counqcheckSum = ''; // Sectigo only
```

## Critical Parameter Mapping Rules

### NEW Order Parameter Sources
- **API_id**: Use `$api_response['id']` for DigiCert, `$api_response['response'][1]` for Sectigo
- **geotrust_order_id**: Same as API_id (NEW order ID from API)
- **domain_name**: 
  - DigiCert: `$api_response['domain']`
  - Sectigo: `$api_response['csrInfo']['orgWeb']`

### REISSUE Parameter Sources
- **API_id**: Use `$account['ca_id']` (EXISTING order ID from database)
- **geotrust_order_id**: Use `$account['ca_id']` (EXISTING order ID from database)
- **domain_name**:
  - DigiCert: `$api_response['orgWeb']`
  - Sectigo: `$api_response['csrInfo']['orgWeb']`

### Sectigo Response Array Index Differences
- **CreateOrder**: uniqueVal from `response[6]`
- **Reissue**: uniqueVal from `response[2]`

## Security Features

### 1. Automatic Data Sanitization
All data passing through `Database` class is automatically sanitized:
- Removes null bytes
- Strips HTML/PHP tags
- Converts special characters to HTML entities
- Recursive for arrays
- Applied to SELECT, INSERT, UPDATE, DELETE operations

### 2. Encrypted Settings
`Settings` class provides AES-256-CBC encryption:
- `encrypt($data)` - Encrypts with SECRET_KEY from database
- `decrypt($data)` - Decrypts encrypted data
- Used for API credentials storage

### 3. Prepared Statements
All database queries use PDO prepared statements with parameter binding.

### 4. Input Validation
- Required field checks before API calls
- CSR validation (decodeAndValidateCSR)
- Domain validation against product capabilities (wildcard/SAN support)
- SAN count validation against product limits
- Prevalidation status validation (active, valid_till >= +2 days)

## Logging System

### Logger Features
- **Pattern:** Singleton
- **Location:** `logs/app_YYYY-MM-DD.log`
- **Retention:** 10 days (auto-cleanup)
- **Levels:** INFO, WARNING, ERROR, DEBUG
- **Format:** `[timestamp] [level] message` + optional context array

### What Gets Logged
- Controller/Crud initialization
- ACME account lookup (success/failure)
- Prevalidation checks and validation
- CA API calls (method, parameters)
- API responses (success/errors)
- Database operations (success/failure)
- DCV token extraction
- All exceptions and errors

## Coding Guidelines

### 1. Error Handling
Always check for errors before proceeding:
```php
// DigiCert/Sectigo error checking
if (isset($api_response['errors'])) {
    // Handle error, log, return error response
}

// Sectigo specific (response[0])
if (isset($api_response['response'][0]) && $api_response['response'][0] != 0) {
    // Handle error
}
```

### 2. Consistent Response Format
All functions should return structured responses:
```php
return [
    'success' => true/false,
    'api_response' => $api_response,
    'save_result' => $saveResult,
    'error' => 'Error message' // if applicable
];
```

### 3. Parameter Validation
Always validate required parameters at function entry:
```php
if (empty($required_param)) {
    $this->logger->error('Parameter required_param is required');
    return ['error' => 'required_param is required'];
}
```

### 4. DCV Variable Initialization
Always initialize DCV variables before conditional extraction:
```php
// Initialize ALL DCV variables first
$fileName = '';
$fileContent = '';
$comd5checkSum = '';
$cosha256checkSum = '';

// Then extract based on method
if ($dcvMethod == 'http-token') {
    // extraction logic
}
```

### 5. Database Operations
Use Crud wrapper functions instead of direct database calls:
```php
// DO use wrapper
$result = $this->crud->saveCertificateOrderData($saveData);

// DON'T use direct DB calls for certificate operations
$result = $this->db->insert('https_certificate_mgmt', $data);
```

### 6. Logging Best Practices
Log at appropriate levels with context:
```php
$this->logger->info('Operation started', ['param1' => $value1]);
$this->logger->error('Operation failed', ['error' => $errorMsg, 'context' => $data]);
```

## Common Patterns

### 1. CreateOrder vs Reissue Decision
```php
if ($acmeType === 'new') {
    // CreateOrder flow - use NEW order IDs from API
    $api_response = $this->ca->CreateOrder($postArr);
    $saveData['certificate_mgmt']['API_id'] = $api_response['id'];
    
} elseif ($acmeType === 'reissue') {
    // Reissue flow - use EXISTING order IDs from database
    $api_response = $this->ca->reissueCertificate($postArr);
    $reissueData['certificate_mgmt']['API_id'] = $account['ca_id'];
}
```

### 2. OV/EV Prevalidation Handling
```php
if ($certValidation !== 'DV' && !empty($account['prevalidation_contact'])) {
    // Add organization and contact data
    $saveData['organization'] = [...];
    $saveData['admin_contact'] = [...];
} else {
    // DV only needs email
    $saveData['admin_contact'] = ['email' => $email];
}
```

### 3. Multi-Domain Handling
```php
if (count($domains) > 1) {
    $saveData['multi_domain'] = [];
    for ($i = 1; $i < count($domains); $i++) {
        $saveData['multi_domain'][] = [
            'certificate_id' => $cert_id,
            'domain_name' => $domains[$i],
            'dcv_status' => 'pending'
        ];
    }
}
```

## Project Objectives & Status

### Completed ✅
1. Controller.php with ACME account routing
2. DigiCert CreateOrder integration with database persistence
3. DigiCert reissueCertificate integration with database updates
4. Sectigo createOrder integration with multi-domain support
5. Sectigo reissueCertificate integration with database updates
6. Crud.php with 6 order functions + 4 reissue functions + 2 wrappers
7. DCV token extraction for all methods (http, dns)
8. Prevalidation validation for OV/EV certificates
9. Comprehensive logging throughout
10. Security: sanitization, encryption, prepared statements

### Design Decisions
- **Reissue uses existing DB IDs**: Reissue operations update existing records using `ca_id` from database, not creating new orders
- **No CNAME validation**: CNAME DCV methods exist in code but not actively used per requirements
- **Wrapper pattern**: `saveCertificateOrderData()` and `saveCertificateReissueData()` provide single-call database persistence
- **Atomic operations**: Reissue uses transactions for multi-table updates
- **Consistent structure**: Both DigiCert and Sectigo follow parallel implementation patterns

### System Capabilities
- ✅ DV, OV, EV certificate validation levels
- ✅ Single-domain and multi-domain (SAN) certificates
- ✅ Wildcard certificate support
- ✅ HTTP, HTTPS, DNS validation methods
- ✅ New orders and reissue operations
- ✅ Automatic database persistence
- ✅ Comprehensive error handling and logging
- ✅ Production-ready security features

## Important Notes

1. **Order ID Distinction**: 
   - CreateOrder: Uses NEW ID from API response
   - Reissue: Uses EXISTING ID from database (account['ca_id'])

2. **Domain Name Sources**:
   - DigiCert CreateOrder: `$api_response['domain']`
   - DigiCert Reissue: `$api_response['orgWeb']`
   - Sectigo (both): `$api_response['csrInfo']['orgWeb']`

3. **Sectigo Response Arrays**:
   - Always check `response[0]` for error code (0=success)
   - Order ID in `response[1]`
   - uniqueVal in `response[6]` (CreateOrder) or `response[2]` (Reissue)

4. **Transaction Support**:
   - Used in `replaceMultiDomainDcvStatus()` for atomic delete+insert
   - Ensures data integrity for multi-step operations

5. **Logger Singleton**:
   - Always use `Logger::getInstance()` not `new Logger()`
   - Shared instance across all classes

This system is production-ready and designed for SSL certificate resellers/hosting providers managing certificates at scale through ACME protocol with DigiCert and Sectigo CAs.