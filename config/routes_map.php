<?php

declare(strict_types=1);

/**
 * Predefined proxy routes for CBE Unified Remittance (YagoutPay → T24).
 *
 * BANK_BASE_URL in /setup should be: https://172.30.113.20:2014
 *
 * Clients may ONLY call these proxy paths. Destination hosts are never
 * taken from the client.
 *
 * Note: AccountEnquiry, OtherBankAccountEnquiry, ExchangeRate, and SettlementAccount
 * all use QUERY (differ by Destination_Api_Name in the JSON body).
 * RMTFundtransfer and OtherBankTransfer both use PAYMENT.
 */
return [
    [
        'methods' => ['POST'],
        'proxy_path' => '/cbe-dev/sandbox/unfied-remitance-new-oauth/oauth2/token',
        'upstream_path' => '/cbe-dev/sandbox/unfied-remitance-new-oauth/oauth2/token',
        'upstream' => 'default',
    ],
    [
        'methods' => ['POST'],
        'proxy_path' => '/cbe-dev/sandbox/unified_remitance_new_rest/QUERY',
        'upstream_path' => '/cbe-dev/sandbox/unified_remitance_new_rest/QUERY',
        'upstream' => 'default',
    ],
    [
        'methods' => ['POST'],
        'proxy_path' => '/cbe-dev/sandbox/unified_remitance_new_rest/PAYMENT',
        'upstream_path' => '/cbe-dev/sandbox/unified_remitance_new_rest/PAYMENT',
        'upstream' => 'default',
    ],
];
