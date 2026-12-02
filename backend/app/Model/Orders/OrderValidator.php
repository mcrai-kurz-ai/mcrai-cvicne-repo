<?php

declare(strict_types=1);

namespace App\Model\Orders;


final class OrderValidator
{
	private const MaxTitleLength = 190;
	private const MaxDescriptionLength = 5000;


	/**
	 * @param array<string, mixed> $data
	 * @return array<string, string>
	 */
	public function validateCreate(array $data): array
	{
		$data['status'] ??= OrderStatus::New->value;
		return $this->validate($data, partial: false);
	}


	/**
	 * Při úpravě se kontrolují jen pole, která přišla.
	 *
	 * @param array<string, mixed> $data
	 * @return array<string, string>
	 */
	public function validateUpdate(array $data): array
	{
		return $this->validate($data, partial: true);
	}


	/**
	 * @param array<string, mixed> $data
	 * @return array<string, string>
	 */
	private function validate(array $data, bool $partial): array
	{
		$rules = [
			'title' => $this->validateTitle(...),
			'description' => $this->validateDescription(...),
			'clientId' => $this->validateClientId(...),
			'assigneeId' => $this->validateAssigneeId(...),
			'status' => $this->validateStatus(...),
			'price' => $this->validatePrice(...),
			// existující zakázka může mít termín v minulosti
			'dueDate' => fn(mixed $value) => $this->validateDueDate($value, allowPast: $partial),
		];

		$errors = [];
		foreach ($rules as $field => $rule) {
			if ($partial && !array_key_exists($field, $data)) {
				continue;
			}

			$error = $rule($data[$field] ?? null);
			if ($error !== null) {
				$errors[$field] = $error;
			}
		}

		return $errors;
	}


	private function validateTitle(mixed $title): ?string
	{
		if (!is_string($title) || trim($title) === '') {
			return 'Název je povinný.';
		}

		if (mb_strlen(trim($title)) > self::MaxTitleLength) {
			return 'Název může mít nejvýše ' . self::MaxTitleLength . ' znaků.';
		}

		return null;
	}


	private function validateDescription(mixed $description): ?string
	{
		if ($description === null) {
			return null;
		}

		if (!is_string($description)) {
			return 'Popis musí být text.';
		}

		if (mb_strlen($description) > self::MaxDescriptionLength) {
			return 'Popis může mít nejvýše ' . self::MaxDescriptionLength . ' znaků.';
		}

		return null;
	}


	private function validateClientId(mixed $clientId): ?string
	{
		return $this->isPositiveId($clientId) ? null : 'Vyberte klienta.';
	}


	private function validateAssigneeId(mixed $assigneeId): ?string
	{
		return ($assigneeId === null || $this->isPositiveId($assigneeId)) ? null : 'Neplatná odpovědná osoba.';
	}


	private function validateStatus(mixed $status): ?string
	{
		return (is_string($status) && OrderStatus::tryFrom($status) !== null) ? null : 'Neplatný stav zakázky.';
	}


	private function validatePrice(mixed $price): ?string
	{
		if (!is_int($price) && !is_float($price)) {
			return 'Cena musí být číslo.';
		}

		if ($price < 0) {
			return 'Cena nesmí být záporná.';
		}

		if (round($price, 2) != $price) {
			return 'Cena může mít nejvýše dvě desetinná místa.';
		}

		return null;
	}


	private function validateDueDate(mixed $dueDate, bool $allowPast): ?string
	{
		if ($dueDate === null) {
			return null;
		}

		$date =is_string($dueDate) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate) : false;
		if ($date === false || $date->format('Y-m-d') !== $dueDate) {
			return 'Termín musí být datum ve tvaru RRRR-MM-DD.';
		}

		if (!$allowPast && $date < new \DateTimeImmutable('today')) {
			return 'Termín nesmí být v minulosti.';
		}

		return null;
	}


	private function isPositiveId(mixed $id): bool
	{
		return is_int($id) && $id >= 1;
	}
}
