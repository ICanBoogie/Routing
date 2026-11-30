<?php

namespace ICanBoogie\Routing\UrlGenerator;

use ICanBoogie\Routing\Exception\RouteNotFound;
use ICanBoogie\Routing\RouteProvider;
use ICanBoogie\Routing\RouteProvider\ByIdOrAction;
use ICanBoogie\Routing\UrlGenerator;

use function http_build_query;
use function is_string;

final readonly class UrlGeneratorWithRouteProvider implements UrlGenerator
{
    public function __construct(
        private RouteProvider $routes
    ) {
    }

    public function generate_url(
        string|callable $predicate_or_id_or_action,
        array|object|null $path_params = null,
        array|object|null $query_params = null,
    ): string {
        $predicate = is_string($predicate_or_id_or_action)
            ? new ByIdOrAction($predicate_or_id_or_action)
            : $predicate_or_id_or_action;

        $route = $this->routes->route_for_predicate($predicate)
            ?? throw new RouteNotFound(
                is_string($predicate_or_id_or_action)
                    ? "Unable to find route with the id or action `$predicate_or_id_or_action`."
                    : RouteNotFound::DEFAULT_MESSAGE,
                $predicate,
            );

        $url = $route->pattern->format($path_params);

        if ($query_params) {
            $url .= '?' . http_build_query($query_params);
        }

        return $url;
    }
}
