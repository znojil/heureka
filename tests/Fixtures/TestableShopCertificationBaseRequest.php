<?php
declare(strict_types=1);

namespace Znojil\Heureka\Tests\Fixtures;

use Znojil\Heureka\ShopCertification\BaseRequest;

/**
 * @extends BaseRequest<null>
 */
final class TestableShopCertificationBaseRequest extends BaseRequest{

	public function getMethod(): string{
		return 'GET';
	}

	public function getUrn(): string{
		return 'test';
	}

	public function createResponse(\Psr\Http\Message\ResponseInterface $httpResponse): null{
		return null;
	}

	public function parseJsonResponseBody(string $responseBody): array{
		return parent::parseJsonResponseBody($responseBody);
	}

}
