<?php

declare(strict_types=1);

namespace App\Application\ChangeMemory\Data;

/** What a memory has now, by what a change names it with. */
final readonly class Parts
{
    /**
     * @param array<string, string> $aliases alias IDs by lower-case text
     * @param array<string, list<string>> $links link IDs by "<other memory> <type>"
     * @param array<string, string> $references reference IDs by address, and by themselves
     * @param array<string, true> $notes by note ID
     */
    private function __construct(
        private array $aliases,
        private array $links,
        private array $references,
        private array $notes,
    ) {
    }

    public static function none(): self
    {
        return new self([], [], [], []);
    }

    /** @param array<mixed> $memory */
    public static function of(array $memory): ?self
    {
        if (
            !is_array($memory['aliases'] ?? null) || !is_array($memory['links'] ?? null)
            || !is_array($memory['references'] ?? null) || !is_array($memory['notes'] ?? null)
        ) {
            return null;
        }
        $aliases = [];
        foreach ($memory['aliases'] as $alias) {
            if (is_array($alias) && is_string($alias['id'] ?? null) && is_string($alias['name'] ?? null)) {
                $aliases[mb_strtolower($alias['name'], 'UTF-8')] = $alias['id'];
            }
        }
        $links = [];
        foreach ($memory['links'] as $link) {
            $other = is_array($link) && is_array($link['other'] ?? null) ? $link['other']['id'] ?? null : null;
            if (
                is_array($link) && is_string($link['id'] ?? null) && is_string($link['type'] ?? null)
                && is_string($other)
            ) {
                $links[strtolower($other) . ' ' . $link['type']][] = $link['id'];
            }
        }
        $references = [];
        foreach ($memory['references'] as $reference) {
            if (
                is_array($reference) && is_string($reference['id'] ?? null)
                && is_string($reference['address'] ?? null)
            ) {
                $references[$reference['address']] = $reference['id'];
                $references[$reference['id']] = $reference['id'];
            }
        }
        $notes = [];
        foreach ($memory['notes'] as $note) {
            if (is_array($note) && is_string($note['id'] ?? null)) {
                $notes[$note['id']] = true;
            }
        }

        return new self($aliases, $links, $references, $notes);
    }

    public function alias(string $text): ?string
    {
        return $this->aliases[mb_strtolower($text, 'UTF-8')] ?? null;
    }

    /** @return list<string> */
    public function links(string $memoryId, string $type): array
    {
        return $this->links["$memoryId $type"] ?? [];
    }

    /** The reference with this address or this ID. */
    public function reference(string $given): ?string
    {
        return $this->references[$given] ?? null;
    }

    public function hasNote(string $id): bool
    {
        return isset($this->notes[$id]);
    }
}
