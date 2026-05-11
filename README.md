# PDFSub PHP SDK

[![Packagist version](https://img.shields.io/packagist/v/pdfsub/pdfsub-php.svg)](https://packagist.org/packages/pdfsub/pdfsub-php)
[![License: Apache-2.0](https://img.shields.io/badge/License-Apache_2.0-blue.svg)](LICENSE)

Official PHP SDK for the [PDFSub API](https://pdfsub.com/api). PSR-18 + Guzzle.

## Install

```bash
composer require pdfsub/pdfsub-php
```

Requires PHP 8.1+.

## Quickstart

```php
<?php

require __DIR__ . '/vendor/autoload.php';

$client = new \PDFSub\Client(['api_key' => getenv('PDFSUB_API_KEY')]);

$pdf = $client->convert->pdf([
    'source' => ['url' => 'https://example.com'],
    'format' => 'A4',
]);

file_put_contents('example.pdf', $pdf);
```

## Endpoints

```php
$pdf  = $client->convert->pdf(['source' => ['url' => '...']]);
$png  = $client->convert->image(['source' => ['url' => '...'], 'target_format' => 'png']);
$text = $client->convert->text(['source' => ['url' => '...']]);
$md   = $client->convert->markdown(['source' => ['url' => '...']]);

// Templates
$tpl = $client->templates->create([
    'name' => 'Invoice',
    'body' => '<h1>Invoice for {{ customer.name }}</h1>...',
]);

$pdf = $client->convert->pdf([
    'source' => ['template_id' => $tpl['id'], 'data' => ['customer' => ['name' => 'Acme Inc.']]],
]);

// Async jobs
$job = $client->jobs->wait($jobId);
```

## Webhook signature verification

```php
if (!\PDFSub\verify_webhook($rawBody, $signature, getenv('PDFSUB_WEBHOOK_SECRET'))) {
    http_response_code(401);
    exit('invalid signature');
}
// ... handle verified payload
```

## Configuration

```php
$client = new \PDFSub\Client([
    'api_key'     => '...',
    'base_url'    => 'https://pdfsub.com/api/v1',
    'timeout'     => 60.0,
    'max_retries' => 3,
]);
```

## Errors

```php
try {
    $client->convert->pdf(['source' => ['url' => '...']]);
} catch (\PDFSub\PDFSubHttpError $e) {
    echo $e->code, $e->status, $e->requestId, $e->getMessage();
}
```

## Docs

- API reference: <https://pdfsub.com/api/docs>
- This SDK's reference page: <https://pdfsub.com/api/docs/sdks/php>
- Pricing: <https://pdfsub.com/pricing#api>

## License

Apache-2.0
