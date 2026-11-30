<?php

namespace Test\ICanBoogie\Routing\Decoder;

use ICanBoogie\Routing\DecodableFromValue;
use ICanBoogie\Routing\Decoder;

/**
 * A type that keeps what it receives, and whose `from()` returns `static`.
 */
final readonly class Anything implements Decoder
{
    use DecodableFromValue;

    public static function from(mixed $value): static
    {
        return new self($value);
    }

    private function __construct(public mixed $value)
    {
    }
}
