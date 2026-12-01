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
		public readonly ?OrderStatus $status = null,
		public readonly ?\DateTimeImmutable $createdFrom = null,
		public readonly ?\DateTimeImmutable $createdTo = null,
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

		$status = $params['status'] ?? null;
		if ($status === '') {
			$status = null;
		} elseif ($status !== null) {
			$status = is_string($status) ? OrderStatus::tryFrom($status) : null;
			if ($status === null) {
				$errors['status'] = 'Stav musí být jedna z hodnot: ' . implode(', ', OrderStatus::values()) . '.';
			}
		}

		$createdFrom = self::parseDate($params['createdFrom'] ?? null);
		if ($createdFrom === false) {
			$errors['createdFrom'] = 'Datum „vytvořeno od“ musí být platné datum ve formátu RRRR-MM-DD.';
		}

		$createdTo = self::parseDate($params['createdTo'] ?? null);
		if ($createdTo === false) {
			$errors['createdTo'] = 'Datum „vytvořeno do“ musí být platné datum ve formátu RRRR-MM-DD.';
		}

		if ($createdFrom && $createdTo && $createdFrom > $createdTo) {
			$errors['createdFrom'] = 'Datum „vytvořeno od“ nesmí být později než datum „vytvořeno do“.';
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
			status: $status,
			createdFrom: $createdFrom ?: null,
			createdTo: $createdTo ?: null,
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


	/**
	 * Datum ve formátu RRRR-MM-DD. Vrací null, když hodnota chybí, a false, když je neplatná.
	 */
	private static function parseDate(mixed $value): \DateTimeImmutable|false|null
	{
		if ($value === null || $value === '') {
			return null;
		}

		if (!is_string($value)) {
			return false;
		}

		$date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
		return $date !== false && $date->format('Y-m-d') === $value ? $date : false;
	}
}
