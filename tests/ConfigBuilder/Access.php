<?php

namespace Test\ICanBoogie\Routing\ConfigBuilder;

/**
 * An enum is the natural extension: a route holds one value, and `var_export()` exports it without
 * `__set_state()`.
 */
enum Access
{
    case EVERYONE;
    case MEMBERS;
}
