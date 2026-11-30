<?php

namespace ICanBoogie\Routing\Attribute;

use Attribute;
use ICanBoogie\Routing\Decoder;

/**
 * Marks the `decode()` method of a {@see Decoder} that doesn't decode the body of the request.
 * Binding such a decoder with `#[Body]` is a mistake, found when the configuration is built.
 *
 * It is on the method, so that a trait implementing `decode()` brings it along. A class that
 * overrides the method replaces it, and its attributes.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class RejectsBody
{
}
