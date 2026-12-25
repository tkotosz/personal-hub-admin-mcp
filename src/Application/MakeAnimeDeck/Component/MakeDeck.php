<?php

declare(strict_types=1);

namespace App\Application\MakeAnimeDeck\Component;

use App\Application\Shared\Anime\AnimeAnswer;
use App\Application\Shared\Fields;
use App\Application\Shared\Inventory\InventoryAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** The deck with where it is, and what was left out of it. */
final readonly class MakeDeck
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $result = $this->gateway->execute('MakeAnimeDeck', $input->data);
        // the list, not the deck: there is none when nothing is left to decide
        $toDecide = AnimeAnswer::anime()->changed($result, 'makeAnimeDeck', 'toDecide');
        if ($toDecide instanceof Problem) {
            return $toDecide;
        }
        /** @var Reply $result */
        $made = $result->data['makeAnimeDeck'];
        $made = is_array($made) ? $made : [];

        return new Reply([
            'deck' => self::deck($made['deck'] ?? null),
            'toDecide' => self::anime($toDecide),
            'onList' => self::anime($made['onList'] ?? null),
            'passed' => self::anime($made['passed'] ?? null),
            'notFound' => $made['notFound'] ?? [],
        ]);
    }

    /** @return array<string, mixed>|null */
    private static function deck(mixed $deck): ?array
    {
        if (!is_array($deck) || !is_string($deck['id'] ?? null)) {
            return null;
        }

        return [
            ...Fields::only($deck, ['id', 'name', 'source', 'left']),
            'adminPath' => '/anime?deck=' . rawurlencode($deck['id']),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function anime(mixed $list): array
    {
        return array_map(
            static fn(array $anime): array => Fields::only($anime, ['malId', 'title']),
            InventoryAnswer::rows($list) ?? [],
        );
    }
}
