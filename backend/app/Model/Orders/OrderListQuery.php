<?php

declare(strict_types=1);

namespace App\Model\Orders;

use App\Model\ValidationException;


/**
 * Parametry seznamu zakázek (filtr a stránkování) z query stringu.
 */
final class OrderListQuery
{
	public const DefaultPerPage = 20;
	public const AllowedPerPage = [10, 20, 50];


	public function __construct(
		public readonly int $page = 1,
		public readonly int $perPage = self::DefaultPerPage,
		public readonly ?string $search = null,
		public readonly ?int $clientId = null,
		public readonly ?int $assignedUserId = null,
	) {
	}


	/**
	 * @param array<string, mixed> $params
	 * @throws ValidationException
	 */
	public static function fromArray(array $params): self
	{
		$errors = [];

		$page = self::parseId($params['page'] ?? null);
		if ($page === false) {
			$errors['page'] = 'Stránka musí být kladné celé číslo.';
		}

		$perPage = self::parseId($params['perPage'] ?? null);
		if ($perPage !== null && !in_array($perPage, self::AllowedPerPage, true)) {
			$errors['perPage'] = 'Počet záznamů na stránku musí být jedna z hodnot: ' . implode(', ', self::AllowedPerPage) . '.';
		}

		$clientId = self::parseId($params['clientId'] ?? null);
		if ($clientId === false) {
			$errors['clientId'] = 'Neplatné ID klienta.';
		}

		$assignedUserId = self::parseId($params['assignedTo'] ?? null);
		if ($assignedUserId === false) {
			$errors['assignedTo'] = 'Neplatné ID uživatele.';
		}

		$search = $params['q'] ?? null;
		if ($search !== null && !is_string($search)) {
			$errors['q'] = 'Hledaný text musí být řetězec.';
		}

		if ($errors) {
			throw new ValidationException($errors);
		}

		$search = is_string($search) ? trim($search) : '';

		return new self(
			page: $page ?? 1,
			perPage: $perPage ?: self::DefaultPerPage,
			search: $search === '' ? null : $search,
			clientId: $clientId ?: null,
			assignedUserId: $assignedUserId ?: null,
		);
	}


	/**
	 * Vrací null, když hodnota chybí, a false, když je neplatná.
	 */
	private static function parseId(mixed $value): int|false|null
	{
		if ($value === null || $value === '') {
			return null;
		}

		if (is_int($value)) {
			return $value > 0 ? $value : false;
		}

		if (!is_string($value) || !ctype_digit($value) || (int) $value < 1) {
			return false;
		}

		return (int) $value;
	}
}
