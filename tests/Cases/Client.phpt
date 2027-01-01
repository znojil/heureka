<?php
declare(strict_types=1);

namespace Znojil\Heureka\Tests\Cases;

use Psr\Http\Message\UriInterface;
use Tester\Assert;
use Znojil\Heureka\Enum\Region;
use Znojil\Heureka;
use Znojil\Http\Message\Response;

require __DIR__ . '/../bootstrap.php';

/**
 * @testCase
 */
final class ClientTest extends \Tester\TestCase{

	protected function tearDown(): void{
		parent::tearDown();
		\Mockery::close();
	}

	public function testFeedSend(): void{
		$httpClient = \Mockery::mock(Heureka\Http\Client::class);
		$responseBody = '<?xml version="1.0" encoding="UTF-8"?><reviews></reviews>';

		$httpClient->shouldReceive('send')
			->once()
			->with(
				'GET',
				\Mockery::on(function (UriInterface $uri): bool{
					$uriString = (string) $uri;

					return str_starts_with($uriString, Region::Cz->baseUrl())
						&& str_contains($uriString, 'export-review.php')
						&& str_contains($uriString, 'key=custom-api-key');
				}),
				\Mockery::any(),
				\Mockery::any(),
				\Mockery::any()
			)
			->andReturn(new Response(200, body: $responseBody));

		Assert::same(
			[],
			(new Heureka\Client(Region::Cz, 'custom-api-key', $httpClient))
				->send(new Heureka\Feed\Request\GetShopReviewsRequest)
		);
	}

	public function testShopCertificationSend(): void{
		$httpClient = \Mockery::mock(Heureka\Http\Client::class);
		$responseBody = '{"code": 200, "message": "OK"}';

		$httpClient->shouldReceive('send')
			->once()
			->with(
				'POST',
				\Mockery::on(function (UriInterface $uri): bool{
					$uriString = (string) $uri;

					return str_starts_with($uriString, Region::Sk->apiUrl())
						&& str_contains($uriString, '/order/log');
				}),
				\Mockery::any(),
				\Mockery::on(function (array $data): bool{
					return array_key_exists('apiKey', $data) && $data['apiKey'] === 'my-api-key';
				}),
				\Mockery::any()
			)
			->andReturn(new Response(200, body: $responseBody));

		$expectedResponse = (new Heureka\ShopCertification\OrderLogResponse($responseBody));
		$response = (new Heureka\Client(Region::Sk, 'my-api-key', $httpClient))
			->send(new Heureka\ShopCertification\OrderLogRequest(new Heureka\ShopCertification\LogOrderDTO('mail@example.com')));

		Assert::same($expectedResponse->code, $response->code);
		Assert::same($expectedResponse->message, $response->message);
	}

	public function testSendThrowsExceptionOnUnauthorized(): void{
		$httpClient = \Mockery::mock(Heureka\Http\Client::class);

		$httpClient->shouldReceive('send')
			->once()
			->andReturn(new Response(401, body: 'Invalid API Key'));

		Assert::exception(
			function() use ($httpClient): void{
				(new Heureka\Client(Region::Cz, 'bad-key', $httpClient))
					->send(new Heureka\Feed\Request\GetShopReviewsRequest);
			},
			Heureka\Exception\ClientException::class,
			"Request failed. Result:\nInvalid API Key"
		);
	}

	public function testSendThrows(): void{
		// response code mapping
		foreach([
			[199, Heureka\Exception\ResponseException::class],
			[302, Heureka\Exception\ResponseException::class],
			[400, Heureka\Exception\ClientException::class],
			[499, Heureka\Exception\ClientException::class],
			[500, Heureka\Exception\ServerException::class],
			[503, Heureka\Exception\ServerException::class]
		] as [$statusCode, $exception]){
			/** @var Heureka\Exception\ResponseException */
			$e = Assert::exception(
				fn() => $this->getClient(new Response($statusCode))
					->send(new Heureka\Feed\Request\GetCategoryTreeRequest),
				$exception,
				code: $statusCode
			);
			Assert::same($exception, $e::class); // Assert::exception() accepts subtypes as well
			Assert::same($statusCode, $e->statusCode);
		}

		// the raw body is kept
		/** @var Heureka\Exception\ServerException */
		$e = Assert::exception(
			fn() => $this->getClient(new Response(502, body: '<html>Bad Gateway</html>'))
				->send(new Heureka\Feed\Request\GetCategoryTreeRequest),
			Heureka\Exception\ServerException::class,
			"Request failed. Result:\n<html>Bad Gateway</html>",
			502
		);
		Assert::same('<html>Bad Gateway</html>', $e->responseBody);
	}

	public function testSendThrowsUnexpectedResponseException(): void{
		// the body does not match the expected shape, the original error is kept as previous
		foreach([
			[
				new Heureka\Feed\Request\GetShopReviewsRequest,
				'<reviews><review><rating_id>1</rating_id><source>regular</source></review></reviews>', // missing order_id
				Heureka\Exception\UnexpectedValueException::class
			],
			[
				new Heureka\Feed\Request\GetShopReviewsRequest,
				'<reviews><review><rating_id>1</rating_id><source>regular</source><order_id>1</order_id><ordered>not a timestamp</ordered></review></reviews>', // invalid timestamp
				Heureka\Exception\UnexpectedValueException::class
			],
			[
				new Heureka\ShopCertification\OrderLogRequest(new Heureka\ShopCertification\LogOrderDTO('mail@example.com')),
				'{"code":200,"message":5}', // mistyped field
				\TypeError::class
			]
		] as [$request, $body, $previous]){
			/** @var Heureka\Exception\UnexpectedResponseException */
			$e = Assert::exception(
				fn() => $this->getClient(new Response(body: $body))->send($request),
				Heureka\Exception\UnexpectedResponseException::class,
				'Unexpected response: %a%',
				0
			);
			Assert::same(Heureka\Exception\UnexpectedResponseException::class, $e::class);
			Assert::type($previous, $e->getPrevious());
			Assert::same($body, $e->responseBody);
		}

		// exceptions that already carry the response are not wrapped
		/** @var Heureka\Exception\XmlResponseException */
		$e = Assert::exception(
			fn() => $this->getClient(new Response(body: 'non-XML'))
				->send(new Heureka\Feed\Request\GetShopReviewsRequest),
			Heureka\Exception\XmlResponseException::class
		);
		Assert::null($e->getPrevious());
		Assert::same('non-XML', $e->responseBody);
	}

	private function getClient(Response $response): Heureka\Client{
		$httpClient = \Mockery::mock(Heureka\Http\Client::class);
		$httpClient->shouldReceive('send')
			->once()
			->andReturn($response);

		return new Heureka\Client(Region::Cz, 'my-api-key', $httpClient);
	}

}

(new ClientTest)->run();
