<?php

declare(strict_types=1);

namespace App\Model\Orders;

use Nette\Database\Explorer;


/**
 * Čísla zakázek ve tvaru Z-RRRR-NNNN, řada začíná každý rok od 1.
 */
final class OrderNumberGenerator
{
	public function __construct(
		private readonly Explorer $database,
	) {
	}


	public function next(?\DateTimeInterface $now = null): string
	{
		$year = (int) ($now ?? new \DateTimeImmutable)->format('Y');
		$last = $this->database->table('orders')
			->where('number LIKE ?', self::prefix($year) . '%')
			->max('number');

		$sequence = is_string($last) ? self::parseSequence($last) : 0;
		return self::format($year, $sequence + 1);
	}


	public static function format(int $year, int $sequence): string
	{
		return self::prefix($year) . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
	}


	public static function parseSequence(string $number): int
	{
		if (!preg_match('~^Z-\d{4}-(\d+)$~', $number, $m)) {
			throw new \InvalidArgumentException("Neplatné číslo zakázky '$number'.");
		}

		return (int) $m[1];
	}


	private static function prefix(int $year): string
	{
		return "Z-$year-";
	}
}
