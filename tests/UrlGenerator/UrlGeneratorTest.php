<?php

namespace Test\ICanBoogie\Routing\UrlGenerator;

use ICanBoogie\Routing\Exception\RouteNotFound;
use ICanBoogie\Routing\Route;
use ICanBoogie\Routing\RouteProvider\ByIdOrAction;
use ICanBoogie\Routing\RouteProvider\Immutable;
use ICanBoogie\Routing\UrlGenerator\UrlGeneratorWithRouteProvider;
use LogicException;
use PHPUnit\Framework\TestCase;

final class UrlGeneratorTest extends TestCase
{
    public function test_generate_url(): void
    {
        $routes = new Immutable([
            new Route('/articles', 'articles:list'),
            new Route('/articles/:id', 'articles:show'),
        ]);

        $generator = new UrlGeneratorWithRouteProvider($routes);

        $url = $generator->generate_url('articles:show', [ 'id' => 123, 'title' => 'madonna' ]);
        $this->assertEquals("/articles/123", $url);

        $url = $generator->generate_url('articles:list', query_params: [ 'page' => 1, 'order' => '-date' ]);
        $this->assertEquals("/articles?page=1&order=-date", $url);
    }

    public function test_unknown_id_or_action_is_named_in_the_error(): void
    {
        $generator = new UrlGeneratorWithRouteProvider(new Immutable([]));

        try {
            $generator->generate_url('articles:show');
        } catch (RouteNotFound $e) {
            $this->assertSame("Unable to find route with the id or action `articles:show`.", $e->getMessage());
            $this->assertEquals(new ByIdOrAction('articles:show'), $e->predicate);

            return;
        }

        $this->fail("Expected RouteNotFound");
    }

    public function test_unmatched_predicate_is_a_logic_exception(): void
    {
        $generator = new UrlGeneratorWithRouteProvider(new Immutable([]));
        $predicate = fn(Route $route): bool => true;

        try {
            $generator->generate_url($predicate);
        } catch (RouteNotFound $e) {
            $this->assertInstanceOf(LogicException::class, $e);
            $this->assertSame(RouteNotFound::DEFAULT_MESSAGE, $e->getMessage());
            $this->assertSame($predicate, $e->predicate);

            return;
        }

        $this->fail("Expected RouteNotFound");
    }
}
