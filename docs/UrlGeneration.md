# URL generation

Routes map URLs to actions, and back. [UrlGenerator][] builds a URL from a route identifier, an
action, or a predicate:

```php
<?php

use ICanBoogie\Routing\RouteProvider;
use ICanBoogie\Routing\UrlGenerator\UrlGeneratorWithRouteProvider;

/* @var RouteProvider $routes */

$url_generator = new UrlGeneratorWithRouteProvider($routes);

// By action (or identifier)
$url_generator->generate_url('articles:show', [ 'id' => 123 ]);
// "/articles/123"

// With query parameters
$url_generator->generate_url('articles:list', query_params: [ 'page' => 2 ]);
// "/articles?page=2"

// With a predicate
$url_generator->generate_url(fn($route) => $route->action === 'articles:edit', [ 'id' => 123 ]);
// "/articles/123/edit"
```

A string is resolved with [RouteProvider\ByIdOrAction][]: with `Memoize` and `Compiled`, a route `id`
wins over an `action`, whereas a plain provider returns the first route that matches either, so
keep identifiers unique and distinct from the actions. An
action can be shared by multiple routes, e.g. a method reached through two patterns, in which case the
first route found is used. Giving routes an explicit `id` lets you pick one.

## Stable references

> [!WARNING]
> An action that is not specified is [inferred](StatelessControllers.md#actions) from the names of the
> controller and the method. Renaming either one renames the action, and the references to the old one
> are only found to be broken when a URL is generated.

Give an explicit `id` to the routes that you generate URLs for: it doesn't change when the code is
renamed. A backed enum keeps the identifiers in one place, where a typo is an error that static
analysis reports, without making the rest of the application depend on controllers:

```php
<?php

use ICanBoogie\HTTP\Response;
use ICanBoogie\Routing\Attribute\Get;
use ICanBoogie\Routing\UrlGenerator;

enum RouteId: string
{
    case ARTICLE = 'article';
}

final class ArticlesController
{
    #[Get('/articles/<id:\d+>', id: RouteId::ARTICLE->value)]
    public function show(int $id): Response
    {
        // ...
    }
}

/* @var UrlGenerator $url_generator */

$url_generator->generate_url(RouteId::ARTICLE->value, [ 'id' => 123 ]); // "/articles/123"
```

Nothing checks that each case has a route, a test of your application can:

```php
<?php

use ICanBoogie\Routing\RouteProvider\ById;

/* @var \ICanBoogie\Routing\Config $config */

foreach (RouteId::cases() as $id) {
    $this->assertNotNull($config->routes->route_for_predicate(new ById($id->value)), $id->value);
}
```

An `id` only keeps URL generation stable. What depends on the action itself, such as the template that
a view resolves from it, still follows a rename, unless the route specifies its `action`.

## Path parameters

`path_params` is an array or an object whose keys/properties match the placeholders of the pattern.
Values are percent-encoded with `rawurlencode()`, and decoded again when the URL is matched. An object implementing [ToSlug][] is turned into its slug:

```php
<?php

use ICanBoogie\Routing\ToSlug;

final class Article implements ToSlug
{
    public function __construct(public int $id, private string $title)
    {
    }

    public function to_slug(): string
    {
        return strtolower(str_replace(' ', '-', $this->title));
    }
}

// pattern: /blog/<id:\d+>-:slug
$url_generator->generate_url('blog:show', [ 'id' => 12, 'slug' => $article ]);
```

Anonymous placeholders (`<\d+>`) are addressed by index (`[ 0 => 123 ]`).

## Errors

- `RouteNotFound` — no route matches. The message names the id or action, and the failing predicate is
  available as `$e->predicate`. It is a `LogicException`, not a "not found" response.
- `PatternRequiresValues` — the route has placeholders but no `path_params` were provided.
- `PatternValueMissing` — a `path_params` value is missing for one of the placeholders.
- `PatternValueNotValid` — a `path_params` value doesn't satisfy the constraint of its placeholder.

They all implement `ICanBoogie\Routing\Exception`, see [Exceptions](Exceptions.md).



[UrlGenerator]: ../lib/UrlGenerator.php
[ToSlug]: ../lib/ToSlug.php
[RouteProvider\ByIdOrAction]: ../lib/RouteProvider/ByIdOrAction.php
