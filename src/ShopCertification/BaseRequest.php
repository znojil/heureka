<?php
declare(strict_types=1);

namespace Znojil\Heureka\ShopCertification;

use Znojil\Heureka\Exception;
use Znojil\Heureka\Http\Request;

/**
 * @template T
 * @implements Request<T>
 * @link https://api.heureka.cz/shop-certification/v2/openapi/index
 */
abstract class BaseRequest implements Request{

	public function onApi(): bool{
		return true;
	}

	public function requiresAuth(): bool{
		return true;
	}

	public function getHeaders(): array{
		return [];
	}

	public function getData(): array{
		return [];
	}

	public function getHttpClientOptions(): array{
		return [];
	}

	/**
	 * @throws Exception\JsonResponseException if malformed JSON or unexpected response body shape
	 * @return array<int|string, mixed>
	 */
	protected function parseJsonResponseBody(string $responseBody): array{
		try{
			$data = json_decode($responseBody, true, flags: JSON_THROW_ON_ERROR);
		}catch(\JsonException $e){
			throw new Exception\JsonResponseException($e->getMessage(), 0, $responseBody, $e);
		}

		if(!is_array($data)){
			throw new Exception\JsonResponseException('Expected JSON object or array in response body.', 0, $responseBody);
		}

		return $data;
	}

}
