<?php

namespace Test\ICanBoogie\Routing\Decoder;

use ICanBoogie\Routing\DecodableFromJsonObject;
use ICanBoogie\Routing\Decoder;
use ICanBoogie\Routing\Exception\NotDecodable;

use function is_string;

/**
 * A readonly type that decodes itself from a JSON body.
 */
final readonly class Rename implements Decoder
{
    use DecodableFromJsonObject;

    protected static function from_array(array $data): static
    {
        $title = $data['title'] ?? null;

        return is_string($title)
            ? new self($title)
            : throw new NotDecodable("`title` must be a string");
    }

    public function __construct(public string $title)
    {
    }
}
