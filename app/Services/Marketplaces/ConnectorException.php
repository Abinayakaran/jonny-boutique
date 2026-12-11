<?php

namespace App\Services\Marketplaces;

use RuntimeException;

/** A safe-to-display error (never contains credentials or tokens). */
class ConnectorException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $authFailed = false)
    {
        parent::__construct($message);
    }
}
