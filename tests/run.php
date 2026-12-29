<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'Ufriends\\Sdk\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $rel = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = __DIR__ . '/../src/' . $rel . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

use Ufriends\Sdk\Exceptions\UfriendsApiException;
use Ufriends\Sdk\Http\HttpResponse;
use Ufriends\Sdk\Http\HttpTransportInterface;
use Ufriends\Sdk\UfriendsClient;
use Ufriends\Sdk\Webhook;

final class MockTransport implements HttpTransportInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $calls = [];
    public int $retryAttempts = 0;

    public function send(
        string $method,
        string $url,
        array $headers = [],
        array|string|null $body = null,
        int $timeoutSeconds = 30,
    ): HttpResponse {
        $this->calls[] = [
            'method' => $method,
            'url' => $url,
            'headers' => $headers,
            'body' => $body,
        ];

        $path = (string) parse_url($url, PHP_URL_PATH);

        if ($path === '/api/v1/services/retry-test') {
            $this->retryAttempts++;
            if ($this->retryAttempts === 1) {
                return new HttpResponse(429, json_encode(['status' => 1, 'errorCode' => 4029, 'message' => 'Rate limited']), ['retry-after' => '0']);
            }
            return new HttpResponse(200, json_encode(['success' => true, 'services' => []]));
        }

        if ($path === '/api/v1/services/spend-cap') {
            return new HttpResponse(403, json_encode([
                'status' => 1,
                'errorCode' => 4035,
                'message' => 'Daily spend cap exceeded',
                'dailyLimit' => 5000,
                'dailySpent' => 4950,
                'remaining' => 50,
            ]));
        }

        if (str_ends_with($path, '/download') && str_contains($path, '/slips/')) {
            return new HttpResponse(200, '%PDF-1.4 php-slip', [
                'content-type' => 'application/pdf',
                'content-disposition' => 'attachment; filename="nin.pdf"',
            ]);
        }

        if (str_ends_with($path, '/download') && str_contains($path, '/bulk/')) {
            return new HttpResponse(200, "phone,status\n08031234567,success\n", ['content-type' => 'text/csv']);
        }

        return new HttpResponse(200, json_encode(['ok' => true, 'path' => $path]));
    }
}

function assertTrue(bool $cond, string $msg): void
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

$transport = new MockTransport();
$client = new UfriendsClient('sk_test_1234567890abcdef1234567890abcdef', UfriendsClient::DEFAULT_BASE_URL, 30, 2, 10, $transport);

assertTrue($client->isSandbox(), 'Expected sandbox mode for sk_test_ key');

// Exercise all 33 endpoints (+1 CSV bulk upload variant = 34 calls)
$client->discovery()->info();
$client->services()->list('data');
$client->services()->verify(['type' => 'electricity', 'customerNumber' => '45012345678']);
$client->services()->purchase(['serviceId' => 11, 'recipient' => '08031234567', 'amount' => 500]);
$client->identity()->pricing();
$client->identity()->verifyBvn(['bvn' => '22222222222']);
$client->identity()->verifyNin(['nin' => '11111111111', 'slipType' => 'premium']);
$client->identity()->listReports('nin', ['page' => 1]);
$client->identity()->getReport('nin', 7);
$slip = $client->identity()->downloadSlip('nin', 7);
assertTrue($slip['data'] === '%PDF-1.4 php-slip', 'PDF download bytes mismatch');
$slipRef = $client->identity()->downloadSlipByRef('REF-99');
assertTrue($slipRef['contentType'] === 'application/pdf', 'PDF contentType mismatch');
$client->manualServices()->pricing();
$client->manualServices()->uploadId('raw-image-bytes', 'id.jpg', 'image/jpeg', true);
$client->manualServices()->submit(['serviceType' => 'nin_modification', 'details' => ['reason' => 'typo']]);
$client->manualServices()->history(['page' => 1]);
$client->manualServices()->get(5);
$client->manualServices()->getProof(5);
$client->pins()->available(8);
$client->pins()->purchase(['serviceId' => 8, 'quantity' => 2]);
$client->pins()->purchaseRechargeCards(['network' => 'MTN', 'denomination' => 100, 'quantity' => 3]);
$client->wallet()->balance();
$client->wallet()->transactions(['page' => 1]);
$client->wallet()->getTransaction('TXN-55');
$client->wallet()->listVirtualAccounts();
$client->wallet()->createVirtualAccount('PAYMENTPOINT');
$client->bulk()->createJob([['service' => 'airtime', 'phone' => '08031234567', 'amount' => 100]]);
$client->bulk()->createJobFromCsv("service,phone,amount\nairtime,08031234567,100\n");
$client->bulk()->getJobStatus(33);
$csv = $client->bulk()->downloadResults(33);
assertTrue(str_contains($csv, '08031234567,success'), 'Bulk CSV download mismatch');
$client->webhooks()->configure('https://example.com/wh');
$client->webhooks()->getConfig();
$client->webhooks()->test();
$client->webhooks()->regenerateSecret();
$client->webhooks()->logs(20);

assertTrue(count($transport->calls) === 34, 'Expected 34 mock calls across all 33 endpoints');
assertTrue(!isset($transport->calls[0]['headers']['Authorization']), 'Discovery should omit Authorization');
$purchasePayload = json_decode((string) $transport->calls[3]['body'], true);
assertTrue(is_string($purchasePayload['idempotencyKey']) && strlen($purchasePayload['idempotencyKey']) === 36, 'Auto UUID idempotencyKey missing');

// Retry test
$retryRes = $client->services()->list('retry-test');
assertTrue(($retryRes['success'] ?? false) === true && $transport->retryAttempts === 2, 'Expected retry on 429');

// Spend cap 4035 exception test
$caughtSpendCap = false;
try {
    $client->services()->list('spend-cap');
} catch (UfriendsApiException $e) {
    $caughtSpendCap = $e->isSpendLimitError() && $e->remaining === 50.0;
}
assertTrue($caughtSpendCap, 'Expected UfriendsApiException with errorCode 4035');

// Webhook HMAC-SHA256 verification
$secret = 'whsec_php_test';
$raw = json_encode(['event' => 'transaction.success', 'data' => ['reference' => 'TXN-PHP']]);
$sig = hash_hmac('sha256', $raw, $secret);
assertTrue(Webhook::verifySignature($raw, $sig, $secret), 'Valid webhook signature failed');
assertTrue(!Webhook::verifySignature($raw, 'bad-sig', $secret), 'Tampered webhook signature should fail');
$event = Webhook::verifyAndParse($raw, $sig, $secret);
assertTrue(($event['event'] ?? '') === 'transaction.success', 'Parsed webhook event mismatch');

echo "PASS: All 33 endpoints, retries, 4035 spend-cap exception, PDF/CSV/multipart, and HMAC webhook checks passed!\n";
