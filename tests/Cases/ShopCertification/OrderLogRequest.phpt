<?php
declare(strict_types=1);

namespace Znojil\Heureka\Tests\Cases\ShopCertification;

use Tester\Assert;
use Znojil\Heureka\ShopCertification;
use Znojil\Http\Message\Response;

require __DIR__ . '/../../bootstrap.php';

/**
 * @testCase
 */
final class OrderLogRequestTest extends \Tester\TestCase{

	private function getLogOrderDTO(): ShopCertification\LogOrderDTO{
		return new ShopCertification\LogOrderDTO('mail@example.com');
	}

	public function testConfiguration(): void{
		$logOrderDTO = $this->getLogOrderDTO();
		$request = new ShopCertification\OrderLogRequest($logOrderDTO);

		Assert::true($request->onApi());
		Assert::true($request->requiresAuth());
		Assert::same('POST', $request->getMethod());
		Assert::same('shop-certification/v2/order/log', $request->getUrn());
		Assert::same(['Content-Type' => 'application/json; charset=utf-8'], $request->getHeaders());
		Assert::same($logOrderDTO->toArray(), $request->getData());
		Assert::same(['timeout' => 5], $request->getHttpClientOptions());
	}

	/**
	 * @return array<mixed>
	 */
	public function getCreateResponseArgs(): array{
		return [
			[
				'{"code": 200,"message": "ok"}',
				true,
				200,
				'ok',
				null,
				null
			],
			[
				'{"code": 200, "message": "ok", "resourceId": "12345"}',
				true,
				200,
				'ok',
				null,
				'12345'
			],
			[
				'{"code": 400, "message": "bad-request", "description": "There is a problem with your request. Please see the documentation for details."}',
				false,
				400,
				'bad-request',
				'There is a problem with your request. Please see the documentation for details.',
				null
			]
		];
	}

	/**
	 * @dataProvider getCreateResponseArgs
	 */
	public function testCreateResponse(string $body, bool $isSuccessful, int $code, string $message, ?string $description, ?string $resourceId): void{
		$response = new Response(body: $body);
		$request = new ShopCertification\OrderLogRequest($this->getLogOrderDTO());
		$result = $request->createResponse($response);

		Assert::same($isSuccessful, $result->isSuccessful());
		Assert::same($code, $result->code);
		Assert::same($message, $result->message);
		Assert::same($description, $result->description);
		Assert::same($resourceId, $result->resourceId);
	}

}

(new OrderLogRequestTest)->run();
