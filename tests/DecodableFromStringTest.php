<?php

namespace Test\ICanBoogie\Routing;

use ICanBoogie\Routing\DecodableFromString;
use ICanBoogie\Routing\EncodedValue;
use ICanBoogie\Routing\Exception\NotDecodable;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use SplFileObject;
use Test\ICanBoogie\Routing\Decoder\Anything;
use Test\ICanBoogie\Routing\Decoder\Code;

#[CoversTrait(DecodableFromString::class)]
#[UsesClass(EncodedValue::class)]
#[UsesClass(NotDecodable::class)]
final class DecodableFromStringTest extends TestCase
{
    /**
     * @param 'path'|'query'|'part' $source
     */
    #[DataProvider('provide_source')]
    public function test_makes_an_instance_from_a_string(string $source): void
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

    /**
     * `Anything::from()` accepts any value, so only the trait can reject these.
     */
    #[DataProvider('provide_not_a_string')]
    public function test_a_value_that_is_not_a_string_is_not_decodable(mixed $value): void
    {
        $this->expectException(NotDecodable::class);
        $this->expectExceptionMessage("Expected a string.");

        Anything::decode(new EncodedValue($value, 'query', Anything::class, 'anything'));
    }

    /**
     * @return array<string, array{ mixed }>
     */
    public static function provide_not_a_string(): array
    {
        return [
            'array' => [ [ 'ABC' ] ],
            'integer' => [ 42 ],
            'float' => [ 4.2 ],
            'boolean' => [ true ],
        ];
    }

    public function test_the_string_can_be_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Not a code");

        Code::decode(new EncodedValue('abc', 'query', Code::class, 'code'));
    }

    public function test_binding_to_the_body_is_a_wiring_mistake(): void
    {
        $value = new EncodedValue(new SplFileObject('php://temp', 'w+'), 'body', Code::class);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(Code::class . " decodes a string, it cannot be bound with #[Body].");

        Code::decode($value);
    }
}
