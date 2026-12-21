<?php
declare(strict_types=1);

namespace App\Auth;

final readonly class AuthenticatedPrincipal
{
    public function __construct(public string $subject, public string $owner, public array $claims) {}
}
