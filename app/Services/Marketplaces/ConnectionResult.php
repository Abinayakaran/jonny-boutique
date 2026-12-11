<?php

namespace App\Services\Marketplaces;

final class ConnectionResult
{
    /** @param array<int,string> $scopes */
    public function __construct(
        public readonly bool $ok,
        public readonly string $message,
        public readonly ?string $accountId = null,
        public readonly array $scopes = [],
        public readonly bool $expired = false,
    ) {}
}
