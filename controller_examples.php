<?php
/**
 * Controller Usage Examples - ACME Account Testing
 * Tests the getAcmeAccount function with DigiCert and Sectigo
 */

require_once __DIR__ . '/Controller/Controller.php';

echo "=== ACME Account Testing ===\n\n";

try {
    // Initialize controller
    $controller = new Controller();
    echo "✓ Controller initialized successfully\n\n";
    
    // ============================================
    // Test Case 1: DigiCert DV Certificate (New Order)
    // ============================================
    echo "TEST 1: Sectigo DV Certificate - New Order\n";
    echo str_repeat("-", 60) . "\n";
    
    $acmeDirectoryUrl = 'http://localhost/acme/directory/633239d3bb352061';
    $acmeEabKey = 'd5a5ac044190a0388e633d492429e788';
    $acmeHmacKey = '227ef7971a22bff5ae2e1225812ce7cb29ccf2804dae423ae352185661043a0f';
    
    $csr = '-----BEGIN CERTIFICATE REQUEST-----
MIICszCCAZsCAQAwbjELMAkGA1UEBhMCSU4xFDASBgNVBAgMC01haGFyYXNodHJh
MQ8wDQYDVQQHDAZNdW1iYWkxEjAQBgNVBAoMCUFkd2ViVGVjaDEMMAoGA1UECwwD
Ti9BMRYwFAYDVQQDDA1hZHdlYnRlY2guY29tMIIBIjANBgkqhkiG9w0BAQEFAAOC
AQ8AMIIBCgKCAQEAmUDdNASUuYqAUh6dyvtZn+fEVaLHEv4T53E3jEe1u3zhiOvo
KV1swqinYdTBJEH3ApkYgwR4qzmMY5Ebf3beqrBudHz7xATMc2NKf8LUAc67BT9X
V2lwBG3qF4bEaHgXxJQ2nwVdmmEB1SGxaU774a9apf81LmEC9LXQiBlueZtTQdno
wrG0VA1WbStK6hoLlGZay5lqoWzUe5/q+dJ5rXJObFqn/P01Ejrlw0Q9ZpmkwIk2
1/t93jo9CDtmItjg3H7ZMJpKKCEI8KsI0VocKImBM/VcwEqnAOOoVL4MNIXAJgEq
BsFTO5/yayWoOCgv+uHZJdpCTqqdDqHROpjzFQIDAQABoAAwDQYJKoZIhvcNAQEL
BQADggEBAFT9A0WmYa+dO8JPtpkzExEmWAShcZWBjkBI18eGGqipB34VyMFfREwb
Nht8ENPV4wrewZHUkQZFop694dUgTWTeI+RK7o45OqS8M4cbpCWWhJuVHOBf6h5R
XiMtab2FG04S1L+QCWzOUM9kJGqKlHdMNSPRbG5PQflhJWk/V/PCsSUQYWZWxD4f
KH8gSbnY8ZZQS9Aa9O9/X85cVb6FK9OOz76etaPb6IzBw1NbcOMOv3M8+j1WgtQ3
HklGWtlMpPVmrbPD3Dn0kUR7qv3ItYjI+5VYKAYKUsykJPDtj8F+ZKebu2Pawq0t
dK3pu48E5woimXh1SZ+uFR+FcONTWtA=
-----END CERTIFICATE REQUEST-----';
    
    $domains = ['adwebtech.com'];
    $dcvType = 'http';
    
    $result = $controller->getAcmeAccount($acmeDirectoryUrl, $acmeEabKey, $acmeHmacKey, $csr, $domains, $dcvType);
    
    echo "Input Parameters:\n";
    echo "  - ACME Directory URL: $acmeDirectoryUrl\n";
    echo "  - Domains: " . implode(', ', $domains) . "\n";
    echo "  - DCV Type: $dcvType\n\n";
    
    echo "Result:\n";
    print_r($result);
    echo "\n" . str_repeat("=", 60) . "\n\n";
    
    
    
    
} catch (Exception $e) {
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n=== Testing Complete ===\n";

