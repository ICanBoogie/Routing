<?php

namespace ICanBoogie\Routing;

use ICanBoogie\Routing\Attribute\RequiresBody;
use ICanBoogie\Routing\Exception\NotDecodable;
use LogicException;

/**
 * Implements {@see Decoder::decode()} for a decoder that serves many types from a JSON object found
 * in the body of the request, bound with `#[Body]`, e.g. one that calls a serializer. It reads and
 * parses the body, the class that uses it only has to make the object from the data, in
 * `from_array()`.
 *
 * A class that decodes itself uses {@see DecodableFromJsonObject} instead, so that the type of the
 * parameter is checked when the configuration is built.
 */
trait DecodesJsonObject
{
    /**
     * @throws NotDecodable if the body is not a JSON object, or `from_array()` rejects it.
     * @throws LogicException if the value is not the body, which the configuration prevents,
     *     unless the class calls this method from its own `decode()`, or code calls it directly.
     */
    #[RequiresBody]
    public static function decode(EncodedValue $value): object
    {
        return static::from_array(JsonObject::from_body($value, static::class), $value->into_class);
    }

    /**
     * Makes the object from the data of the body.
     *
     * The data is provided by the client: check that the values are present and have the expected
     * type, otherwise a `TypeError` is a server error.
     *
     * @param mixed[] $data
     *     The properties of the JSON object, nested objects are arrays too.
     * @param string $into_class
     *     The class to produce, see {@see EncodedValue::$into_class}.
     *
     * @throws NotDecodable if the data is not valid. `InvalidArgumentException` and `ValueError`
     *     are treated the same way.
     */
    abstract protected static function from_array(array $data, string $into_class): object;
}
