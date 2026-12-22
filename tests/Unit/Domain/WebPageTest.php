<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Domain\WebPage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WebPageTest extends TestCase
{
    #[DataProvider('pages')]
    public function testAnAddressIsWrittenAsABrowserWritesIt(string $given, string $address, string $site): void
    {
        $page = WebPage::at($given);

        self::assertNotNull($page);
        self::assertSame([$address, $site], [$page->address, $page->site]);
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function pages(): iterable
    {
        yield 'as it is' => ['https://example.test/a?b=1#c', 'https://example.test/a?b=1#c', 'example.test'];
        yield 'without its path' => ['https://example.test', 'https://example.test/', 'example.test'];
        yield 'in capitals' => ['HTTP://Example.TEST/A', 'http://example.test/A', 'example.test'];
        yield 'with spaces around it' => [" https://example.test/a\n", 'https://example.test/a', 'example.test'];
        yield 'of a www site' => ['https://www.example.test/', 'https://www.example.test/', 'example.test'];
        yield 'of a site with www inside' => ['https://a.www.test/', 'https://a.www.test/', 'a.www.test'];
        yield 'with accents' => ['https://példa.test/ő', 'https://xn--plda-bpa.test/%C5%91', 'xn--plda-bpa.test'];
    }

    #[DataProvider('others')]
    public function testAnythingElseIsNoPage(string $given): void
    {
        self::assertNull(WebPage::at($given));
    }

    /** @return iterable<string, array{string}> */
    public static function others(): iterable
    {
        yield 'words' => ['a nice page'];
        yield 'no scheme' => ['example.test/a'];
        yield 'another service\'s record' => ['hub://files/f1'];
        yield 'a mail address' => ['mailto:someone@example.test'];
        yield 'a script' => ['javascript:alert(1)'];
    }
}
