# Controller Class Documentation

## Overview
The `Controller` class is a wrapper that manages all interactions between the CA classes (DigiCert/Sectigo) and the database. It provides a clean interface for certificate operations while automatically handling data persistence.

## Location
```
Controller/Controller.php
```

## Features
- ✅ Unified interface for DigiCert and Sectigo operations
- ✅ Automatic database storage of orders and reissues
- ✅ Built-in logging for all operations
- ✅ Error handling and validation
- ✅ Access to all CA functions
- ✅ Direct database CRUD access
- ✅ Order tracking and status management

## Dependencies
- `Config/db.php` - Database class
- `Config/settings.php` - Settings and encryption
- `Config/Logger.php` - Custom logger
- `CA/DigiCert.php` - DigiCert API integration
- `CA/Sectigo.php` - Sectigo API integration

## Database Tables Required

### 1. ssl_orders
Stores all certificate orders:
```sql
- id (Primary Key)
- ca_provider (DigiCert/Sectigo)
- order_id (CA's order ID)
- product_code
- status (pending/issued/reissued/revoked/downloaded)
- common_name (domain)
- order_data (JSON)
- response_data (JSON)
- certificate_data (JSON)
- created_at
- updated_at
```

### 2. ssl_reissues
Stores reissue history:
```sql
- id (Primary Key)
- ca_provider
- original_order_id
- reissue_data (JSON)
- response_data (JSON)
- reason
- created_at
```

## Quick Start

### Initialize Controller
```php
<?php
require_once 'Controller/Controller.php';

$controller = new Controller();
```

## DigiCert Operations

### 1. Create DigiCert Order
```php
$orderData = [
    'certType' => 'SSL',
    'productCode' => 'ssl_plus',
    'CSR' => '-----BEGIN CERTIFICATE REQUEST-----...',
    'common_name' => 'example.com',
    'certvalidation' => 'DV', // or 'OV', 'EV'
    'validity' => 365,
    'webServer' => 2,
    'dcv_method' => 'http-token'
];

$result = $controller->createDigiCertOrder($orderData);

if (isset($result['error'])) {
    echo "Error: " . $result['error'];
} else {
    echo "Order created: #" . $result['id'];
}
```

### 2. Reissue DigiCert Certificate
```php
$reissueData = [
    'certificate_id' => '12345678',
    'CSRCode' => '-----BEGIN CERTIFICATE REQUEST-----...',
    'webServer' => 2,
    'ca_cert_id' => 'abc123',
    'dcv_method' => 'http-token'
];

$result = $controller->reissueDigiCertCertificate('12345678', $reissueData);
```

### 3. Download DigiCert Certificate
```php
$certs = $controller->downloadDigiCertCertificate('12345678');

if (isset($certs['ServerCert'])) {
    file_put_contents('server.crt', $certs['ServerCert']);
    file_put_contents('intermediate.crt', $certs['InterCert']);
    file_put_contents('root.crt', $certs['RootCert']);
}
```

### 4. Revoke DigiCert Certificate
```php
$revokeData = [
    'API_id' => '12345678'
];

$result = $controller->revokeDigiCertCertificate($revokeData);
```

### 5. Get DigiCert Certificate Details
```php
$details = $controller->getDigiCertDetails('12345678');
print_r($details);
```

### 6. Get DigiCert Validation Status
```php
$status = $controller->getDigiCertValidationStatus('12345678');
print_r($status);
```

### 7. Change DigiCert DCV Method
```php
$dcvData = [
    'API_id' => '12345678',
    'dcv_method' => 'dns-txt-token'
];

$result = $controller->changeDigiCertDCV($dcvData);
```

### 8. Request DigiCert DCV Token
```php
$dcvData = ['API_id' => '12345678'];
$result = $controller->requestDigiCertDCV($dcvData);
```

### 9. Check DigiCert DCV Status
```php
$dcvData = ['API_id' => '12345678'];
$result = $controller->checkDigiCertDCV($dcvData);
```

## Sectigo Operations

### 1. Create Sectigo Order
```php
$orderData = [
    'productCode' => 'PositiveSSL',
    'CSR' => '-----BEGIN CERTIFICATE REQUEST-----...',
    'common_name' => 'example.com',
    'certvalidation' => 'DV',
    'validity' => 365,
    'AuthType' => 2, // HTTP validation
    'webServer' => 2
];

$result = $controller->createSectigoOrder($orderData);
```

### 2. Reissue Sectigo Certificate
```php
$reissueData = [
    'orderid' => '123456',
    'CSRCode' => '-----BEGIN CERTIFICATE REQUEST-----...',
    'DCVType' => 2,
    'webServer' => 2
];

$result = $controller->reissueSectigoCertificate($reissueData);
```

## Database Query Operations

### 1. Get Order by CA Order ID
```php
$order = $controller->getOrderByCAOrderId('DigiCert', '12345678');

if ($order) {
    echo "Domain: " . $order['common_name'];
    echo "Status: " . $order['status'];
}
```

### 2. Get Order by Internal ID
```php
$order = $controller->getOrderById(1);
```

### 3. Get Orders by Provider
```php
// Get all DigiCert orders
$orders = $controller->getOrdersByProvider('DigiCert');

// With additional conditions
$activeOrders = $controller->getOrdersByProvider('DigiCert', [
    'status' => 'issued'
]);
```

