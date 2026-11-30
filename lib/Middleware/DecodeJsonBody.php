<?php

namespace ICanBoogie\Routing\Middleware;

use ICanBoogie\HTTP\Request;
use ICanBoogie\HTTP\Responder;
use ICanBoogie\HTTP\Response;
use ICanBoogie\Routing\Exception\BodyNotValid;
use ICanBoogie\Routing\JsonObject;
use ICanBoogie\Routing\Middleware;
use JsonException;

use function is_array;
use function json_decode;
use function ltrim;
use function str_starts_with;
use function strcasecmp;
use function trim;

use const JSON_THROW_ON_ERROR;

/**
 * Decodes a JSON object found in the body of an `application/json` request into
 * {@see Request::$request_params}, so that `#[Part]` reads it like the fields of a form.
 *
 * The middleware wraps every action, so it leaves alone what it can't put in `request_params`: an
 * empty body, or a list or a scalar, which an action may read with `#[Body]`.
 *
 * A `_method` property is discarded: {@see Request::$method} reads it from `request_params`, and the
 * method must not change once the request has been routed.
 */
final class DecodeJsonBody implements Middleware
{
    public function responder(Responder $next): Responder
    {
        return new readonly class ($next) implements Responder {
            public function __construct(
                private Responder $next
            ) {
            }

            /**
             * @throws BodyNotValid if the body is not valid JSON.
             */
            public function respond(Request $request): Response
            {
                $this->decode($request);

                return $this->next->respond($request);
            }

            private function decode(Request $request): void
            {
                // Media types are case-insensitive, and `type` keeps the space that may precede `;`.
                $type = trim((string) $request->headers->content_type->type);

                if (strcasecmp($type, 'application/json') !== 0 || !$request->body_stream) {
                    return;
                }

                $json = JsonObject::read($request->body_stream);

                if ($json === '') {
                    return;
                }

                try {
                    $data = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
                } catch (JsonException $e) {
                    throw new BodyNotValid("The body is not valid JSON: {$e->getMessage()}.", previous: $e);
                }

                // Once decoded, `{}` and `[]` are the same empty array, only the JSON tells them apart.
                if (!is_array($data) || !str_starts_with(ltrim($json), '{')) {
                    return;
                }

                unset($data['_method']);

                /** @var array<string, mixed> $data */
                $request->request_params = $data;
            }
        };
    }
}
