<?php

namespace Test\ICanBoogie\Routing\Decoder;

use ICanBoogie\Routing\DecodableFromString;
use ICanBoogie\Routing\Decoder;

/**
 * A type whose `from()` accepts more than a string, and returns `static`.
 */
final readonly class Anything implements Decoder
{
    use DecodableFromString;

    public static function from(mixed $value): static
    {
        return new self($value);
    }

    private function __construct(public mixed $value)
    {
    }
}
