<?php
declare(strict_types=1);

namespace Znojil\Heureka\ShopCertification;

/**
 * @phpstan-type LoggedOrderResponseData array{code: int, message: string, description?: string, resourceId?: string}
 */
final readonly class LoggedOrderDTO{

	/**
	 * @param LoggedOrderResponseData $data
	 */
	public static function fromResponseData(array $data): self{
		return new self(
			$data['code'],
			$data['message'],
			$data['description'] ?? null,
			$data['resourceId'] ?? null
		);
	}

	public function __construct(
		public int $code,
		public string $message,
		public ?string $description,
		public ?string $resourceId
	){}

	public function isSuccessful(): bool{
		return $this->code >= 200 && $this->code < 300;
	}

}
