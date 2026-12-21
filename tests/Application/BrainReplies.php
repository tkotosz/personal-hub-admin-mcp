<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;

/** What the brain answers in the scenarios: a payload carried out, and one refused. */
final class BrainReplies
{
    public const string BICYCLE = 'owner/aaaaaaaa-0000-0000-0000-000000000001';
    public const string HELMET = 'owner/aaaaaaaa-0000-0000-0000-000000000002';

    private function __construct()
    {
    }

    /** @param array<string, mixed> $more */
    public static function done(string $field, ?string $action, array $more = []): Reply
    {
        return new Reply([$field => ['actionId' => $action, 'userErrors' => []] + $more]);
    }

    public static function refused(string $field, string $code, string $message = 'Brain says no.'): Reply
    {
        return new Reply([$field => [
            'actionId' => null,
            'userErrors' => [['path' => null, 'code' => $code, 'message' => $message]],
        ]]);
    }

    /** What a reply holds at a path of keys: null when there is none. */
    public static function at(Reply $reply, int|string ...$path): mixed
    {
        $value = $reply->data;
        foreach ($path as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return null;
            }
            $value = $value[$key];
        }

        return $value;
    }

    /** @return list<string> the operations called, in order */
    public static function operations(InMemoryGateway $gateway): array
    {
        return array_map(static fn(array $call): string => $call[0], $gateway->calls);
    }
}
