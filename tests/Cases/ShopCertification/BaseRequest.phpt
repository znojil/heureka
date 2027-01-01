<?php
declare(strict_types=1);

namespace Znojil\Heureka\Tests\Cases\ShopCertification;

use Tester\Assert;
use Znojil\Heureka\Exception;
use Znojil\Heureka\Tests\Fixtures\TestableShopCertificationBaseRequest;

require __DIR__ . '/../../bootstrap.php';

/**
 * @testCase
 */
final class BaseRequestTest extends \Tester\TestCase{

	public function testDefaults(): void{
		$request = new TestableShopCertificationBaseRequest;

		Assert::true($request->onApi());
		Assert::true($request->requiresAuth());
		Assert::same([], $request->getHeaders());
		Assert::same([], $request->getData());
		Assert::same([], $request->getHttpClientOptions());
	}

	public function testParseJsonResponseBody(): void{
		Assert::same(['code' => 200], (new TestableShopCertificationBaseRequest)->parseJsonResponseBody('{"code":200}'));
	}

	public function testParseJsonResponseBodyThrows(): void{
		$request = new TestableShopCertificationBaseRequest;

		foreach([
			['{"code": 200...', 'Syntax error'],
			['', 'Syntax error'],
			['null', 'Expected JSON object or array in response body.'],
			['"maintenance"', 'Expected JSON object or array in response body.']
		] as [$body, $message]){
			/** @var Exception\JsonResponseException */
			$e = Assert::exception(
				fn() => $request->parseJsonResponseBody($body),
				Exception\JsonResponseException::class,
				$message
			);
			Assert::same(0, $e->statusCode); // not the JSON error code
			Assert::same($body, $e->responseBody);
		}
	}

}

(new BaseRequestTest)->run();
