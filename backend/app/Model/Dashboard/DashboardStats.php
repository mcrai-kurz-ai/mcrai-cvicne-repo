<?php

declare(strict_types=1);

namespace App\Model\Dashboard;

use App\Model\Orders\OrderStatus;
use Nette\Database\Explorer;


final class DashboardStats
{
	public function __construct(
		private readonly Explorer $database,
	) {
	}


	/**
	 * @return array<string, mixed>
	 */
	public function forUser(int $userId): array
	{
		$byStatus = array_fill_keys(OrderStatus::values(), 0);
		$rows = $this->database->query('SELECT status, COUNT(*) AS cnt FROM orders GROUP BY status');
		foreach ($rows as $row) {
			$byStatus[$row->status] = (int) $row->cnt;
		}

		$overdue = (int) $this->database->fetchField(
			'SELECT COUNT(*) FROM orders WHERE status IN (?) AND due_date < CURDATE()',
			OrderStatus::openValues(),
		);

		$myOpen = (int) $this->database->fetchField(
			'SELECT COUNT(*) FROM orders WHERE status IN (?) AND assigned_user_id = ?',
			OrderStatus::openValues(),
			$userId,
		);

		$openValue = (float) $this->database->fetchField(
			'SELECT COALESCE(SUM(price), 0) FROM orders WHERE status IN (?)',
			OrderStatus::openValues(),
		);

		return [
			'byStatus' => $byStatus,
			'overdue' => $overdue,
			'myOpen' => $myOpen,
			'openValue' => $openValue,
		];
	}
}
