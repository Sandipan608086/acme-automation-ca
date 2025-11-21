# Controller Quick Reference

## Initialize
```php
$controller = new Controller();
```

## DigiCert Operations

| Operation | Method | Parameters |
|-----------|--------|------------|
| Create Order | `createDigiCertOrder($data)` | CSR, productCode, certvalidation, validity, dcv_method |
| Reissue Cert | `reissueDigiCertCertificate($orderId, $data)` | certificate_id, CSRCode, webServer |
| Download Cert | `downloadDigiCertCertificate($orderId)` | orderId |
| Revoke Cert | `revokeDigiCertCertificate($data)` | API_id |
| Get Details | `getDigiCertDetails($certId)` | certId |
| Validation Status | `getDigiCertValidationStatus($orderId)` | orderId |
| Change DCV | `changeDigiCertDCV($data)` | API_id, dcv_method |
| Request DCV | `requestDigiCertDCV($data)` | API_id |
| Check DCV | `checkDigiCertDCV($data)` | API_id |

## Sectigo Operations

| Operation | Method | Parameters |
|-----------|--------|------------|
| Create Order | `createSectigoOrder($data)` | CSR, productCode, certvalidation, AuthType |
| Reissue Cert | `reissueSectigoCertificate($data)` | orderid, CSRCode, DCVType |

## Database Queries

| Query | Method | Parameters |
|-------|--------|------------|
| Get by CA Order ID | `getOrderByCAOrderId($provider, $id)` | 'DigiCert'/'Sectigo', orderId |
| Get by DB ID | `getOrderById($id)` | id |
| Get by Provider | `getOrdersByProvider($provider, $conditions)` | 'DigiCert'/'Sectigo', [] |
| Get by Status | `getOrdersByStatus($status)` | 'pending'/'issued'/etc |
| Get by Domain | `getOrdersByCommonName($domain)` | 'example.com' |
| Get Reissues | `getReissuesByOrderId($orderId)` | orderId |
| Delete Order | `deleteOrder($id)` | id |

## Direct Access

| Instance | Method | Returns |
|----------|--------|---------|
| DigiCert | `getDigiCert()` | DigiCert instance |
| Sectigo | `getSectigo()` | Sectigo instance |
| Database | `getDatabase()` | Database instance |
| Settings | `getSettings()` | Settings instance |

## Common Patterns

### Create Order
```php
$result = $controller->createDigiCertOrder([
    'certType' => 'SSL',
    'productCode' => 'ssl_plus',
    'CSR' => $csr,
    'common_name' => 'example.com',
    'certvalidation' => 'DV',
    'validity' => 365,
    'webServer' => 2,
    'dcv_method' => 'http-token'
]);
```

### Check Status
```php
$order = $controller->getOrderByCAOrderId('DigiCert', $orderId);
echo $order['status']; // pending, issued, revoked, etc
```

### Download Certificate
```php
$certs = $controller->downloadDigiCertCertificate($orderId);
file_put_contents('server.crt', $certs['ServerCert']);
```

### Error Handling
```php
if (isset($result['error'])) {
    echo "Error: " . $result['error'];
} else {
    echo "Success: Order #" . $result['id'];
}
```

## Status Values
- `pending` - Awaiting validation/issuance
- `issued` - Certificate issued
- `downloaded` - Certificate downloaded
- `reissued` - Certificate reissued
- `revoked` - Certificate revoked

## Log Location
```
logs/app_YYYY-MM-DD.log
```

## Database Tables
- `ssl_orders` - All certificate orders
- `ssl_reissues` - Reissue history
- `ssl_validation_logs` - DCV validation logs
- `ssl_webhooks` - Webhook callbacks
