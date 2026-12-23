<?php

/**
 * Canara Bank Configuration
 */

$secrets = require __DIR__ . '/config.secrets.php';

return [
    // Encryption Key (32 bytes - CHANGE THIS!)
    'masterKey' => $secrets['masterKey'],
    
    // Merchant Details
    'merchantId' => 'YOUTUBE001',
    'terminalId' => 'terma1',
    'subMerchantId' => 'sida1',
    
    // OAuth Configuration (UPDATE THESE!)
    'oauth' => [
        'clientId' => $secrets['clientId'],
        'clientSecret' => $secrets['clientSecret'],
        'redirectUri' => 'https://citizenprintz.in/storefront/canara_collect_callback/oauth-callback.php',  // Update if different
        'scope' => 'van'  // Get from Canara Bank
    ],
    
    // API URLs
    'apiUrl' => [
        'uat' => 'https://uat-apibanking.canarabank.in',
        'production' => 'https://apibanking.canarabank.in'
    ],
    
    // Environment:  'uat' or 'production'
    'environment' => 'uat',
    
    // Token storage file
    'tokenFile' => 'canara_tokens.json'
];