<?php

declare(strict_types=1);

namespace PDFSub;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\RequestException;
use Psr\Http\Message\ResponseInterface;
use Ramsey\Uuid\Uuid;

/**
 * Official PHP SDK for the PDFSub API.
 *
 * Quickstart:
 *
 *   $client = new \PDFSub\Client(['api_key' => getenv('PDFSUB_API_KEY')]);
 *   $pdf = $client->convert->pdf(['source' => ['url' => 'https://example.com']]);
 *   file_put_contents('out.pdf', $pdf);
 *
 * Docs: https://pdfsub.com/api/docs
 */
final class Client
{
    private const VERSION = '0.1.0';
    private const DEFAULT_BASE_URL = 'https://pdfsub.com/api/v1';
    private const DEFAULT_TIMEOUT = 60.0;
    private const DEFAULT_MAX_RETRIES = 3;

    private readonly string $apiKey;
    private readonly string $baseUrl;
    private readonly float $timeout;
    private readonly int $maxRetries;
    private readonly string $userAgent;
    private readonly HttpClient $http;

    public readonly ConvertResource $convert;
    public readonly TemplatesResource $templates;
    public readonly JobsResource $jobs;
    public readonly WebhookSecretsResource $webhookSecrets;

    /**
     * @param array{
     *   api_key: string,
     *   base_url?: string,
     *   timeout?: float,
     *   max_retries?: int,
     *   user_agent?: string,
     *   http_client?: HttpClient,
     * } $options
     */
    public function __construct(array $options)
    {
        if (empty($options['api_key']) || !\is_string($options['api_key'])) {
            throw new PDFSubError('api_key is required');
        }
        $this->apiKey = $options['api_key'];
        $this->baseUrl = \rtrim($options['base_url'] ?? self::DEFAULT_BASE_URL, '/');
        $this->timeout = (float) ($options['timeout'] ?? self::DEFAULT_TIMEOUT);
        $this->maxRetries = (int) ($options['max_retries'] ?? self::DEFAULT_MAX_RETRIES);
        $this->userAgent = $options['user_agent'] ?? ('pdfsub-php-sdk/' . self::VERSION);
        $this->http = $options['http_client'] ?? new HttpClient(['timeout' => $this->timeout]);

        $this->convert = new ConvertResource($this);
        $this->templates = new TemplatesResource($this);
        $this->jobs = new JobsResource($this);
        $this->webhookSecrets = new WebhookSecretsResource($this);
    }

    /**
     * @internal
     * @param array<string, mixed>|null $body
     * @return array{0: mixed, 1: ?string}  [decoded body or raw bytes, request id]
     */
    public function request(
        string $method,
        string $path,
        ?array $body = null,
        bool $binary = false,
        ?string $idempotencyKey = null
    ): array {
        $url = $this->baseUrl . $path;
        $headers = [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'User-Agent' => $this->userAgent,
            'Accept' => $binary ? '*/*' : 'application/json',
        ];
        if ($method === 'POST') {
            $headers['Idempotency-Key'] = $idempotencyKey ?? Uuid::uuid4()->toString();
        }
        $options = [
            'headers' => $headers,
            'http_errors' => false,
        ];
        if ($body !== null) {
            $options['json'] = $body;
        }

        $attempt = 0;
        while (true) {
            $attempt++;
            try {
                $response = $this->http->request($method, $url, $options);
                $status = $response->getStatusCode();
                $requestId = $response->getHeaderLine('x-request-id') ?: null;

                if ($status >= 200 && $status < 300) {
                    if ($status === 204) {
                        return [null, $requestId];
                    }
                    $bodyContent = $response->getBody()->getContents();
                    if ($binary) {
                        return [$bodyContent, $requestId];
                    }
                    $decoded = \json_decode($bodyContent, true);
                    return [$decoded, $requestId];
                }

                $isTransient = $status >= 500 || $status === 429;
                if ($isTransient && $attempt <= $this->maxRetries) {
                    \usleep((int) ($this->backoffSeconds($attempt, $response) * 1_000_000));
                    continue;
                }
                $this->throwHttpError($response);
            } catch (RequestException $exc) {
                if ($attempt > $this->maxRetries) {
                    throw new PDFSubError(
                        \sprintf('request failed after %d attempts: %s', $attempt, $exc->getMessage())
                    );
                }
                \usleep((int) ($this->backoffSeconds($attempt, null) * 1_000_000));
            }
        }
    }

    private function backoffSeconds(int $attempt, ?ResponseInterface $response): float
    {
        $retryAfter = $response?->getHeaderLine('retry-after');
        if ($retryAfter && \is_numeric($retryAfter)) {
            return (float) \min((float) $retryAfter, 30.0);
        }
        $base = \min(0.25 * (2 ** ($attempt - 1)), 30.0);
        $jitter = $base * (\mt_rand(0, 1000) / 1000 * 0.5 - 0.25);
        return \max(0.0, $base + $jitter);
    }

    private function throwHttpError(ResponseInterface $response): never
    {
        $body = $response->getBody()->getContents();
        $decoded = \json_decode($body, true);
        $code = \is_array($decoded) && isset($decoded['error']['code']) && \is_string($decoded['error']['code'])
            ? $decoded['error']['code']
            : 'http_' . $response->getStatusCode();
        $message = \is_array($decoded) && isset($decoded['error']['message']) && \is_string($decoded['error']['message'])
            ? $decoded['error']['message']
            : \sprintf('PDFSub API returned %d', $response->getStatusCode());

        $retryAfter = $response->getHeaderLine('retry-after');

        throw new PDFSubHttpError(
            $message,
            $response->getStatusCode(),
            $code,
            $response->getHeaderLine('x-request-id') ?: null,
            $retryAfter && \is_numeric($retryAfter) ? (int) $retryAfter : null,
            $decoded
        );
    }
}
