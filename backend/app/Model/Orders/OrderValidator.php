<?php

declare(strict_types=1);

namespace App\Model\Orders;


final class OrderValidator
{
	private const MaxTitleLength = 190;
	private const MaxDescriptionLength = 5000;
	private const MaxBulkIds = 50;


	/**
	 * @param array<string, mixed> $data
	 * @return array<string, string>
	 */
	public function validateCreate(array $data): array
	{
		$errors = [];

		$title = $data['title'] ?? null;
		if (!is_string($title) || trim($title) === '') {
			$errors['title'] = 'Název je povinný.';
		} elseif (mb_strlen(trim($title)) > self::MaxTitleLength) {
			$errors['title'] = 'Název může mít nejvýše ' . self::MaxTitleLength . ' znaků.';
		}

		$description = $data['description'] ?? null;
		if ($description !== null && !is_string($description)) {
			$errors['description'] = 'Popis musí být text.';
		} elseif (is_string($description) && mb_strlen($description) > self::MaxDescriptionLength) {
			$errors['description'] = 'Popis může mít nejvýše ' . self::MaxDescriptionLength . ' znaků.';
		}

		$clientId = $data['clientId'] ?? null;
		if (!is_int($clientId) || $clientId < 1) {
			$errors['clientId'] = 'Vyberte klienta.';
		}

		$assigneeId = $data['assigneeId'] ?? null;
		if ($assigneeId !== null && (!is_int($assigneeId) || $assigneeId < 1)) {
			$errors['assigneeId'] = 'Neplatná odpovědná osoba.';
		}

		$status = $data['status'] ?? OrderStatus::New->value;
		if (!is_string($status) || OrderStatus::tryFrom($status) === null) {
			$errors['status'] = 'Neplatný stav zakázky.';
		}

		$price = $data['price'] ?? null;
		if (!is_int($price) && !is_float($price)) {
			$errors['price'] = 'Cena musí být číslo.';
		} elseif ($price < 0) {
			$errors['price'] = 'Cena nesmí být záporná.';
		} elseif (round($price, 2) != $price) {
			$errors['price'] = 'Cena může mít nejvýše dvě desetinná místa.';
		}

		$dueDate = $data['dueDate'] ?? null;
		if ($dueDate !== null) {
			$date = is_string($dueDate) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate) : false;
			if ($date === false || $date->format('Y-m-d') !== $dueDate) {
				$errors['dueDate'] = 'Termín musí být datum ve tvaru RRRR-MM-DD.';
			} elseif ($date < new \DateTimeImmutable('today')) {
				$errors['dueDate'] = 'Termín nesmí být v minulosti.';
			}
		}

		return $errors;
	}


	/**
	 * Při úpravě se kontrolují jen pole, která přišla.
	 *
	 * @param array<string, mixed> $data
	 * @return array<string, string>
	 */
	public function validateUpdate(array $data): array
	{
		$errors = [];

		if (array_key_exists('title', $data)) {
			$title = $data['title'];
			if (!is_string($title) || trim($title) === '') {
				$errors['title'] = 'Název je povinný.';
			} elseif (mb_strlen(trim($title)) > self::MaxTitleLength) {
				$errors['title'] = 'Název může mít nejvýše ' . self::MaxTitleLength . ' znaků.';
			}
		}

		if (array_key_exists('description', $data)) {
			$description = $data['description'];
			if ($description !== null && !is_string($description)) {
				$errors['description'] = 'Popis musí být text.';
			} elseif (is_string($description) && mb_strlen($description) > self::MaxDescriptionLength) {
				$errors['description'] = 'Popis může mít nejvýše ' . self::MaxDescriptionLength . ' znaků.';
			}
		}

		if (array_key_exists('clientId', $data)) {
			$clientId = $data['clientId'];
			if (!is_int($clientId) || $clientId < 1) {
				$errors['clientId'] = 'Vyberte klienta.';
			}
		}

		if (array_key_exists('assigneeId', $data)) {
			$assigneeId = $data['assigneeId'];
			if ($assigneeId !== null && (!is_int($assigneeId) || $assigneeId < 1)) {
				$errors['assigneeId'] = 'Neplatná odpovědná osoba.';
			}
		}

		if (array_key_exists('status', $data)) {
			$status = $data['status'];
			if (!is_string($status) || OrderStatus::tryFrom($status) === null) {
				$errors['status'] = 'Neplatný stav zakázky.';
			}
		}

		if (array_key_exists('price', $data)) {
			$price = $data['price'];
			if (!is_int($price) && !is_float($price)) {
				$errors['price'] = 'Cena musí být číslo.';
			} elseif ($price < 0) {
				$errors['price'] = 'Cena nesmí být záporná.';
			} elseif (round($price, 2) != $price) {
				$errors['price'] = 'Cena může mít nejvýše dvě desetinná místa.';
			}
		}

		if (array_key_exists('dueDate', $data)) {
			$dueDate = $data['dueDate'];
			if ($dueDate !== null) {
				$date = is_string($dueDate) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate) : false;
				if ($date === false || $date->format('Y-m-d') !== $dueDate) {
					$errors['dueDate'] = 'Termín musí být datum ve tvaru RRRR-MM-DD.';
				}
			}
		}

		return $errors;
	}


	/**
	 * Hromadná změna stavu: `ids` je neprázdný seznam různých kladných celých čísel, `status` platný stav.
	 *
	 * @param array<string, mixed> $data
	 * @return array<string, string>
	 */
	public function validateBulkStatus(array $data): array
	{
		$errors = [];

		$ids = $data['ids'] ?? null;
		if (!is_array($ids) || !array_is_list($ids) || $ids === []) {
			$errors['ids'] = 'Vyberte alespoň jednu zakázku.';
		} elseif (count($ids) > self::MaxBulkIds) {
			$errors['ids'] = 'Najednou lze změnit nejvýše ' . self::MaxBulkIds . ' zakázek.';
		} else {
			$seen = [];
			foreach ($ids as $id) {
				if (!is_int($id) || $id < 1 || isset($seen[$id])) {
					$errors['ids'] = 'Neplatné ID zakázek.';
					break;
				}
				$seen[$id] = true;
			}
		}

		$status = $data['status'] ?? null;
		if (!is_string($status) || OrderStatus::tryFrom($status) === null) {
			$errors['status'] = 'Neplatný stav zakázky.';
		}

		return $errors;
	}
}
