<?php
declare(strict_types=1);

namespace Znojil\Heureka\Feed\DTO;

final readonly class ProductReviewDTO{

	public function __construct(
		public int $id,
		public string $type,
		public ?string $author,
		public ?string $productNumber,
		public string $productName,
		public string $productUrl,
		public float $productPrice,
		public ?string $productEan,
		public string $orderId,
		public ?float $rating,
		public ?bool $recommendation,
		public ?string $pros,
		public ?string $cons,
		public ?string $summary,
		public \DateTimeImmutable $createdDatetime
	){}

	/**
	 * @return array{id: int, type: string, author: ?string, productNumber: ?string, productName: string, productUrl: string, productPrice: float, productEan: ?string, orderId: string, rating: ?float, recommendation: ?bool, pros: ?string, cons: ?string, summary: ?string, createdDatetime: \DateTimeImmutable}
	 */
	public function toArray(): array{
		return [
			'id' => $this->id,
			'type' => $this->type,
			'author' => $this->author,
			'productNumber' => $this->productNumber,
			'productName' => $this->productName,
			'productUrl' => $this->productUrl,
			'productPrice' => $this->productPrice,
			'productEan' => $this->productEan,
			'orderId' => $this->orderId,
			'rating' => $this->rating,
			'recommendation' => $this->recommendation,
			'pros' => $this->pros,
			'cons' => $this->cons,
			'summary' => $this->summary,
			'createdDatetime' => $this->createdDatetime
		];
	}

}