### 4. Get Orders by Status
```php
$pendingOrders = $controller->getOrdersByStatus('pending');
$issuedOrders = $controller->getOrdersByStatus('issued');
$revokedOrders = $controller->getOrdersByStatus('revoked');
```

### 5. Get Orders by Domain
```php
$orders = $controller->getOrdersByCommonName('example.com');
```

### 6. Get Reissue History
```php
$reissues = $controller->getReissuesByOrderId('12345678');

foreach ($reissues as $reissue) {
    echo "Reissued on: " . $reissue['created_at'] . "\n";
}
```

### 7. Delete Order
```php
$success = $controller->deleteOrder(1);
```

## Direct Access to Instances

### Access DigiCert Instance
```php
$digiCert = $controller->getDigiCert();
// Call DigiCert methods directly
$result = $digiCert->CreateOrder($orderData);
```

### Access Sectigo Instance
```php
$sectigo = $controller->getSectigo();
// Call Sectigo methods directly
$result = $sectigo->createOrder($orderData);
```

### Access Database Instance
```php
$db = $controller->getDatabase();
// Perform custom queries
$customOrders = $db->select('ssl_orders', [
    'status' => 'issued',
    'ca_provider' => 'DigiCert'
]);
```

### Access Settings Instance
```php
$settings = $controller->getSettings();
$apiKey = $settings->getSetting('DG_API_KEY');
```

## Order Status Flow

```
pending → issued → downloaded
           ↓
        reissued → downloaded
           ↓
        revoked
```

### Status Values:
- **pending** - Order created, awaiting validation/issuance
- **issued** - Certificate issued by CA
- **downloaded** - Certificate downloaded
- **reissued** - Certificate reissued
- **revoked** - Certificate revoked

## Error Handling

All methods return consistent error format:
```php
['error' => 'Error message description']
```

Example:
```php
$result = $controller->createDigiCertOrder($orderData);

if (isset($result['error'])) {
    // Handle error
    $logger = Logger::getInstance();
    $logger->error('Order creation failed: ' . $result['error']);
} else {
    // Success
    echo "Order ID: " . $result['id'];
}
```

## Logging

All operations are automatically logged:
```
[2025-11-17 14:30:45] [INFO] Controller initialized successfully
[2025-11-17 14:31:12] [INFO] Creating DigiCert order
[2025-11-17 14:31:15] [INFO] DigiCert order created and stored: #12345678
[2025-11-17 14:32:01] [ERROR] Sectigo order creation failed: Missing CSR
```

## Complete Usage Example

```php
<?php
require_once 'Controller/Controller.php';

// Initialize
$controller = new Controller();

// Create order
$orderData = [
    'certType' => 'SSL',
    'productCode' => 'ssl_plus',
    'CSR' => file_get_contents('domain.csr'),
    'common_name' => 'example.com',
    'certvalidation' => 'DV',
    'validity' => 365,
    'webServer' => 2,
    'dcv_method' => 'http-token'
];

$result = $controller->createDigiCertOrder($orderData);

if (isset($result['error'])) {
    die('Error: ' . $result['error']);
}

$orderId = $result['id'];
echo "Order created: #$orderId\n";

// Check validation status
sleep(60); // Wait for validation
$status = $controller->getDigiCertValidationStatus($orderId);
print_r($status);

// Download certificate when ready
if ($status['status'] == 'issued') {
    $certs = $controller->downloadDigiCertCertificate($orderId);
    
    file_put_contents('server.crt', $certs['ServerCert']);
    file_put_contents('intermediate.crt', $certs['InterCert']);
    file_put_contents('root.crt', $certs['RootCert']);
    
    echo "Certificate downloaded!\n";
}

// Get order from database
$order = $controller->getOrderByCAOrderId('DigiCert', $orderId);
echo "Order status: " . $order['status'] . "\n";
```

## Best Practices

1. **Always check for errors:**
   ```php
   if (isset($result['error'])) {
       // Handle error
   }
   ```

2. **Use try-catch for critical operations:**
   ```php
   try {
       $controller = new Controller();
       $result = $controller->createDigiCertOrder($data);
   } catch (Exception $e) {
       error_log($e->getMessage());
   }
   ```

3. **Validate input before passing to Controller:**
   ```php
   if (empty($orderData['CSR'])) {
       die('CSR is required');
   }
   ```

4. **Track order status:**
   ```php
   $order = $controller->getOrderByCAOrderId('DigiCert', $orderId);
   if ($order['status'] == 'pending') {
       // Check validation status
   }
   ```

5. **Use meaningful common names:**
   ```php
   $orderData['common_name'] = 'example.com'; // Makes searching easier
   ```

## Testing

Run the examples file:
```bash
php controller_examples.php
```

## Database Setup

Run the SQL schema:
```bash
mysql -u username -p database_name < database_schema.sql
```

Or import via phpMyAdmin.

## Troubleshooting

### Controller won't initialize
- Check all required files exist
- Verify database connection in Config/db.php
- Check Config/settings.php has required API keys

### Orders not being stored
- Verify ssl_orders table exists
- Check database user has INSERT permissions
- Review logs at logs/app_YYYY-MM-DD.log

### API calls failing
- Verify API credentials in settings table
- Check network connectivity
- Review CA API documentation for required fields

## Summary

The Controller class provides:
- ✅ Simple interface for complex CA operations
- ✅ Automatic data persistence
- ✅ Built-in error handling
- ✅ Complete logging
- ✅ Flexible querying
- ✅ Direct access when needed
