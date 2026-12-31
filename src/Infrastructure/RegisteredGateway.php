<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Domain\Caller;
use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;
use SensitiveParameter;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class RegisteredGateway implements Gateway
{
    /**
     * The seconds without a byte, and in all, before a read is given up: it is tried twice. A busy server takes
     * over three seconds for what a conversation starts with, and without that the agent has no rules.
     */
    private const array READ_LIMITS = [10, 12];

    /** A write is sent once and may move files or make a ZIP of them: giving up early only makes it uncertain. */
    private const array WRITE_LIMITS = [60, 60];

    public function __construct(
        private HttpClientInterface $http,
        private string $url,
        #[SensitiveParameter] private string $secret,
        private Correlation $correlation,
        private Operations $operations,
        private Caller $caller,
    ) {
    }

    public function configured(): bool
    {
        return strlen($this->secret) >= 32 && str_ends_with($this->url, '/internal/admin-mcp/graphql');
    }

    public function execute(string $operation, array $variables): Reply|Problem
    {
        $document = Operations::document($operation);
        $id = 'sha256:' . hash('sha256', $document);
        if (!$this->configured() || ($this->operations->documents()[$id] ?? null) !== $document) {
            return new Problem('unavailable', 'Operation is not enabled.');
        }
        // Only a positively identified query may be retried.
        $read = str_starts_with($document, 'query ');
        [$silence, $duration] = $read ? self::READ_LIMITS : self::WRITE_LIMITS;
        for ($attempt = 0; $attempt < ($read ? 2 : 1); ++$attempt) {
            try {
                $response = $this->http->request('POST', $this->url, [
                    'auth_bearer' => $this->secret,
                    'headers' => [
                        'X-Hub-Client' => $this->caller->agent()->value,
                        'X-Correlation-Id' => $this->correlation->id,
                        'traceparent' => $this->correlation->traceparent(),
                    ],
                    'json' => ['id' => $id, 'variables' => (object)$variables],
                    'max_redirects' => 0, 'timeout' => $silence, 'max_duration' => $duration,
                ]);
                $status = $response->getStatusCode();
                if (in_array($status, [502,503,504], true)) {
                    continue;
                }
                if ($status === 413 && !$read) {
                    return new Problem('invalid_input', 'That is too much at once: nothing was saved.');
                }
                if ($status !== 200) {
                    break;
                }
                $payload = $response->toArray();
                $data = $payload['data'] ?? null;
                if (($payload['errors'] ?? []) !== [] || !is_array($data) || $data === []) {
                    break;
                }
                foreach (array_keys($data) as $field) {
                    if (!is_string($field)) {
                        break 2;
                    }
                }
                /** @var array<string,mixed> $data */
                return new Reply($data);
            } catch (ExceptionInterface) {
                continue;
            }
        }
        return $read
            ? new Problem('unavailable', 'Hub could not complete this read. Try again later.')
            : new Problem('uncertain', 'Check the target before retrying. The change may already be saved.');
    }
}
