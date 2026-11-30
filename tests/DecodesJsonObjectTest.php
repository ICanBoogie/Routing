<?php

namespace Test\ICanBoogie\Routing;

use ICanBoogie\Routing\DecodableFromJsonObject;
use ICanBoogie\Routing\DecodesJsonObject;
use ICanBoogie\Routing\EncodedValue;
use ICanBoogie\Routing\Exception\NotDecodable;
use ICanBoogie\Routing\JsonObject;
use JsonException;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use SplFileObject;
use Test\ICanBoogie\Routing\Decoder\JsonBody;
use Test\ICanBoogie\Routing\Decoder\Payload;
use Test\ICanBoogie\Routing\Decoder\Rename;

use function str_repeat;

#[CoversTrait(DecodesJsonObject::class)]
#[CoversTrait(DecodableFromJsonObject::class)]
#[CoversClass(JsonObject::class)]
#[UsesClass(EncodedValue::class)]
#[UsesClass(NotDecodable::class)]
final class DecodesJsonObjectTest extends TestCase
{
    public function test_makes_the_class_to_produce_from_the_object(): void
    {
        $actual = JsonBody::decode($this->body('{"title":"Door","tags":["a"],"meta":{"n":1}}'));

        $this->assertEquals(
            new Payload([ 'title' => 'Door', 'tags' => [ 'a' ], 'meta' => [ 'n' => 1 ] ]),
            $actual
        );
    }

    public function test_a_readonly_class_can_decode_itself(): void
    {
        $actual = Rename::decode($this->body('{"title":"Door"}', Rename::class));

        $this->assertEquals(new Rename('Door'), $actual);
    }

    #[DataProvider('provide_empty_object')]
    public function test_empty_object(string $json): void
    {
        $actual = JsonBody::decode($this->body($json));

        $this->assertEquals(new Payload([]), $actual);
    }

    /**
     * @return array<string, array{ string }>
     */
    public static function provide_empty_object(): array
    {
        return [ 'compact' => [ '{}' ], 'surrounded by whitespace' => [ " \t\r\n{ } \n" ] ];
    }

    public function test_reads_a_body_larger_than_a_chunk(): void
    {
        $title = str_repeat('a', 20000);

        $actual = Rename::decode($this->body('{"title":"' . $title . '"}', Rename::class));

        $this->assertEquals(new Rename($title), $actual);
    }

    public function test_reads_a_body_that_was_read_already(): void
    {
        $value = $this->body('{"title":"Door"}', Rename::class);
        Rename::decode($value);

        $actual = Rename::decode($value);

        $this->assertEquals(new Rename('Door'), $actual);
    }

    #[DataProvider('provide_invalid_json')]
    public function test_invalid_json_is_not_decodable(string $json): void
    {
        try {
            JsonBody::decode($this->body($json));
            $this->fail("Expected exception");
        } catch (NotDecodable $e) {
            $this->assertStringStartsWith("The body is not valid JSON: ", $e->getMessage());
            $this->assertInstanceOf(JsonException::class, $e->getPrevious());
        }
    }

    /**
     * @return array<string, array{ string }>
     */
    public static function provide_invalid_json(): array
    {
        return [ 'empty body' => [ '' ], 'truncated' => [ '{"title":' ], 'form' => [ 'title=Door' ] ];
    }

    #[DataProvider('provide_not_an_object')]
    public function test_other_json_values_are_not_decodable(string $json): void
    {
        $this->expectException(NotDecodable::class);
        $this->expectExceptionMessage("Expected a JSON object.");

        JsonBody::decode($this->body($json));
    }

    /**
     * @return array<string, array{ string }>
     */
    public static function provide_not_an_object(): array
    {
        return [
            'empty array' => [ '[]' ],
            'list' => [ '[1,2]' ],
            'list of objects' => [ '[{"title":"Door"}]' ],
            'string' => [ '"{}"' ],
            'number' => [ '42' ],
            'null' => [ 'null' ],
        ];
    }

    public function test_the_object_can_be_rejected(): void
    {
        $this->expectException(NotDecodable::class);
        $this->expectExceptionMessage("`title` must be a string");

        Rename::decode($this->body('{"title":1}', Rename::class));
    }

    public function test_a_value_that_is_not_the_body_is_a_wiring_mistake(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(JsonBody::class . " decodes the body, bind it with #[Body].");

        JsonBody::decode(new EncodedValue('{}', 'part', Payload::class, 'payload'));
    }

    public function test_a_class_decoding_itself_is_named_when_not_bound_to_the_body(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(Rename::class . " decodes the body, bind it with #[Body].");

        Rename::decode(new EncodedValue('{}', 'query', Rename::class, 'rename'));
    }

    private function body(string $contents, string $into_class = Payload::class): EncodedValue
    {
        $body = new SplFileObject('php://temp', 'w+');
        $body->fwrite($contents);

        return new EncodedValue($body, 'body', $into_class);
    }
}
