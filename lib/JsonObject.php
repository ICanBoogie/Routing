<?php

namespace ICanBoogie\Routing;

use ICanBoogie\Routing\Exception\NotDecodable;
use JsonException;
use LogicException;
use RuntimeException;
use SplFileObject;

use function is_array;
use function json_decode;
use function ltrim;
use function str_starts_with;

use const JSON_THROW_ON_ERROR;

/**
 * Reads the JSON object found in the body of the request, for {@see DecodesJsonObject} and
 * {@see DecodableFromJsonObject}. {@see Middleware\DecodeJsonBody} reads the body with it too.
 *
 * @internal
 */
final class JsonObject
{
    /**
     * @param class-string $decoder
     *     The decoder, to name it when it is not bound to the body.
     *
     * @return mixed[]
     *     The properties of the JSON object, nested objects are arrays too.
     *
     * @throws NotDecodable if the body is not a JSON object.
     * @throws LogicException if the value is not the body, see {@see DecodesJsonObject::decode()}.
     */
    public static function from_body(EncodedValue $value, string $decoder): array
    {
        $body = $value->value;

        if (!$body instanceof SplFileObject) {
            throw new LogicException("$decoder decodes the body, bind it with #[Body].");
        }

        $json = self::read($body);

        try {
            $data = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new NotDecodable("The body is not valid JSON: {$e->getMessage()}.", previous: $e);
        }

        // Once decoded, `{}` and `[]` are the same empty array, only the JSON tells them apart.
        if (!is_array($data) || !str_starts_with(ltrim($json), '{')) {
            throw new NotDecodable("Expected a JSON object.");
        }

        return $data;
    }

    /**
     * Returns the whole body, even if it has been read already.
     *
     * @throws RuntimeException if the body cannot be read.
     */
    public static function read(SplFileObject $body): string
    {
        // The body may have been read already, e.g. by a middleware.
        $body->rewind();

        $contents = '';

        // `php://input` has no size, we read until the end.
        while (!$body->eof()) {
            $chunk = $body->fread(8192);

            if ($chunk === false) {
                throw new RuntimeException("Unable to read the body of the request.");
            }

            $contents .= $chunk;
        }

        return $contents;
    }
}
