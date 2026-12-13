<?php

namespace App\Domain\Catalog\Exceptions;

use RuntimeException;

class ResourceMoveConflict extends RuntimeException
{
    /**
     * @param  list<string>  $conflicts  Human-readable pairs of reservations that overlap in the target.
     */
    public function __construct(public readonly array $conflicts)
    {
        parent::__construct('Moving would create overlapping reservations: '.implode('; ', $conflicts));
    }
}
