<?php

namespace Test\ICanBoogie\Routing\Middleware;

use ICanBoogie\HTTP\Request;
use ICanBoogie\HTTP\RequestMethod;
use ICanBoogie\HTTP\Responder;
use ICanBoogie\HTTP\Response;
use ICanBoogie\HTTP\Status;
use ICanBoogie\Routing\ActionResponderProvider\FromConfig;
use ICanBoogie\Routing\ConfigBuilder;
use ICanBoogie\Routing\Exception\BodyNotValid;
use ICanBoogie\Routing\Exception\ParameterNotValid;
use ICanBoogie\Routing\Middleware\DecodeJsonBody;
use ICanBoogie\Routing\MiddlewareCollection;
use ICanBoogie\Routing\RequestResponderProvider;
use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SplFileObject;
use Test\ICanBoogie\Routing\ConfigBuilder\SearchController;

use function str_repeat;

final class DecodeJsonBodyTest extends TestCase
{
    private RequestResponderProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $config = new ConfigBuilder()->add_controller(SearchController::class)->build();
        $this->provider = new RequestResponderProvider(
            $config->routes,
            new FromConfig($config, fn(string $class): object => new $class())
        );
    }

    public function test_part_finds_nothing_in_a_json_body_that_is_not_decoded(): void
    {
        $request = $this->json_request('{"title":"Fav","public":true}');

        try {
            $this->responder($request)->respond($request);
            $this->fail("Expected exception");
        } catch (ParameterNotValid $e) {
            $this->assertTrue($e->missing);
        }
    }

    public function test_part_reads_a_decoded_json_body(): void
    {
        $actual = $this->respond('{"title":"Fav","public":true}');

        $this->assertSame('books:Fav:true', $actual);
    }

    #[DataProvider('provide_json_content_type')]
    public function test_json_content_type(string $content_type): void
    {
        $actual = $this->respond('{"title":"Fav","public":true}', $content_type);

        $this->assertSame('books:Fav:true', $actual);
    }

    /**
     * @return array<string, array{ string }>
     */
    public static function provide_json_content_type(): array
    {
        return [
            'with a charset' => [ 'application/json; charset=utf-8' ],
            'upper case' => [ 'Application/JSON' ],
            'space before the parameters' => [ 'application/json ; charset=utf-8' ],
        ];
    }

    #[DataProvider('provide_other_content_type')]
    public function test_other_content_types_are_left_alone(string $content_type): void
    {
        $request = $this->json_request('{"title":"Fav"}', $content_type);
        $request->request_params = [ 'title' => 'Form' ];

        $actual = $this->chain($request);

        $this->assertSame('books:Form:NULL', $actual);
    }

    /**
     * @return array<string, array{ string }>
     */
    public static function provide_other_content_type(): array
    {
        return [
            'text' => [ 'text/plain' ],
            'suffix' => [ 'application/merge-patch+json' ],
            'none' => [ '' ],
        ];
    }

    public function test_a_request_without_a_body_stream_is_left_alone(): void
    {
        $request = Request::from([
            'uri' => '/search/books',
            'method' => RequestMethod::METHOD_POST,
            'headers' => [ 'Content-Type' => 'application/json' ],
            Request::OPTION_REQUEST_PARAMS => [ 'title' => 'Form' ],
        ]);

        $actual = $this->chain($request);

        $this->assertSame('books:Form:NULL', $actual);
    }

    #[DataProvider('provide_not_an_object')]
    public function test_a_body_that_is_not_an_object_is_left_alone(string $json): void
    {
        $request = $this->json_request($json);
        $request->request_params = [ 'title' => 'Form' ];

        $actual = $this->chain($request);

        $this->assertSame('books:Form:NULL', $actual);
    }

    /**
     * @return array<string, array{ string }>
     */
    public static function provide_not_an_object(): array
    {
        return [
            'empty body' => [ '' ],
            'list' => [ '[1,2]' ],
            'empty list' => [ '[]' ],
            'string' => [ '"string"' ],
            'number' => [ '12' ],
            'null' => [ 'null' ],
        ];
    }

    public function test_an_empty_object_replaces_the_request_params(): void
    {
        $request = $this->json_request(" \n{ }");
        $request->request_params = [ 'title' => 'Form' ];

        $this->expectException(ParameterNotValid::class);

        $this->chain($request);
    }

    #[DataProvider('provide_malformed')]
    public function test_a_malformed_body_is_a_bad_request(string $json): void
    {
        try {
            $this->respond($json);
            $this->fail("Expected exception");
        } catch (BodyNotValid $e) {
            $this->assertSame(Status::BAD_REQUEST, $e->getCode());
            $this->assertInstanceOf(JsonException::class, $e->getPrevious());
        }
    }

    /**
     * @return array<string, array{ string }>
     */
    public static function provide_malformed(): array
    {
        return [
            'truncated' => [ '{bad' ],
            'whitespace only' => [ ' ' ],
        ];
    }

    public function test_the_method_cannot_be_overridden_by_a_json_body(): void
    {
        $request = $this->json_request('{"title":"Fav","_method":"DELETE"}');

        $this->chain($request);

        $this->assertSame(RequestMethod::METHOD_POST, $request->method);
        $this->assertSame([ 'title' => 'Fav' ], $request->request_params);
    }

    public function test_reads_a_body_that_was_read_already(): void
    {
        $title = str_repeat('a', 20000);
        $request = $this->json_request('{"title":"' . $title . '"}');
        $request->body_stream?->fread(8192);

        $actual = $this->chain($request);

        $this->assertSame("books:$title:NULL", $actual);
    }

    public function test_missing_property_is_a_bad_request(): void
    {
        $this->expectException(ParameterNotValid::class);

        $this->respond('{"public":true}');
    }

    public function test_wrong_type_is_a_bad_request(): void
    {
        $this->expectException(ParameterNotValid::class);

        $this->respond('{"title":5}');
    }

    private function respond(string $json, string $content_type = 'application/json'): string
    {
        return $this->chain($this->json_request($json, $content_type));
    }

    private function chain(Request $request): string
    {
        $body = new MiddlewareCollection([ new DecodeJsonBody() ])
            ->chain($this->responder($request))
            ->respond($request)
            ->body;

        $this->assertIsString($body);

        return $body;
    }

    private function responder(Request $request): Responder
    {
        $responder = $this->provider->responder_for_request($request);

        $this->assertNotNull($responder);

        return $responder;
    }

    private function json_request(string $json, string $content_type = 'application/json'): Request
    {
        $stream = new SplFileObject('php://memory', 'w+');
        $stream->fwrite($json);
        $stream->rewind();

        return Request::from([
            'uri' => '/search/books',
            'method' => RequestMethod::METHOD_POST,
            'headers' => [ 'Content-Type' => $content_type ],
            Request::OPTION_BODY_STREAM => $stream,
        ]);
    }
}
