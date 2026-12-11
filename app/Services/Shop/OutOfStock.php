<?php

namespace App\Services\Shop;

use RuntimeException;

/** Thrown when an order asks for more pieces of a size than are left. */
class OutOfStock extends RuntimeException
{
    /** @param array<int,array{name:string,size:string,available:int,variant_id:?int}> $lines */
    public function __construct(public readonly array $lines)
    {
        parent::__construct('Not enough stock.');
    }

    public function message(): string
    {
        return collect($this->lines)->map(fn ($l) => $l['available'] > 0
            ? "Only {$l['available']} left of {$l['name']} (size {$l['size']})."
            : "{$l['name']} (size {$l['size']}) has just sold out."
        )->implode(' ');
    }
}
