<?php

namespace Test\ICanBoogie\Routing\Attribute;

use Attribute;
use ICanBoogie\Routing\Attribute\Extensions;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Test\ICanBoogie\Routing\ConfigBuilder\Access;

#[CoversClass(Extensions::class)]
final class ExtensionsTest extends TestCase
{
    public function test_keeps_the_extensions_in_order(): void
    {
        $extensions = new Extensions(Access::MEMBERS, Access::EVERYONE);

        $this->assertSame([ Access::MEMBERS, Access::EVERYONE ], $extensions->extensions);
    }

    public function test_at_least_one_is_required(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("At least one extension is required.");

        new Extensions();
    }

    public function test_is_an_attribute_of_classes_and_methods(): void
    {
        $attribute = new ReflectionClass(Extensions::class)->getAttributes(Attribute::class)[0]->newInstance();

        $this->assertSame(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD, $attribute->flags);
    }

    public function test_read_from_a_class_and_a_method(): void
    {
        $controller = new #[Extensions(Access::MEMBERS)] class {
            #[Extensions(Access::EVERYONE)]
            public function show(): void
            {
            }
        };

        $class = new ReflectionClass($controller);
        $of_class = $class->getAttributes(Extensions::class);
        $of_method = $class->getMethod('show')->getAttributes(Extensions::class);

        $this->assertSame([ Access::MEMBERS ], $of_class[0]->newInstance()->extensions);
        $this->assertSame([ Access::EVERYONE ], $of_method[0]->newInstance()->extensions);
    }
}
