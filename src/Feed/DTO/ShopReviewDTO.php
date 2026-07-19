<?php
declare(strict_types=1);

namespace Znojil\Heureka\Feed\DTO;

final readonly class ShopReviewDTO{

	public function __construct(
		public int $id,
		public string $source,
		public ?string $author,
		public string $orderId,
		public ?float $totalRating,
		public ?bool $recommendation,
		public ?string $pros,
		public ?string $cons,
		public ?string $summary,
		public ?float $transportQuality,
		public ?float $webUsability,
		public ?float $communication,
		public ?float $deliveryTime,
		public ?string $reaction,
		public \DateTimeImmutable $orderedDatetime,
		public \DateTimeImmutable $createdDatetime
	){}

	/**
	 * @return array{id: int, source: string, author: ?string, orderId: string, totalRating: ?float, recommendation: ?bool, pros: ?string, cons: ?string, summary: ?string, transportQuality: ?float, webUsability: ?float, communication: ?float, deliveryTime: ?float, reaction: ?string, orderedDatetime: \DateTimeImmutable, createdDatetime: \DateTimeImmutable}
	 */
	public function toArray(): array{
		return [
			'id' => $this->id,
			'source' => $this->source,
			'author' => $this->author,
			'orderId' => $this->orderId,
			'totalRating' => $this->totalRating,
			'recommendation' => $this->recommendation,
			'pros' => $this->pros,
			'cons' => $this->cons,
			'summary' => $this->summary,
			'transportQuality' => $this->transportQuality,
			'webUsability' => $this->webUsability,
			'communication' => $this->communication,
			'deliveryTime' => $this->deliveryTime,
			'reaction' => $this->reaction,
			'orderedDatetime' => $this->orderedDatetime,
			'createdDatetime' => $this->createdDatetime
		];
	}

}
