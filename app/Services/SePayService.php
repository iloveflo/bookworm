<?php

declare(strict_types=1);

namespace App\Services;

class SePayService
{
    private const SANDBOX_CHECKOUT_URL = 'https://pay-sandbox.sepay.vn/v1/checkout/init';
    private const PRODUCTION_CHECKOUT_URL = 'https://pay.sepay.vn/v1/checkout/init';
    private const SANDBOX_API_URL = 'https://pgapi-sandbox.sepay.vn';
    private const PRODUCTION_API_URL = 'https://pgapi.sepay.vn';

    private string $env;
    private string $merchantId;
    private string $secretKey;
    private string $checkoutUrl;
    private string $apiUrl;
    private string $ipnUrl;

    public function __construct(
        ?string $env = null,
        ?string $merchantId = null,
        ?string $secretKey = null,
        ?string $checkoutUrl = null,
        ?string $apiUrl = null,
        ?string $ipnUrl = null
    ) {
        $resolvedEnv = strtolower(trim($env ?? ($_ENV['SEPAY_ENV'] ?? 'sandbox')));
        $this->env = $resolvedEnv === 'production' ? 'production' : 'sandbox';

        $this->merchantId = $merchantId ?? ($_ENV['SEPAY_MERCHANT_ID'] ?? '');
        $this->secretKey = $secretKey ?? ($_ENV['SEPAY_SECRET_KEY'] ?? '');

        $defaultCheckout = $this->env === 'production'
            ? self::PRODUCTION_CHECKOUT_URL
            : self::SANDBOX_CHECKOUT_URL;
        $defaultApi = $this->env === 'production'
            ? self::PRODUCTION_API_URL
            : self::SANDBOX_API_URL;

        $envCheckout = $checkoutUrl ?? ($_ENV['SEPAY_CHECKOUT_URL'] ?? '');
        $envApi = $apiUrl ?? ($_ENV['SEPAY_API_URL'] ?? '');

        $this->checkoutUrl = $envCheckout !== '' ? $envCheckout : $defaultCheckout;
        $this->apiUrl = rtrim($envApi !== '' ? $envApi : $defaultApi, '/');
        $this->ipnUrl = rtrim($ipnUrl ?? ($_ENV['SEPAY_IPN'] ?? ''), '/');
    }

    public function getEnv(): string
    {
        return $this->env;
    }

    public function getMerchantId(): string
    {
        return $this->merchantId;
    }

    public function getCheckoutUrl(): string
    {
        return $this->checkoutUrl;
    }

    public function getApiUrl(): string
    {
        return $this->apiUrl;
    }

    public function getIpnUrl(): string
    {
        return $this->ipnUrl;
    }

    public function getBasicAuthHeader(): string
    {
        return 'Basic ' . base64_encode($this->merchantId . ':' . $this->secretKey);
    }

    /**
     * Build signed checkout form fields in the exact sequence required by SePay v1.
     */
    public function buildCheckoutFields(
        int|float|string $orderAmount,
        string $orderInvoiceNumber,
        string $orderDescription,
        string $successUrl,
        string $errorUrl,
        string $cancelUrl,
        string $customerId = '',
        string $paymentMethod = 'BANK_TRANSFER',
        string $currency = 'VND',
        string $operation = 'PURCHASE'
    ): array {
        $params = [
            'order_amount' => (string) $orderAmount,
            'merchant' => $this->merchantId,
            'currency' => $currency,
            'operation' => $operation,
            'order_description' => $orderDescription,
            'order_invoice_number' => $orderInvoiceNumber,
            'customer_id' => $customerId,
            'payment_method' => $paymentMethod,
            'success_url' => $successUrl,
            'error_url' => $errorUrl,
            'cancel_url' => $cancelUrl,
        ];

        $params['signature'] = $this->generateSignature($params);

        return $params;
    }

    /**
     * Generate HMAC-SHA256 Base64 signature following SePay's signing rules.
     */
    public function generateSignature(array $params): string
    {
        $signDataParts = [];
        foreach ($params as $key => $value) {
            if ($value !== '' && $value !== null && $value !== 0 && $value !== '0') {
                $signDataParts[] = "{$key}={$value}";
            }
        }

        $signingString = implode(',', $signDataParts);

        return base64_encode(hash_hmac('sha256', $signingString, $this->secretKey, true));
    }

    public function verifyIpnSecret(string $incomingSecretKey): bool
    {
        if ($this->secretKey === '' || $incomingSecretKey === '') {
            return false;
        }

        return hash_equals($this->secretKey, $incomingSecretKey);
    }

    /**
     * Query order details from SePay REST API using Basic Authentication.
     */
    public function getOrder(string $orderInvoiceNumber): ?array
    {
        $url = $this->apiUrl . '/v1/order/detail/' . rawurlencode($orderInvoiceNumber);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: ' . $this->getBasicAuthHeader(),
            'Accept: application/json',
        ]);

        $response = curl_exec($ch);
        if ($response === false) {
            return null;
        }

        $decoded = json_decode($response, true);
        return is_array($decoded) ? $decoded : null;
    }
}
