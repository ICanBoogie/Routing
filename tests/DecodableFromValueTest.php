<?php

namespace Test\ICanBoogie\Routing;

use ICanBoogie\Routing\DecodableFromValue;
use ICanBoogie\Routing\EncodedValue;
use LogicException;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use SplFileObject;
use Test\ICanBoogie\Routing\Decoder\Anything;
use Test\ICanBoogie\Routing\Decoder\Code;
use Test\ICanBoogie\Routing\Decoder\InvalidCode;

#[CoversTrait(DecodableFromValue::class)]
#[UsesClass(EncodedValue::class)]
final class DecodableFromValueTest extends TestCase
{
    /**
     * @param 'path'|'query'|'part' $source
     */
    #[DataProvider('provide_source')]
    public function test_makes_an_instance_from_a_value(string $source): void
    {
        $actual = Code::decode(new EncodedValue('ABC', $source, Code::class, 'code'));

        $this->assertSame('ABC', $actual->value);
    }

    /**
     * @return array<string, array{ 'path'|'query'|'part' }>
     */
    public static function provide_source(): array
    {
        return [ 'path' => [ 'path' ], 'query' => [ 'query' ], 'part' => [ 'part' ] ];
    }

    #[DataProvider('provide_value')]
    public function test_the_value_is_provided_as_is(mixed $value): void
    {
        $actual = Anything::decode(new EncodedValue($value, 'query', Anything::class, 'anything'));

        $this->assertInstanceOf(Anything::class, $actual);
        $this->assertSame($value, $actual->value);
    }

    /**
     * @return array<string, array{ mixed }>
     */
    public static function provide_value(): array
    {
        return [
            'string' => [ 'ABC' ],
            'array' => [ [ 'ABC' ] ],
            'integer' => [ 42 ],
            'float' => [ 4.2 ],
            'boolean' => [ true ],
        ];
    }

    #[DataProvider('provide_invalid_code')]
    public function test_the_class_rejects_the_value_with_its_own_exception(mixed $value): void
    {
        $this->expectException(InvalidCode::class);
        $this->expectExceptionMessage("Not a code");

        Code::decode(new EncodedValue($value, 'query', Code::class, 'code'));
    }

    /**
     * @return array<string, array{ mixed }>
     */
    public static function provide_invalid_code(): array
    {
        return [ 'malformed' => [ 'abc' ], 'array' => [ [ 'ABC' ] ], 'integer' => [ 42 ] ];
    }

    public function test_binding_to_the_body_is_a_wiring_mistake(): void
    {
        $value = new EncodedValue(new SplFileObject('php://temp', 'w+'), 'body', Code::class);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(Code::class . " decodes a value, it cannot be bound with #[Body].");

        Code::decode($value);
    }
}
