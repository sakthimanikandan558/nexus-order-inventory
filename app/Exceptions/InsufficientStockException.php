<?php

namespace App\Exceptions;

use RuntimeException;

final class InsufficientStockException extends RuntimeException
{
    public function __construct(public readonly array $stockErrors)
    {
        parent::__construct('Insufficient stock for one or more products.');
    }
}
