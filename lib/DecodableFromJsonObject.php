<?php

namespace ICanBoogie\Routing;

use ICanBoogie\Routing\Attribute\RequiresBody;
use ICanBoogie\Routing\Exception\NotDecodable;
use LogicException;

/**
 * Implements {@see Decoder::decode()} for a class that decodes itself from a JSON object found in
 * the body of the request, bound with `#[Body]`. It reads and parses the body, the class that uses
 * it only has to make itself from the data, in `from_array()`.
 *
 * A decoder that serves many types uses {@see DecodesJsonObject} instead.
 */
trait DecodableFromJsonObject
{
    /**
     * @throws NotDecodable if the body is not a JSON object, or `from_array()` rejects it.
     * @throws LogicException if the value is not the body, which the configuration prevents,
     *     unless the class calls this method from its own `decode()`, or code calls it directly.
     */
    #[RequiresBody]
    public static function decode(EncodedValue $value): static
    {
        return static::from_array(JsonObject::from_body($value, static::class));
    }

    /**
     * Makes an instance from the data of the body.
     *
     * The data is provided by the client: check that the values are present and have the expected
     * type, otherwise a `TypeError` is a server error.
     *
     * @param mixed[] $data
     *     The properties of the JSON object, nested objects are arrays too.
     *
     * @throws NotDecodable if the data is not valid. `InvalidArgumentException` and `ValueError`
     *     are treated the same way.
     */
    abstract protected static function from_array(array $data): static;
}
