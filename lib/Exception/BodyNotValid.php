<?php

namespace ICanBoogie\Routing\Exception;

use ICanBoogie\HTTP\ClientError;
use ICanBoogie\HTTP\Status;
use ICanBoogie\Routing\Exception;
use Throwable;

/**
 * Thrown when the body of the request cannot be decoded, e.g. malformed JSON. The request is not
 * valid.
 */
class BodyNotValid extends ClientError implements Exception
{
    public function __construct(string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, Status::BAD_REQUEST, $previous);
    }
}
