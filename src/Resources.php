<?php

declare(strict_types=1);

namespace PDFSub;

final class ConvertResource
{
    public function __construct(private readonly Client $client) {}

    /** @param array<string, mixed> $params @return string raw PDF bytes */
    public function pdf(array $params): string
    {
        [$body] = $this->client->request('POST', '/convert/pdf', $params, true);
        return (string) $body;
    }

    /** @param array<string, mixed> $params @return string raw image bytes */
    public function image(array $params): string
    {
        [$body] = $this->client->request('POST', '/convert/image', $params, true);
        return (string) $body;
    }

    /** @param array<string, mixed> $params */
    public function text(array $params): string
    {
        [$body] = $this->client->request('POST', '/convert/text', $params);
        return (string) ($body['text'] ?? '');
    }

    /** @param array<string, mixed> $params */
    public function markdown(array $params): string
    {
        [$body] = $this->client->request('POST', '/convert/markdown', $params);
        return (string) ($body['markdown'] ?? '');
    }
}

final class TemplatesResource
{
    public function __construct(private readonly Client $client) {}

    /** @return array<int, array<string, mixed>> */
    public function list(): array
    {
        [$body] = $this->client->request('GET', '/templates');
        return $body['templates'] ?? [];
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        [$body] = $this->client->request('POST', '/templates', $params);
        return $body;
    }

    /** @return array<string, mixed> */
    public function get(string $id): array
    {
        [$body] = $this->client->request('GET', '/templates/' . \rawurlencode($id));
        return $body;
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $id, array $params): array
    {
        [$body] = $this->client->request('PUT', '/templates/' . \rawurlencode($id), $params);
        return $body;
    }

    public function delete(string $id): void
    {
        $this->client->request('DELETE', '/templates/' . \rawurlencode($id));
    }
}

final class JobsResource
{
    public function __construct(private readonly Client $client) {}

    /** @return array<string, mixed> */
    public function get(string $id): array
    {
        [$body] = $this->client->request('GET', '/jobs/' . \rawurlencode($id));
        return $body;
    }

    /**
     * Poll until the job reaches a terminal state.
     * @return array<string, mixed>
     */
    public function wait(string $id, float $intervalSeconds = 2.0, float $timeoutSeconds = 600.0): array
    {
        $deadline = \microtime(true) + $timeoutSeconds;
        while (true) {
            $job = $this->get($id);
            $status = $job['status'] ?? null;
            if ($status === 'succeeded' || $status === 'failed') {
                return $job;
            }
            if (\microtime(true) > $deadline) {
                throw new PDFSubError(\sprintf('job %s did not finish before timeout', $id));
            }
            \usleep((int) ($intervalSeconds * 1_000_000));
        }
    }
}

final class WebhookSecretsResource
{
    public function __construct(private readonly Client $client) {}

    /** @return array<int, array<string, mixed>> */
    public function list(): array
    {
        [$body] = $this->client->request('GET', '/webhooks/secrets');
        return $body['secrets'] ?? [];
    }

    /**
     * Returns the plaintext signing secret on the response — shown ONCE.
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        [$body] = $this->client->request('POST', '/webhooks/secrets', $params);
        return $body;
    }

    public function delete(string $id): void
    {
        $this->client->request('DELETE', '/webhooks/secrets/' . \rawurlencode($id));
    }
}
