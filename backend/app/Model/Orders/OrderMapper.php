<?php

declare(strict_types=1);

namespace App\Model\Orders;

use Nette\Database\Table\ActiveRow;


/**
 * Převod zakázky z databáze do tvaru, který vrací API.
 */
final class OrderMapper
{
	/**
	 * @return array<string, mixed>
	 */
	public static function toApi(ActiveRow $order): array
	{
		$client = $order->ref('clients', 'client_id');
		$assignee = $order->ref('users', 'assigned_user_id');

		return [
			'id' => (int) $order->id,
			'number' => $order->number,
			'title' => $order->title,
			'description' => $order->description,
			'status' => $order->status,
			'price' => (float) $order->price,
			'dueDate' => $order->due_date?->format('Y-m-d'),
			'createdAt' => $order->created_at->format('Y-m-d H:i:s'),
			'updatedAt' => $order->updated_at?->format('Y-m-d H:i:s'),
			'completedAt' => $order->completed_at?->format('Y-m-d H:i:s'),
			'client' => $client ? ['id' => (int) $client->id, 'name' => $client->name] : null,
			'assignee' => $assignee ? ['id' => (int) $assignee->id, 'name' => $assignee->name] : null,
		];
	}


	/**
	 * @return array<string, mixed>
	 */
	public static function noteToApi(ActiveRow $note): array
	{
		$author = $note->ref('users', 'user_id');

		return [
			'id' => (int) $note->id,
			'text' => $note->text,
			'createdAt' => $note->created_at->format('Y-m-d H:i:s'),
			'author' => $author ? ['id' => (int) $author->id, 'name' => $author->name] : null,
		];
	}
}
