<?php
declare(strict_types=1);

namespace Znojil\Heureka\Tests\Cases\Http;

use Znojil\Heureka\Http\ZnojilClient;
use Tester\Assert;

require __DIR__ . '/../../bootstrap.php';

/**
 * @testCase
 */
final class ZnojilClientTest extends \Tester\TestCase{

	protected function tearDown(): void{
		parent::tearDown();
		\Mockery::close();
	}

	public function testSend(): void{
		$znojilClientClient = \Mockery::mock(\Znojil\Http\Client::class);
		$response = \Mockery::mock(\Psr\Http\Message\ResponseInterface::class);

		$method = 'POST';
		$uri = new \Znojil\Http\Message\Uri('https://api.heureka.cz/test');
		$headers = ['Custom-headeR' => 'Foo bar'];
		$data = ['foo' => 'bar'];
		$options = [CURLOPT_TIMEOUT => 6];

		$znojilClientClient->shouldReceive('sendRequest')
			->once()
			->with(
				\Mockery::on(function (\Psr\Http\Message\RequestInterface $request) use ($method, $uri, $headers, $data): bool{
					return $request->getMethod() === $method
						&& (string) $request->getUri() === (string) $uri
						&& str_contains($request->getHeaderLine('custom-header'), $headers['Custom-headeR'])
						&& (string) $request->getBody() === http_build_query($data);
				}),
				$options
			)
			->andReturn($response);

		Assert::same(
			$response,
			(new ZnojilClient($znojilClientClient))
				->send($method, $uri, $headers, $data, $options)
		);
	}

	public function testSendEmptyData(): void{
		$znojilClientClient = \Mockery::mock(\Znojil\Http\Client::class);
		$response = \Mockery::mock(\Psr\Http\Message\ResponseInterface::class);

		$znojilClientClient->shouldReceive('sendRequest')
			->once()
			->with(
				\Mockery::on(fn(\Psr\Http\Message\RequestInterface $request): bool =>
					$request->getHeaderLine('Content-Type') === ''
					&& (string) $request->getBody() === ''
				),
				[]
			)
			->andReturn($response);

		Assert::same(
			$response,
			(new ZnojilClient($znojilClientClient))
				->send('GET', new \Znojil\Http\Message\Uri('https://www.heureka.cz/test'), data: [])
		);
	}

	public function testTranslatesOptions(): void{
		$response = new \Znojil\Http\Message\Response(200);

		$httpClient = \Mockery::mock(\Znojil\Http\Client::class);
		$httpClient->shouldReceive('sendRequest')
			->once()
			->with(
				\Mockery::any(),
				[CURLOPT_TIMEOUT => 5, CURLOPT_FOLLOWLOCATION => false]
			)
			->andReturn($response);

		Assert::same($response, (new ZnojilClient($httpClient))->send(
			'GET',
			'https://www.heureka.cz/test',
			options: ['timeout' => 5, CURLOPT_FOLLOWLOCATION => false]
		));
	}

	public function testUnknownStringOptionThrows(): void{
		Assert::exception(
			fn() => (new ZnojilClient(\Mockery::mock(\Znojil\Http\Client::class)))->send('POST', 'https://example.com', options: ['tyop' => true]),
			\Znojil\Heureka\Exception\InvalidArgumentException::class,
			"Unknown HTTP client option 'tyop'."
		);
	}

}

(new ZnojilClientTest)->run();
