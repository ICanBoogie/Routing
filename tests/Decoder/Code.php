<?php

namespace Test\ICanBoogie\Routing\Decoder;

use ICanBoogie\Routing\DecodableFromString;
use ICanBoogie\Routing\Decoder;
use InvalidArgumentException;

use function ctype_upper;

/**
 * A readonly type that decodes itself from a string.
 */
final readonly class Code implements Decoder
{
    use DecodableFromString;

    public static function from(string $value): self
    {
        return ctype_upper($value)
            ? new self($value)
            : throw new InvalidArgumentException("Not a code");
    }

    private function __construct(public string $value)
    {
    }
}
