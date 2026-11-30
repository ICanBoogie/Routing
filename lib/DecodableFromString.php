<?php

namespace ICanBoogie\Routing;

use ICanBoogie\Routing\Exception\NotDecodable;
use LogicException;

use function is_string;

/**
 * Implements {@see Decoder::decode()} for a class that decodes itself from a string, a value of the
 * path, the query string, or a form or JSON body. It checks that the value is a string, the class
 * that uses it only has to make itself from it, in `from()`.
 *
 * A value that is not a string, such as the array of `?slug[]=a`, or a JSON number, is rejected
 * before `from()` is called.
 */
trait DecodableFromString
{
    /**
     * @throws NotDecodable if the value is not a string, or `from()` rejects it.
     * @throws LogicException if the value is the body, a mistake in the binding of the parameter.
     */
    public static function decode(EncodedValue $value): self
    {
        if ($value->source === 'body') {
            throw new LogicException(static::class . " decodes a string, it cannot be bound with #[Body].");
        }

        return is_string($value->value)
            ? static::from($value->value)
            : throw new NotDecodable("Expected a string.");
    }

    /**
     * Makes an instance from a string.
     *
     * The string is provided by the client. The method may accept more than a string, e.g. `mixed`,
     * for its other callers.
     *
     * @throws NotDecodable if the string is not valid. `InvalidArgumentException` and `ValueError`
     *     are treated the same way.
     */
    abstract public static function from(string $value): self;
}
