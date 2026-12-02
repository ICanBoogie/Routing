# Securing routes

The package doesn't decide who may reach a route, your application does. It gives you two pieces: route
_extensions_, objects attached to a route to say how it must be treated, and [middleware](Middleware.md),
which reads them when the route is matched.

> [!WARNING]
> An extension is only data. A route marked `Access::MEMBERS` is served to everyone until a middleware that
> reads the mark is registered. Test that an anonymous request to a protected route is rejected.

## Marking routes

Define the extensions that mean something to your application. An enum is the natural choice: a route holds
one value, and `var_export()` exports it, so it survives [`RouteProvider\Compiled`](RouteProviders.md)
without further work. The cases below are an example, name them after your own rules.

```php
<?php

namespace App;

enum Access
{
    case EVERYONE;
    case MEMBERS;
}
```

Attach them to a controller with `#[Extensions]`. On the class, they apply to all its routes. On a method, they
apply to the routes that lead to it.

```php
<?php

namespace App;

use ICanBoogie\HTTP\Response;
use ICanBoogie\Routing\Attribute\Extensions;
use ICanBoogie\Routing\Attribute\Get;
use ICanBoogie\Routing\Attribute\Post;

#[Extensions(Access::MEMBERS)]
final class AccountController
{
    #[Get('/account')]
    public function show(): Response
    {
        // …
    }

    #[Post('/account/avatar')]
    #[Extensions(Access::EVERYONE)]
    public function avatar(): Response
    {
        // …
    }
}
```

The route builder does the same in code, with `$r->extensions(…)` for the class and
`$r->method_extensions('avatar', …)` for a method. It is the way to go when an extension can't be a constant
expression: attribute arguments accept enum cases and `new Foo(…)` with constant arguments, nothing else.
Defining the extensions of a class or a method with both the attribute and the route builder is an error.
`Router` methods take them as a last argument, see [Using the Router](Router.md).

### Class and method extensions

Extensions belong to an action, not to one of its routes: all the routes of a method share them. The extensions
of the class come first, those of the method follow. In the example, `show` has `[ Access::MEMBERS ]` and
`avatar` has `[ Access::MEMBERS, Access::EVERYONE ]`.

Nothing is overridden, the lists are concatenated. Decide how your middleware reads them. For a rule like
`Access`, let the last case win, so that a method can relax what its class requires.

## Enforcing the rules

Write a middleware that finds the matched route in `$request->context`, reads its extensions, and throws
`ICanBoogie\HTTP\AuthenticationRequired` (a `ClientError`, 401) when the request doesn't qualify. As with any
exception raised while responding, it is up to the HTTP layer to turn it into a response, e.g. a login form or
a redirection.

```php
<?php

namespace App;

use ICanBoogie\HTTP\AuthenticationRequired;
use ICanBoogie\HTTP\Request;
use ICanBoogie\HTTP\Responder;
use ICanBoogie\HTTP\Response;
use ICanBoogie\Routing\Middleware;
use ICanBoogie\Routing\Route;

final class RequireAccess implements Middleware
{
    public function responder(Responder $next): Responder
    {
        return new readonly class ($next) implements Responder {
            public function __construct(private Responder $next)
            {
            }

            public function respond(Request $request): Response
            {
                $route = $request->context->get(Route::class);

                if ($this->access_of($route) === Access::MEMBERS && !$this->is_authenticated($request)) {
                    throw new AuthenticationRequired();
                }

                return $this->next->respond($request);
            }

            private function access_of(Route $route): Access
            {
                $access = Access::EVERYONE;

                foreach ($route->extensions as $extension) {
                    if ($extension instanceof Access) {
                        $access = $extension; // the last one wins
                    }
                }

                return $access;
            }

            private function is_authenticated(Request $request): bool
            {
                // `$request->cookie` is the `$_COOKIE` super global, it is not validated.
                // Verify the token with your own session or token service.
                return isset($request->cookie['auth']);
            }
        };
    }
}
```

Add it to the collection. The first middleware added is the closest to the endpoint, so add `RequireAccess`
before `Alter` to have `BeforeRespondEvent` listeners run first, or after it to have the check run first.

```php
<?php

use ICanBoogie\Routing\Middleware\Alter;
use ICanBoogie\Routing\MiddlewareCollection;

new MiddlewareCollection([ new Alter(), new RequireAccess() ]);
```

The middleware runs after the route was matched, which is why the route is in the context, see
[Middleware](Middleware.md#the-request-context).

> [!TIP]
> If the protected routes share an action prefix, such as `admin:users:index`, you can skip the
> extension and test `$route->action` instead, e.g. `str_starts_with($route->action, 'admin:')`.
> Nothing to mark on each route, but the convention then carries the security rule.

## Extensions that are not enum cases

Any object can be an extension, e.g. one that carries a role. It must implement `__set_state()` to survive
`RouteProvider\Compiled`, which copies routes into plain arrays and rebuilds them.

```php
<?php

namespace App;

final readonly class RequiresRole
{
    public function __construct(public string $role)
    {
    }

    public static function __set_state(array $properties): self
    {
        return new self($properties['role']);
    }
}
```

```php
<?php

use App\RequiresRole;
use ICanBoogie\Routing\Attribute\Extensions;

#[Extensions(new RequiresRole('admin'))]
final class AdminController
{
    // …
}
```
