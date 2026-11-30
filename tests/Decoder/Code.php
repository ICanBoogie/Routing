<?php

namespace Test\ICanBoogie\Routing\Decoder;

use ICanBoogie\Routing\DecodableFromValue;
use ICanBoogie\Routing\Decoder;

use function ctype_upper;
use function is_string;

/**
 * A readonly type that decodes itself from a value, and rejects it with its own exception.
 */
final readonly class Code implements Decoder
{
    use DecodableFromValue;

    public static function from(mixed $value): self
    {
        return is_string($value) && ctype_upper($value)
            ? new self($value)
            : throw new InvalidCode("Not a code");
    }

    private function __construct(public string $value)
    {
    }
}
