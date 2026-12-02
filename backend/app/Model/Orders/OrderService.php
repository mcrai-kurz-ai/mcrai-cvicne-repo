<?php

declare(strict_types=1);

namespace App\Model\Orders;

use App\Model\NotFoundException;
use App\Model\ValidationException;
use Nette\Database\Table\ActiveRow;
use Tracy\ILogger;


final class OrderService
{
	/**
	 * Stavy, jejichž hook má vedlejší efekt mimo DB (e-mail), a proto se při hromadné
	 * změně spouští až po commitu. Hooky ostatních stavů běží uvnitř transakce.
	 */
	private const HOOKS_AFTER_COMMIT = [OrderStatus::Cancelled->value];


	public function __construct(
		private readonly OrderRepository $orders,
		private readonly OrderValidator $validator,
		private readonly OrderNumberGenerator $numberGenerator,
		private readonly OrderStatusHooks $statusHooks,
		private readonly ILogger $logger,
	) {
	}


	/**
	 * @param array<string, mixed> $data
	 * @throws ValidationException
	 */
	public function create(array $data): ActiveRow
	{
		$errors = $this->validator->validateCreate($data);
		$errors += $this->checkReferences($data);
		if ($errors) {
			throw new ValidationException($errors);
		}

		return $this->orders->insert([
			'number' => $this->numberGenerator->next(),
			'title' => trim($data['title']),
			'description' => $data['description'] ?? null,
			'client_id' => $data['clientId'],
			'assigned_user_id' => $data['assigneeId'] ?? null,
			'status' => $data['status'] ?? OrderStatus::New->value,
			'price' => $data['price'],
			'due_date' => $data['dueDate'] ?? null,
		]);
	}


	/**
	 * @param array<string, mixed> $data
	 * @throws ValidationException
	 * @throws NotFoundException
	 */
	public function update(int $id, array $data): ActiveRow
	{
		$order = $this->orders->get($id);
		if ($order === null) {
			throw new NotFoundException("Zakázka $id neexistuje.");
		}

		$errors = $this->validator->validateUpdate($data);
		$errors += $this->checkReferences($data);
		if ($errors) {
			throw new ValidationException($errors);
		}

		$columns = [
			'title' => 'title',
			'description' => 'description',
			'clientId' => 'client_id',
			'assigneeId' => 'assigned_user_id',
			'status' => 'status',
			'price' => 'price',
			'dueDate' => 'due_date',
		];

		$values = [];
		foreach ($columns as $field => $column) {
			if (array_key_exists($field, $data)) {
				$values[$column] = is_string($data[$field]) && $field === 'title' ? trim($data[$field]) : $data[$field];
			}
		}

		if (!$values) {
			return $order;
		}

		$previousStatus = $order->status;
		$values['updated_at'] = new \DateTimeImmutable;
		$order->update($values);

		if (isset($values['status']) && $values['status'] !== $previousStatus) {
			$this->runStatusHook($id, $values['status']);
		}

		$updated = $this->orders->get($id);
		assert($updated !== null);
		return $updated;
	}


	/**
	 * Změní stav všech zadaných zakázek, nebo žádné. Vrací počet skutečně změněných zakázek.
	 *
	 * @param array<string, mixed> $data
	 * @throws ValidationException
	 */
	public function bulkChangeStatus(array $data): int
	{
		$errors = $this->validator->validateBulkStatus($data);
		if ($errors) {
			throw new ValidationException($errors);
		}

		/** @var list<int> $ids */
		$ids = $data['ids'];
		/** @var string $target */
		$target = $data['status'];
		$hookAfterCommit = in_array($target, self::HOOKS_AFTER_COMMIT, true);

		$plan = $this->orders->transaction(function () use ($ids, $target, $hookAfterCommit): BulkStatusPlan {
			$plan = BulkStatusPlan::create($ids, $this->orders->lockStatusesByIds($ids), $target);
			if ($plan->missingIds) {
				throw new ValidationException(['ids' => 'Zakázky neexistují: ' . implode(', ', $plan->missingIds) . '.']);
			}

			$this->orders->updateStatus($plan->changeIds, $target);

			if (!$hookAfterCommit) {
				foreach ($plan->changeIds as $id) {
					$this->runStatusHook($id, $target);
				}
			}

			return $plan;
		});

		if ($hookAfterCommit) {
			foreach ($plan->changeIds as $id) {
				try {
					$this->runStatusHook($id, $target);
				} catch (\Throwable $e) {
					$this->logger->log($e, ILogger::EXCEPTION);
				}
			}
		}

		return count($plan->changeIds);
	}


	/**
	 * @param array<string, mixed> $data
	 * @return array<string, string>
	 */
	private function checkReferences(array $data): array
	{
		$errors = [];
		if (is_int($data['clientId'] ?? null) && !$this->orders->clientExists($data['clientId'])) {
			$errors['clientId'] = 'Klient neexistuje.';
		}

		if (is_int($data['assigneeId'] ?? null) && !$this->orders->userExists($data['assigneeId'])) {
			$errors['assigneeId'] = 'Uživatel neexistuje.';
		}

		return $errors;
	}


	private function runStatusHook(int $orderId, string $status): void
	{
		$method = 'on' . str_replace('_', '', ucwords($status, '_'));
		if (method_exists($this->statusHooks, $method)) {
			$this->statusHooks->$method($orderId);
		}
	}
}
