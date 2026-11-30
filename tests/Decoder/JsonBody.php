<?php

namespace Test\ICanBoogie\Routing\Decoder;

use ICanBoogie\Routing\Decoder;
use ICanBoogie\Routing\DecodesJsonObject;

/**
 * Makes whatever class it is asked for from a JSON body, as a decoder calling a serializer would.
 */
final class JsonBody implements Decoder
{
    use DecodesJsonObject;

    protected static function from_array(array $data, string $into_class): object
    {
        return new $into_class($data);
    }
}
