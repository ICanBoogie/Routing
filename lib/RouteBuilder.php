<?php

namespace ICanBoogie\Routing;

use ICanBoogie\HTTP\RequestMethod;
use ICanBoogie\Routing\Attribute\Extensions;
use ICanBoogie\Routing\Attribute\Prefix;
use ICanBoogie\Routing\Config\TransientRoute;
use ICanBoogie\Routing\Exception\ConfigNotValid;

/**
 * Defines the routes of a controller, and their prefixes and extensions, for people who don't use
 * attributes.
 *
 * ```php
 * $builder->add_controller(
 *     PhotosController::class,
 *     route_builder: fn(RouteBuilder $r) => $r
 *         ->prefix(pattern: '/cart', action: 'cart')
 *         ->get('/photos/:id', 'show'),
 * );
 * ```
 *
 * It is the counterpart of the attributes {@see Attribute\Route}, {@see Attribute\Prefix} and
 * {@see Attribute\Extensions}.
 */
final class RouteBuilder
{
    /**
     * The prefix defined with {@see prefix()}.
     */
    public private(set) ?Prefix $prefix = null;

    /**
     * The extensions defined with {@see extensions()}.
     */
    public private(set) ?Extensions $extensions = null;

    /**
     * The extensions defined with {@see method_extensions()}, by method name.
     *
     * @var array<non-empty-string, Extensions>
     */
    public private(set) array $method_extensions = [];

    /**
     * @var list<TransientRoute>
     */
    public private(set) array $routes = [];

    /**
     * Defines the prefixes of the routes of the controller, it applies to all of them wherever the
     * call sits. See {@see Prefix}.
     *
     * @param non-empty-string|null $pattern
     * @param non-empty-string|null $action
     *
     * @return $this
     *
     * @throws ConfigNotValid if the prefix is already defined.
     */
    public function prefix(?string $pattern = null, ?string $action = null): self
    {
        if ($this->prefix) {
            throw new ConfigNotValid("The prefix is already defined.");
        }

        $this->prefix = new Prefix($pattern, $action);

        return $this;
    }

    /**
     * Defines the extensions of all the routes of the controller, wherever the call sits. They come
     * before the extensions of a method. See {@see Extensions}.
     *
     * @return $this
     *
     * @throws ConfigNotValid if the extensions are already defined.
     */
    public function extensions(object ...$extensions): self
    {
        if ($this->extensions) {
            throw new ConfigNotValid("The extensions are already defined.");
        }

        $this->extensions = new Extensions(...$extensions);

        return $this;
    }

    /**
     * Defines the extensions of the routes of a method of the controller. See {@see Extensions}.
     *
     * @param non-empty-string $method
     *     Name of the method of the controller.
     *
     * @return $this
     *
     * @throws ConfigNotValid if the extensions of the method are already defined.
     */
    public function method_extensions(string $method, object ...$extensions): self
    {
        if (isset($this->method_extensions[$method])) {
            throw new ConfigNotValid("The extensions of `$method()` are already defined.");
        }

        $this->method_extensions[$method] = new Extensions(...$extensions);

        return $this;
    }

    /**
     * Defines a route to a method of the controller.
     *
     * @param string $pattern
     *     Pattern of the route. It's alright to have an _empty_ pattern as long as a prefix defines
     *     the base pattern.
     * @param non-empty-string $method
     *     Name of the method of the controller.
     * @param RequestMethod|RequestMethod[] $methods
     *     Request method(s) accepted by the route.
     * @param non-empty-string|null $action
     *     Identifier of a qualified action. e.g. 'articles:show'.
     *     If it is not defined, the action is inferred from the controller and the method.
     * @param non-empty-string|null $id
     *     Identifier of the route.
     *
     * @return $this
     */
    public function route(
        string $pattern,
        string $method,
        RequestMethod|array $methods = RequestMethod::METHOD_ANY,
        ?string $action = null,
        ?string $id = null,
    ): self {
        $this->routes[] = new TransientRoute($pattern, $method, $methods, $action, $id);

        return $this;
    }

    /**
     * Defines a route to a method of the controller, for the request method ANY.
     *
     * @param string $pattern
     * @param non-empty-string $method
     * @param non-empty-string|null $action
     * @param non-empty-string|null $id
     *
     * @return $this
     *
     * @see route()
     */
    public function any(string $pattern, string $method, ?string $action = null, ?string $id = null): self
    {
        return $this->route($pattern, $method, RequestMethod::METHOD_ANY, $action, $id);
    }

