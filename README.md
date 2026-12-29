# ufriends/sdk — Official PHP & Laravel SDK

[![Docs](https://img.shields.io/badge/docs-ufriends.com.ng-004687)](https://www.ufriends.com.ng/docs)
[![OpenAPI 3.1](https://img.shields.io/badge/OpenAPI-3.1.0-1E90FF)](https://www.ufriends.com.ng/openapi.json)
[![License: MIT](https://img.shields.io/badge/license-MIT-green.svg)](./LICENSE)

Official PSR-4 PHP 8.1+ & Laravel SDK covering **all 33 endpoints** of the [Ufriends Developer API v1](https://www.ufriends.com.ng/docs): cheap MTN/Airtel/Glo/9mobile data, airtime, electricity, cable TV, exam PINs, official NIN & BVN verification/slips, manual identity modifications, bulk VTU jobs, virtual accounts, and HMAC-SHA256 webhooks.

## Installation

```bash
composer require ufriends/sdk
```

## Quick Start (Plain PHP)

```php
<?php
require 'vendor/autoload.php';

use Ufriends\Sdk\UfriendsClient;

$client = new UfriendsClient(getenv('UFRIENDS_API_KEY')); // sk_test_... or sk_live_sc_...

$plans = $client->services()->list('data');
$order = $client->services()->purchase([
    'serviceId' => $plans['services'][0]['id'],
    'recipient' => '08031234567',
    'amount'    => $plans['services'][0]['price'],
]);
```

## Laravel Usage (Auto-Discovered)

Add to `.env`:
```env
UFRIENDS_API_KEY=sk_test_your_sandbox_key
UFRIENDS_WEBHOOK_SECRET=whsec_your_secret
```

```php
use Ufriends\Sdk\Laravel\Facades\Ufriends;

$plans = Ufriends::services()->list('data');
$balance = Ufriends::wallet()->balance();
```

## Webhook Verification (Constant-Time HMAC-SHA256)

```php
use Ufriends\Sdk\Webhook;

$event = Webhook::verifyAndParse(
    $request->getContent(),
    $request->header('X-Ufriends-Signature'),
    config('ufriends.webhook_secret')
);
```

## Documentation & MCP Server

- Docs: https://www.ufriends.com.ng/docs
- AI & Coding Agents Guide: https://www.ufriends.com.ng/docs/ai-integration
- Official MCP Server: `npx -y @ufriends/mcp` or `https://www.ufriends.com.ng/mcp`
