<?php
declare(strict_types=1);

namespace Znojil\Heureka\Feed\DTO;

final readonly class CategoryTreeDTO{

	/**
	 * @param CategoryDTO[] $children
	 */
	public function __construct(
		public int $id,
		public string $name,
		public array $children = []
	){}

}