    /**
     * Defines a route to a method of the controller, for the request method GET.
     *
     * @param string $pattern
     * @param non-empty-string $method
     * @param non-empty-string|null $action
     * @param non-empty-string|null $id
     *
     * @return $this
     *
     * @see route()
     */
    public function get(string $pattern, string $method, ?string $action = null, ?string $id = null): self
    {
        return $this->route($pattern, $method, RequestMethod::METHOD_GET, $action, $id);
    }

    /**
     * Defines a route to a method of the controller, for the request method POST.
     *
     * @param string $pattern
     * @param non-empty-string $method
     * @param non-empty-string|null $action
     * @param non-empty-string|null $id
     *
     * @return $this
     *
     * @see route()
     */
    public function post(string $pattern, string $method, ?string $action = null, ?string $id = null): self
    {
        return $this->route($pattern, $method, RequestMethod::METHOD_POST, $action, $id);
    }

    /**
     * Defines a route to a method of the controller, for the request method PUT.
     *
     * @param string $pattern
     * @param non-empty-string $method
     * @param non-empty-string|null $action
     * @param non-empty-string|null $id
     *
     * @return $this
     *
     * @see route()
     */
    public function put(string $pattern, string $method, ?string $action = null, ?string $id = null): self
    {
        return $this->route($pattern, $method, RequestMethod::METHOD_PUT, $action, $id);
    }

    /**
     * Defines a route to a method of the controller, for the request method PATCH.
     *
     * @param string $pattern
     * @param non-empty-string $method
     * @param non-empty-string|null $action
     * @param non-empty-string|null $id
     *
     * @return $this
     *
     * @see route()
     */
    public function patch(string $pattern, string $method, ?string $action = null, ?string $id = null): self
    {
        return $this->route($pattern, $method, RequestMethod::METHOD_PATCH, $action, $id);
    }

    /**
     * Defines a route to a method of the controller, for the request method DELETE.
     *
     * @param string $pattern
     * @param non-empty-string $method
     * @param non-empty-string|null $action
     * @param non-empty-string|null $id
     *
     * @return $this
     *
     * @see route()
     */
    public function delete(string $pattern, string $method, ?string $action = null, ?string $id = null): self
    {
        return $this->route($pattern, $method, RequestMethod::METHOD_DELETE, $action, $id);
    }

    /**
     * Defines a route to a method of the controller, for the request method HEAD.
     *
     * @param string $pattern
     * @param non-empty-string $method
     * @param non-empty-string|null $action
     * @param non-empty-string|null $id
     *
     * @return $this
     *
     * @see route()
     */
    public function head(string $pattern, string $method, ?string $action = null, ?string $id = null): self
    {
        return $this->route($pattern, $method, RequestMethod::METHOD_HEAD, $action, $id);
    }

    /**
     * Defines a route to a method of the controller, for the request method OPTIONS.
     *
     * @param string $pattern
     * @param non-empty-string $method
     * @param non-empty-string|null $action
     * @param non-empty-string|null $id
     *
     * @return $this
     *
     * @see route()
     */
    public function options(string $pattern, string $method, ?string $action = null, ?string $id = null): self
    {
        return $this->route($pattern, $method, RequestMethod::METHOD_OPTIONS, $action, $id);
    }

    /**
     * Defines a route to a method of the controller, for the request method CONNECT.
     *
     * @param string $pattern
     * @param non-empty-string $method
     * @param non-empty-string|null $action
     * @param non-empty-string|null $id
     *
     * @return $this
     *
     * @see route()
     */
    public function connect(string $pattern, string $method, ?string $action = null, ?string $id = null): self
    {
        return $this->route($pattern, $method, RequestMethod::METHOD_CONNECT, $action, $id);
    }

    /**
     * Defines a route to a method of the controller, for the request method TRACE.
     *
     * @param string $pattern
     * @param non-empty-string $method
     * @param non-empty-string|null $action
     * @param non-empty-string|null $id
     *
     * @return $this
     *
     * @see route()
     */
    public function trace(string $pattern, string $method, ?string $action = null, ?string $id = null): self
    {
        return $this->route($pattern, $method, RequestMethod::METHOD_TRACE, $action, $id);
    }
}
