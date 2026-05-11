<?php

declare(strict_types=1);

namespace PDFSub;

/**
 * Constant-time verify a `X-PDFSub-Signature` header value.
 *
 *   if (!\PDFSub\verify_webhook($rawBody, $signature, $secret)) {
 *       http_response_code(401);
 *       exit('invalid signature');
 *   }
 */
function verify_webhook(string $body, string $signature, string $secret): bool
{
    $presented = \str_starts_with($signature, 'sha256=')
        ? \substr($signature, 7)
        : $signature;
    $computed = \hash_hmac('sha256', $body, $secret);
    if (\strlen($presented) !== \strlen($computed)) {
        return false;
    }
    return \hash_equals($presented, $computed);
}
