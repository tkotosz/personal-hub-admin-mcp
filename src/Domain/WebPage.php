<?php

declare(strict_types=1);

namespace App\Domain;

use Uri\WhatWg\Url;

/** A page's address, written as a browser writes it, so that the same page has the same address. */
final readonly class WebPage
{
    private function __construct(public string $address, public string $site)
    {
    }

    /** Null when it is no web address. */
    public static function at(string $address): ?self
    {
        $url = Url::parse($address);
        $host = $url?->getAsciiHost();
        if ($host === null || !in_array($url->getScheme(), ['http', 'https'], true)) {
            return null;
        }

        return new self($url->toAsciiString(), str_starts_with($host, 'www.') ? substr($host, 4) : $host);
    }
}
