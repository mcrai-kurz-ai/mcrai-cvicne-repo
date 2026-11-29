<?php

declare(strict_types=1);

namespace App\Model\Reminders;

use App\Model\Mail\MailSender;
use App\Model\Orders\OrderStatus;
use Nette\Database\Explorer;


/**
 * Pošle odpovědným osobám přehled jejich zakázek po termínu.
 */
final class OverdueReminder
{
	public function __construct(
		private readonly Explorer $database,
		private readonly MailSender $mailSender,
	) {
	}


	/**
	 * @return int počet odeslaných e-mailů
	 */
	public function sendAll(): int
	{
		$rows = $this->database->query('
			SELECT o.number, o.title, o.due_date, c.name AS client_name, u.email, u.name AS assignee_name
			FROM orders o
			JOIN users u ON u.id = o.assigned_user_id
			JOIN clients c ON c.id = o.client_id
			WHERE o.status IN (?) AND o.due_date < CURDATE()
			ORDER BY u.email, o.due_date
		', OrderStatus::openValues())->fetchAll();

		$byAssignee = [];
		foreach ($rows as $row) {
			$byAssignee[$row->email]['name'] = $row->assignee_name;
			$byAssignee[$row->email]['orders'][] = $row;
		}

		foreach ($byAssignee as $email => $data) {
			$this->mailSender->send($email, 'overdue-reminder', [
				'assigneeName' => $data['name'],
				'orders' => $data['orders'],
			]);
		}

		return count($byAssignee);
	}
}
