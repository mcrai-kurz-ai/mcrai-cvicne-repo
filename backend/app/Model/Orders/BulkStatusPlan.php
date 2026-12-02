<?php

declare(strict_types=1);

namespace App\Model\Orders;


/**
 * Co hromadná změna stavu udělá: která ID chybí a které zakázky se skutečně změní.
 * Čistá logika bez databáze.
 */
final class BulkStatusPlan
{
	/**
	 * @param list<int> $missingIds ID, která v DB nejsou, v pořadí požadavku
	 * @param list<int> $changeIds zakázky, které ještě nejsou v cílovém stavu, v pořadí požadavku
	 */
	private function __construct(
		public readonly array $missingIds,
		public readonly array $changeIds,
	) {
	}


	/**
	 * @param list<int> $ids ID z požadavku
	 * @param array<int, string> $currentStatuses id => aktuální stav zakázek, které v DB existují
	 */
	public static function create(array $ids, array $currentStatuses, string $target): self
	{
		$missingIds = [];
		$changeIds = [];
		foreach ($ids as $id) {
			if (!array_key_exists($id, $currentStatuses)) {
				$missingIds[] = $id;
			} elseif ($currentStatuses[$id] !== $target) {
				$changeIds[] = $id;
			}
		}

		return new self($missingIds, $changeIds);
	}
}
