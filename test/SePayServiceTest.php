<?php

declare(strict_types=1);

use App\Services\SePayService;

return [
    'SePayService auto-maps sandbox and production URLs based on env' => function (TestRunner $t): void {
        $sandbox = new SePayService('sandbox', 'SP-TEST-1', 'secret-1', '', '', '');
        $t->assertSame('sandbox', $sandbox->getEnv());
        $t->assertSame('https://pay-sandbox.sepay.vn/v1/checkout/init', $sandbox->getCheckoutUrl());
        $t->assertSame('https://pgapi-sandbox.sepay.vn', $sandbox->getApiUrl());

        $prod = new SePayService('production', 'SP-PROD-1', 'secret-2', '', '', '');
        $t->assertSame('production', $prod->getEnv());
        $t->assertSame('https://pay.sepay.vn/v1/checkout/init', $prod->getCheckoutUrl());
        $t->assertSame('https://pgapi.sepay.vn', $prod->getApiUrl());
    },

    'SePayService generates valid HMAC-SHA256 Base64 signature and skips empty or zero values' => function (TestRunner $t): void {
        $service = new SePayService('sandbox', 'SP-TEST-NBB76868', 'test_secret_key');

        $fields = $service->buildCheckoutFields(
            orderAmount: 150000,
            orderInvoiceNumber: 'BILL_101',
            orderDescription: 'Thanh toan don hang #101',
            successUrl: 'http://localhost:8000/bookstore/public/sepay/success?mhd=101',
            errorUrl: 'http://localhost:8000/bookstore/public/sepay/error?mhd=101',
            cancelUrl: 'http://localhost:8000/bookstore/public/sepay/cancel?mhd=101',
            customerId: ''
        );

        $expectedSigningString = implode(',', [
            'order_amount=150000',
            'merchant=SP-TEST-NBB76868',
            'currency=VND',
            'operation=PURCHASE',
            'order_description=Thanh toan don hang #101',
            'order_invoice_number=BILL_101',
            'payment_method=BANK_TRANSFER',
            'success_url=http://localhost:8000/bookstore/public/sepay/success?mhd=101',
            'error_url=http://localhost:8000/bookstore/public/sepay/error?mhd=101',
            'cancel_url=http://localhost:8000/bookstore/public/sepay/cancel?mhd=101',
        ]);
        $expectedSignature = base64_encode(hash_hmac('sha256', $expectedSigningString, 'test_secret_key', true));

        $t->assertSame($expectedSignature, $fields['signature']);
        $t->assertSame('SP-TEST-NBB76868', $fields['merchant']);
        $t->assertSame('150000', $fields['order_amount']);
    },

    'SePayService verifies IPN secret key securely' => function (TestRunner $t): void {
        $service = new SePayService('sandbox', 'SP-TEST-NBB76868', 'spsk_test_secret');

        $t->assertTrue($service->verifyIpnSecret('spsk_test_secret'));
        $t->assertFalse($service->verifyIpnSecret('wrong_secret'));
        $t->assertFalse($service->verifyIpnSecret(''));
    },

    'SePayService builds Basic Auth header for REST API' => function (TestRunner $t): void {
        $service = new SePayService('sandbox', 'SP-TEST-123', 'spsk_abc');

        $expected = 'Basic ' . base64_encode('SP-TEST-123:spsk_abc');
        $t->assertSame($expected, $service->getBasicAuthHeader());
    },

    'SePayService respects explicit URL overrides and exposes IPN URL' => function (TestRunner $t): void {
        $service = new SePayService(
            'sandbox',
            'SP-TEST-1',
            'secret',
            'https://custom-checkout.test/init',
            'https://custom-api.test/',
            'https://example.ngrok.dev/'
        );

        $t->assertSame('SP-TEST-1', $service->getMerchantId());
        $t->assertSame('https://custom-checkout.test/init', $service->getCheckoutUrl());
        $t->assertSame('https://custom-api.test', $service->getApiUrl());
        $t->assertSame('https://example.ngrok.dev', $service->getIpnUrl());
    },
];
