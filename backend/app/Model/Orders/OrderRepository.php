<?php

declare(strict_types=1);

namespace App\Model\Orders;

use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;
use Nette\Database\Table\Selection;
use Nette\Utils\Paginator;


final class OrderRepository
{
	public function __construct(
		private readonly Explorer $database,
	) {
	}


	/**
	 * @return array{items: list<ActiveRow>, paginator: Paginator}
	 */
	public function findPage(OrderListQuery $query): array
	{
		$selection = $this->createFilteredSelection($query);

		$paginator = new Paginator;
		$paginator->setItemsPerPage($query->perPage);
		$paginator->setItemCount((clone $selection)->count('*'));
		$paginator->setPage($query->page);

		$items = [];
		$selection
			->order('orders.due_date ASC')
			->limit($paginator->getLength(), $paginator->getOffset());

		foreach ($selection as $row) {
			$items[] = $row;
		}

		return ['items' => $items, 'paginator' => $paginator];
	}


	public function get(int $id): ?ActiveRow
	{
		return $this->database->table('orders')->get($id);
	}


	public function clientExists(int $clientId): bool
	{
		return $this->database->table('clients')->get($clientId) !== null;
	}


	public function userExists(int $userId): bool
	{
		return $this->database->table('users')->get($userId) !== null;
	}


	/**
	 * @param array<string, mixed> $values
	 */
	public function insert(array $values): ActiveRow
	{
		$row = $this->database->table('orders')->insert($values);
		assert($row instanceof ActiveRow);
		return $row;
	}


	/**
	 * Zamkne řádky zakázek (FOR UPDATE) do konce transakce a vrátí jejich aktuální stav.
	 * Volat jen uvnitř transaction().
	 *
	 * @param list<int> $ids
	 * @return array<int, string> id => stav, jen pro existující zakázky
	 */
	public function lockStatusesByIds(array $ids): array
	{
		/** @var array<int, string> $pairs */
		$pairs = $this->database
			->query('SELECT id, status FROM orders WHERE id IN (?) FOR UPDATE', $ids)
			->fetchPairs('id', 'status');
		return $pairs;
	}


	/**
	 * @param list<int> $ids
	 */
	public function updateStatus(array $ids, string $status): void
	{
		if ($ids === []) {
			return;
		}

		$this->database->table('orders')
			->where('id', $ids)
			->update(['status' => $status, 'updated_at' => new \DateTimeImmutable]);
	}


	/**
	 * @template T
	 * @param callable(): T $fn
	 * @return T
	 */
	public function transaction(callable $fn): mixed
	{
		return $this->database->transaction(fn() => $fn());
	}


	/**
	 * @return list<ActiveRow>
	 */
	public function findNotes(int $orderId): array
	{
		$notes = [];
		foreach ($this->database->table('order_notes')->where('order_id', $orderId)->order('created_at DESC') as $row) {
			$notes[] = $row;
		}

		return $notes;
	}


	public function addNote(int $orderId, int $userId, string $text): ActiveRow
	{
		$row = $this->database->table('order_notes')->insert([
			'order_id' => $orderId,
			'user_id' => $userId,
			'text' => $text,
			'created_at' => new \DateTimeImmutable,
		]);
		assert($row instanceof ActiveRow);
		return $row;
	}


	private function createFilteredSelection(OrderListQuery $query): Selection
	{
		$selection = $this->database->table('orders');

		if ($query->search !== null) {
			$like = '%' . $query->search . '%';
			$selection->where('orders.title LIKE ? OR orders.number LIKE ?', $like, $like);
		}

		if ($query->clientId !== null) {
			$selection->where('orders.client_id', $query->clientId);
		}

		if ($query->assignedUserId !== null) {
			$selection->where('orders.assigned_user_id', $query->assignedUserId);
		}

		return $selection;
	}
}
