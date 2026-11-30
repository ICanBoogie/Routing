<?php

namespace ICanBoogie\Routing\Exception;

use ICanBoogie\Routing\Exception;
use LogicException;
use Throwable;

/**
 * Thrown when a URL can't be generated because no route matches the predicate.
 *
 * This is a mistake of the application, not of the client, hence a {@see LogicException} and not a
 * "not found" response.
 */
class RouteNotFound extends LogicException implements Exception
{
    public const string DEFAULT_MESSAGE = "Unable to find route with the specified predicate";

    public function __construct(
        string $message = self::DEFAULT_MESSAGE,
        public readonly mixed $predicate = null,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, previous: $previous);
    }
}
