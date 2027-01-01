<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Application\Shared\Inventory\InventoryAnswer;
use App\Domain\Problem;
use App\Domain\Reply;

/**
 * What a service answered, read the same way for each: its record, or the problem to give. A refusal keeps the
 * service's own reason and says what to do next.
 */
final readonly class ServiceAnswer
{
    private const int MESSAGE_LENGTH = 300;
    private const int MOST_REASONS = 20;

    /**
     * @param string $check what to do when it is not known whether a change was saved
     * @param array<string, array{string, string}> $refusals by the service's code: the kind of problem, the next step
     * @param bool $saysWhere for an input with long lists: names each field that is refused, not only the first reason
     */
    public function __construct(
        private string $service,
        private string $check,
        private array $refusals,
        private bool $saysWhere = false,
    ) {
    }

    /**
     * The payload of a change that was made: with the record it names.
     *
     * @return array<mixed>|Problem
     */
    public function changed(Reply|Problem $result, string $field, string $record): array|Problem
    {
        if ($result instanceof Problem) {
            return $result->kind === 'uncertain' ? $this->uncertain() : $result;
        }
        $payload = $result->data[$field] ?? null;
        if (!is_array($payload) || !is_array($payload['userErrors'] ?? null)) {
            return $this->uncertain();
        }
        if ($payload['userErrors'] !== []) {
            return $this->refusal($payload['userErrors'], 'Nothing was changed') ?? $this->uncertain();
        }

        return is_array($payload[$record] ?? null) ? $payload[$record] : $this->uncertain();
    }

    /**
     * A list out of an answer that may be a refusal as well.
     *
     * @return array<mixed>|Problem
     */
    public function read(Reply|Problem $result, string $field, string $list): array|Problem
    {
        if ($result instanceof Problem) {
            return $result;
        }
        $answer = $result->data[$field] ?? null;
        if (!is_array($answer) || !is_array($answer['userErrors'] ?? null) || !is_array($answer[$list] ?? null)) {
            return $this->unavailable();
        }

        return $answer['userErrors'] === []
            ? $answer[$list]
            : $this->refusal($answer['userErrors'], 'Nothing was read') ?? $this->unavailable();
    }

    /**
     * One record read by its ID: null is one that does not exist.
     *
     * @return array<mixed>|Problem
     */
    public function one(Reply|Problem $result, string $field): array|Problem
    {
        if ($result instanceof Problem) {
            return $result;
        }
        $record = $result->data[$field] ?? null;

        return match (true) {
            is_array($record) => $record,
            $record === null && array_key_exists($field, $result->data) => new Problem(
                'not_found',
                "No such $field. " . $this->nextStep('NOT_FOUND'),
            ),
            default => $this->unavailable(),
        };
    }

    /**
     * A page of a list.
     *
     * @return array{nodes: list<array<mixed>>, totalCount: int, nextCursor: string|null}|Problem
     */
    public function page(Reply|Problem $result, string $field): array|Problem
    {
        $page = InventoryAnswer::page($result, $field);

        return $result instanceof Reply && $page instanceof Problem ? $this->unavailable() : $page;
    }

    public function uncertain(): Problem
    {
        return new Problem('uncertain', "The change may already be saved. {$this->check}");
    }

    public function unavailable(): Problem
    {
        return new Problem('unavailable', "The {$this->service} service gave no usable answer. Try again shortly.");
    }

    /**
     * Null when the service did not say what is wrong.
     *
     * @param array<mixed> $errors
     */
    private function refusal(array $errors, string $outcome): ?Problem
    {
        $code = is_array($errors[0] ?? null) ? $errors[0]['code'] ?? null : null;
        if (!is_string($code)) {
            return null;
        }
        $reasons = array_map(
            $this->reason(...),
            array_slice(array_filter($errors, is_array(...)), 0, $this->saysWhere ? self::MOST_REASONS : 1),
        );

        return new Problem(
            $this->refusals[$code][0] ?? 'invalid_input',
            "$outcome " . implode(' ', $reasons) . ' ' . $this->nextStep($code),
        );
    }

    /** @param array<mixed> $error */
    private function reason(array $error): string
    {
        $code = is_string($error['code'] ?? null) ? $error['code'] : '';
        $message = is_string($error['message'] ?? null)
            ? rtrim(mb_substr($error['message'], 0, self::MESSAGE_LENGTH, 'UTF-8'), '.')
            : 'No reason given';

        return "($code" . $this->where($error['path'] ?? null) . "): $message.";
    }

    /** Its place in the input, as the service gives it: lists count from 0. */
    private function where(mixed $path): string
    {
        $fields = $this->saysWhere && is_array($path) ? array_filter($path, is_string(...)) : [];

        return $fields === [] ? '' : ' at ' . implode('.', $fields);
    }

    private function nextStep(string $code): string
    {
        return $this->refusals[$code][1] ?? 'Correct the request and try again.';
    }
}
