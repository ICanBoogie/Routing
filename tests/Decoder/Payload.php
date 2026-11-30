<?php

namespace Test\ICanBoogie\Routing\Decoder;

/**
 * Holds the data a decoder made it from.
 */
final readonly class Payload
{
    /**
     * @param mixed[] $data
     */
    public function __construct(public array $data)
    {
    }
}
