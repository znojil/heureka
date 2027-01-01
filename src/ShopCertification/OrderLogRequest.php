<?php
declare(strict_types=1);

namespace Znojil\Heureka\ShopCertification;

/**
 * @extends BaseRequest<LoggedOrderDTO>
 *
 * @phpstan-import-type LoggedOrderResponseData from LoggedOrderDTO
 */
final class OrderLogRequest extends BaseRequest{

	public function __construct(
		private readonly LogOrderDTO $logOrder
	){}

	public function getMethod(): string{
		return 'POST';
	}

	public function getUrn(): string{
		return 'shop-certification/v2/order/log';
	}

	public function getHeaders(): array{
		return ['Content-Type' => 'application/json; charset=utf-8'];
	}

	public function getData(): array{
		return $this->logOrder->toArray();
	}

	public function getHttpClientOptions(): array{
		return [\Znojil\Heureka\Http\Option::Timeout->value => 5];
	}

	public function createResponse(\Psr\Http\Message\ResponseInterface $httpResponse): LoggedOrderDTO{
		/** @var LoggedOrderResponseData */
		$data = $this->parseJsonResponseBody((string) $httpResponse->getBody());

		return LoggedOrderDTO::fromResponseData($data);
	}

}
