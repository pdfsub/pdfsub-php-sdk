<?php

declare(strict_types=1);

namespace PDFSub;

class PDFSubError extends \RuntimeException
{
}

class PDFSubHttpError extends PDFSubError
{
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly string $code,
        public readonly ?string $requestId,
        public readonly ?int $retryAfterSeconds,
        public readonly mixed $body
    ) {
        parent::__construct($message);
    }
}
