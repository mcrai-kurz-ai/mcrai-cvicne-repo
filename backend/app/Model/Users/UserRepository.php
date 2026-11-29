<?php

declare(strict_types=1);

namespace App\Model\Users;

use Nette\Database\Explorer;


final class UserRepository
{
	public function __construct(
		private readonly Explorer $database,
	) {
	}


	/**
	 * @return list<array{id: int, name: string}>
	 */
	public function findAllForSelect(): array
	{
		$users = [];
		foreach ($this->database->table('users')->select('id, name')->order('name') as $row) {
			$users[] = ['id' => (int) $row->id, 'name' => (string) $row->name];
		}

		return $users;
	}
}
