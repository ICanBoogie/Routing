<?php

namespace ICanBoogie\Routing;

use ICanBoogie\Routing\Attribute\RejectsBody;
use ICanBoogie\Routing\Exception\NotDecodable;
use LogicException;

/**
 * Implements {@see Decoder::decode()} for a class that decodes itself from a value of the path, the
 * query string, or a form or JSON body. The class that uses it only has to make itself from the
 * value, in `from()`.
 *
 * The value is provided to `from()` as is, so that the class checks all of it and reports what is
 * wrong with its own exceptions. That's why `from()` must accept `mixed`: the client chooses the
 * type of the value, e.g. `?slug[]=a` is an array.
 */
trait DecodableFromValue
{
    /**
     * @throws NotDecodable if `from()` rejects the value with it. `InvalidArgumentException` and
     *     `ValueError` are treated the same way.
     * @throws LogicException if the value is the body, which the configuration prevents, unless
     *     the class calls this method from its own `decode()`, or code calls it directly.
     */
    #[RejectsBody]
    public static function decode(EncodedValue $value): self
    {
        if ($value->source === 'body') {
            throw new LogicException(static::class . " decodes a value, it cannot be bound with #[Body].");
        }

        return static::from($value->value);
    }

    /**
     * Makes an instance from a value.
     *
     * @param mixed $value
     *     The value, which the client provides: a string, or from the query string or the body, a
     *     number, a boolean, or an array too. See {@see EncodedValue::$value}.
     *
     * @throws NotDecodable if the value is not valid. `InvalidArgumentException` and `ValueError`
     *     are treated the same way.
     */
    abstract public static function from(mixed $value): self;
}
