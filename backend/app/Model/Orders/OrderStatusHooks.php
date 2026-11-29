<?php

declare(strict_types=1);

namespace App\Model\Orders;

use App\Model\Mail\MailSender;
use Nette\Database\Explorer;


/**
 * Akce, které se provedou po přechodu zakázky do daného stavu.
 */
final class OrderStatusHooks
{
	public function __construct(
		private readonly Explorer $database,
		private readonly MailSender $mailSender,
	) {
	}


	public function onDone(int $orderId): void
	{
		$this->database->table('orders')
			->where('id', $orderId)
			->update(['completed_at' => new \DateTimeImmutable]);
	}


	public function onInProgress(int $orderId): void
	{
		$this->database->table('orders')
			->where('id', $orderId)
			->update(['completed_at' => null]);
	}


	public function onCancelled(int $orderId): void
	{
		$order = $this->database->table('orders')->get($orderId);
		$assignee = $order?->ref('users', 'assigned_user_id');
		if ($order === null || $assignee === null) {
			return;
		}

		$this->mailSender->send($assignee->email, 'order-cancelled', [
			'assigneeName' => $assignee->name,
			'orderNumber' => $order->number,
			'orderTitle' => $order->title,
			'clientName' => $order->ref('clients', 'client_id')?->name,
		]);
	}
}
