<?php

namespace ICanBoogie\Routing\Attribute;

use Attribute;
use InvalidArgumentException;

use function array_values;

/**
 * Defines the extensions of the routes of a controller, or of a method.
 *
 * Extensions are objects attached to a route, e.g. to tell a middleware how to treat it, see
 * {@see \ICanBoogie\Routing\Route::$extensions}. They belong to an action, not to one of its routes,
 * so the routes of a method share them. On a class, they apply to all the routes of the controller,
 * and come before those of the methods.
 *
 * Attribute arguments are constant expressions: enum cases and `new Foo(…)` with constant arguments
 * qualify. For anything else, use {@see \ICanBoogie\Routing\RouteBuilder::extensions()}.
 *
 * The usual use is securing routes, e.g. `#[Extensions(Access::MEMBERS)]`. An extension does nothing on
 * its own, a middleware has to read it, see docs/SecuringRoutes.md.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class Extensions
{
    /**
     * @var non-empty-list<object>
     */
    public array $extensions;

    public function __construct(object ...$extensions)
    {
        if (!$extensions) {
            throw new InvalidArgumentException("At least one extension is required.");
        }

        $this->extensions = array_values($extensions);
    }
}
