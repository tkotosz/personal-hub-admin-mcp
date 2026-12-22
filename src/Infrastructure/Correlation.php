<?php

declare(strict_types=1);

namespace App\Infrastructure;

/** The request's id in the log lines and in the hub's; its trace too, so the services go on with one trace. */
final readonly class Correlation
{
    public string $id;

    private string $span;

    public function __construct()
    {
        $this->id = bin2hex(random_bytes(16));
        $this->span = bin2hex(random_bytes(8));
    }

    /** The W3C `traceparent`: the correlation id is the trace's id. */
    public function traceparent(): string
    {
        return "00-$this->id-$this->span-01";
    }
}
