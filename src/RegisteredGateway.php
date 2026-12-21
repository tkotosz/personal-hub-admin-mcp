<?php
declare(strict_types=1);

namespace App;

use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class RegisteredGateway implements Gateway
{
    public function __construct(
        private HttpClientInterface $http,
        private string $url,
        #[\SensitiveParameter] private string $secret,
        private string $correlation,
        private Tool $tool,
    ) {
        if (strlen($secret) < 32 || !str_ends_with($url, '/internal/admin-mcp/graphql')) {
            throw new \InvalidArgumentException('Invalid gateway configuration');
        }
    }

    public function execute(string $operation, array $variables): array
    {
        if ($operation !== $this->tool->operation()) {
            throw new \LogicException('Unregistered operation');
        }
        $read = $this->tool->readOnly();
        for ($attempt = 0; $attempt < ($read ? 2 : 1); ++$attempt) {
            try {
                $response = $this->http->request('POST', $this->url, [
                    'auth_bearer' => $this->secret,
                    'headers' => ['X-Correlation-Id' => $this->correlation],
                    'json' => ['id' => Catalog::id($this->tool), 'variables' => (object)$variables],
                    'max_redirects' => 0, 'timeout' => 3, 'max_duration' => 4,
                ]);
                $status = $response->getStatusCode();
                if (in_array($status, [502,503,504], true)) continue;
                if ($status !== 200) break;
                $payload = $response->toArray();
                if (!empty($payload['errors']) || !is_array($payload['data'] ?? null)) break;
                return $payload['data'];
            } catch (\Symfony\Contracts\HttpClient\Exception\ExceptionInterface) {
                continue;
            }
        }
        throw $read
            ? new ToolError('unavailable', 'Hub could not complete this read. Try again later.')
            : new ToolError('uncertain', 'Check the agenda before retrying. The change may already be saved.');
    }
}
